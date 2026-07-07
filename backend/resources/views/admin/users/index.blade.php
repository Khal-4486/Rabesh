@extends('layouts.portal')

@section('title', __('portal.users'))
@section('page_title', __('portal.users'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('portal.users') }}</h1>
            <p class="rb-page-sub">{{ __('Approve, reject or ban accounts.') }}</p>
        </div>
    </div>

    <form method="GET" class="rb-filters">
        <div class="rb-field">
            <label class="rb-label">{{ __('portal.search') }}</label>
            <input type="text" name="q" value="{{ request('q') }}" class="rb-input" placeholder="{{ __('Name, email, phone…') }}">
        </div>
        <div class="rb-field">
            <label class="rb-label">{{ __('Role') }}</label>
            <select name="role" class="rb-select">
                <option value="">{{ __('portal.all') }}</option>
                @foreach($roles as $r)
                    <option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="rb-field">
            <label class="rb-label">{{ __('portal.status') }}</label>
            <select name="status" class="rb-select">
                <option value="">{{ __('portal.all') }}</option>
                @foreach($statuses as $s)
                    <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="rb-field">
            <button type="submit" class="rb-btn rb-btn-ghost">{{ __('portal.filter') }}</button>
        </div>
    </form>

    <div class="rb-card">
        <div class="rb-card-body is-flush">
            @if($users->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon">◔</div>
                    <div class="rb-empty-title">{{ __('portal.no_results') }}</div>
                    <div class="rb-empty-text">{{ __('portal.no_results_hint') }}</div>
                </div>
            @else
                <div class="rb-table-wrap">
                    <table class="rb-table">
                        <thead>
                            <tr>
                                <th>@include('layouts.partials.sort', ['column' => 'name', 'label' => __('Name'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th>{{ __('Contact') }}</th>
                                <th>@include('layouts.partials.sort', ['column' => 'role', 'label' => __('Role'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th>@include('layouts.partials.sort', ['column' => 'status', 'label' => __('portal.status'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th>@include('layouts.partials.sort', ['column' => 'created_at', 'label' => __('Joined'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th class="rb-text-right">{{ __('portal.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $user)
                                <tr>
                                    <td class="rb-cell-primary">
                                        <a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>
                                        @if($user->merchantProfile)<div class="rb-cell-muted">{{ $user->merchantProfile->shop_name }}</div>@endif
                                    </td>
                                    <td class="rb-cell-muted">{{ $user->email }}<br>{{ $user->phone }}</td>
                                    <td class="rb-cell-muted">{{ $user->role->label() }}</td>
                                    <td>@include('layouts.partials.badge', ['status' => $user->status])</td>
                                    <td class="rb-cell-muted">{{ $user->created_at?->format('Y-m-d') }}</td>
                                    <td class="rb-text-right">
                                        @include('admin.users._actions', ['user' => $user])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('layouts.partials.pagination', ['paginator' => $users])
            @endif
        </div>
    </div>
@endsection
