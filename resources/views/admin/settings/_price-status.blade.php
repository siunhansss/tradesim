<div class="d-flex flex-wrap align-items-center gap-2 mb-3" data-state="{{ $state }}">
    <span class="badge text-bg-{{ $tone }} py-2 px-3">{{ $label }}</span>
    <span class="small text-secondary">Chu kỳ giá <strong class="num">{{ $period }} giây</strong></span>
    <span class="small text-secondary ms-auto">Kiểm tra lúc <span class="num">{{ \App\Support\Format::datetime($now, 'H:i:s') }}</span></span>
</div>
<dl class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-0">
    <div class="col">
        <dt class="ts-stat-label">Lần cập nhật thành công</dt>
        <dd class="mb-0 fw-semibold num">@datetime($last?->finished_at)</dd>
        <dd class="ts-stat-hint mb-0">
            @if ($last)
                {{ $last->details['updated'] }} mã · {{ match ($last->details['actor'] ?? '') {
                    'scheduler' => 'Tự động', 'artisan' => 'Artisan', default => 'Thủ công',
                } }}
            @else
                Chưa ghi nhận giá mới
            @endif
        </dd>
    </div>
    <div class="col">
        <dt class="ts-stat-label">Lần tự động thành công</dt>
        <dd class="mb-0 fw-semibold num">@datetime($automatic?->finished_at)</dd>
        <dd class="ts-stat-hint mb-0">Chỉ tính lượt chạy theo lịch</dd>
    </div>
    <div class="col">
        <dt class="ts-stat-label">Tín hiệu bộ lập lịch</dt>
        <dd class="mb-0 fw-semibold num">@datetime($signal)</dd>
        <dd class="ts-stat-hint mb-0">{{ $silent ? 'Chưa có tín hiệu gần đây' : 'Đang nhận tín hiệu' }}</dd>
    </div>
    <div class="col">
        <dt class="ts-stat-label">Khóa chống chạy trùng</dt>
        <dd class="mb-0 fw-semibold">{{ $scheduleLock || $engineLock ? 'Đang giữ khóa' : 'Đang trống' }}</dd>
        <dd class="ts-stat-hint mb-0">Lịch {{ $scheduleLock ? 'đang khóa' : 'trống' }} · Bộ sinh giá {{ $engineLock ? 'đang khóa' : 'trống' }}</dd>
    </div>
</dl>
@if ($advice)
    <div class="small mt-3 mb-0 {{ in_array($tone, ['danger', 'warning']) ? 'alert alert-'.$tone.' py-2' : 'text-secondary' }}">
        {{ $advice }}
    </div>
@endif
