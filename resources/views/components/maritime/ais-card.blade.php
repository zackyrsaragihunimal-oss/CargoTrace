@props([
    'vessel',
    'aisStatus' => null,
    'canRefresh' => false,
])

@if ($vessel && !empty($aisStatus))
    <section class="ct-m-card">
        <div class="ct-m-card-header">
            <div>
                <h3>{{ __('maritime.ais.title') }} &mdash; {{ $vessel->name }}</h3>
                <p>
                    <span class="ct-code">{{ $vessel->imo_number }}</span>
                    @if ($vessel->mmsi)
                        <span class="ct-code">MMSI {{ $vessel->mmsi }}</span>
                    @endif
                    &middot; {{ $aisStatus['source_provider'] ?? 'AIS' }}
                </p>
            </div>
            <div class="ct-m-actions">
                <x-ui.status-badge
                    :status="$aisStatus['feed_status'] ?? 'UNAVAILABLE'"
                    :label="__('maritime.ais.statuses.' . ($aisStatus['feed_status'] ?? 'UNAVAILABLE'))"
                    :pulse="true"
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

        @if (!empty($aisStatus['is_mock']))
            <div class="ct-alert ct-alert-info">{{ __('maritime.ais.mock_disclaimer') }}</div>
        @elseif (($aisStatus['status_reason'] ?? '') === 'AWAITING_API_KEY')
            <div class="ct-alert ct-alert-warning">{{ __('maritime.ais.awaiting_api_key') }}</div>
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
                    <small>{{ __('maritime.ais.nav_status') }}</small>
                    <strong>{{ $aisStatus['nav_status'] ?? '-' }}</strong>
                </div>
                <div class="ct-info-tile">
                    <small>{{ __('maritime.ais.observed_at') }}</small>
                    <strong class="ct-tabular">{{ $aisStatus['observed_at'] ?? '-' }}</strong>
                </div>
                <div class="ct-info-tile">
                    <small>{{ __('maritime.ais.provider') }}</small>
                    <strong>{{ $aisStatus['source_provider'] ?? '-' }}</strong>
                </div>
            </div>
        @else
            <div class="ct-empty-box" style="padding:20px;">
                <p>{{ __('maritime.ais.unavailable_notice') }}</p>
            </div>
        @endif
    </section>
@endif
