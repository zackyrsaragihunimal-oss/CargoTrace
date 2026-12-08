@extends('layouts.app')

@section('title', __('exceptions.page_title'))
@section('header', __('exceptions.page_title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('app.exceptions')"
        :title="__('exceptions.list_title')"
        :subtitle="__('exceptions.list_description')"
        icon="alert"
    />

    <x-ui.flash-alerts />

    @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
        <details class="ct-m-card ct-collapse-card" @if ($errors->any() || !empty($prefillShipmentId)) open @endif>
            <summary class="ct-collapse-summary">
                <div class="ct-collapse-copy">
                    <span class="ct-collapse-badge">+ {{ __('exceptions.create_title') }}</span>
                    <p>{{ __('exceptions.create_description') }}</p>
                </div>
                <span class="ct-btn ct-btn-primary ct-btn-sm ct-collapse-trigger">{{ __('exceptions.create_title') }}</span>
            </summary>

            <form method="POST" action="{{ route('exceptions.store') }}" style="margin-top:16px; padding-top:14px; border-top:1px solid var(--ct-border);">
                @csrf
                <div class="ct-m-form-grid">
                    <div class="ct-field">
                        <label for="shipment_id">{{ __('exceptions.shipment_label') }} *</label>
                        <select id="shipment_id" name="shipment_id" class="ct-select" required>
                            <option value="">{{ __('exceptions.choose_shipment') }}</option>
                            @foreach ($shipments ?? [] as $item)
                                <option value="{{ $item->id }}" @selected((string) old('shipment_id', $prefillShipmentId ?? '') === (string) $item->id)>
                                    {{ $item->shipment_number }} ({{ $item->cargo_type }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="ct-field">
                        <label for="exception_code">{{ __('exceptions.exception_code_label') }} *</label>
                        <input id="exception_code" type="text" name="exception_code" class="ct-input" value="{{ old('exception_code') }}" maxlength="50" placeholder="{{ __('exceptions.code_placeholder') }}" required>
                    </div>

                    <div class="ct-field">
                        <label for="severity">{{ __('exceptions.severity_label') }} *</label>
                        <select id="severity" name="severity" class="ct-select" required>
                            @foreach (['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $level)
                                <option value="{{ $level }}" @selected(old('severity', 'MEDIUM') === $level)>
                                    {{ __('exceptions.severities.' . $level) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="ct-field ct-field-full">
                        <label for="title">{{ __('exceptions.title_label') }} *</label>
                        <input id="title" type="text" name="title" class="ct-input" value="{{ old('title') }}" maxlength="150" placeholder="{{ __('exceptions.title_placeholder') }}" required>
                    </div>

                    <div class="ct-field ct-field-full">
                        <label for="description">{{ __('exceptions.description_label') }}</label>
                        <textarea id="description" name="description" class="ct-textarea" maxlength="2000" placeholder="{{ __('exceptions.description_placeholder') }}">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="ct-m-actions" style="margin-top:14px;">
                    <button type="submit" class="ct-btn ct-btn-primary">{{ __('exceptions.save_exception') }}</button>
                </div>
            </form>
        </details>
    @endif

    <section class="ct-m-card">
        <form method="GET" action="{{ route('exceptions.index') }}" class="ct-m-filter-bar">
            <select name="status" class="ct-select">
                <option value="">{{ __('exceptions.all_statuses') }}</option>
                @foreach (['OPEN', 'IN_PROGRESS', 'RESOLVED'] as $exceptionStatus)
                    <option value="{{ $exceptionStatus }}" @selected($status === $exceptionStatus)>
                        {{ __('exceptions.statuses.' . $exceptionStatus) }}
                    </option>
                @endforeach
            </select>

            <select name="severity" class="ct-select">
                <option value="">{{ __('exceptions.all_severities') }}</option>
                @foreach (['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $level)
                    <option value="{{ $level }}" @selected($severity === $level)>
                        {{ __('exceptions.severities.' . $level) }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="ct-btn ct-btn-primary ct-btn-sm">{{ __('exceptions.apply_filter') }}</button>

            @if ($status || $severity)
                <a href="{{ route('exceptions.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">{{ __('exceptions.reset') }}</a>
            @endif
        </form>

        @if ($exceptions->isEmpty())
            <x-ui.empty-state
                :title="__('exceptions.empty_title')"
                :description="__('exceptions.empty_description')"
            />
        @else
            <div class="ct-m-table-wrap">
                <table class="ct-m-table ct-exc-table">
                    <thead>
                        <tr>
                            <th>{{ __('exceptions.columns.exception') }}</th>
                            <th>{{ __('exceptions.columns.shipment') }}</th>
                            <th>{{ __('exceptions.columns.customer') }}</th>
                            <th>{{ __('exceptions.columns.severity') }}</th>
                            <th>{{ __('exceptions.columns.status') }}</th>
                            <th>{{ __('exceptions.columns.detected_at') }}</th>
                            <th>{{ __('exceptions.columns.assigned_operator') }}</th>
                            @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                                <th>{{ __('exceptions.columns.action') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($exceptions as $exception)
                            <tr>
                                <td>
                                    <strong>{{ $exception->exception_code }}</strong>
                                    <span class="ct-subcell">{{ $exception->title }}</span>
                                    @if ($exception->description)
                                        <span class="ct-subcell">{{ $exception->description }}</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('shipments.show', $exception->shipment_id) }}">
                                        {{ $exception->shipment->shipment_number ?? 'Shipment #' . $exception->shipment_id }}
                                    </a>
                                </td>
                                <td>{{ $exception->shipment->customer->name ?? '-' }}</td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$exception->severity"
                                        :label="\Illuminate\Support\Facades\Lang::has('exceptions.severities.' . $exception->severity) ? __('exceptions.severities.' . $exception->severity) : $exception->severity"
                                    />
                                </td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$exception->status"
                                        :label="\Illuminate\Support\Facades\Lang::has('exceptions.statuses.' . $exception->status) ? __('exceptions.statuses.' . $exception->status) : str_replace('_', ' ', $exception->status)"
                                    />
                                    @if ($exception->resolved_at)
                                        <span class="ct-subcell">{{ __('exceptions.resolved_at') }} {{ $exception->resolved_at->format('d M Y H:i') }}</span>
                                    @endif
                                </td>
                                <td class="ct-tabular">
                                    {{ $exception->detected_at?->format('d M Y H:i') ?? '-' }}
                                    <span class="ct-subcell">{{ __('exceptions.reported_by') }} {{ $exception->reporter->name ?? __('exceptions.system') }}</span>
                                </td>
                                <td>{{ $exception->assignee->name ?? __('exceptions.unassigned') }}</td>

                                @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                                    <td style="min-width:175px;">
                                        @if ($exception->status !== 'RESOLVED')
                                            <div class="ct-exc-actions">
                                                @if (auth()->user()->isAdmin())
                                                    <form method="POST" action="{{ route('exceptions.assign', $exception) }}" class="ct-exc-inline-form">
                                                        @csrf
                                                        @method('PATCH')
                                                        <select name="assigned_to" class="ct-select ct-exc-select" required aria-label="{{ __('exceptions.assign_operator') }}">
                                                            <option value="">{{ __('exceptions.choose_operator') }}</option>
                                                            @foreach ($operators as $operator)
                                                                <option value="{{ $operator->id }}" @selected((int) $exception->assigned_to === (int) $operator->id)>
                                                                    {{ $operator->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <button type="submit" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('exceptions.assign') }}</button>
                                                    </form>
                                                @endif

                                                @if (!auth()->user()->isCustomer())
                                                    <details class="ct-exc-update-drawer">
                                                        <summary class="ct-btn ct-btn-primary ct-btn-sm" style="width:100%;">{{ __('exceptions.update_status') }}</summary>
                                                        <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="ct-exc-drawer-form">
                                                            @csrf
                                                            @method('PATCH')
                                                            <select name="status" class="ct-select ct-exc-select" required>
                                                                <option value="IN_PROGRESS" @selected($exception->status === 'IN_PROGRESS')>{{ __('exceptions.statuses.IN_PROGRESS') }}</option>
                                                                <option value="RESOLVED">{{ __('exceptions.statuses.RESOLVED') }}</option>
                                                            </select>
                                                            <textarea name="resolution_notes" class="ct-textarea" style="min-height:52px; font-size:12px;" maxlength="2000" placeholder="{{ __('exceptions.resolution_placeholder') }}"></textarea>
                                                            <button type="submit" class="ct-btn ct-btn-primary ct-btn-sm">{{ __('exceptions.update') }}</button>
                                                        </form>
                                                    </details>
                                                @endif
                                            </div>
                                        @else
                                            <span class="ct-pill ct-pill-emerald">{{ __('exceptions.statuses.RESOLVED') }}</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="ct-pagination">
            {{ $exceptions->links() }}
        </div>
    </section>
</div>
@endsection
