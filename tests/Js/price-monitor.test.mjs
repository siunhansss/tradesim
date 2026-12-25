import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

function monitor() {
    const controls = new Map();
    const timers = new Map();
    const calls = [];
    const element = id => {
        if (!controls.has(id)) controls.set(id, new EventTarget());
        return controls.get(id);
    };
    const document = Object.assign(new EventTarget(), { getElementById: element });
    element('price-monitor').dataset = { url: '/admin/settings/monitor' };
    element('monitor-error').hidden = true;
    element('market-history').innerHTML = 'Lượt trước';
    element('price_interval_seconds').value = '17';
    runInNewContext(readFileSync('public/js/price-monitor.js', 'utf8'), {
        document, AbortController,
        setTimeout(fn, ms) { timers.set(fn, ms); return fn; },
        clearTimeout(fn) { timers.delete(fn); },
        fetch(url, options) {
            return new Promise((resolve, reject) => {
                calls.push({ url, options, resolve });
                options.signal.addEventListener('abort', () => reject(new Error('abort')));
            });
        },
    });
    function fire(delay) {
        const timer = [...timers.keys()].find(fn => timers.get(fn) === delay);
        assert.ok(timer);
        timers.delete(timer);
        return timer();
    }
    function visible(show) {
        document.hidden = !show;
        document.dispatchEvent(new Event('visibilitychange'));
    }
    return { calls, timers, element, fire, visible };
}

test('Làm mới đúng vùng, không sửa cấu hình đang nhập hoặc gửi yêu cầu chồng nhau', async () => {
    const { calls, timers, element, fire } = monitor();
    const poll = fire(5000);
    element('refresh-monitor').dispatchEvent(new Event('click'));
    assert.equal(calls.length, 1);
    assert.equal(calls[0].url, '/admin/settings/monitor');
    assert.equal(calls[0].options.cache, 'no-store');
    calls[0].resolve({ ok: true, json: async () => ({
        panel: 'Đang chạy', history: 'Tự động', market: 'Phiên đang mở', period: 5,
    }) });
    await poll;
    assert.equal(element('price-status').innerHTML, 'Đang chạy');
    assert.equal(element('market-history').innerHTML, 'Tự động');
    assert.equal(element('price-period').textContent, 5);
    assert.equal(element('price_interval_seconds').value, '17');
    assert.deepEqual([...timers.values()], [5000]);
});

test('Giữ kết quả khi mất kết nối, tạm dừng khi ẩn và ngừng hỏi khi hết quyền', async () => {
    const { calls, timers, element, fire, visible } = monitor();
    const poll = fire(5000);
    fire(10000);
    await poll;
    assert.equal(element('monitor-error').hidden, false);
    assert.equal(element('market-history').innerHTML, 'Lượt trước');
    assert.deepEqual([...timers.values()], [5000]);
    const loading = fire(5000);
    visible(false);
    await loading;
    assert.equal(timers.size, 0);
    visible(true);
    assert.equal(calls.length, 3);
    calls.at(-1).resolve({ ok: false, status: 403 });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(timers.size, 0);
    assert.match(element('monitor-error').textContent, /quyền/);
    assert.equal(element('market-history').innerHTML, 'Lượt trước');
});
