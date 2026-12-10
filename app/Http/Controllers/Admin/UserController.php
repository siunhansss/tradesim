<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Order;
use App\Models\Trade;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\AuditLogger;
use App\Services\PortfolioService;
use App\Services\WalletService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Quản lý người dùng (M10, FR-13): thêm, sửa, khóa/mở, đổi vai trò, xóa có ràng buộc. */
class UserController extends Controller
{
    private const SORTS = ['name', 'email', 'role', 'status', 'created_at'];

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:'.implode(',', array_column(Role::cases(), 'value'))],
            'status' => ['nullable', 'in:'.implode(',', array_column(UserStatus::cases(), 'value'))],
            'sort' => ['nullable', 'in:'.implode(',', self::SORTS)],
            'dir' => ['nullable', 'in:asc,desc'],
        ]);

        $users = User::query()
            ->with('wallet')
            ->withCount('orders')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%')))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderBy($filters['sort'] ?? 'created_at', $filters['dir'] ?? 'desc')
            ->orderByDesc('id')
            ->paginate(config('tradesim.per_page'))
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'sort' => $filters['sort'] ?? 'created_at',
            'dir' => $filters['dir'] ?? 'desc',
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', ['user' => new User(['role' => Role::Trader, 'status' => UserStatus::Active])]);
    }

    public function store(UserRequest $request, WalletService $wallets): RedirectResponse
    {
        $user = DB::transaction(function () use ($request, $wallets) {
            $user = User::query()->create($request->validated());
            // Nhà đầu tư mới được cấp vốn khởi tạo như khi tự đăng ký (BR-01).
            if ($user->isTrader()) {
                $wallets->openWithInitialCapital($user);
            }
            $this->audit->log('user.create', $user, 'ok', Arr::except($request->validated(), ['password']));

            return $user;
        });

        return redirect()->route('admin.users.index')->with('success', "Đã tạo tài khoản {$user->email}.");
    }

    /**
     * Xem tài chính của một người dùng khi đối soát hoặc hỗ trợ (BR-17).
     * Mỗi lần xem được ghi audit log admin.viewed_finance kèm lý do.
     */
    public function show(Request $request, User $user, PortfolioService $portfolio): View
    {
        Gate::authorize('viewFinance', $user);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $wallet = $user->wallet()->first();

        if ($wallet) {
            $this->audit->log('admin.viewed_finance', $user, 'ok', ['reason' => $data['reason'] ?? 'Đối soát/hỗ trợ']);
        }

        return view('admin.users.show', [
            'user' => $user,
            'wallet' => $wallet,
            'summary' => $wallet ? $portfolio->summary($user) : null,
            'orders' => Order::query()->with('stock:id,symbol')->where('user_id', $user->id)->latest('id')->limit(10)->get(),
            'trades' => Trade::query()->with('stock:id,symbol')->where('user_id', $user->id)->latest('id')->limit(10)->get(),
            'ledger' => $wallet ? WalletTransaction::query()->where('wallet_id', $wallet->id)->latest('id')->limit(15)->get() : collect(),
        ]);
    }

    /**
     * Điều chỉnh vốn bằng bút toán ADJUST có lý do (quy trình 5.8, thiết kế mục 5.3).
     * Không sửa trực tiếp giao dịch đã khớp.
     */
    public function adjust(Request $request, User $user, WalletService $wallets): RedirectResponse
    {
        Gate::authorize('adjust', $user);
        $data = $request->validate([
            'amount' => ['required', 'integer', 'not_in:0', 'between:-10000000000,10000000000'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], ['amount.not_in' => 'Số tiền điều chỉnh phải khác 0.'], ['amount' => 'số tiền điều chỉnh', 'reason' => 'lý do']);

        $wallet = $user->wallet()->first();
        if (! $wallet) {
            return back()->with('error', 'Tài khoản này chưa có ví.');
        }

        try {
            $wallets->adjust($wallet, (int) $data['amount'], $data['reason'], $request->user());
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'Đã ghi bút toán điều chỉnh '.Format::signed((int) $data['amount']).' đ cho '.$user->email.'.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', ['user' => $user]);
    }

    public function update(UserRequest $request, User $user, WalletService $wallets): RedirectResponse
    {
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->fill($data);
        $changes = array_keys($user->getDirty());
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        // Đổi sang nhà đầu tư mà chưa có ví thì mở ví và cấp vốn (an toàn khi gọi lại).
        if ($user->isTrader()) {
            $wallets->openWithInitialCapital($user);
        }

        if ($changes) {
            $this->audit->log('user.update', $user, 'ok', ['fields' => $changes]);
        }

        return redirect()->route('admin.users.index')->with('success', "Đã cập nhật tài khoản {$user->email}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if (Gate::denies('delete', $user)) {
            return back()->with('error', 'Bạn không thể xóa tài khoản của chính mình.');
        }
        // Giữ lịch sử giao dịch (BR-06): tài khoản đã giao dịch chỉ được khóa, không xóa.
        if ($user->orders()->exists() || $user->trades()->exists()) {
            $this->audit->log('user.delete', $user, 'denied', ['reason' => 'Đã có lịch sử giao dịch']);

            return back()->with('error', "Không thể xóa {$user->email} vì tài khoản đã có lệnh hoặc giao dịch. Hãy chuyển trạng thái sang “Bị khóa”.");
        }

        $email = $user->email;
        $this->audit->log('user.delete', $user, 'ok', ['email' => $email]);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', "Đã xóa tài khoản {$email}.");
    }
}
