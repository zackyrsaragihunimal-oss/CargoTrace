@extends('layouts.app')

@section('title', __('maritime.users.edit_user'))
@section('header', __('maritime.users.edit_user'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header :eyebrow="$targetUser->email" :title="__('maritime.users.edit_user') . ': ' . $targetUser->name">
        <x-slot:actions>
            <a href="{{ route('admin.users.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="ct-m-card">
        <form method="POST" action="{{ route('admin.users.update', $targetUser) }}">
            @csrf
            @method('PUT')
            @include('maritime.users._form')
            <div class="ct-m-actions" style="margin-top:20px; justify-content:flex-end;">
                <a href="{{ route('admin.users.index') }}" class="ct-btn ct-btn-outline">{{ __('app.cancel') }}</a>
                <button type="submit" class="ct-btn ct-btn-primary">{{ __('maritime.common.update') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
