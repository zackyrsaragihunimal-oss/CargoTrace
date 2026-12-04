@extends('layouts.app')

@section('title', __('maritime.voyages.edit_title'))
@section('header', __('maritime.voyages.edit_title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ $voyage->voyage_number }}</span>
            <h1 class="ct-m-title">{{ __('maritime.voyages.edit_title') }}</h1>
        </div>
        <a href="{{ route('voyages.show', $voyage) }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
    </div>

    <div class="ct-m-card">
        <form method="POST" action="{{ route('voyages.update', $voyage) }}">
            @csrf
            @method('PUT')
            @include('maritime.voyages._form')
            <div class="ct-m-actions" style="margin-top:20px; justify-content:flex-end;">
                <a href="{{ route('voyages.show', $voyage) }}" class="ct-btn ct-btn-outline">{{ __('app.cancel') }}</a>
                <button type="submit" class="ct-btn ct-btn-primary">{{ __('maritime.common.update') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
