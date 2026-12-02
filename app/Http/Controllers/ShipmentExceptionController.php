<?php

namespace App\Http\Controllers;

use App\Events\AdminDashboardStatsUpdated;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\AdminDashboardStatsService;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ShipmentExceptionController extends Controller
{
    /**
     * Menampilkan daftar exception sesuai hak akses pengguna.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $exceptions = ShipmentException::with([
            'shipment.customer',
            'reporter',
            'assignee',
        ]);

        // Customer hanya melihat exception dari shipment miliknya.
        if ($user->isCustomer()) {
            $exceptions->whereHas('shipment', function ($query) use ($user) {
                $query->where('customer_id', $user->id);
            });
        }

        // Operator melihat exception yang ditugaskan kepadanya
        // atau berasal dari shipment yang menjadi tanggung jawabnya.
        if ($user->isOperator()) {
            $exceptions->where(function ($scope) use ($user) {
                $scope->where('assigned_to', $user->id)
                    ->orWhereHas('shipment', function ($shipmentQuery) use ($user) {
                        $shipmentQuery->where('operator_id', $user->id);
                    });
            });
        }

        if ($request->filled('status')) {
            $exceptions->where('status', $request->input('status'));
        }

        if ($request->filled('severity')) {
            $exceptions->where('severity', $request->input('severity'));
        }

        $exceptions = $exceptions
            ->latest('detected_at')
            ->paginate(10)
            ->withQueryString();

        // Daftar operator aktif hanya diperlukan oleh administrator.
        $operators = $user->isAdmin()
            ? User::query()
                ->where('role', 'operator')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        // Daftar shipment yang boleh dilaporkan kendalanya (terbatas ke penugasan operator).
        $shipments = ($user->isAdmin() || $user->isOperator())
            ? Shipment::query()
                ->visibleTo($user)
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'shipment_number', 'cargo_type', 'current_status'])
            : collect();

        return view('exceptions.index', [
            'exceptions' => $exceptions,
            'operators' => $operators,
            'shipments' => $shipments,
            'prefillShipmentId' => $request->integer('shipment_id') ?: null,
            'status' => $request->input('status'),
            'severity' => $request->input('severity'),
        ]);
    }

    /**
     * Mencatat kendala pengiriman baru oleh admin atau operator.
     */
    public function store(
        Request $request,
        AuditLogService $auditLogService,
        NotificationService $notificationService,
        AdminDashboardStatsService $adminDashboardStatsService
    ): RedirectResponse {
        $user = $request->user();

        abort_if($user->isCustomer(), 403, __('exceptions.errors.customer_forbidden'));

        $validated = $request->validate([
            'shipment_id' => ['required', Rule::exists('shipments', 'id')],
            'exception_code' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'severity' => ['required', Rule::in(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'])],
        ], [
            'shipment_id.required' => __('exceptions.validation.shipment_required'),
            'shipment_id.exists' => __('exceptions.validation.shipment_exists'),
            'exception_code.required' => __('exceptions.validation.code_required'),
            'exception_code.max' => __('exceptions.validation.code_max'),
            'title.required' => __('exceptions.validation.title_required'),
            'title.max' => __('exceptions.validation.title_max'),
            'severity.required' => __('exceptions.validation.severity_required'),
            'severity.in' => __('exceptions.validation.severity_invalid'),
        ]);

        $shipmentTarget = Shipment::with('customer')->findOrFail($validated['shipment_id']);
        abort_unless($user->can('reportException', $shipmentTarget), 403, __('shipments.errors.forbidden'));

        DB::transaction(function () use (
            $request,
            $user,
            $shipmentTarget,
            $validated,
            $auditLogService,
            $notificationService
        ) {
            $shipment = $shipmentTarget;

            $normalizedCode = strtoupper(
                preg_replace('/\s+/', '_', trim($validated['exception_code'])) ?: 'SHIPMENT_ISSUE'
            );

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'reported_by' => $user->id,
                'assigned_to' => $user->isOperator() ? $user->id : null,
                'exception_code' => $normalizedCode,
                'title' => trim($validated['title']),
                'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
                'severity' => $validated['severity'],
                'status' => 'OPEN',
                'detected_at' => now(),
            ]);

            $auditLogService->record(
                $request,
                'EXCEPTION_CREATED',
                'ShipmentException',
                $exception->id,
                null,
                [
                    'shipment_id' => $shipment->id,
                    'exception_code' => $exception->exception_code,
                    'severity' => $exception->severity,
                    'status' => $exception->status,
                ]
            );

            if ($shipment->customer) {
                $notificationService->send(
                    $shipment->customer,
                    $shipment,
                    'EXCEPTION_CREATED',
                    'Kendala pengiriman dilaporkan',
                    "Kendala {$exception->exception_code} dicatat pada pengiriman {$shipment->shipment_number}.",
                    [
                        'exception_id' => $exception->id,
                        'exception_code' => $exception->exception_code,
                        'severity' => $exception->severity,
                    ]
                );
            }

            $admins = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->get();

            foreach ($admins as $admin) {
                $notificationService->send(
                    $admin,
                    $shipment,
                    'EXCEPTION_CREATED',
                    'Kendala pengiriman dilaporkan',
                    "Kendala {$exception->exception_code} dicatat pada pengiriman {$shipment->shipment_number}.",
                    [
                        'exception_id' => $exception->id,
                        'exception_code' => $exception->exception_code,
                        'severity' => $exception->severity,
                    ]
                );
            }
        });

        AdminDashboardStatsUpdated::dispatch($adminDashboardStatsService->getStats());

        return redirect()
            ->route('exceptions.index')
            ->with('success', __('exceptions.success.created'));
    }

    /**
     * Menetapkan exception kepada operator.
     * Hanya admin yang dapat melakukan penugasan.
     */
    public function assign(
        Request $request,
        ShipmentException $exception,
        AuditLogService $auditLogService,
        NotificationService $notificationService
    ): RedirectResponse {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'assigned_to' => [
                'required',
                Rule::exists('users', 'id')
                    ->where('role', 'operator')
                    ->where('is_active', true),
            ],
        ], [
            'assigned_to.required' => __('exceptions.validation.operator_required'),
            'assigned_to.exists' => __('exceptions.validation.operator_exists'),
        ]);

        DB::transaction(function () use (
            $request,
            $exception,
            $validated,
            $auditLogService,
            $notificationService
        ) {
            $lockedException = ShipmentException::query()
                ->lockForUpdate()
                ->findOrFail($exception->id);

            // Exception yang sudah selesai tidak dapat ditugaskan ulang.
            abort_unless(
                $lockedException->status !== 'RESOLVED',
                403,
                __('exceptions.errors.resolved_reassign')
            );

            $oldAssignee = $lockedException->assigned_to;

            $lockedException->assigned_to = $validated['assigned_to'];
            $lockedException->save();

            // Beri tahu operator baru jika penugasannya berubah.
            if ((int) $oldAssignee !== (int) $lockedException->assigned_to) {
                $lockedException->loadMissing('shipment');

                $assignedOperator = User::findOrFail(
                    $lockedException->assigned_to
                );

                $notificationService->send(
                    $assignedOperator,
                    $lockedException->shipment,
                    'EXCEPTION_ASSIGNED',
                    'Exception pengiriman ditugaskan',
                    "Anda ditugaskan menangani exception {$lockedException->exception_code} pada pengiriman {$lockedException->shipment->shipment_number}.",
                    [
                        'exception_id' => $lockedException->id,
                        'exception_code' => $lockedException->exception_code,
                        'status' => $lockedException->status,
                    ]
                );
            }

            $auditLogService->record(
                $request,
                'EXCEPTION_ASSIGNED',
                'ShipmentException',
                $lockedException->id,
                ['assigned_to' => $oldAssignee],
                ['assigned_to' => $lockedException->assigned_to]
            );
        });

        return redirect()
            ->route('exceptions.index')
            ->with('success', __('exceptions.success.assigned'));
    }

    /**
     * Memperbarui status dan menyelesaikan exception.
     */
    public function update(
        Request $request,
        ShipmentException $exception,
        AuditLogService $auditLogService,
        NotificationService $notificationService,
        AdminDashboardStatsService $adminDashboardStatsService
    ): RedirectResponse {
        $user = $request->user();

        // Customer tidak boleh mengubah exception.
        abort_if($user->isCustomer(), 403);

        // Operator hanya boleh mengubah exception yang ditugaskan kepadanya.
        if (
            $user->isOperator() &&
            $exception->assigned_to !== $user->id
        ) {
            abort(403, __('exceptions.errors.not_assigned'));
        }

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['IN_PROGRESS', 'RESOLVED']),
            ],
            'resolution_notes' => [
                'required_if:status,RESOLVED',
                'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'status.required' => __('exceptions.validation.status_required'),
            'status.in' => __('exceptions.validation.status_invalid'),
            'resolution_notes.required_if' => __('exceptions.validation.notes_required'),
            'resolution_notes.max' => __('exceptions.validation.notes_max'),
        ]);

        DB::transaction(function () use (
            $request,
            $exception,
            $validated,
            $auditLogService,
            $notificationService
        ) {
            $lockedException = ShipmentException::query()
                ->lockForUpdate()
                ->findOrFail($exception->id);

            // Periksa kembali penugasan operator setelah data dikunci.
            if (
                $request->user()->isOperator() &&
                (int) $lockedException->assigned_to !== (int) $request->user()->id
            ) {
                abort(403, __('exceptions.errors.not_assigned'));
            }

            // Exception yang sudah selesai tidak dapat diubah kembali.
            if ($lockedException->status === 'RESOLVED') {
                abort(403, __('exceptions.errors.resolved_update'));
            }

            $oldValues = [
                'status' => $lockedException->status,
                'resolution_notes' => $lockedException->resolution_notes,
                'resolved_at' => $lockedException->resolved_at?->toDateTimeString(),
            ];

            $lockedException->status = $validated['status'];

            if ($validated['status'] === 'RESOLVED') {
                $lockedException->resolution_notes = $validated['resolution_notes'];
                $lockedException->resolved_at = now();
            } else {
                $lockedException->resolution_notes = null;
                $lockedException->resolved_at = null;
            }

            $lockedException->save();

            $auditLogService->record(
                $request,
                'EXCEPTION_STATUS_UPDATED',
                'ShipmentException',
                $lockedException->id,
                $oldValues,
                [
                    'status' => $lockedException->status,
                    'resolution_notes' => $lockedException->resolution_notes,
                    'resolved_at' => $lockedException->resolved_at?->toDateTimeString(),
                ]
            );

            // Beri tahu customer ketika exception berhasil diselesaikan.
            if ($validated['status'] === 'RESOLVED') {
                $lockedException->loadMissing('shipment.customer');

                $customer = $lockedException->shipment->customer;

                if ($customer) {
                    $notificationService->send(
                        $customer,
                        $lockedException->shipment,
                        'EXCEPTION_RESOLVED',
                        'Masalah pengiriman telah diselesaikan',
                        "Masalah pada pengiriman {$lockedException->shipment->shipment_number} telah diselesaikan.",
                        [
                            'exception_id' => $lockedException->id,
                            'exception_code' => $lockedException->exception_code,
                        ]
                    );
                }
            }
        });

        AdminDashboardStatsUpdated::dispatch($adminDashboardStatsService->getStats());

        return redirect()
            ->route('exceptions.index')
            ->with('success', __('exceptions.success.updated'));
    }
}
