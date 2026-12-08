<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\MaritimeNews;
use App\Services\MaritimeNewsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MaritimeNewsController extends Controller
{
    public function index(Request $request, MaritimeNewsService $newsService): View
    {
        $portId = $request->filled('port_id') ? $request->integer('port_id') : null;
        $category = $request->input('category');

        $query = MaritimeNews::query()
            ->publishedVisible()
            ->with('port:id,name,city,unlocode');

        if ($portId !== null) {
            $query->where('port_id', $portId);
        }

        if ($request->filled('category')) {
            $query->where('category', $category);
        }

        $items = $query->orderByDesc('published_at')->orderByDesc('id')->paginate(12)->withQueryString();

        // Trigger initial cache-respecting sync when DB is empty.
        if ($items->total() === 0 && ! $request->filled('port_id') && ! $request->filled('category')) {
            $sync = $newsService->getLatestNews(12, null, false);
            $items = $query->orderByDesc('published_at')->orderByDesc('id')->paginate(12)->withQueryString();
            $feedError = $sync['feed_error'];
            $feedHealth = $sync['feed_health'];
        } else {
            $feedError = null;
            $feedHealth = $newsService->getFeedHealthSummary();
        }

        return view('maritime.news.index', [
            'newsItems' => $items,
            'ports' => Location::where('is_active', true)->where('is_sea_port', true)->orderBy('name')->get(['id', 'name', 'city', 'unlocode']),
            'filters' => ['port_id' => $portId, 'category' => $category],
            'feedError' => $feedError,
            'feedHealth' => $feedHealth,
        ]);
    }

    public function sync(Request $request, MaritimeNewsService $newsService): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isOperator(), 403, __('maritime.common.forbidden'));

        $result = $newsService->syncFeeds(force: true);
        if (! empty($result['error']) && $result['inserted'] === 0 && ($result['feed_health']['status'] ?? '') !== MaritimeNewsService::STATUS_ACTIVE) {
            return redirect()
                ->route('maritime-news.index')
                ->with('status', __('maritime.news.sync_partial_or_failed', [
                    'status' => __('maritime.news.statuses.' . ($result['feed_health']['status'] ?? 'UNAVAILABLE')),
                ]));
        }

        return redirect()
            ->route('maritime-news.index')
            ->with('success', __('maritime.news.synced', ['count' => $result['inserted']]));
    }
}
