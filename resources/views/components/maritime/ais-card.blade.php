@props([
    'vessel',
    'aisStatus' => null,
    'canRefresh' => false,
])

@if ($vessel && !empty($aisStatus))
    @php
        $isMock = !empty($aisStatus['is_mock']);
        $feedStatus = strtoupper((string) ($aisStatus['feed_status'] ?? 'UNAVAILABLE'));
        if ($isMock) {
            $feedStatus = 'MOCK';
        }
        $statusReason = (string) ($aisStatus['status_reason'] ?? '');
    @endphp
    <section class="ct-m-card">
        <div class="ct-m-card-header">
            <div>
                <h3>{{ __('maritime.ais.title') }} &mdash; {{ $vessel->name }}</h3>
                <p>
                    <span class="ct-code">{{ $vessel->imo_number }}</span>
                    @if ($vessel->mmsi)
                        <span class="ct-code">MMSI {{ $vessel->mmsi }}</span>
                    @endif
                    <x-ui.status-badge
                        :tone="$isMock ? 'violet' : 'teal'"
                        :label="$isMock ? __('maritime.ais.mode_mock') : __('maritime.ais.mode_real')"
                    />
                </p>
            </div>
            <div class="ct-m-actions">
                <x-ui.status-badge
                    :status="$feedStatus"
                    :label="__('maritime.ais.statuses.' . $feedStatus)"
                    :pulse="!$isMock && $feedStatus === 'LIVE'"
                />
                @if ($canRefresh)
                    <form method="POST" action="{{ route('vessels.ais-refresh', $vessel) }}">
                        @csrf
                        <button type="submit" class="ct-btn ct-btn-sm ct-btn-primary">
                            {{ __('maritime.ais.refresh') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if ($isMock)
            <div class="ct-alert ct-alert-info">{{ __('maritime.ais.mock_disclaimer') }}</div>
        @elseif ($feedStatus === 'AWAITING_API_KEY' || $statusReason === 'AWAITING_API_KEY')
            <div class="ct-alert ct-alert-warning">{{ __('maritime.ais.awaiting_api_key') }}</div>
        @elseif ($feedStatus === 'OFFLINE')
            <div class="ct-alert ct-alert-warning">{{ __('maritime.ais.offline_notice') }}</div>
        @elseif ($feedStatus === 'NO_COVERAGE')
            <div class="ct-alert ct-alert-info">{{ __('maritime.ais.no_coverage_notice') }}</div>
        @endif

        @if (!empty($aisStatus['available']))
            <div class="ct-m-grid-3">
                <div class="ct-info-tile">
                    <small>{{ __('maritime.ais.coordinates') }}</small>
                    <strong class="ct-tabular">{{ $aisStatus['latitude'] }}, {{ $aisStatus['longitude'] }}</strong>
                </div>
                <div class="ct-info-tile">
                    <small>{{ __('maritime.ais.speed_course') }}</small>
                    <strong class="ct-tabular">{{ $aisStatus['speed_knots'] ?? '-' }} kn / {{ $aisStatus['course_deg'] ?? '-' }}&deg;</strong>
                </div>
                <div class="ct-info-tile">
                    <small>{{ __('maritime.ais.heading') }}</small>
                    <strong class="ct-tabular">{{ isset($aisStatus['heading_deg']) && $aisStatus['heading_deg'] !== null ? $aisStatus['heading_deg'] . '°' : '-' }}</strong>
                </div>
                <div class="ct-info-tile">
                    <small>{{ __('maritime.ais.nav_status') }}</small>
                    <strong>{{ $aisStatus['nav_status'] ?? '-' }}</strong>
                </div>
                <div class="ct-info-tile">
                    <small>{{ __('maritime.ais.observed_at') }}</small>
                    <strong class="ct-tabular">{{ $aisStatus['observed_at_human'] ?? $aisStatus['observed_at'] ?? '-' }}</strong>
                </div>
                <div class="ct-info-tile">
                    <small>{{ __('maritime.ais.fetched_at') }}</small>
                    <strong class="ct-tabular">{{ $aisStatus['fetched_at_human'] ?? $aisStatus['fetched_at'] ?? '-' }}</strong>
                </div>
            </div>

            <div class="ct-ais-meta-bar">
                <div>
                    <span>{{ __('maritime.ais.provider') }}:</span>
                    <strong>
                        {{ $aisStatus['source_provider'] ?? '-' }}
                        @if (!empty($aisStatus['upstream_source']))
                            ({{ $aisStatus['upstream_source'] }})
                        @endif
                    </strong>
                </div>
                @if (!empty($aisStatus['attribution']))
                    <div>
                        <span>{{ __('maritime.ais.attribution') }}:</span>
                        <strong>{{ $aisStatus['attribution'] }}</strong>
                    </div>
                @endif
            </div>
        @else
            <div class="ct-empty-box" style="padding:20px;">
                <p>
                    {{ $feedStatus === 'NO_COVERAGE' ? __('maritime.ais.no_coverage_notice') : __('maritime.ais.unavailable_notice') }}
                </p>
            </div>
        @endif
    </section>
@endif
