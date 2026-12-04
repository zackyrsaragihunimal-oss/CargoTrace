@extends('layouts.app')

@section('title', __('maritime.users.create_user'))
@section('header', __('maritime.users.create_user'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ __('maritime.users.title') }}</span>
            <h1 class="ct-m-title">{{ __('maritime.users.create_user') }}</h1>
        </div>
        <a href="{{ route('admin.users.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
    </div>

    <div class="ct-m-card">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            @include('maritime.users._form')
            <div class="ct-m-actions" style="margin-top:20px; justify-content:flex-end;">
                <a href="{{ route('admin.users.index') }}" class="ct-btn ct-btn-outline">{{ __('app.cancel') }}</a>
                <button type="submit" class="ct-btn ct-btn-primary">{{ __('maritime.common.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
