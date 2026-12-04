@extends('layouts.app')

@section('title', __('maritime.manifests.create_title'))
@section('header', __('maritime.manifests.create_title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ __('maritime.menu.manifests') }}</span>
            <h1 class="ct-m-title">{{ __('maritime.manifests.create_title') }}</h1>
        </div>
        <a href="{{ route('manifests.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
    </div>

    <div class="ct-m-card">
        <form method="POST" action="{{ route('manifests.store') }}">
            @csrf
            @include('maritime.manifests._form')
            <div class="ct-m-actions" style="margin-top:20px; justify-content:flex-end;">
                <a href="{{ route('manifests.index') }}" class="ct-btn ct-btn-outline">{{ __('app.cancel') }}</a>
                <button type="submit" class="ct-btn ct-btn-primary">{{ __('maritime.common.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
