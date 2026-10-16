@props(['color'])
@php
    $color = preg_match('/^#[0-9a-fA-F]{6}$/D', $color) ? $color : '#174c41';
    $rgb = array_map(fn ($offset) => hexdec(substr($color, $offset, 2)), [1, 3, 5]);
    $linear = array_map(fn ($c) => $c / 255 <= 0.04045 ? $c / 255 / 12.92 : pow(($c / 255 + 0.055) / 1.055, 2.4), $rgb);
    $luminance = $linear[0] * .2126 + $linear[1] * .7152 + $linear[2] * .0722;
    $inkRgb = $rgb;
    while (true) {
        $inkLinear = array_map(fn ($c) => $c / 255 <= 0.04045 ? $c / 255 / 12.92 : pow(($c / 255 + 0.055) / 1.055, 2.4), $inkRgb);
        if ($inkLinear[0] * .2126 + $inkLinear[1] * .7152 + $inkLinear[2] * .0722 <= .14) break;
        $inkRgb = array_map(fn ($c) => (int) floor($c * .9), $inkRgb);
    }
    $ink = sprintf('#%02x%02x%02x', ...$inkRgb);
    $contrast = $luminance > .179 ? '#000000' : '#ffffff';
@endphp
<style>
:root {
    --app-primary: {{ $color }};
    --app-primary-ink: {{ $ink }};
    --app-on-primary: {{ $contrast }};
    --app-primary-hover: color-mix(in srgb, {{ $color }} 85%, {{ $contrast === '#000000' ? 'white' : 'black' }});
    --app-secondary: color-mix(in srgb, {{ $color }} 14%, white);
    --bs-primary: {{ $color }};
    --bs-primary-rgb: {{ implode(', ', $rgb) }};
    --bs-link-color: {{ $ink }};
    --bs-link-color-rgb: {{ implode(', ', $inkRgb) }};
    --bs-link-hover-color: {{ $ink }};
    --bs-link-hover-color-rgb: {{ implode(', ', $inkRgb) }};
}
</style>
