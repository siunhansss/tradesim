@extends('layouts.app')

@section('title', 'Xác minh email')

@section('content')
<div class="ts-auth">
    <div class="w-100" style="max-width:480px">
        <div class="card">
            <div class="card-body p-4">
                <div class="ts-auth-head"><span class="ts-logo"><img src="{{ asset('images/logo.svg') }}" alt="" width="34" height="34"></span><h1 class="h4 mb-0">Xác minh địa chỉ email</h1></div>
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
