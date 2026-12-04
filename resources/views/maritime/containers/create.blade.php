@extends('layouts.app')

@section('title', __('maritime.containers.create_title'))
@section('header', __('maritime.containers.create_title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header :eyebrow="__('maritime.menu.containers')" :title="__('maritime.containers.create_title')">
        <x-slot:actions>
            <a href="{{ route('containers.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="ct-m-card">
        <form method="POST" action="{{ route('containers.store') }}">
            @csrf
            @include('maritime.containers._form')
            <div class="ct-m-actions" style="margin-top:20px; justify-content:flex-end;">
                <a href="{{ route('containers.index') }}" class="ct-btn ct-btn-outline">{{ __('app.cancel') }}</a>
                <button type="submit" class="ct-btn ct-btn-primary">{{ __('maritime.common.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
