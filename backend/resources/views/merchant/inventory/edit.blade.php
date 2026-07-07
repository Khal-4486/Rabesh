@extends('layouts.portal')

@section('title', __('Edit listing'))
@section('page_title', __('portal.inventory'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Edit listing') }}</h1>
            <p class="rb-page-sub">
                @include('layouts.partials.badge', ['status' => $part->status])
                @if($part->status->value === 'rejected' && $part->rejected_reason)
                    <span class="rb-text-muted">— {{ $part->rejected_reason }}</span>
                @endif
            </p>
        </div>
        <a href="{{ route('merchant.inventory.index') }}" class="rb-btn rb-btn-ghost">← {{ __('portal.back') }}</a>
    </div>

    {{-- Existing photos --}}
    <div class="rb-card rb-mb-3">
        <div class="rb-card-head">
            <h2 class="rb-card-title">{{ __('Current photos') }}</h2>
        </div>
        <div class="rb-card-body">
            @if($part->images->isEmpty())
                <p class="rb-text-muted rb-mb-0">{{ __('No photos yet — add at least one below.') }}</p>
            @else
                <div class="rb-preview-grid">
                    @foreach($part->images as $image)
                        <div class="rb-preview">
                            <img src="{{ asset('storage/'.$image->path) }}" alt="">
                            @if($image->is_primary)
                                <span class="rb-preview-primary">{{ __('Cover') }}</span>
                            @else
                                <form method="POST" action="{{ route('merchant.inventory.images.primary', [$part, $image]) }}"
                                      style="position:absolute;inset-block-end:4px;inset-inline-start:4px">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="rb-btn rb-btn-ghost rb-btn-sm" title="{{ __('Set as cover') }}">★</button>
                                </form>
                            @endif
                            @if($part->images->count() > 1)
                                <form method="POST" action="{{ route('merchant.inventory.images.destroy', [$part, $image]) }}"
                                      data-confirm="{{ __('Remove this photo?') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rb-preview-remove" title="{{ __('portal.delete') }}">✕</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Edit form --}}
    <div class="rb-card rb-mb-3">
        <div class="rb-card-body">
            <form method="POST" action="{{ route('merchant.inventory.update', $part) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                @include('merchant.inventory._form', ['part' => $part, 'selectedVehicleIds' => $selectedVehicleIds])

                <div class="rb-form-actions">
                    <a href="{{ route('merchant.inventory.index') }}" class="rb-btn rb-btn-ghost">{{ __('portal.cancel') }}</a>
                    <button type="submit" class="rb-btn rb-btn-primary">{{ __('Save changes') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Stock / lifecycle actions --}}
    <div class="rb-card">
        <div class="rb-card-head">
            <h2 class="rb-card-title">{{ __('Availability') }}</h2>
        </div>
        <div class="rb-card-body">
            <div class="rb-btn-group">
                @if($part->status->value !== 'active' && $part->status->value !== 'pending')
                    <form method="POST" action="{{ route('merchant.inventory.stock', $part) }}"
                          data-confirm="{{ __('Resubmit this listing for review?') }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="active">
                        <button type="submit" class="rb-btn rb-btn-success">{{ __('Reactivate') }}</button>
                    </form>
                @endif
                @if($part->status->value !== 'sold')
                    <form method="POST" action="{{ route('merchant.inventory.stock', $part) }}"
                          data-confirm="{{ __('Mark as sold?') }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="sold">
                        <button type="submit" class="rb-btn rb-btn-ghost">{{ __('Mark sold') }}</button>
                    </form>
                @endif
                @if($part->status->value !== 'out_of_stock')
                    <form method="POST" action="{{ route('merchant.inventory.stock', $part) }}"
                          data-confirm="{{ __('Mark as out of stock?') }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="out_of_stock">
                        <button type="submit" class="rb-btn rb-btn-ghost">{{ __('Out of stock') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
