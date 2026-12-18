@props(['used' => 0, 'total' => 0])
@php
    $used = max(0.0, (float) $used);
    $total = (float) $total;
    $ratio = $total > 0 ? $used / $total : ($used > 0 ? 1.01 : 0);
    $state = $ratio > 1 ? 'over' : ($ratio >= 0.9 ? 'warn' : 'ok');
@endphp
<progress {{ $attributes->merge(['class' => 'budget-meter']) }} data-state="{{ $state }}" max="100" value="{{ min(100, round($ratio * 100, 1)) }}">{{ round($ratio * 100) }}%</progress>
