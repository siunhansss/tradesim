{{-- Thanh trên: menu (điện thoại), tìm mã nhanh, trạng thái phiên, sáng/tối, thông báo, tài khoản. --}}
<header class="ts-topbar">
    @auth
        <button class="ts-icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#tsSidebar" aria-controls="tsSidebar" aria-label="Mở menu">
            <i class="bi bi-list"></i>
        </button>
    @else
        <a class="ts-brand px-0 me-2" href="{{ route('home') }}"><span class="ts-logo"><img src="{{ asset('images/logo.svg') }}" alt="" width="34" height="34"></span><span class="d-none d-sm-inline">TradeSim</span></a>
    @endauth

    <form class="ts-search" role="search" method="GET" action="{{ route('market.index') }}" data-symbol-search="{{ url('/market') }}">
        <i class="bi bi-search"></i>
        <label for="ts-quick-search" class="visually-hidden">Tìm mã cổ phiếu</label>
        <input id="ts-quick-search" name="q" type="search" list="ts-symbols" class="form-control" autocomplete="off"
               placeholder="Tìm mã, ví dụ HPG" value="{{ request()->routeIs('market.index') ? request('q') : '' }}">
    </form>

    <span class="ts-market-pill {{ $tsMarketOpen ? 'open' : 'closed' }} d-none d-md-inline-flex" title="{{ $tsMarketStatus }}">
        <span class="ts-pulse"></span>{{ $tsMarketOpen ? 'Phiên đang mở' : 'Phiên đã đóng' }}
    </span>

    <div class="ms-auto d-flex align-items-center gap-1">
        <button type="button" class="ts-icon-btn" data-theme-toggle aria-label="Đổi giao diện sáng/tối" title="Sáng/tối">
            <i class="bi bi-moon-stars" data-theme-icon></i>
        </button>

        @auth
            <a class="ts-icon-btn" href="{{ route('notifications.index') }}" aria-label="Thông báo, {{ $tsUnread }} chưa đọc" title="Thông báo">
                <i class="bi bi-bell"></i>
                @if ($tsUnread > 0)<span class="ts-dot">{{ $tsUnread > 99 ? '99+' : $tsUnread }}</span>@endif
            </a>
            <div class="dropdown">
                <button class="ts-user-btn ms-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Tài khoản">
                    <span class="ts-avatar">{{ mb_strtoupper(mb_substr(trim(\Illuminate\Support\Str::afterLast(trim(auth()->user()->name), ' ')) ?: 'U', 0, 1)) }}</span>
                    <span class="d-none d-md-block text-start lh-sm">
                        <span class="d-block fw-semibold small">{{ auth()->user()->name }}</span>
                        <span class="d-block text-secondary" style="font-size:.72rem">{{ auth()->user()->role->label() }}</span>
                    </span>
                    <i class="bi bi-chevron-down small text-secondary d-none d-md-block"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="px-3 py-2 small text-secondary">{{ auth()->user()->email }}</li>
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person-circle"></i> Hồ sơ</a></li>
                    @can('trade')
                        <li><a class="dropdown-item" href="{{ route('limits.index') }}"><i class="bi bi-sliders"></i> Giới hạn tỷ trọng</a></li>
                        <li><a class="dropdown-item" href="{{ route('tokens.index') }}"><i class="bi bi-key"></i> Token API</a></li>
                    @endcan
                    @can('admin')
                        <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i> Quản trị</a></li>
                    @endcan
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}" data-no-lock>
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right text-danger"></i> Đăng xuất</button>
                        </form>
                    </li>
                </ul>
            </div>
        @else
            <a class="btn btn-outline-secondary btn-sm d-none d-sm-inline-flex" href="{{ route('login') }}">Đăng nhập</a>
            <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Đăng ký</a>
        @endauth
    </div>
</header>
