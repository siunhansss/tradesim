<?php

namespace App\Http\Controllers;

use App\Enums\StockStatus;
use App\Models\AllocationLimit;
use App\Models\Stock;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Giới hạn tỷ trọng theo mã (quy trình 5.9e, FR-21, UC20). */
class AllocationLimitController extends Controller
{
    public function index(Request $request, PortfolioService $portfolio): View
    {
        $user = $request->user();
        $limits = AllocationLimit::query()->with('stock:id,symbol,name')
            ->where('user_id', $user->id)
            ->orderByRaw('stock_id is null desc')->orderBy('id')->get();

        // Tỷ trọng hiện tại theo mã để người dùng so sánh với ngưỡng.
        $weights = collect($portfolio->summary($user)['rows'])->mapWithKeys(fn ($r) => [$r['holding']->stock_id => $r['weight']]);

        return view('limits.index', [
            'limits' => $limits,
            'weights' => $weights,
            'stocks' => Stock::query()->where('status', '!=', StockStatus::Hidden->value)->orderBy('symbol')->get(['id', 'symbol', 'name']),
        ]);
    }

    /** Tạo hoặc cập nhật ngưỡng (một ngưỡng cho mỗi mã, một ngưỡng chung). */
    public function update(Request $request): RedirectResponse
    {
        $request->merge(['max_weight' => str_replace(',', '.', trim((string) $request->input('max_weight')))]);
        $data = $request->validate([
            'stock_id' => ['nullable', 'integer', Rule::exists('stocks', 'id')->where(fn ($q) => $q->where('status', '!=', StockStatus::Hidden->value))],
            'max_weight' => ['required', 'numeric', 'min:1', 'max:100', 'decimal:0,2'],
        ], [], ['stock_id' => 'mã cổ phiếu', 'max_weight' => 'ngưỡng tỷ trọng']);

        $stockId = $data['stock_id'] ?? null;
        AllocationLimit::query()->updateOrCreate(
            ['user_id' => $request->user()->id, 'stock_id' => $stockId],
            ['max_weight' => $data['max_weight']],
        );

        $target = $stockId ? 'mã '.Stock::query()->whereKey($stockId)->value('symbol') : 'mọi mã';

        return redirect()->route('limits.index')->with('success', "Đã đặt ngưỡng tỷ trọng tối đa {$data['max_weight']}% cho {$target}.");
    }

    public function destroy(Request $request, AllocationLimit $limit): RedirectResponse
    {
        Gate::authorize('delete', $limit);
        $limit->delete();

        return back()->with('success', 'Đã xóa ngưỡng tỷ trọng.');
    }
}
