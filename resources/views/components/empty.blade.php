{{-- Trạng thái trống có hướng dẫn: <x-empty icon="bi-inbox" text="Chưa có lệnh nào."> nút </x-empty> --}}
@props(['icon' => 'bi-inbox', 'text'])
<div class="ts-empty">
    <i class="bi {{ $icon }}"></i>
    <div>{{ $text }}</div>
    {{ $slot }}
</div>
