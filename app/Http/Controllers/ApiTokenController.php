<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Quản lý token REST API chỉ đọc của chính người dùng (FR-26, UC21). */
class ApiTokenController extends Controller
{
    /** Quyền token theo thiết kế mục 6.5. */
    public const ABILITIES = [
        'prices:read' => 'Đọc bảng giá',
        'portfolio:read' => 'Đọc danh mục của tôi',
    ];

    public const MAX_TOKENS = 5;

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        return view('tokens.index', [
            'tokens' => $request->user()->tokens()->latest('id')->get(),
            'abilities' => self::ABILITIES,
            'plainToken' => session('plain_token'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => [Rule::in(array_keys(self::ABILITIES))],
        ], ['abilities.required' => 'Chọn ít nhất một quyền cho token.'], ['name' => 'tên token', 'abilities' => 'quyền']);

        $user = $request->user();
        if ($user->tokens()->count() >= self::MAX_TOKENS) {
            return back()->withInput()->with('error', 'Mỗi tài khoản có tối đa '.self::MAX_TOKENS.' token. Hãy thu hồi bớt token cũ.');
        }

        $token = $user->createToken($data['name'], array_values(array_unique($data['abilities'])));
        // Chỉ ghi tên và quyền, không bao giờ ghi giá trị token (mục 8.2).
        $this->audit->log('api_token.create', $token->accessToken, 'ok', ['name' => $data['name'], 'abilities' => $data['abilities']]);

        return redirect()->route('tokens.index')
            ->with('plain_token', $token->plainTextToken)
            ->with('success', 'Đã tạo token. Hãy sao chép ngay, token chỉ hiển thị một lần.');
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $model = $request->user()->tokens()->whereKey($token)->firstOrFail();
        $this->audit->log('api_token.revoke', $model, 'ok', ['name' => $model->name]);
        $model->delete();

        return back()->with('success', 'Đã thu hồi token.');
    }
}
