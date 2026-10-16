@props(['emoji', 'color' => '#174c41'])
@php
    $color = preg_match('/^#[0-9a-fA-F]{6}$/D', $color) ? $color : '#174c41';
    $emoji = in_array($emoji, ['🖤', '🤍', '💙', '❤️']) ? '💚' : $emoji;
    $path = config('favicon.paths')[$emoji] ?? config('favicon.paths')[config('favicon.default')];
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="'.$color.'">'.$path.'</svg>';
@endphp
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,{{ rawurlencode($svg) }}">
