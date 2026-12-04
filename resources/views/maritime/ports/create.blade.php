@extends('layouts.app')

@section('title', __('maritime.ports.create_title'))
@section('header', __('maritime.ports.create_title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header :eyebrow="__('maritime.menu.ports')" :title="__('maritime.ports.create_title')">
        <x-slot:actions>
            <a href="{{ route('ports.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="ct-m-card">
        <form method="POST" action="{{ route('ports.store') }}">
            @csrf
            @include('maritime.ports._form')
            <div class="ct-m-actions" style="margin-top:20px; justify-content:flex-end;">
                <a href="{{ route('ports.index') }}" class="ct-btn ct-btn-outline">{{ __('app.cancel') }}</a>
                <button type="submit" class="ct-btn ct-btn-primary">{{ __('maritime.common.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
