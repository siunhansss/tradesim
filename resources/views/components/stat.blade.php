{{-- Thẻ số liệu: <x-stat label="Tổng tài sản" value="100.000.000 đ" hint="..." value-class="text-success" />
     icon/tone giữ lại để tương thích, giao diện hiện không hiển thị icon. --}}
@props(['label', 'value', 'icon' => null, 'tone' => null, 'hint' => null, 'valueClass' => ''])
<div {{ $attributes->merge(['class' => 'card ts-stat']) }}>
    <div class="card-body">
        <div class="ts-stat-label">{{ $label }}</div>
        <div class="ts-stat-value {{ $valueClass }}" title="{{ $value }}">{{ $value }}</div>
        @if ($hint !== null)<div class="ts-stat-hint">{!! $hint !!}</div>@endif
        {{ $slot }}
    </div>
</div>
