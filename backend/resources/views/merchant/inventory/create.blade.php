@extends('layouts.portal')

@section('title', __('New listing'))
@section('page_title', __('portal.inventory'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('New listing') }}</h1>
            <p class="rb-page-sub">{{ __('New listings are reviewed by an administrator before going live.') }}</p>
        </div>
        <a href="{{ route('merchant.inventory.index') }}" class="rb-btn rb-btn-ghost">← {{ __('portal.back') }}</a>
    </div>

    <div class="rb-card">
        <div class="rb-card-body">
            <form method="POST" action="{{ route('merchant.inventory.store') }}" enctype="multipart/form-data">
                @csrf
                @include('merchant.inventory._form')

                <div class="rb-form-actions">
                    <a href="{{ route('merchant.inventory.index') }}" class="rb-btn rb-btn-ghost">{{ __('portal.cancel') }}</a>
                    <button type="submit" class="rb-btn rb-btn-primary">{{ __('Create & submit for review') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
