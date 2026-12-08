<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Container;
use App\Models\Location;
use App\Models\MaritimeNews;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Models\Vessel;
use App\Models\Voyage;
use App\Services\AisService;
use App\Services\MaritimeNewsService;
use App\Services\ShipmentMapService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private ShipmentMapService $shipmentMapService,
        private AisService $aisService,
        private MaritimeNewsService $newsService
    ) {
    }

    /**
     * Tampilkan dashboard sesuai role pengguna.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return match ($user->role) {
            'admin' => $this->adminDashboard($user),
            'operator' => $this->operatorDashboard($user),
            'customer' => $this->customerDashboard($user),
            default => abort(403, __('app.unknown_role')),
        };
    }

    /**
     * Data ringkasan untuk administrator.
     */
    private function adminDashboard(User $user): View
    {
        $shipmentStatusCounts = Shipment::query()
            ->selectRaw('current_status, COUNT(*) as total')
            ->groupBy('current_status')
            ->pluck('total', 'current_status');

        // Tren pengiriman selama tujuh hari terakhir.
        $trendStart = now()->startOfDay()->subDays(6);
        $trendEnd = now()->endOfDay();

        $dailyShipmentCounts = Shipment::query()
            ->whereBetween('created_at', [$trendStart, $trendEnd])
            ->selectRaw('DATE(created_at) as shipment_date, COUNT(*) as total')
            ->groupBy('shipment_date')
            ->pluck('total', 'shipment_date');

        // Tanggal tanpa pengiriman ditampilkan dengan nilai nol.
        $shipmentTrend = [];

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = now()->subDays($daysAgo)->toDateString();

            $shipmentTrend[] = [
                'date' => $date,
                'label' => now()->subDays($daysAgo)->format('d M'),
                'total' => (int) ($dailyShipmentCounts[$date] ?? 0),
            ];
        }

        $activeShipments = Shipment::query()
            ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->count();

        $inTransitShipments = Shipment::where(
            'current_status',
            'IN_TRANSIT'
        )->count();

        $deliveredShipments = Shipment::where(
            'current_status',
            'DELIVERED'
        )->count();

        // Gunakan ETA terbaru, atau jadwal kedatangan awal jika ETA kosong.
        $delayedShipments = Shipment::query()
            ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->whereRaw(
                'COALESCE(estimated_arrival_at, expected_arrival_at) < ?',
                [now()]
            )
            ->count();

        return view('dashboards.admin', [
            'user' => $user,
            'totalShipments' => Shipment::count(),
            'activeUsers' => User::where('is_active', true)->count(),
            'totalCustomers' => User::where('role', 'customer')->count(),
            'totalOperators' => User::where('role', 'operator')->count(),
            'openExceptions' => ShipmentException::whereIn('status', ['OPEN', 'IN_PROGRESS'])->count(),
            'totalVessels' => Vessel::where('is_active', true)->count(),
            'activeVoyages' => Voyage::whereIn('status', ['SCHEDULED', 'BOARDING_CARGO', 'UNDERWAY', 'DELAYED'])->count(),
            'totalPorts' => Location::where('is_active', true)->where('is_sea_port', true)->count(),
            'totalContainers' => Container::count(),
            'maritimeNewsCount' => MaritimeNews::count(),

            'shipmentStatusCounts' => $shipmentStatusCounts,
            'activeShipments' => $activeShipments,
            'inTransitShipments' => $inTransitShipments,
            'deliveredShipments' => $deliveredShipments,
            'delayedShipments' => $delayedShipments,
            'shipmentTrend' => $shipmentTrend,

            'recentShipments' => $recentShipments = Shipment::with([
                'customer',
                'carrier',
                'vessel',
                'voyage',
                'originLocation',
                'destinationLocation',
                'trackingEvents.location',
            ])->latest()->limit(6)->get(),

            'mapShipments' => $this->shipmentMapService->buildMany($recentShipments),

            'recentActivities' => AuditLog::with('user')
                ->latest('created_at')
                ->limit(6)
                ->get(),

            'featuredPorts' => Location::where('is_sea_port', true)
                ->whereIn('unlocode', ['IDTPP', 'IDSUB', 'IDSRG', 'IDMAK'])
                ->orderBy('id')
                ->get(),
            'mapPorts' => $this->activeMapPorts(),

            'aisOverview' => $this->aisService->getWorkerStatusSummary(),
            'corridorVessels' => $this->aisService->getCorridorSnapshot(6),
            'latestMaritimeNews' => MaritimeNews::query()->publishedVisible()->with('port:id,name,city,unlocode')->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get(),
            'newsFeedHealth' => $this->newsService->getFeedHealthSummary(),
        ]);
    }

    /**
     * Data operasional untuk operator berdasarkan penugasannya.
     */
    private function operatorDashboard(User $user): View
    {
        $assignedExceptions = $user->assignedExceptions();

        $exceptionStatusCounts = (clone $assignedExceptions)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentAssignedExceptions = (clone $assignedExceptions)
            ->with([
                'shipment.customer',
                'shipment.originLocation',
                'shipment.destinationLocation',
                'shipment.trackingEvents' => fn ($q) => $q->where('created_by', $user->id)->with('location'),
            ])
            ->latest('detected_at')
            ->limit(6)
            ->get();

        $recentTrackingEvents = TrackingEvent::with([
            'shipment.originLocation',
            'shipment.destinationLocation',
            'shipment.trackingEvents' => fn ($q) => $q->where('created_by', $user->id)->with('location'),
        ])
            ->where('created_by', $user->id)
            ->latest('event_at')
            ->limit(6)
            ->get();

        $activeVoyages = Voyage::with([
            'vessel:id,name,imo_number',
            'originPort:id,name,city,code,unlocode',
            'destinationPort:id,name,city,code,unlocode',
        ])
            ->whereIn('status', ['SCHEDULED', 'BOARDING_CARGO', 'UNDERWAY', 'DELAYED'])
            ->orderBy('scheduled_departure_at')
            ->limit(6)
            ->get();

        $hubPorts = Location::where('is_active', true)
            ->where('is_sea_port', true)
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'name', 'code', 'unlocode', 'city']);

        $assignedShipmentsQuery = $user->operatorShipments();

        $assignedShipments = (clone $assignedShipmentsQuery)
            ->with([
                'customer:id,name',
                'carrier:id,name',
                'vessel:id,name,imo_number',
                'voyage:id,voyage_number',
                'originLocation',
                'destinationLocation',
                'trackingEvents.location',
            ])
            ->latest()
            ->limit(6)
            ->get();

        $assignedShipmentCount = (clone $assignedShipmentsQuery)->count();
        $activeAssignedCount = (clone $assignedShipmentsQuery)
            ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->count();
        $delayedAssignedCount = (clone $assignedShipmentsQuery)
            ->delayed()
            ->count();
        $upcomingDeparturesCount = (clone $assignedShipmentsQuery)
            ->whereNotIn('current_status', ['IN_TRANSIT', 'ARRIVED', 'DELIVERED', 'CANCELLED'])
            ->where('expected_departure_at', '>=', now())
            ->where('expected_departure_at', '<=', now()->addHours(48))
            ->count();
        $upcomingArrivalsCount = (clone $assignedShipmentsQuery)
            ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->whereRaw('COALESCE(estimated_arrival_at, expected_arrival_at) >= ?', [now()])
            ->whereRaw('COALESCE(estimated_arrival_at, expected_arrival_at) <= ?', [now()->addHours(48)])
            ->count();

        return view('dashboards.operator', [
            'user' => $user,
            'assignedExceptionCount' => (clone $assignedExceptions)->count(),
            'openExceptionCount' => (clone $assignedExceptions)
                ->whereIn('status', ['OPEN', 'IN_PROGRESS'])
                ->count(),
            'resolvedExceptionCount' => (clone $assignedExceptions)
                ->where('status', 'RESOLVED')
                ->count(),
            'assignedShipmentCount' => $assignedShipmentCount,
            'activeAssignedCount' => $activeAssignedCount,
            'delayedAssignedCount' => $delayedAssignedCount,
            'upcomingDeparturesCount' => $upcomingDeparturesCount,
            'upcomingArrivalsCount' => $upcomingArrivalsCount,
            'assignedShipments' => $assignedShipments,
            'exceptionStatusCounts' => $exceptionStatusCounts,
            'recentAssignedExceptions' => $recentAssignedExceptions,
            'todayTrackingCount' => TrackingEvent::where('created_by', $user->id)
                ->whereDate('event_at', today())
                ->count(),
            'recentTrackingEvents' => $recentTrackingEvents,
            'activeVoyages' => $activeVoyages,
            'hubPorts' => $hubPorts,
            'mapShipments' => $this->shipmentMapService->buildMany($assignedShipments),
            'mapPorts' => $this->activeMapPorts(),
            'aisOverview' => $this->aisService->getWorkerStatusSummary(),
            'corridorVessels' => $this->aisService->getCorridorSnapshot(6),
            'latestMaritimeNews' => MaritimeNews::query()->publishedVisible()->with('port:id,name,city,unlocode')->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get(),
            'newsFeedHealth' => $this->newsService->getFeedHealthSummary(),
        ]);
    }

    /**
     * Data pengiriman yang hanya dimiliki customer yang sedang login.
     */
    private function customerDashboard(User $user): View
    {
        $customerShipments = $user->shipments();

        $shipmentStatusCounts = (clone $customerShipments)
            ->selectRaw('current_status, COUNT(*) as total')
            ->groupBy('current_status')
            ->pluck('total', 'current_status');

        $customerExceptions = ShipmentException::whereHas(
            'shipment',
            fn ($query) => $query->where('customer_id', $user->id)
        );

        $recentShipments = (clone $customerShipments)
            ->with([
                'carrier',
                'vessel',
                'voyage',
                'originLocation',
                'destinationLocation',
                'trackingEvents.location',
            ])
            ->latest()
            ->limit(6)
            ->get();

        return view('dashboards.customer', [
            'user' => $user,
            'totalShipments' => (clone $customerShipments)->count(),
            'activeShipments' => (clone $customerShipments)
                ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
                ->count(),
            'deliveredShipments' => (clone $customerShipments)
                ->where('current_status', 'DELIVERED')
                ->count(),
            'shipmentStatusCounts' => $shipmentStatusCounts,
            'openExceptions' => (clone $customerExceptions)
                ->whereIn('status', ['OPEN', 'IN_PROGRESS'])
                ->count(),
            'unreadNotifications' => $user->notifications()
                ->whereNull('read_at')
                ->count(),
            'recentShipments' => $recentShipments,
            'mapShipments' => $this->shipmentMapService->buildMany($recentShipments),
            'mapPorts' => $this->activeMapPorts(),
            'recentNotifications' => $user->notifications()
                ->with('shipment')
                ->latest()
                ->limit(5)
                ->get(),
            'aisDriverMode' => $this->aisService->activeDriver(),
            'latestMaritimeNews' => MaritimeNews::query()->publishedVisible()->with('port:id,name,city,unlocode')->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get(),
            'newsFeedHealth' => $this->newsService->getFeedHealthSummary(),
        ]);
    }

    /**
     * Daftar pelabuhan laut aktif untuk selalu ditampilkan pada peta Indonesia.
     *
     * @return array<int, array<string, mixed>>
     */
    private function activeMapPorts(): array
    {
        return Location::query()
            ->where('is_active', true)
            ->where('is_sea_port', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('name')
            ->get(['id', 'name', 'city', 'unlocode', 'latitude', 'longitude'])
            ->map(fn (Location $port): array => [
                'id' => $port->id,
                'name' => $port->name,
                'city' => $port->city,
                'unlocode' => $port->unlocode,
                'lat' => (float) $port->latitude,
                'lng' => (float) $port->longitude,
                'url' => route('ports.show', $port),
            ])
            ->values()
            ->all();
    }
}