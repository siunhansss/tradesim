@extends('layouts.app')

@section('title', 'Xác minh email')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-2">Xác minh địa chỉ email</h1>
                <p class="text-secondary">
                    Chúng tôi đã gửi liên kết xác minh tới <strong>{{ auth()->user()->email }}</strong>.
                    Hãy mở email và bấm vào liên kết để tiếp tục sử dụng TradeSim.
                </p>
                <form method="POST" action="{{ route('verification.send') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary">Gửi lại email xác minh</button>
                </form>
                <a href="{{ route('profile.edit') }}" class="btn btn-outline-secondary">Sửa email</a>
            </div>
        </div>
    </div>
</div>
@endsection
