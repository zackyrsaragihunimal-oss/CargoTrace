@props([
    'aisOverview' => null,
    'corridorVessels' => [],
    'canSync' => false,
])

@if (!empty($aisOverview))
    @php
        $driver = (string) ($aisOverview['driver'] ?? 'mock');
        $isMockMode = !empty($aisOverview['is_mock_mode']);
        $workerRunning = !empty($aisOverview['running']);
        $workerConnected = !empty($aisOverview['connected']);
    @endphp
    <section class="ct-m-card" id="openwaters-ais-monitor">
        <div class="ct-m-card-header">
            <div>
                <h3>{{ __('maritime.ais.corridor_title') }}</h3>
                <p>{{ __('maritime.ais.corridor_subtitle') }}</p>
            </div>
            <div class="ct-m-actions">
                <x-ui.status-badge
                    :tone="$isMockMode ? 'violet' : ($workerConnected ? 'emerald' : 'sky')"
                    :label="$isMockMode ? __('maritime.ais.mode_mock') : __('maritime.ais.mode_real')"
                    :pulse="!$isMockMode && $workerConnected"
                />
                @if (!$isMockMode)
                    <x-ui.status-badge
                        :tone="$workerRunning ? 'teal' : 'slate'"
                        :label="$workerRunning ? __('maritime.ais.worker_running') : __('maritime.ais.worker_idle')"
                    />
                @endif
                @if ($canSync)
                    <form method="POST" action="{{ route('vessels.ais-corridors-sync') }}">
                        @csrf
                        <button type="submit" class="ct-btn ct-btn-sm ct-btn-outline">
                            {{ __('maritime.ais.corridor_sync_button') }}
                        </button>
                    </form>
                @endif
                <a href="{{ route('vessels.index') }}#global-ais-map" class="ct-btn ct-btn-sm ct-btn-navy">
                    {{ __('maritime.global_ais.open_global_map') }}
                </a>
            </div>
        </div>

        <div class="ct-m-grid-3" style="margin-bottom:14px;">
            <div class="ct-info-tile">
                <small>{{ __('maritime.ais.provider') }}</small>
                <strong>{{ strtoupper($driver) }} ({{ $aisOverview['access_tier'] ?? 'anonymous' }})</strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.ais.worker_events') }}</small>
                <strong class="ct-tabular">
                    {{ number_format((int) ($aisOverview['events_received'] ?? 0)) }} / {{ number_format((int) ($aisOverview['events_persisted'] ?? 0)) }}
                </strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.ais.last_event') }}</small>
                <strong class="ct-tabular">{{ $aisOverview['last_event_at'] ?? '-' }}</strong>
            </div>
        </div>

        @if (!empty($corridorVessels))
            <div class="ct-m-table-wrap">
                <table class="ct-m-table" style="min-width:580px;">
                    <thead>
                        <tr>
                            <th>MMSI</th>
                            <th>{{ __('maritime.vessels.name') }}</th>
                            <th>{{ __('maritime.ais.coordinates') }}</th>
                            <th>{{ __('maritime.ais.speed_course') }}</th>
                            <th>{{ __('maritime.ais.feed_status') }}</th>
                            <th>{{ __('maritime.ais.observed_at') }}</th>
                            <th>{{ __('maritime.ais.provider') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($corridorVessels as $cv)
                            @php $cvStatus = strtoupper((string) ($cv['feed_status'] ?? 'LIVE')); @endphp
                            <tr>
                                <td class="ct-tabular"><span class="ct-code">{{ $cv['mmsi'] }}</span></td>
                                <td>
                                    <strong>{{ $cv['vessel_name'] ?? ('MMSI ' . $cv['mmsi']) }}</strong>
                                    @if (!empty($cv['imo']))
                                        <span class="ct-subcell">IMO {{ $cv['imo'] }}</span>
                                    @endif
                                </td>
                                <td class="ct-tabular">{{ $cv['latitude'] }}, {{ $cv['longitude'] }}</td>
                                <td class="ct-tabular">{{ $cv['speed_knots'] ?? '-' }} kn / {{ $cv['course_deg'] ?? '-' }}&deg;</td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$cvStatus"
                                        :label="__('maritime.ais.statuses.' . $cvStatus)"
                                        :pulse="$cvStatus === 'LIVE'"
                                    />
                                </td>
                                <td class="ct-tabular">{{ $cv['observed_at'] ?? '-' }}</td>
                                <td>{{ $cv['upstream_source'] ?? 'Open Waters' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ct-empty-box" style="padding:16px;">
                <p>{{ __('maritime.ais.corridor_empty') }}</p>
            </div>
        @endif
    </section>
@endif
