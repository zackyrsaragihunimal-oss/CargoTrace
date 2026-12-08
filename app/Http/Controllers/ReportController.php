<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\SimplePdfService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private SimplePdfService $pdfService,
        private AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $this->extractFilters($request);

        $baseQuery = $this->filteredQuery($user, $filters);

        $totalShipments = (clone $baseQuery)->count();
        $inTransitCount = (clone $baseQuery)
            ->whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP', 'BOOKED'])
            ->count();
        $deliveredCount = (clone $baseQuery)
            ->where('current_status', 'DELIVERED')
            ->count();
        $delayedCount = (clone $baseQuery)->delayed()->count();

        $shipments = (clone $baseQuery)
            ->with([
                'customer:id,name,email',
                'carrier:id,name,code',
                'vessel:id,name,imo_number',
                'originLocation:id,name,city,unlocode',
                'destinationLocation:id,name,city,unlocode',
            ])
            ->withCount('containers')
            ->latest('id')
            ->limit(50)
            ->get();

        $totalContainers = $shipments->sum('containers_count');

        return view('reports.index', [
            'shipments' => $shipments,
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'statuses' => ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'ARRIVED', 'DELIVERED', 'CANCELLED'],
            'filters' => $filters,
            'kpis' => [
                'total' => $totalShipments,
                'in_transit' => $inTransitCount,
                'delivered' => $deliveredCount,
                'delayed' => $delayedCount,
                'containers' => $totalContainers,
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $filters = $this->extractFilters($request);

        $rows = $this->filteredQuery($user, $filters)
            ->with([
                'customer:id,name,email',
                'carrier:id,name',
                'vessel:id,name',
                'originLocation:id,city,unlocode',
                'destinationLocation:id,city,unlocode',
            ])
            ->latest('id')
            ->get();

        $this->auditLogService->record(
            $request,
            'report.export_csv',
            'shipment_report',
            null,
            null,
            ['count' => $rows->count(), 'filters' => $filters]
        );

        $filename = 'cargotrace-maritime-report-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM for clean Excel compatibility on Windows.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                __('maritime.reports.col_shipment'),
                __('maritime.reports.col_type'),
                __('maritime.reports.col_customer'),
                __('maritime.reports.col_route'),
                __('maritime.reports.col_vessel'),
                __('maritime.reports.col_status'),
                __('maritime.reports.col_delay'),
                __('maritime.reports.col_eta'),
                __('maritime.reports.col_created'),
            ]);

            foreach ($rows as $shipment) {
                $route = sprintf(
                    '%s -> %s',
                    $shipment->originLocation->city ?? '-',
                    $shipment->destinationLocation->city ?? '-'
                );
                $vesselCarrier = trim(
                    ($shipment->vessel->name ?? '-') . ' / ' . ($shipment->carrier->name ?? '-'),
                    ' /'
                );

                fputcsv($out, [
                    $this->safeCsvCell($shipment->shipment_number),
                    $this->safeCsvCell($shipment->isDemoRecord()
                        ? __('maritime.common.demo_data')
                        : __('maritime.common.operational_data')),
                    $this->safeCsvCell($shipment->customer->name ?? '-'),
                    $this->safeCsvCell($route),
                    $this->safeCsvCell($vesselCarrier),
                    $this->safeCsvCell(__('shipments.statuses.' . $shipment->current_status)),
                    $this->safeCsvCell(((int) $shipment->delay_minutes) . ' min'),
                    $this->safeCsvCell(optional($shipment->estimated_arrival_at ?? $shipment->expected_arrival_at)?->format('Y-m-d H:i') ?? '-'),
                    $this->safeCsvCell($shipment->created_at?->format('Y-m-d H:i') ?? '-'),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $user = $request->user();
        $filters = $this->extractFilters($request);

        $rows = $this->filteredQuery($user, $filters)
            ->with([
                'customer:id,name,email',
                'carrier:id,name',
                'vessel:id,name',
                'originLocation:id,city',
                'destinationLocation:id,city',
            ])
            ->latest('id')
            ->limit(250)
            ->get();

        $this->auditLogService->record(
            $request,
            'report.export_pdf',
            'shipment_report',
            null,
            null,
            ['count' => $rows->count(), 'filters' => $filters]
        );

        $columns = [
            ['label' => __('maritime.reports.col_shipment'), 'width' => 112],
            ['label' => __('maritime.reports.col_type'), 'width' => 78],
            ['label' => __('maritime.reports.col_customer'), 'width' => 122],
            ['label' => __('maritime.reports.col_route'), 'width' => 154],
            ['label' => __('maritime.reports.col_vessel'), 'width' => 116],
            ['label' => __('maritime.reports.col_status'), 'width' => 98],
            ['label' => __('maritime.reports.col_eta'), 'width' => 90],
        ];

        $tableRows = $rows->map(fn (Shipment $shipment): array => [
            $shipment->shipment_number,
            $shipment->isDemoRecord() ? __('maritime.common.demo_data') : __('maritime.common.operational_data'),
            $shipment->customer->name ?? '-',
            ($shipment->originLocation->city ?? '-') . ' -> ' . ($shipment->destinationLocation->city ?? '-'),
            $shipment->vessel->name ?? ($shipment->carrier->name ?? '-'),
            __('shipments.statuses.' . $shipment->current_status),
            optional($shipment->estimated_arrival_at ?? $shipment->expected_arrival_at)?->format('d M Y') ?? '-',
        ])->all();

        $pdfBinary = $this->pdfService->renderReport(
            __('maritime.reports.pdf_heading'),
            sprintf(
                '%s: %s (%s)   |   %s',
                __('maritime.reports.pdf_generated_at'),
                now()->format('d M Y H:i'),
                $user->name,
                __('maritime.reports.pdf_scope_note')
            ),
            [
                __('maritime.reports.kpi_total') . ': ' . $rows->count(),
                __('maritime.reports.col_status') . ': ' . ($filters['status'] ?: __('maritime.common.all')),
                __('maritime.reports.col_type') . ': ' . $filters['dataset'],
            ],
            $columns,
            $tableRows,
            __('maritime.reports.empty')
        );

        $filename = 'cargotrace-maritime-report-' . now()->format('Ymd-His') . '.pdf';

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractFilters(Request $request): array
    {
        $dataset = (string) $request->input('dataset', 'all');
        if (! in_array($dataset, ['all', 'operational', 'demo'], true)) {
            $dataset = 'all';
        }

        return [
            'search' => trim((string) $request->input('search', '')),
            'status' => trim((string) $request->input('status', '')),
            'carrier_id' => $request->filled('carrier_id') ? $request->integer('carrier_id') : null,
            'dataset' => $dataset,
            'date_from' => $this->normalizeDateInput((string) $request->input('date_from', '')),
            'date_to' => $this->normalizeDateInput((string) $request->input('date_to', '')),
            'delayed' => $request->boolean('delayed'),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(User $user, array $filters): Builder
    {
        $query = Shipment::query()->visibleTo($user);

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        if ($filters['status'] !== '') {
            $query->where('current_status', $filters['status']);
        }

        if ($filters['carrier_id'] !== null) {
            $query->where('carrier_id', $filters['carrier_id']);
        }

        if ($filters['dataset'] === 'demo') {
            $query->where(function (Builder $builder): void {
                $builder->where('shipment_number', 'like', 'CT-MAR-%')
                    ->orWhere('shipment_number', 'like', 'CT-DEMO-%')
                    ->orWhere('shipment_number', 'like', 'CT-GLOBAL-%')
                    ->orWhere('shipment_number', 'like', 'CT-QA-%');
            });
        } elseif ($filters['dataset'] === 'operational') {
            $query->where('shipment_number', 'not like', 'CT-MAR-%')
                ->where('shipment_number', 'not like', 'CT-DEMO-%')
                ->where('shipment_number', 'not like', 'CT-GLOBAL-%')
                ->where('shipment_number', 'not like', 'CT-QA-%');
        }

        if ($filters['date_from'] !== '') {
            $query->where('created_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }

        if ($filters['date_to'] !== '') {
            $query->where('created_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }

        if (! empty($filters['delayed'])) {
            $query->delayed();
        }

        return $query;
    }

    private function normalizeDateInput(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return '';
        }

        return $trimmed;
    }

    private function safeCsvCell(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }
}
