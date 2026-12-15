@php
    $cover = ($case['cover'] ?? '') ?: 'crate';
    $source = str_starts_with($cover, 'https://') ? $cover : url('/cases/art') . '?' . http_build_query(['name' => $cover]);
@endphp
<img class="{{ $class ?? 'rc-cover' }}" src="{{ $source }}" alt="" loading="lazy" width="320" height="320" referrerpolicy="no-referrer">
