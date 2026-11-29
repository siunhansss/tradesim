<?php

namespace App\Http\Requests\Admin;

use App\Models\MarketSetting;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Cấu hình thị trường (quy trình 5.8, FR-13). Tỷ lệ nhập theo phần trăm cho dễ đọc. */
class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Cho phép nhập dấu phẩy thập phân kiểu Việt Nam: 0,15 -> 0.15
        foreach (['fee_percent', 'tax_percent', 'volatility_percent'] as $key) {
            if ($this->has($key)) {
                $this->merge([$key => str_replace(',', '.', trim((string) $this->input($key)))]);
            }
        }
        if ($this->has('trading_sessions')) {
            $this->merge(['trading_sessions' => preg_replace('/\s+/', '', (string) $this->input('trading_sessions'))]);
        }
    }

    public function rules(): array
    {
        return [
            'market_mode' => ['required', Rule::in(array_keys(MarketSetting::MODES))],
            // Một hoặc nhiều khoảng HH:MM-HH:MM, phân cách bằng dấu phẩy; mỗi khoảng phải có giờ bắt đầu < giờ kết thúc.
            'trading_sessions' => ['required', 'string', 'max:100', 'regex:/^([01]\d|2[0-3]):[0-5]\d-([01]\d|2[0-3]):[0-5]\d(,([01]\d|2[0-3]):[0-5]\d-([01]\d|2[0-3]):[0-5]\d)*$/', $this->sessionOrderRule()],
            'price_interval_seconds' => ['required', 'integer', 'min:5', 'max:3600'],
            'snapshot_time' => ['required', 'date_format:H:i'],
            'fee_percent' => ['required', 'numeric', 'min:0', 'max:1', 'decimal:0,3'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:1', 'decimal:0,3'],
            'initial_capital' => ['required', 'integer', 'min:1000000', 'max:10000000000', 'multiple_of:1000'],
            'max_fill_per_tick' => ['required', 'integer', 'min:100', 'max:100000', 'multiple_of:100'],
            'volatility_percent' => ['required', 'numeric', 'min:0.1', 'max:7', 'decimal:0,2'],
        ];
    }

    public function attributes(): array
    {
        return [
            'market_mode' => 'trạng thái phiên',
            'trading_sessions' => 'lịch phiên',
            'price_interval_seconds' => 'chu kỳ cập nhật giá',
            'snapshot_time' => 'giờ chụp ảnh danh mục',
            'fee_percent' => 'phí giao dịch',
            'tax_percent' => 'thuế bán',
            'initial_capital' => 'vốn khởi tạo',
            'max_fill_per_tick' => 'khối lượng khớp tối đa',
            'volatility_percent' => 'biên dao động giá',
        ];
    }

    public function messages(): array
    {
        return [
            'fee_percent.max' => 'Phí giao dịch không được vượt quá 1%.',
            'tax_percent.max' => 'Thuế bán không được vượt quá 1%.',
            'trading_sessions.regex' => 'Lịch phiên có dạng 09:00-11:30,13:00-14:45.',
            'price_interval_seconds.min' => 'Chu kỳ cập nhật giá tối thiểu là 5 giây.',
            'max_fill_per_tick.multiple_of' => 'Khối lượng khớp tối đa phải là bội số của 100.',
        ];
    }

    /** Chuyển dữ liệu form sang giá trị lưu trong market_settings. */
    public function settings(): array
    {
        $rate = fn ($percent) => rtrim(rtrim(number_format((float) $percent / 100, 6, '.', ''), '0'), '.') ?: '0';

        return [
            'market_mode' => (string) $this->input('market_mode'),
            'trading_sessions' => (string) $this->input('trading_sessions'),
            'price_interval_seconds' => (string) (int) $this->input('price_interval_seconds'),
            'snapshot_time' => (string) $this->input('snapshot_time'),
            'fee_rate' => $rate($this->input('fee_percent')),
            'sell_tax_rate' => $rate($this->input('tax_percent')),
            'initial_capital' => (string) (int) $this->input('initial_capital'),
            'max_fill_per_tick' => (string) (int) $this->input('max_fill_per_tick'),
            'price_volatility' => $rate($this->input('volatility_percent')),
        ];
    }

    private function sessionOrderRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            foreach (explode(',', (string) $value) as $range) {
                [$start, $end] = array_pad(explode('-', $range), 2, '');
                if ($start >= $end) {
                    $fail("Khoảng {$range}: giờ bắt đầu phải trước giờ kết thúc.");

                    return;
                }
            }
        };
    }
}
