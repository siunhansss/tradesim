@extends('layouts.app')

@section('title', 'Đặt lại mật khẩu')

@section('content')
<div class="ts-auth">
    <div class="w-100" style="max-width:480px">
        <div class="card">
            <div class="card-body p-4">
                <div class="ts-auth-head"><span class="ts-logo"><img src="{{ asset('images/logo.svg') }}" alt="" width="34" height="34"></span><h1 class="h4 mb-0">Đặt lại mật khẩu</h1></div>
                <form method="POST" action="{{ route('password.update') }}" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="username">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Mật khẩu mới</label>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                        <div class="form-text">Tối thiểu 8 ký tự, có cả chữ và số.</div>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Nhập lại mật khẩu mới</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100">Đặt lại mật khẩu</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
