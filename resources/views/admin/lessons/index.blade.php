@extends('layouts.app')

@section('title', 'Bài học và câu hỏi')

@section('content')
<x-page-head title="Bài học và câu hỏi" subtitle="Bài đang hiển thị được sắp theo thứ tự tăng dần. Ẩn bài vẫn giữ kết quả đã lưu.">
    <a class="btn btn-primary" href="{{ route('admin.lessons.create') }}"><i class="bi bi-plus-lg"></i> Thêm bài học</a>
</x-page-head>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Thứ tự</th><th>Bài học</th><th>Trạng thái</th><th>Phiên bản đề</th><th><span class="visually-hidden">Thao tác</span></th></tr>
            </thead>
            <tbody>
                @forelse ($lessons as $item)
                    <tr>
                        <td>{{ $item->position }}</td>
                        <td class="text-wrap text-break fw-semibold">{{ $item->title }}</td>
                        <td><span class="badge {{ $item->published ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $item->published ? 'Đang hiển thị' : 'Đã ẩn' }}</span></td>
                        <td>{{ $item->quiz_version }}</td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.lessons.edit', $item) }}">Chỉnh sửa<span class="visually-hidden"> {{ $item->title }}</span></a></td>
                    </tr>
                @empty
                    <tr><td class="text-center py-4" colspan="5">Chưa có bài học.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $lessons->links() }}</div>
@endsection
