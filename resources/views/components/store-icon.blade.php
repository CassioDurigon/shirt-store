@props(['icon'])
<svg {{ $attributes->merge(['width' => '28', 'height' => '28']) }} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! config('favicon.paths')[$icon] ?? config('favicon.paths')[config('favicon.default')] !!}</svg>
