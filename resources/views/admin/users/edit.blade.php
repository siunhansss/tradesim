@extends('layouts.app')

@section('title', 'Sửa người dùng')

@section('content')
@include('admin._nav')
<x-page-head :title="'Sửa tài khoản '.$user->email" icon="bi-person-gear" />
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('admin.users.update', $user) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.users._form')
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Hủy</a>
        </div>
    </form>
</div></div>
@endsection
