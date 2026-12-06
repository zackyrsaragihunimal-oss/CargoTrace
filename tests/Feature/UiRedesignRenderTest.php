<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Container;
use App\Models\Location;
use App\Models\Manifest;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vessel;
use App\Models\Voyage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UiRedesignRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_auth_pages_render_unified_split_design_and_language_switch(): void
    {
        foreach ([route('login'), route('register'), route('password.request'), route('password.reset', ['token' => 'test-token', 'email' => 'user@example.test'])] as $url) {
            $response = $this->get($url);
            $response->assertOk()
                ->assertSee('ct-guest-shell', false)
                ->assertSee('ct-auth-card', false)
                ->assertDontSee('<style>', false);
        }

        $this->get(route('login'))
            ->assertSee('data-password-toggle', false);

        $this->from(route('login'))
            ->post(route('language.update'), ['locale' => 'en'])
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Ocean Freight Visibility.')
            ->assertSee('Welcome Back');
    }

    public function test_admin_pages_render_unified_maritime_ui_without_inline_monoliths(): void
    {
        Http::fake([
            '*' => Http::response(['current' => ['temperature_2m' => 29.5, 'relative_humidity_2m' => 78, 'wind_speed_10m' => 14.2, 'wind_direction_10m' => 110, 'precipitation' => 0.0, 'weather_code' => 2]], 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'preferred_language' => 'en']);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true, 'preferred_language' => 'id']);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true, 'preferred_language' => 'id']);

        [$shipment, $vessel, $origin, $voyage, $container, $manifest] = $this->seedFullMaritimeFixture($customer, $operator);

        $adminUrls = [
            route('dashboard'),
            route('shipments.index'),
            route('shipments.create'),
            route('shipments.show', $shipment),
            route('shipments.edit', $shipment),
            route('exceptions.index'),
            route('notifications.index'),
            route('vessels.index'),
            route('vessels.create'),
            route('vessels.show', $vessel),
            route('vessels.edit', $vessel),
            route('ports.index'),
            route('ports.create'),
            route('ports.show', $origin),
            route('ports.edit', $origin),
            route('voyages.index'),
            route('voyages.create'),
            route('voyages.show', $voyage),
            route('voyages.edit', $voyage),
            route('containers.index'),
            route('containers.create'),
            route('containers.show', $container),
            route('containers.edit', $container),
            route('manifests.index'),
            route('manifests.create'),
            route('manifests.show', $manifest),
            route('manifests.edit', $manifest),
            route('maritime-news.index'),
            route('admin.users.index'),
            route('admin.users.create'),
            route('admin.users.edit', $operator),
        ];

        foreach ($adminUrls as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertOk()
                ->assertSee('appSidebar', false)
                ->assertSee('sidebarToggle', false)
                ->assertSee('ctConfirmModal', false)
                ->assertDontSee('<style>', false)
                ->assertDontSee('return confirm(', false);
        }

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertSee('data-maritime-chart', false)
            ->assertSee('data-admin-dashboard', false)
            ->assertSee('btn-logout', false)
            ->assertSee('ct-sidebar-wave', false)
            ->assertSee('ct-kpi-icon-teal', false)
            ->assertSee('ct-kpi-icon-violet', false)
            ->assertSee('ct-kpi-icon-coral', false)
            ->assertSee('ct-icon', false)
            ->assertSee('ct-dot-ais', false)
            ->assertSee('ct-dot-ais-mock', false)
            ->assertSee('data-label-transit', false)
            ->assertSee('data-label-speed', false)
            ->assertSee('ct-topbar-search', false)
            ->assertSee('ct-topbar-bell', false)
            ->assertSee('id-tanjung-priok-jakarta.jpg', false)
            ->assertSee('ct-fleet-gallery', false)
            ->assertSee('CargoTrace Maritime');

        $this->actingAs($admin)->get(route('vessels.show', $vessel))
            ->assertOk()
            ->assertSee('ct-showcase-split', false)
            ->assertSee('ct-spec-table', false)
            ->assertSee('ct-vessel-illustration', false)
            ->assertSee('Vessel Category Illustration')
            ->assertSee('data-ct-tabs', false)
            ->assertSee($vessel->imo_number);

        $this->actingAs($admin)->get(route('ports.show', $origin))
            ->assertOk()
            ->assertSee('ct-showcase-split', false)
            ->assertSee('ct-spec-table', false)
            ->assertSee('id-tanjung-priok-jakarta.jpg', false)
            ->assertSee('data-ct-tabs', false)
            ->assertSee('ct-weather-icon-box', false)
            ->assertSee($origin->name);

        $unverifiedPort = Location::factory()->create([
            'location_type' => 'PORT',
            'is_sea_port' => true,
            'unlocode' => 'IDBTH',
            'name' => 'Pelabuhan Batu Ampar Batam',
            'city' => 'Batam',
            'country' => 'Indonesia',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('ports.show', $unverifiedPort))
            ->assertOk()
            ->assertSee('ct-photo-placeholder', false)
            ->assertSee('Photo not available yet')
            ->assertDontSee('id-tanjung-priok-jakarta.jpg', false);

        $this->actingAs($operator)->get(route('ports.show', $unverifiedPort))
            ->assertOk()
            ->assertSee('Foto belum tersedia')
            ->assertDontSee('id-tanjung-priok-jakarta.jpg', false);

        $this->actingAs($admin)->get(route('shipments.show', $shipment))
            ->assertSee('assign-operator-form', false)
            ->assertSee('ct-weather-icon-box', false)
            ->assertSee('ct-photo-frame', false)
            ->assertSee('78%')
            ->assertSee('data-confirm-message', false);
    }

    public function test_branded_maritime_error_pages_render_cleanly_for_guests_and_auth_users(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true, 'preferred_language' => 'id']);

        $this->get('/halaman-tidak-ditemukan-404-test')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('ct-error-card', false)
            ->assertSee('jek-searching.png', false);

        $this->actingAs($customer)->get(route('admin.users.index'))
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('ct-error-card', false)
            ->assertSee('jek-warning.png', false);

        foreach (['errors.403', 'errors.404', 'errors.419', 'errors.500'] as $viewName) {
            $html = view($viewName)->render();
            $this->assertStringContainsString('ct-error-page', $html);
            $this->assertStringContainsString('CargoTrace', $html);
        }
    }

    public function test_operator_and_customer_views_render_role_specific_ui_and_hide_restricted_links(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true, 'preferred_language' => 'id']);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true, 'preferred_language' => 'en']);

        [$shipment] = $this->seedFullMaritimeFixture($customer, $operator);

        $opDash = $this->actingAs($operator)->get(route('dashboard'));
        $opDash->assertOk()
            ->assertSee('operatorPortWeatherSelect', false)
            ->assertSee('operatorPortWeatherBox', false)
            ->assertSee('jek-operator.png', false)
            ->assertDontSee(route('admin.users.index'), false);

        $custDash = $this->actingAs($customer)->get(route('dashboard'));
        $custDash->assertOk()
            ->assertSee('data-maritime-chart', false)
            ->assertSee('data-customer-notification-list', false)
            ->assertSee('jek-customer.png', false)
            ->assertDontSee(route('shipments.create'), false)
            ->assertDontSee(route('admin.users.index'), false);

        $this->actingAs($customer)->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee($shipment->shipment_number)
            ->assertDontSee('assign-operator-form', false);
    }

    /**
     * @return array{0: Shipment, 1: Vessel, 2: Location, 3: Voyage, 4: Container, 5: Manifest}
     */
    private function seedFullMaritimeFixture(User $customer, User $operator): array
    {
        $carrier = Carrier::factory()->create(['is_active' => true]);

        $origin = Location::factory()->create([
            'location_type' => 'PORT',
            'is_sea_port' => true,
            'unlocode' => 'IDTPP',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'is_active' => true,
        ]);

        $dest = Location::factory()->create([
            'location_type' => 'PORT',
            'is_sea_port' => true,
            'unlocode' => 'IDSUB',
            'city' => 'Surabaya',
            'country' => 'Indonesia',
            'is_active' => true,
        ]);

        $vessel = Vessel::create([
            'imo_number' => 'IMO' . random_int(1000000, 9999999),
            'name' => 'MV Nusantara UI',
            'vessel_type' => 'CONTAINER_SHIP',
            'carrier_id' => $carrier->id,
            'capacity_teu' => 2500,
            'operational_status' => 'AT_SEA',
            'is_active' => true,
        ]);

        $voyage = Voyage::create([
            'voyage_number' => 'VOY-UI-' . random_int(100, 999),
            'vessel_id' => $vessel->id,
            'carrier_id' => $carrier->id,
            'origin_port_id' => $origin->id,
            'destination_port_id' => $dest->id,
            'scheduled_departure_at' => now()->subDay(),
            'scheduled_arrival_at' => now()->addDays(2),
            'estimated_arrival_at' => now()->addDays(2),
            'status' => 'UNDERWAY',
        ]);

        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'operator_id' => $operator->id,
            'carrier_id' => $carrier->id,
            'vessel_id' => $vessel->id,
            'voyage_id' => $voyage->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'current_status' => 'IN_TRANSIT',
        ]);

        $container = Container::create([
            'container_number' => 'CTMU' . random_int(1000000, 9999999),
            'shipment_id' => $shipment->id,
            'voyage_id' => $voyage->id,
            'size_type' => '40HC',
            'status' => 'ON_VESSEL',
        ]);

        $manifest = Manifest::create([
            'manifest_number' => 'MNF-UI-' . random_int(100, 999),
            'bill_of_lading_number' => 'BL-UI-' . random_int(100, 999),
            'shipment_id' => $shipment->id,
            'voyage_id' => $voyage->id,
            'customs_status' => 'SUBMITTED',
            'total_packages' => 10,
            'gross_weight_kg' => 12500,
            'total_volume_cbm' => 42.5,
        ]);

        return [$shipment, $vessel, $origin, $voyage, $container, $manifest];
    }
}
