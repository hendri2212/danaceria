@props(['value', 'format' => 'datetime'])
@php
    $local = $value?->copy()->setTimezone(request()->attributes->get('browser_timezone', 'UTC'))->locale('id');
    $pattern = ['date' => 'd M Y', 'time' => 'H:i T', 'datetime' => 'd M Y, H:i T', 'long' => 'l, d F Y'][$format];
@endphp
<time datetime="{{ $value?->copy()->utc()->toIso8601String() }}" data-local-time="{{ $format }}">{{ $local?->translatedFormat($pattern) ?? 'Belum ada transaksi' }}</time>
