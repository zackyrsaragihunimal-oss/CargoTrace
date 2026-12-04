@extends('layouts.app')

@section('title', __('maritime.manifests.edit_title'))
@section('header', __('maritime.manifests.edit_title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header :eyebrow="$manifest->manifest_number" :title="__('maritime.manifests.edit_title')">
        <x-slot:actions>
            <a href="{{ route('manifests.show', $manifest) }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="ct-m-card">
        <form method="POST" action="{{ route('manifests.update', $manifest) }}">
            @csrf
            @method('PUT')
            @include('maritime.manifests._form')
            <div class="ct-m-actions" style="margin-top:20px; justify-content:flex-end;">
                <a href="{{ route('manifests.show', $manifest) }}" class="ct-btn ct-btn-outline">{{ __('app.cancel') }}</a>
                <button type="submit" class="ct-btn ct-btn-primary">{{ __('maritime.common.update') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
