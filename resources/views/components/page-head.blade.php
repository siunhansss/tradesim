{{-- Tiêu đề trang thống nhất: <x-page-head title="..." subtitle="..." icon="bi-..."> nút thao tác </x-page-head> --}}
@props(['title', 'subtitle' => null, 'icon' => null])
<div class="ts-page-head">
    <div class="min-w-0">
        <h1>{{ $title }}</h1>
        @if ($subtitle)<div class="ts-sub">{{ $subtitle }}</div>@endif
    </div>
    @if (trim($slot) !== '')
        <div class="ts-actions">{{ $slot }}</div>
    @endif
</div>
