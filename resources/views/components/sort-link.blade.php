@props(['column', 'label'])
@php
    $currentSort = request('sort');
    $currentDir = strtolower((string) request('dir', 'desc'));
    $nextDir = ($currentSort === $column && $currentDir === 'asc') ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $nextDir]);
    $indicator = $currentSort === $column ? ($currentDir === 'asc' ? '▲' : '▼') : '⇅';
@endphp
<a href="{{ $url }}">
    <span>{{ $label }}</span>
    <span style="font-size:10px;opacity:{{ $currentSort === $column ? '1' : '0.45' }};">{{ $indicator }}</span>
</a>
