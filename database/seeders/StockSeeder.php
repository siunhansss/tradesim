<?php

namespace Database\Seeders;

use App\Models\Stock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * 20 mã mẫu. Giá tham chiếu là số liệu nhóm tự đặt để mô phỏng, không phải giá thị trường thật (BR-12).
 * Lịch sử giá 30 phiên được sinh ngẫu nhiên có hạt giống cố định để mọi máy ra cùng dữ liệu.
 */
class StockSeeder extends Seeder
{
    public const DESCRIPTIONS = [
        'VNM' => 'Doanh nghiệp đầu ngành sữa tại Việt Nam, sản xuất và kinh doanh sữa nước, sữa bột, sữa chua, nước giải khát cùng hệ thống trang trại bò sữa và mạng lưới phân phối rộng khắp trong nước và xuất khẩu.',
        'FPT' => 'Tập đoàn công nghệ thông tin và viễn thông hàng đầu Việt Nam, hoạt động trong ba trụ cột chính gồm công nghệ (xuất khẩu phần mềm, chuyển đổi số, AI), viễn thông và giáo dục.',
        'HPG' => 'Nhà sản xuất thép lớn nhất Việt Nam và khu vực Đông Nam Á, sở hữu chuỗi giá trị khép kín từ quặng sắt đến thép xây dựng, thép cuộn cán nóng (HRC) cùng các mảng nông nghiệp và bất động sản khu công nghiệp.',
        'VCB' => 'Ngân hàng thương mại hàng đầu Việt Nam có thế mạnh vượt trội về tài trợ thương mại, thanh toán quốc tế, ngoại hối, ngân hàng bán lẻ và chất lượng tài sản.',
        'MWG' => 'Doanh nghiệp bán lẻ đa ngành lớn tại Việt Nam, vận hành các chuỗi Thế Giới Di Động, Điện Máy Xanh, Bách Hóa Xanh và nhà thuốc An Khang.',
        'VIC' => 'Tập đoàn kinh tế tư nhân đa ngành hoạt động trọng tâm trong công nghệ – công nghiệp (VinFast), thương mại dịch vụ (Vinhomes, Vincom Retail, Vinpearl) và thiện nguyện xã hội.',
        'SSI' => 'Công ty chứng khoán lâu đời và có quy mô vốn hàng đầu thị trường Việt Nam, cung cấp dịch vụ môi giới, lưu ký, tư vấn tài chính doanh nghiệp, bảo lãnh phát hành và tự doanh.',
        'GAS' => 'Doanh nghiệp giữ vai trò chủ đạo trong thu gom, vận chuyển, chế biến và phân phối khí thiên nhiên, khí hóa lỏng (LPG) và LNG cho sản xuất điện, phân bón và công nghiệp.',
        'TCB' => 'Ngân hàng thương mại cổ phần tư nhân hàng đầu tại Việt Nam, nổi bật với tỷ lệ tiền gửi không kỳ hạn (CASA) cao, nền tảng ngân hàng số và hệ sinh thái khách hàng cá nhân, doanh nghiệp.',
        'MSN' => 'Tập đoàn tiêu dùng – bán lẻ tích hợp sở hữu hệ thống WinCommerce (WinMart/WinMart+), hàng tiêu dùng nhanh Masan Consumer, thịt mát MEATDeli và mảng vật liệu công nghệ cao.',
        'ACB' => 'Ngân hàng thương mại cổ phần bán lẻ hàng đầu Việt Nam, tập trung vào khách hàng cá nhân và doanh nghiệp vừa và nhỏ (SME) với chiến lược quản trị rủi ro thận trọng và tỷ lệ nợ xấu thấp.',
        'VHM' => 'Nhà phát triển bất động sản nhà ở và đại đô thị tích hợp quy mô lớn nhất Việt Nam, phát triển và vận hành các khu đô thị phức hợp hiện đại trên toàn quốc.',
        'PNJ' => 'Doanh nghiệp chế tác và bán lẻ trang sức vàng, bạc, đá quý hàng đầu Việt Nam với mạng lưới cửa hàng phủ rộng toàn quốc và năng lực thiết kế, sản xuất quy mô công nghiệp.',
        'REE' => 'Doanh nghiệp đa ngành hoạt động trong cơ điện công trình (M&E), sản xuất thiết bị điện lạnh, cho thuê văn phòng và đầu tư hạ tầng năng lượng – nước sạch (thủy điện, điện gió, điện mặt trời).',
        'DGC' => 'Doanh nghiệp sản xuất hóa chất công nghiệp hàng đầu Việt Nam, dẫn đầu về phốt pho vàng, axit photphoric, phân bón và hóa chất phục vụ ngành bán dẫn, nông nghiệp.',
        'POW' => 'Nhà sản xuất điện lớn thứ hai tại Việt Nam, vận hành các nhà máy điện khí, thủy điện và nhiệt điện than cung cấp điện năng cho hệ thống điện quốc gia.',
        'HDB' => 'Ngân hàng thương mại cổ phần phát triển mạnh ở mảng bán lẻ, tài chính tiêu dùng (HD Saison), nông nghiệp – nông thôn và tài trợ chuỗi giá trị doanh nghiệp.',
        'VJC' => 'Hãng hàng không thế hệ mới dẫn đầu thị phần vận tải hành khách nội địa và mạng bay quốc tế khu vực châu Á – Thái Bình Dương với mô hình chi phí tối ưu.',
        'KDH' => 'Nhà phát triển bất động sản uy tín tập trung tại TP.HCM, chuyên phát triển khu nhà ở thấp tầng, căn hộ và khu công nghiệp với quỹ đất sạch và pháp lý minh bạch.',
        'HAG' => 'Doanh nghiệp nông nghiệp quy mô lớn tập trung vào trồng trọt cây ăn trái (chuối, sầu riêng) và chăn nuôi theo mô hình nông nghiệp tuần hoàn.',
    ];

