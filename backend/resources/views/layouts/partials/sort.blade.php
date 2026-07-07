@php
    /**
     * Sortable column header link. Usage:
     *   @include('layouts.partials.sort', ['column' => 'price', 'label' => 'Price', 'sort' => $sort, 'dir' => $dir])
     */
    $active = ($sort ?? null) === $column;
    $nextDir = $active && ($dir ?? 'desc') === 'asc' ? 'desc' : 'asc';
    $arrow = $active ? (($dir ?? 'desc') === 'asc' ? '▲' : '▼') : '';
    $params = array_merge(request()->query(), ['sort' => $column, 'dir' => $nextDir]);
@endphp
<a href="{{ request()->url() }}?{{ http_build_query($params) }}" class="rb-sort">
    {{ $label }}
    @if($arrow)<span class="rb-sort-arrow">{{ $arrow }}</span>@endif
</a>
