<?php

namespace App\Http\Controllers\Api;

use App\Events\AdminDashboardStatsUpdated;
use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\AdminDashboardStatsService;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ExceptionApiController extends Controller
{
    public function index(Request $request, Shipment $shipment): JsonResponse
    {
        $user = $request->user();

        $canViewShipment = $user->can('view', $shipment);

        // Operator boleh melihat exception yang ditugaskan langsung kepadanya.
        $hasDirectlyAssignedException = $user->isOperator()
            && $shipment->exceptions()
                ->where('assigned_to', $user->id)
                ->exists();

        if (! $canViewShipment && ! $hasDirectlyAssignedException) {
            return response()->json([
                'message' => __('shipments.errors.forbidden'),
            ], 403);
        }

        $query = $shipment->exceptions()
            ->with(['reporter:id,name', 'assignee:id,name']);

        // Operator yang bukan pemilik shipment hanya melihat tugasnya.
        if ($user->isOperator() && ! $canViewShipment) {
            $query->where('assigned_to', $user->id);
        }

        return response()->json([
            'shipment_number' => $shipment->shipment_number,
            'data' => $query->latest('detected_at')->get(),
        ]);
    }

    public function store(
        Request $request,
        Shipment $shipment,
        AuditLogService $auditLogService,
        NotificationService $notificationService,
        AdminDashboardStatsService $adminDashboardStatsService
    ): JsonResponse {
        $user = $request->user();

        if (! $user->can('reportException', $shipment)) {
            return response()->json([
                'message' => __('shipments.errors.forbidden'),
            ], 403);
        }

        $validated = $request->validate([
            'exception_code' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'severity' => ['required', Rule::in(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'])],
        ]);

        $exception = DB::transaction(function () use (
            $request,
            $user,
            $shipment,
            $validated,
            $auditLogService,
            $notificationService
        ) {
            $shipment->loadMissing('customer');

            $normalizedCode = strtoupper(
                preg_replace('/\s+/', '_', trim($validated['exception_code'])) ?: 'SHIPMENT_ISSUE'
            );

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'reported_by' => $user->id,
                'assigned_to' => $user->isOperator() ? $user->id : null,
                'exception_code' => $normalizedCode,
                'title' => trim($validated['title']),
                'description' => ! empty($validated['description'])
                    ? trim($validated['description'])
                    : null,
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

            return $exception;
        });

        AdminDashboardStatsUpdated::dispatch(
            $adminDashboardStatsService->getStats()
        );

        return response()->json([
            'message' => __('exceptions.success.created'),
            'data' => $exception,
        ], 201);
    }

    public function update(
        Request $request,
        ShipmentException $exception,
        AuditLogService $auditLogService,
        NotificationService $notificationService,
        AdminDashboardStatsService $adminDashboardStatsService
    ): JsonResponse {
        $user = $request->user();

        if (! $user->can('update', $exception)) {
            return response()->json([
                'message' => __('exceptions.errors.not_assigned'),
            ], 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['IN_PROGRESS', 'RESOLVED'])],
            'resolution_notes' => [
                'required_if:status,RESOLVED',
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        if ($exception->status === 'RESOLVED') {
            return response()->json([
                'message' => __('exceptions.errors.resolved_update'),
            ], 403);
        }

        $updated = DB::transaction(function () use (
            $request,
            $user,
            $exception,
            $validated,
            $auditLogService,
            $notificationService
        ) {
            $lockedException = ShipmentException::query()
                ->lockForUpdate()
                ->findOrFail($exception->id);

            if (! $user->isAdmin()
                && (int) $lockedException->assigned_to !== (int) $user->id) {
                abort(403, __('exceptions.errors.not_assigned'));
            }

            if ($lockedException->status === 'RESOLVED') {
                abort(403, __('exceptions.errors.resolved_update'));
            }

            $oldValues = [
                'status' => $lockedException->status,
                'resolution_notes' => $lockedException->resolution_notes,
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
                ]
            );

            if ($validated['status'] === 'RESOLVED') {
                $lockedException->loadMissing('shipment.customer');

                if ($lockedException->shipment?->customer) {
                    $notificationService->send(
                        $lockedException->shipment->customer,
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

            return $lockedException;
        });

        AdminDashboardStatsUpdated::dispatch(
            $adminDashboardStatsService->getStats()
        );

        return response()->json([
            'message' => __('exceptions.success.updated'),
            'data' => $updated,
        ]);
    }
}
