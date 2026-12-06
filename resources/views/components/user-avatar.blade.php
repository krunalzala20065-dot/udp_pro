@props(['user', 'size' => 36, 'fontSize' => 13])

@php
    $url = $user?->avatarUrl();
    $emoji = $user?->avatarPresetEmoji();
    $bg = $user?->avatar_color ?? '#4F46E5';
    $initials = $user ? $user->initials() : 'U';
@endphp

@if($url)
    <img src="{{ $url }}"
         alt="{{ $user->name }}"
         style="width:{{ $size }}px;height:{{ $size }}px;border-radius:999px;object-fit:cover;flex-shrink:0;border:2px solid rgba(255,255,255,0.22);background:#fff;">
@elseif($emoji)
    <span class="bp-avatar"
          style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * 0.48) }}px;background:{{ $bg }};">
        {{ $emoji }}
    </span>
@else
    <span class="bp-avatar"
          style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ $fontSize }}px;background:{{ $bg }};">
        {{ $initials }}
    </span>
@endif
