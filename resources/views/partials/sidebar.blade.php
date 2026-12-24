{{--
    Thanh bên: cố định trên màn hình rộng (thu gọn được), trượt ra (offcanvas) trên điện thoại.
    Menu dạng mục cha: bấm mục cha để mở các trang con; nhóm chứa trang hiện tại tự mở sẵn.
    Trang con: [route, nhãn, mẫu route đang mở, số huy hiệu]. Mục không có 'children' là liên kết trực tiếp.
--}}
@php
    $unread = $tsUnread ?: null;

    $menu = match (true) {
        auth()->user()->can('trade') => [
            ['label' => 'Tổng quan', 'icon' => 'bi-house-door', 'route' => 'dashboard', 'match' => 'dashboard'],
            ['label' => 'Học tập', 'icon' => 'bi-mortarboard', 'route' => 'learn.index', 'match' => 'learn.*'],
            ['label' => 'Giao dịch', 'icon' => 'bi-bar-chart-line', 'children' => [
                ['market.index', 'Bảng giá', 'market.*'],
                ['orders.index', 'Sổ lệnh', ['orders.*', 'trades.*']],
            ]],
            ['label' => 'Ý tưởng đầu tư', 'icon' => 'bi-lightbulb', 'route' => 'ideas.index', 'match' => 'ideas.*'],
            ['label' => 'Tài sản', 'icon' => 'bi-wallet2', 'children' => [
                ['portfolio.index', 'Danh mục', 'portfolio.*'],
                ['wallet.index', 'Ví và dòng tiền', 'wallet.*'],
                ['finance.index', 'Tài chính và báo cáo', 'finance.*'],
            ]],
            ['label' => 'Theo dõi', 'icon' => 'bi-star', 'children' => [
                ['watchlist.index', 'Theo dõi và cảnh báo', ['watchlist.*', 'alerts.*']],
                ['notifications.index', 'Thông báo', 'notifications.*', $unread],
            ]],
            ['label' => 'Cài đặt', 'icon' => 'bi-gear', 'children' => [
                ['limits.index', 'Giới hạn tỷ trọng', 'limits.*'],
                ['tokens.index', 'Token API', 'tokens.*'],
                ['profile.edit', 'Hồ sơ', 'profile.*'],
            ]],
        ],
        auth()->user()->can('admin') => [
            ['label' => 'Tổng quan quản trị', 'icon' => 'bi-speedometer2', 'route' => 'admin.dashboard', 'match' => 'admin.dashboard'],
            ['label' => 'Quản lý', 'icon' => 'bi-sliders', 'children' => [
                ['admin.stocks.index', 'Mã cổ phiếu', 'admin.stocks.*'],
                ['admin.users.index', 'Người dùng', 'admin.users.*'],
                ['admin.lessons.index', 'Bài học và câu hỏi', 'admin.lessons.*'],
                ['admin.settings.edit', 'Cấu hình thị trường', 'admin.settings.*'],
            ]],
            ['label' => 'Kiểm soát', 'icon' => 'bi-shield-check', 'children' => [
                ['admin.reconcile.index', 'Đối soát', 'admin.reconcile.*'],
                ['admin.audit.index', 'Nhật ký kiểm toán', 'admin.audit.*'],
            ]],
            ['label' => 'Bảng giá', 'icon' => 'bi-bar-chart-line', 'route' => 'market.index', 'match' => 'market.*'],
            ['label' => 'Ý tưởng đầu tư', 'icon' => 'bi-lightbulb', 'route' => 'ideas.index', 'match' => 'ideas.*'],
            ['label' => 'Tài khoản', 'icon' => 'bi-person-circle', 'children' => [
                ['notifications.index', 'Thông báo', 'notifications.*', $unread],
                ['profile.edit', 'Hồ sơ', 'profile.*'],
            ]],
        ],
        default => [
            ['label' => 'Bảng giá', 'icon' => 'bi-bar-chart-line', 'route' => 'market.index', 'match' => 'market.*'],
            ['label' => 'Ý tưởng đầu tư', 'icon' => 'bi-lightbulb', 'route' => 'ideas.index', 'match' => 'ideas.*'],
            ['label' => 'Tài khoản', 'icon' => 'bi-person-circle', 'children' => [
                ['notifications.index', 'Thông báo', 'notifications.*', $unread],
                ['profile.edit', 'Hồ sơ', 'profile.*'],
            ]],
        ],
    };
@endphp
<aside class="ts-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="tsSidebar" aria-label="Điều hướng chính">
    <div class="offcanvas-body">
        <div class="ts-sidebar-head">
            <a class="ts-brand" href="{{ route('home') }}" title="TradeSim"><span class="ts-logo"><img src="{{ asset('images/logo.svg') }}" alt="" width="34" height="34"></span><span class="ts-brand-text">TradeSim</span></a>
            {{-- Thu gọn menu (màn hình rộng) --}}
            <button type="button" class="ts-icon-btn ts-collapse-btn d-none d-lg-inline-grid" data-sidebar-toggle aria-label="Thu gọn menu" title="Thu gọn menu"><i class="bi bi-chevron-double-left"></i></button>
            <button type="button" class="btn-close d-lg-none me-3" data-bs-dismiss="offcanvas" data-bs-target="#tsSidebar" aria-label="Đóng menu"></button>
        </div>
        {{-- Mở rộng lại menu: chỉ hiện khi đã thu gọn --}}
        <button type="button" class="ts-icon-btn ts-expand-btn" data-sidebar-toggle aria-label="Mở rộng menu" title="Mở rộng menu"><i class="bi bi-list"></i></button>

        <nav class="ts-nav">
            @foreach ($menu as $i => $item)
                @if (empty($item['children']))
                    @php $active = request()->routeIs(...(array) $item['match']); @endphp
                    <a class="ts-nav-link {{ $active ? 'active' : '' }}" href="{{ route($item['route']) }}" title="{{ $item['label'] }}" @if ($active) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}"></i><span class="ts-nav-label">{{ $item['label'] }}</span>
                    </a>
                @else
                    @php
                        $open = collect($item['children'])->contains(fn ($c) => request()->routeIs(...(array) $c[2]));
                        $groupBadge = collect($item['children'])->sum(fn ($c) => (int) ($c[3] ?? 0));
                        $gid = 'ts-group-'.$i;
                    @endphp
                    <div class="ts-nav-group {{ $open ? 'has-active' : '' }}">
                        <button type="button" class="ts-nav-link ts-nav-parent {{ $open ? '' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#{{ $gid }}"
                                aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="{{ $gid }}" title="{{ $item['label'] }}">
                            <i class="bi {{ $item['icon'] }}"></i><span class="ts-nav-label">{{ $item['label'] }}</span>
                            @if ($groupBadge)<span class="ts-nav-dot" title="{{ $groupBadge }} chưa đọc"></span>@endif
                            <i class="bi bi-chevron-down ts-nav-caret" aria-hidden="true"></i>
                        </button>
                        <div class="collapse {{ $open ? 'show' : '' }}" id="{{ $gid }}">
                            <div class="ts-nav-sub">
                                @foreach ($item['children'] as $child)
                                    @php $active = request()->routeIs(...(array) $child[2]); @endphp
                                    <a class="ts-nav-sublink {{ $active ? 'active' : '' }}" href="{{ route($child[0]) }}" @if ($active) aria-current="page" @endif>
                                        <span class="ts-nav-label">{{ $child[1] }}</span>
                                        @if (! empty($child[3]))<span class="badge rounded-pill text-bg-danger">{{ $child[3] }}</span>@endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>
    </div>
</aside>
