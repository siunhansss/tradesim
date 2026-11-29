<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Thông báo trong ứng dụng (kênh database của Laravel Notifications). */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(config('tradesim.per_page')),
        ]);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }

    /** Đánh dấu một thông báo đã đọc rồi mở trang liên quan (UC19). Chỉ thông báo của chính mình. */
    public function read(Request $request, string $notification): RedirectResponse
    {
        $n = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $n->markAsRead();

        // Chỉ giữ phần đường dẫn để luôn chuyển hướng trong ứng dụng (thông báo tạo trong Queue dùng APP_URL).
        $url = (string) ($n->data['url'] ?? '');
        $path = parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        return is_string($path) && str_starts_with($path, '/')
            ? redirect()->to($path.($query ? '?'.$query : ''))
            : redirect()->route('notifications.index');
    }
}
