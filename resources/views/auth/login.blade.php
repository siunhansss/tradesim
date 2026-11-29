@extends('layouts.app')

@section('title', 'Đăng nhập')

@section('content')
<div class="ts-auth">
    <div class="w-100" style="max-width:480px">
        <div class="card">
            <div class="card-body p-4">
                <div class="ts-auth-head"><span class="ts-logo"><img src="{{ asset('images/logo.svg') }}" alt="" width="34" height="34"></span><h1 class="h4 mb-0">Đăng nhập</h1></div>
                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Mật khẩu</label>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check mb-0">
                            <input id="remember" type="checkbox" name="remember" class="form-check-input">
                            <label for="remember" class="form-check-label">Ghi nhớ đăng nhập</label>
                        </div>
                        <a href="{{ route('password.request') }}" class="small">Quên mật khẩu?</a>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100">Đăng nhập</button>
                </form>
                <p class="text-secondary small mt-3 mb-0">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký và nhận vốn ảo</a>.</p>
            </div>
        </div>
        @if (app()->environment('local'))
            <div class="card mt-3">
                <div class="card-body small">
                    <strong>Tài khoản demo (chỉ môi trường local)</strong><br>
                    Admin: <span class="num">admin@tradesim.test / admin12345</span><br>
                    Trader: <span class="num">minhanh@tradesim.test / trader12345</span>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
