{{-- Kết quả thao tác hiện dạng toast góc trên (tự ẩn); lỗi kiểm tra dữ liệu hiện ngay trong trang. --}}
@php($toasts = array_filter([
    'success' => [session('success'), 'bi-check-circle-fill', 6000],
    'danger' => [session('error'), 'bi-x-circle-fill', 0],
    'warning' => [session('warning'), 'bi-exclamation-triangle-fill', 10000],
], fn ($t) => filled($t[0])))
@if ($toasts)
    <div class="ts-toasts" aria-live="polite">
        @foreach ($toasts as $style => [$message, $icon, $delay])
            <div class="ts-toast {{ $style }}" role="{{ $style === 'danger' ? 'alert' : 'status' }}" data-delay="{{ $delay }}">
                <i class="bi {{ $icon }}"></i>
                <div class="flex-grow-1">{{ $message }}</div>
                <button type="button" class="btn-close" aria-label="Đóng"></button>
            </div>
        @endforeach
    </div>
@endif

@if ($errors->default->any())
    <div class="alert alert-danger d-flex gap-3" role="alert">
        <i class="bi bi-exclamation-octagon fs-5"></i>
        <div>
            <strong>Vui lòng kiểm tra lại dữ liệu nhập:</strong>
            <ul class="mb-0 mt-1 ps-3">
                @foreach ($errors->default->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
