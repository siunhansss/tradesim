@extends('layouts.app')

@section('title', 'Token API')

@section('content')
<x-page-head title="Token REST API" icon="bi-key" />
<p class="text-secondary small mb-3">
    API chỉ đọc, xác thực bằng token Laravel Sanctum. Gửi token trong header
    <code>Authorization: Bearer &lt;token&gt;</code>. Tài liệu OpenAPI: <a href="{{ route('api.openapi') }}">openapi.yaml</a>.
</p>

@if ($plainToken)
    <div class="alert alert-success">
        <div class="fw-semibold mb-1">Token mới (chỉ hiển thị một lần):</div>
        <code class="d-block text-break user-select-all">{{ $plainToken }}</code>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">Tạo token</h2>
                <form method="POST" action="{{ route('tokens.store') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label">Tên token</label>
                        <input id="name" name="name" value="{{ old('name') }}" maxlength="50" class="form-control @error('name') is-invalid @enderror" placeholder="Ví dụ: Bảng tính cá nhân">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6">Quyền</legend>
                        @foreach ($abilities as $ability => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="abilities[]" value="{{ $ability }}" id="ab-{{ $loop->index }}" @checked(in_array($ability, old('abilities', array_keys($abilities)), true))>
                                <label class="form-check-label" for="ab-{{ $loop->index }}">{{ $label }} <code class="small">{{ $ability }}</code></label>
                            </div>
                        @endforeach
                        @error('abilities')<div class="text-danger small">{{ $message }}</div>@enderror
                    </fieldset>
                    <button type="submit" class="btn btn-primary">Tạo token</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>Tên</th><th>Quyền</th><th>Dùng lần cuối</th><th class="text-end">Thao tác</th></tr></thead>
                    <tbody>
                    @forelse ($tokens as $token)
                        <tr>
                            <td>{{ $token->name }}</td>
                            <td class="small">@foreach ($token->abilities as $ability)<code class="me-1">{{ $ability }}</code>@endforeach</td>
                            <td class="small num">{{ $token->last_used_at ? \App\Support\Format::datetime($token->last_used_at) : 'Chưa dùng' }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('tokens.destroy', $token->id) }}" class="d-inline" data-confirm="Thu hồi token này? Ứng dụng đang dùng token sẽ mất quyền truy cập.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Thu hồi</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-5">Chưa có token nào.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-body small">
                <div class="fw-semibold mb-1">Ví dụ</div>
                <code class="d-block text-break">curl -H "Authorization: Bearer &lt;token&gt;" -H "Accept: application/json" {{ url('/api/v1/prices') }}?symbols=HPG,FPT</code>
            </div>
        </div>
    </div>
</div>
@endsection
