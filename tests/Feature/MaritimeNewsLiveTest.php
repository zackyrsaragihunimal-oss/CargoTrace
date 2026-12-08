<?php

namespace Tests\Feature;

use App\Events\MaritimeNewsUpdated;
use App\Models\Location;
use App\Models\MaritimeNews;
use App\Models\User;
use App\Services\MaritimeNewsService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MaritimeNewsLiveTest extends TestCase
{
    use RefreshDatabase;

    private function gcaptainRssSample(string $guid = 'https://gcaptain.com/?p=900101', string $url = 'https://gcaptain.com/tanjung-priok-berth-expansion/'): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>gCaptain</title>
    <item>
      <title>Tanjung Priok Terminal Expands Deepwater Berths</title>
      <link>{$url}</link>
      <guid isPermaLink="false">{$guid}</guid>
      <pubDate>Sun, 06 Dec 2026 22:41:01 +0000</pubDate>
      <category><![CDATA[Ports]]></category>
      <category><![CDATA[Indonesia]]></category>
      <media:content url="https://cdn.gcaptain.com/uploads/priok-berth.jpg" medium="image" />
      <description><![CDATA[<p>Jakarta port terminal expansion boosts container throughput.</p>]]></description>
    </item>
  </channel>
</rss>
XML;
    }

    private function maritimeExecAtomSample(string $id = 'https://maritime-executive.com/article/malacca-strait-safety', bool $withImage = false): string
    {
        $summaryHtml = $withImage
            ? '<![CDATA[<img src="https://maritime-executive.com/media/malacca.jpg" /><p>Traffic separation update near Surabaya and Singapore.</p>]]>'
            : '<![CDATA[<p>Traffic separation update near Surabaya corridor.</p>]]>';

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>The Maritime Executive</title>
  <entry>
    <title><![CDATA[Surabaya Corridor Maritime Safety Bulletin]]></title>
    <link rel="alternate" href="{$id}" />
    <id>{$id}</id>
    <updated>2026-12-06T20:35:00-05:00</updated>
    <category term="Safety" />
    <summary type="html">{$summaryHtml}</summary>
  </entry>
</feed>
XML;
    }

    public function test_parses_rss2_and_atom_feeds_extracting_guid_images_categories_and_real_urls(): void
    {
        Cache::flush();
        Event::fake([MaritimeNewsUpdated::class]);

        Location::factory()->create(['city' => 'Jakarta', 'unlocode' => 'IDTPP', 'is_sea_port' => true, 'is_active' => true]);
        Location::factory()->create(['city' => 'Surabaya', 'unlocode' => 'IDSUB', 'is_sea_port' => true, 'is_active' => true]);

        Http::fake([
            'https://gcaptain.com/*' => Http::response($this->gcaptainRssSample(), 200, [
                'ETag' => '"etag-gc-1"',
                'Last-Modified' => 'Sun, 06 Dec 2026 23:52:16 GMT',
            ]),
            'https://maritime-executive.com/*' => Http::response($this->maritimeExecAtomSample(), 200, [
                'Last-Modified' => 'Mon, 07 Dec 2026 07:20:25 GMT',
            ]),
        ]);

        $result = app(MaritimeNewsService::class)->syncFeeds(force: true);

        $this->assertSame(2, $result['inserted']);
        $this->assertNull($result['error']);
        $this->assertSame(MaritimeNewsService::STATUS_ACTIVE, $result['feed_health']['status']);

        $gc = MaritimeNews::where('source_name', 'gCaptain Maritime News')->firstOrFail();
        $this->assertSame('https://gcaptain.com/?p=900101', $gc->guid);
        $this->assertSame('https://gcaptain.com/tanjung-priok-berth-expansion/', $gc->article_url);
        $this->assertSame('https://cdn.gcaptain.com/uploads/priok-berth.jpg', $gc->image_url);
        $this->assertSame(['Ports', 'Indonesia'], $gc->raw_categories);
        $this->assertSame('Jakarta', $gc->port?->city);
        $this->assertNotNull($gc->published_at);
        $this->assertNotNull($gc->fetched_at);

        $me = MaritimeNews::where('source_name', 'The Maritime Executive')->firstOrFail();
        $this->assertSame('https://maritime-executive.com/article/malacca-strait-safety', $me->article_url);
        $this->assertNull($me->image_url); // Never invents missing image
        $this->assertSame(['Safety'], $me->raw_categories);
        $this->assertSame('Surabaya', $me->port?->city);

        Event::assertDispatched(MaritimeNewsUpdated::class, function (MaritimeNewsUpdated $event): bool {
            return $event->insertedCount === 2
                && count($event->articles) === 2
                && $event->broadcastAs() === 'maritime.news.updated'
                && $event->broadcastOn()[0]->name === 'private-maritime.news';
        });
    }

    public function test_deduplicates_by_guid_and_url_without_duplicating_or_rebroadcasting(): void
    {
        Cache::flush();
        Event::fake([MaritimeNewsUpdated::class]);

        Http::fake([
            'https://gcaptain.com/*' => Http::sequence()
                ->push($this->gcaptainRssSample('https://gcaptain.com/?p=900101', 'https://gcaptain.com/priok-news/'), 200)
                // Same GUID even if UTM query changes on URL -> must NOT duplicate
                ->push($this->gcaptainRssSample('https://gcaptain.com/?p=900101', 'https://gcaptain.com/priok-news/?utm_source=rss'), 200)
                // 304 Not Modified conditional response
                ->push('', 304),
            'https://maritime-executive.com/*' => Http::sequence()
                ->push($this->maritimeExecAtomSample(), 200)
                ->push($this->maritimeExecAtomSample(), 200)
                ->push('', 304),
        ]);

        $service = app(MaritimeNewsService::class);
        $first = $service->syncFeeds();
        $second = $service->syncFeeds(force: true);
        $third = $service->syncFeeds();

        $this->assertSame(2, $first['inserted']);
        $this->assertSame(0, $second['inserted']);
        $this->assertSame(0, $third['inserted']);
        $this->assertSame(MaritimeNewsService::STATUS_ACTIVE, $third['feed_health']['status']);
        $this->assertDatabaseCount('maritime_news', 2);

        Event::assertDispatchedTimes(MaritimeNewsUpdated::class, 1);
    }

    public function test_feed_failure_preserves_older_articles_and_tracks_error_unavailable_and_delayed_statuses(): void
    {
        Cache::flush();
        Event::fake([MaritimeNewsUpdated::class]);

        Http::fake([
            'https://gcaptain.com/*' => Http::sequence()
                ->push($this->gcaptainRssSample(), 200)
                ->push('Internal Server Error', 500),
            'https://maritime-executive.com/*' => Http::sequence()
                ->push($this->maritimeExecAtomSample(), 200)
                ->push('Forbidden', 403),
        ]);

        $service = app(MaritimeNewsService::class);
        $service->syncFeeds(force: true);
        $initialHealth = $service->getFeedHealthSummary();
        $savedSuccessAt = $initialHealth['last_success_at'];
        $this->assertDatabaseCount('maritime_news', 2);

        $failed = $service->syncFeeds(force: true);
        $this->assertSame(0, $failed['inserted']);
        $this->assertSame(MaritimeNewsService::STATUS_ERROR, $failed['feed_health']['status']);
        $this->assertSame($savedSuccessAt, $failed['feed_health']['last_success_at']);
        $this->assertDatabaseCount('maritime_news', 2);

        // Simulate aged active feed > delayed threshold => DELAYED status
        $telemetry = Cache::get(MaritimeNewsService::HEALTH_CACHE_KEY);
        foreach ($telemetry['sources'] as $k => $src) {
            $telemetry['sources'][$k]['status'] = MaritimeNewsService::STATUS_ACTIVE;
            $telemetry['sources'][$k]['last_success_at'] = now()->subMinutes(45)->toIso8601String();
        }
        Cache::put(MaritimeNewsService::HEALTH_CACHE_KEY, $telemetry, now()->addHours(1));
        $delayed = $service->getFeedHealthSummary();
        $this->assertSame(MaritimeNewsService::STATUS_DELAYED, $delayed['status']);
    }

    public function test_news_live_widget_renders_for_all_roles_and_enforces_rbac_and_scheduler(): void
    {
        Cache::flush();
        Event::fake([MaritimeNewsUpdated::class]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $port = Location::factory()->create(['city' => 'Jakarta', 'unlocode' => 'IDTPP', 'is_sea_port' => true, 'is_active' => true]);

        Http::fake([
            'https://gcaptain.com/*' => Http::response($this->gcaptainRssSample(), 200),
            'https://maritime-executive.com/*' => Http::response($this->maritimeExecAtomSample(), 200),
        ]);

        // Test artisan command
        $this->artisan('maritime:news-sync --force')->assertExitCode(0);
        $this->assertDatabaseCount('maritime_news', 2);

        // Customer cannot manually sync RSS feeds
        $this->actingAs($customer)->post(route('maritime-news.sync'))->assertForbidden();

        // Operator CAN sync RSS feeds
        $this->actingAs($operator)->post(route('maritime-news.sync'))->assertRedirect(route('maritime-news.index'));

        // All active roles see real source links, live feed markers, and timestamps on dashboards + /maritime-news
        foreach ([$admin, $operator, $customer] as $user) {
            $this->actingAs($user)->get(route('dashboard'))
                ->assertOk()
                ->assertSee('data-maritime-news-widget', false)
                ->assertSee('data-maritime-news-feed', false)
                ->assertSee('Tanjung Priok Terminal Expands Deepwater Berths')
                ->assertSee('https://gcaptain.com/tanjung-priok-berth-expansion/', false);

            $this->actingAs($user)->get(route('maritime-news.index'))
                ->assertOk()
                ->assertSee('data-maritime-news-widget', false)
                ->assertSee('https://maritime-executive.com/article/malacca-strait-safety', false);
        }

        // Port detail shows port-specific news widget cleanly
        $this->actingAs($customer)->get(route('ports.show', $port))
            ->assertOk()
            ->assertSee('data-maritime-news-widget', false)
            ->assertSee('Tanjung Priok Terminal Expands Deepwater Berths');

        // JSON API exposes feed_health and serialized articles
        $this->actingAs($customer, 'sanctum')->getJson('/api/maritime-news')
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('feed_health.status', 'ACTIVE');

        // Scheduler registers maritime:news-sync command every five minutes
        $scheduledCommands = collect(app(Schedule::class)->events())
            ->map(fn ($event) => (string) ($event->command ?? ''))
            ->implode(' | ');
        $this->assertStringContainsString('maritime:news-sync', $scheduledCommands);

        // Broadcasting private channel authorizes active Admin, Operator, and Customer roles
        $channels = Broadcast::getChannels();
        $this->assertArrayHasKey('maritime.news', $channels);
        $newsChannel = $channels['maritime.news'];

        $inactive = User::factory()->create(['role' => 'customer', 'is_active' => false]);
        foreach ([$admin, $operator, $customer] as $activeUser) {
            $this->assertTrue($newsChannel($activeUser));
        }
        $this->assertFalse($newsChannel($inactive));

        // Verify HTTP /broadcasting/auth under Reverb driver enforces channel callback and rejects inactive users (403)
        config()->set('broadcasting.default', 'reverb');
        config()->set('broadcasting.connections.reverb.key', 'testreverbkey');
        config()->set('broadcasting.connections.reverb.secret', 'testreverbsecret');
        config()->set('broadcasting.connections.reverb.app_id', 'testappid');
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');

        $this->actingAs($customer)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-maritime.news',
            ])
            ->assertOk()
            ->assertJsonStructure(['auth']);

        $this->actingAs($inactive)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-maritime.news',
            ])
            ->assertForbidden();
    }
}
