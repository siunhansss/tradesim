<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="TradeSim – luyện tập đầu tư chứng khoán bằng tiền ảo và quản lý danh mục tài chính.">
    {{-- Logo trên tab trình duyệt, màn hình chính điện thoại --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ @filemtime(public_path('favicon.svg')) }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v={{ @filemtime(public_path('favicon.svg')) }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}?v={{ @filemtime(public_path('favicon.svg')) }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ @filemtime(public_path('favicon.svg')) }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v={{ @filemtime(public_path('favicon.svg')) }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta property="og:title" content="TradeSim">
    <meta property="og:image" content="{{ asset('images/icon-512.png') }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name', 'TradeSim') }}</title>
    {{-- Áp dụng chế độ sáng/tối trước khi vẽ trang để không bị nháy màu. --}}
    <script>
        (function () {
            var t = null;
            try { t = localStorage.getItem('ts-theme'); } catch (e) {}
            if (!t) t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.setAttribute('data-bs-theme', t);
            // Trạng thái thu gọn menu bên (màn hình rộng), áp dụng trước khi vẽ để không bị nháy.
            try { if (localStorage.getItem('ts-sidebar') === 'collapsed') document.documentElement.classList.add('ts-collapsed'); } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/tradesim.css') }}?v={{ @filemtime(public_path('css/tradesim.css')) }}">
    @stack('styles')
</head>
<body>
@php($tsUser = auth()->user())
<div class="ts-app {{ $tsUser ? 'has-sidebar' : '' }}">
    @if ($tsUser)
        @include('partials.sidebar')
    @endif

    <div class="ts-main">
        @include('partials.topbar')

        <main class="ts-content" id="main">
            <div class="ts-disclaimer" role="note">
                <i class="bi bi-info-circle"></i>
                <span>{{ config('tradesim.disclaimer') }}</span>
            </div>

            @include('partials.flash')
            @yield('content')

            <footer class="ts-footer mt-4">
                TradeSim · Đồ án học phần Phần mềm nguồn mở nâng cao · Mã nguồn phát hành theo giấy phép MIT
            </footer>
        </main>
    </div>
</div>

@if ($tsUser)
    @include('partials.bottom-nav')
@endif

{{-- Danh sách mã cho ô tìm nhanh: tải bằng JSON khi cần để trang nhẹ hơn. --}}
<datalist id="ts-symbols" data-src="{{ route('market.symbols') }}"></datalist>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/tradesim.js') }}?v={{ @filemtime(public_path('js/tradesim.js')) }}"></script>
@stack('scripts')
</body>
</html>
