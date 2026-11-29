@extends('layouts.app')

@section('title', 'Quên mật khẩu')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-2">Quên mật khẩu</h1>
                <p class="text-secondary small">Nhập email đã đăng ký. Chúng tôi sẽ gửi liên kết để bạn đặt mật khẩu mới.</p>
                <form method="POST" action="{{ route('password.email') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Gửi liên kết đặt lại mật khẩu</button>
                </form>
                <p class="text-secondary small mt-3 mb-0"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
            </div>
        </div>
    </div>
</div>
@endsection