    /** Mô tả doanh nghiệp của một mã; null nếu mã mới thêm chưa có mô tả. */
    public static function description(string $symbol): ?string
    {
        return self::DESCRIPTIONS[$symbol] ?? null;
    }

    private const STOCKS = [
        ['VNM', 'CTCP Sữa Việt Nam', 'Thực phẩm', 61800],
        ['FPT', 'CTCP FPT', 'Công nghệ', 118500],
        ['HPG', 'CTCP Tập đoàn Hòa Phát', 'Thép', 26350],
        ['VCB', 'NH TMCP Ngoại thương Việt Nam', 'Ngân hàng', 89400],
        ['MWG', 'CTCP Đầu tư Thế Giới Di Động', 'Bán lẻ', 58200],
        ['VIC', 'Tập đoàn Vingroup', 'Bất động sản', 42150],
        ['SSI', 'CTCP Chứng khoán SSI', 'Chứng khoán', 31700],
        ['GAS', 'TCT Khí Việt Nam', 'Năng lượng', 69900],
        ['TCB', 'NH TMCP Kỹ Thương Việt Nam', 'Ngân hàng', 23450],
        ['MSN', 'CTCP Tập đoàn Masan', 'Tiêu dùng', 74300],
        ['ACB', 'NH TMCP Á Châu', 'Ngân hàng', 24800],
        ['VHM', 'CTCP Vinhomes', 'Bất động sản', 40500],
        ['PNJ', 'CTCP Vàng bạc Đá quý Phú Nhuận', 'Bán lẻ', 96200],
        ['REE', 'CTCP Cơ Điện Lạnh', 'Tiện ích', 67100],
        ['DGC', 'CTCP Tập đoàn Hóa chất Đức Giang', 'Hóa chất', 104000],
        ['POW', 'TCT Điện lực Dầu khí Việt Nam', 'Năng lượng', 12350],
        ['HDB', 'NH TMCP Phát triển TP.HCM', 'Ngân hàng', 27900],
        ['VJC', 'CTCP Hàng không VietJet', 'Hàng không', 102500],
        ['KDH', 'CTCP Đầu tư Kinh doanh Nhà Khang Điền', 'Bất động sản', 33600],
        ['HAG', 'CTCP Hoàng Anh Gia Lai', 'Nông nghiệp', 9870],
    ];

    public function run(): void
    {
        mt_srand(20261123);

        // 30 phiên gần nhất TRƯỚC hôm nay (bỏ thứ Bảy, Chủ nhật), để giá mẫu luôn nằm trong quá khứ.
        $tz = 'Asia/Ho_Chi_Minh';
        $days = [];
        $day = Carbon::now($tz)->startOfDay();
        while (count($days) < 30) {
            $day->subDay();
            if (! $day->isWeekend()) {
                $days[] = $day->copy();
            }
        }
        $days = array_reverse($days);

        foreach (self::STOCKS as [$symbol, $name, $industry, $reference]) {
            $price = $reference;
            $rows = [];
            foreach ($days as $session) {
                $band = Stock::priceBand($price);
                $next = $price * (1 + (mt_rand(-200, 200) / 10000));
                $next = (int) (round($next / Stock::tickSize((int) $next)) * Stock::tickSize((int) $next));
                $price = max($band['floor_price'], min($band['ceiling_price'], $next));
                $rows[] = [
                    'price' => $price,
                    'volume' => mt_rand(500, 20000) * 100,
                    'source' => 'Dữ liệu mẫu',
                    // Giá đóng cửa lúc 14:45 giờ Việt Nam, lưu theo UTC.
                    'recorded_at' => $session->copy()->setTime(14, 45)->utc(),
                ];
            }

            // Giá đóng cửa phiên gần nhất là giá tham chiếu của phiên hiện tại.
            $close = end($rows)['price'];
            $stock = Stock::query()->updateOrCreate(['symbol' => $symbol], [
                'name' => $name,
                'exchange' => 'HOSE',
                'industry' => $industry,
                'description' => self::description($symbol),
                'reference_price' => $close,
                ...Stock::priceBand($close),
                'last_price' => $close,
                'volume' => 0,
                'last_price_at' => end($rows)['recorded_at'],
                'price_source' => 'Dữ liệu mẫu',
                'status' => 'active',
            ]);
            $stock->prices()->delete();
            $stock->prices()->createMany($rows);
        }
    }
}
