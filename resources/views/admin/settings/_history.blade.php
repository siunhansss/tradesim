<div class="card mb-3">
    <div class="card-header bg-white fw-semibold">Lịch sử phiên</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Ngày</th><th>Trạng thái</th><th>Mở – chốt</th><th class="text-end">Lần cập nhật giá</th></tr></thead>
            <tbody>
            @forelse ($sessions as $session)
                <tr>
                    <td class="num small">{{ $session->trading_date->format('d/m/Y') }}@if ($session->is_manual) <span class="badge text-bg-secondary">thủ công</span>@endif</td>
                    <td><span class="badge text-bg-{{ $session->status === 'open' ? 'success' : 'secondary' }}">{{ ['open' => 'Đang mở', 'closed' => 'Đã chốt'][$session->status] ?? 'Chưa mở' }}</span></td>
                    <td class="num small">{{ $session->opened_at ? \App\Support\Format::datetime($session->opened_at, 'H:i') : '–' }} – {{ $session->closed_at ? \App\Support\Format::datetime($session->closed_at, 'H:i') : '…' }}</td>
                    <td class="num small text-end">@money($session->price_ticks)</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-secondary py-3">Chưa có phiên nào được ghi nhận.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="card">
    <div class="card-header bg-white fw-semibold">Tác vụ nền gần nhất</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Bắt đầu</th><th>Kết quả</th><th>Chi tiết</th></tr></thead>
            <tbody>
            @forelse ($jobs as $job)
                @php
                    $actor = $job->details['actor'] ?? '';
                    $isPrice = $job->job === 'tradesim:prices';
                    $interrupted = $isPrice && $job->status === 'running' && $now->getTimestamp() - $job->started_at->getTimestamp() >= 60 && (! $engineLock || $job->id !== $latestPriceId);
                @endphp
                <tr>
                    <td class="num small">@datetime($job->started_at)</td>
                    <td><span class="badge text-bg-{{ ['ok' => 'success', 'skipped' => 'secondary', 'failed' => 'danger'][$job->status] ?? 'warning' }}">{{ $interrupted ? 'Gián đoạn' : $job->status }}</span></td>
                    <td class="small text-break">
                        <div class="fw-semibold">{{ match ($job->job) {
                            'tradesim:prices' => 'Cập nhật giá',
                            'tradesim:close-session' => 'Chốt phiên',
                            'tradesim:snapshot' => 'Chụp danh mục',
                            'tradesim:reconcile' => 'Đối soát',
                            default => $job->job,
                        } }}</div>
                        @if ($job->status === 'ok' && $job->job === 'tradesim:close-session')
                            Hủy {{ $job->details['cancelled'] ?? 0 }} lệnh · {{ $job->details['stocks'] ?? 0 }} mã
                        @elseif ($job->status === 'ok' && $job->job === 'tradesim:snapshot')
                            {{ $job->details['users'] ?? 0 }} tài khoản
                        @elseif ($job->status === 'ok' && $isPrice)
                            {{ $job->details['updated'] ?? 0 }} mã · {{ $job->details['fills'] ?? 0 }} lần khớp
                        @elseif ($job->status === 'skipped')
                            {{ $job->details['reason'] ?? '' }}
                        @else
                            {{ $job->error ?? implode('; ', $job->details['errors'] ?? []) }}
                        @endif
                        <div class="text-secondary">{{ match ($actor) {
                            'scheduler' => 'Tự động',
                            'artisan' => 'Artisan',
                            default => $actor,
                        } }}</div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-secondary py-3">Chưa có lần chạy nào.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
