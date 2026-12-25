import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';
import { candles, mergeSamples } from '../../public/js/price-chart.js';

test('Tính đủ bốn giá, giữ đúng thứ tự mẫu cùng giây và bỏ qua phút trống', () => {
    const prices = [[0, 101], [5, 110], [25, 95], [25, 99], [59, 103], [120, 107]];
    assert.deepEqual(candles(prices, 60, 720), [
        { time: 0, open: 101, high: 110, low: 95, close: 103, count: 5 },
        { time: 120, open: 107, high: 107, low: 107, close: 107, count: 1 },
    ]);
    assert.equal(candles(prices, 300, 720)[0].close, 107);
    assert.deepEqual(candles([], 60, 720), []);
});

test('Lấy bù sau khi ẩn tab, cùng giây không nhân đôi, nến cũ được cập nhật trước khi sang nến mới', () => {
    const initial = [[10, 100], [15, 104]];
    const response = [[15, 104], [15, 105], [20, 97], [60, 106]];
    const merged = mergeSamples(initial, response, 720);
    assert.deepEqual(merged, [[10, 100], ...response]);
    assert.deepEqual(mergeSamples(merged, response, 720), merged);
    assert.deepEqual(mergeSamples(merged, initial, 720), merged);
    assert.deepEqual(mergeSamples(merged, [], 720), merged);
    const [first, next] = candles(merged, 60, 720);
    assert.deepEqual([first.open, first.high, first.low, first.close, next.open], [100, 105, 97, 97, 106]);
});

test('Giới hạn bộ nhớ, số nến và loại nến đầu bị cắt giữa chừng', () => {
    const batch = Array.from({ length: 800 }, (_, i) => [i * 60, i]);
    const merged = mergeSamples([], batch, 720);
    assert.equal(merged.length, 721);
    const bars = candles(merged, 60, 720);
    assert.equal(bars.length, 60);
    assert.equal(bars[0].open, 740);
    assert.deepEqual(candles([[10, 100], [15, 98], [60, 107]], 60, 2).map(p => p.open), [107]);
    assert.equal(candles([[10, 100], [15, 98], [20, 99]], 60, 2)[0].partial, true);
});

test('Ngày và tuần bắt đầu lúc 00:00 giờ Việt Nam, tuần bắt đầu thứ Hai', () => {
    const monday = Date.parse('2026-12-21T00:00:00+07:00') / 1000;
    const prices = [[monday - 1, 120], [monday, 99], [monday + 86400, 102]];
    assert.equal(candles(prices, 86400, 720).length, 3);
    const weeks = candles(prices, 7 * 86400, 720);
    assert.equal(weeks.length, 2);
    assert.equal(weeks[1].time, monday);
    assert.equal(weeks[1].close, 102);
});

test('Bộ hẹn giờ đổi theo cấu hình, giữ một lịch, bỏ phản hồi cũ và lấy bù khi hiện tab', async () => {
    const source = readFileSync('resources/views/partials/live-prices.blade.php', 'utf8').split('<script>')[1]
        .split('</script>')[0].replace('@json(array_values($symbols))', '["HPG"]')
        .replace("@json(route('market.live'))", "'/market/live'").replace(/{{ .*? }}/, '30000');
    const chart = { dataset: { symbol: 'HPG', since: '123' } };
    const document = Object.assign(new EventTarget(), {
        getElementById: id => id === 'priceChart' ? chart : null,
        querySelectorAll: () => [],
    });
    const received = [], timers = new Map(), pending = [];
    document.addEventListener('ts:quote', e => received.push(e.detail.last_price));
    runInNewContext(source, {
        document, CustomEvent,
        setInterval: (fn, delay) => { timers.set(delay, fn); return delay; },
        clearInterval: id => timers.delete(id),
        fetch: url => new Promise(resolve => pending.push({ url, reply: (price, interval) => resolve({
            ok: true, json: async () => ({ stocks: [{ symbol: 'HPG', last_price: price }], interval_seconds: interval }),
        }) })),
    });
    const first = timers.get(30000)();
    assert.equal(pending[0].url, '/market/live?symbols=HPG&chart_since=123');
    pending[0].reply(100, 5);
    await first;
    assert.deepEqual([...timers.keys()], [5000]);
    document.hidden = true;
    await timers.get(5000)();
    assert.equal(pending.length, 1);
    document.hidden = false;
    document.dispatchEvent(new Event('visibilitychange'));
    assert.equal(pending.length, 2);
    const latest = timers.get(5000)();
    pending[2].reply(105, 45);
    await latest;
    pending[1].reply(102, 30);
    await new Promise(resolve => setImmediate(resolve));
    assert.deepEqual(received, [100, 105]);
    assert.deepEqual([...timers.keys()], [45000]);
});
