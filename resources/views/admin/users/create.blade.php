@extends('layouts.app')

@section('title', 'Thêm người dùng')

@section('content')
@include('admin._nav')
<x-page-head title="Thêm người dùng" icon="bi-person-plus" />
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('admin.users.store') }}" novalidate>
        @csrf
        @include('admin.users._form')
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Tạo tài khoản</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Hủy</a>
        </div>
    </form>
</div></div>
@endsection
