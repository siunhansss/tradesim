@extends('layouts.app')

@section('title', 'Thông báo')

@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0 me-auto">Thông báo</h1>
    <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-primary">Đánh dấu tất cả đã đọc</button>
    </form>
</div>

<div class="card">
    <div class="list-group list-group-flush">
        @forelse ($notifications as $n)
            @php([$kindLabel, $kindBadge] = match ($n->data['kind'] ?? '') {
                'price_alert' => ['Cảnh báo giá', 'text-bg-warning'],
                'order_cancelled' => ['Hủy lệnh', 'text-bg-secondary'],
                default => ['Khớp lệnh', 'text-bg-success'],
            })
            {{-- Bấm vào thông báo: đánh dấu đã đọc rồi mở trang liên quan (UC19). --}}
            <form method="POST" action="{{ route('notifications.read', $n->id) }}" class="list-group-item list-group-item-action p-0 {{ $n->read_at ? '' : 'fw-semibold bg-light' }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn w-100 text-start d-flex gap-3 border-0 rounded-0 px-3 py-2 {{ $n->read_at ? '' : 'fw-semibold' }}">
                    <span class="badge align-self-start {{ $kindBadge }}">{{ $kindLabel }}</span>
                    <span class="flex-grow-1">{{ $n->data['message'] ?? '' }}</span>
                    <span class="small text-secondary num text-nowrap">@datetime($n->created_at)</span>
                </button>
            </form>
        @empty
            <div class="list-group-item text-center text-secondary py-5">Chưa có thông báo nào.</div>
        @endforelse
    </div>
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
