{{-- Thanh điều hướng dưới đáy trên điện thoại: các trang dùng nhiều nhất, bấm bằng ngón cái. --}}
@php
    $item = fn (string $route, string $icon, string $label, array|string $match) =>
        '<a href="'.e(route($route)).'" class="'.(request()->routeIs(...(array) $match) ? 'active' : '').'"><i class="bi '.$icon.'"></i>'.e($label).'</a>';
@endphp
<nav class="ts-bottom-nav d-lg-none" aria-label="Điều hướng nhanh">
    @can('trade')
        {!! $item('market.index', 'bi-bar-chart-line', 'Bảng giá', 'market.*') !!}
        {!! $item('portfolio.index', 'bi-pie-chart', 'Danh mục', 'portfolio.*') !!}
        {!! $item('orders.index', 'bi-receipt', 'Sổ lệnh', ['orders.*', 'trades.*']) !!}
        {!! $item('finance.index', 'bi-graph-up', 'Tài chính', 'finance.*') !!}
    @elsecan('admin')
        {!! $item('admin.dashboard', 'bi-speedometer2', 'Quản trị', 'admin.dashboard') !!}
        {!! $item('admin.users.index', 'bi-people', 'Người dùng', 'admin.users.*') !!}
        {!! $item('admin.settings.edit', 'bi-gear', 'Cấu hình', 'admin.settings.*') !!}
        {!! $item('market.index', 'bi-bar-chart-line', 'Bảng giá', 'market.*') !!}
    @else
        {!! $item('market.index', 'bi-bar-chart-line', 'Bảng giá', 'market.*') !!}
        {!! $item('profile.edit', 'bi-person-circle', 'Hồ sơ', 'profile.*') !!}
    @endcan
    <button type="button" data-bs-toggle="offcanvas" data-bs-target="#tsSidebar" aria-controls="tsSidebar"><i class="bi bi-grid"></i>Thêm</button>
</nav>
