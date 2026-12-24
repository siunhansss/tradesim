// Chạy từ thư mục gốc bằng node --test tests/Js/order-ticket.test.mjs (Node 22+).
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { createContext, runInContext } from 'node:vm';

const read = path => readFileSync(path, 'utf8');
const bladeScript = view => read('resources/views/' + view + '.blade.php').split('<script>')[1].split('</script>')[0];

// Dùng nguyên script của phiếu và bảng giá. Chỉ thay dữ liệu Blade, DOM và phản hồi HTTP.
function setup() {
    const elements = new Map();
    const element = id => {
        if (!elements.has(id)) elements.set(id, Object.assign(new EventTarget(), { dataset: {} }));
        return elements.get(id);
    };
    const form = element('order-ticket');
    const current = element('current');
    form.limit_price = { value: '26500', disabled: false };
    form.quantity = { value: '100' };
    form.type = { value: 'MP' };
    form.querySelector = selector => selector === '[data-current-price]' ? current : { value: 'buy' };
    form.closest = selector => selector === '[data-set-price]' ? current : null;

    const document = Object.assign(new EventTarget(), {
        documentElement: { getAttribute() {}, setAttribute() {} },
        getElementById: element, querySelectorAll: () => [],
    });
    const window = new EventTarget();
    let poll, quotes;
    const ctx = createContext({
        window, document, CustomEvent, Event,
        setInterval: handler => { poll = handler; },
        fetch: async () => ({ ok: true, json: async () => ({ stocks: quotes }) }),
    });
    runInContext(read('public/js/tradesim.js'), ctx);
    runInContext(bladeScript('market/_order-ticket')
        .replaceAll('{{ $stock->symbol }}', 'HPG')
        .replace('{{ $stock->last_price }}', '27000')
        .replace('{{ $feeRate }}', '0.0015').replace('{{ $taxRate }}', '0.001')
        .replace(/{{ .*?maxFillPerTick\(\) }}/, '100')
        .replace(/{{ .*?MAX_QUANTITY }}/, '1000000')
        .replace(/{{ .*?\$wallet.*? }}/, '100000000')
        .replace(/{{ .*?\$holding.*? }}/, '0'), ctx);
    runInContext(bladeScript('partials/live-prices')
        .replace('@json(array_values($symbols))', '["HPG"]')
        .replace("@json(route('market.live'))", "'/market/live'")
        .replace(/{{ .*? }}/, '30000'), ctx);
    return {
        form, element,
        quote: async price => {
            quotes = [{ symbol: 'HPG', last_price: price }, { symbol: 'FPT', last_price: 99900 }];
            await poll();
        },
        step: (price, direction) => {
            const input = Object.assign(new EventTarget(), {
                value: price, min: '1000', max: '100000', dataset: { stepFn: 'tsTickSize' },
            });
            const button = { dataset: { stepDir: direction }, closest: () => ({ querySelector: () => input }) };
            document.closest = selector => selector === '[data-step-dir]' ? button : null;
            document.dispatchEvent(new Event('click'));
            return input.value;
        },
    };
}

test('MP cập nhật tiền, phí và số lượng tối đa theo đúng mã', async () => {
    const { quote, element } = setup();
    assert.equal(element('ticket-total').textContent, '2.704.050 đ');
    await quote(27200);
    assert.equal(element('ticket-fee').textContent, '4.080 đ');
    assert.equal(element('ticket-total').textContent, '2.724.080 đ');
    await quote(28500);
    assert.equal(element('ticket-max').textContent, '3.500 cp');
});

test('LO giữ giá nhập đến khi chọn Giá hiện tại và làm tròn phí từng phần', async () => {
    const { form, quote, element } = setup();
    form.type.value = 'LO';
    await quote(27200);
    assert.equal(form.limit_price.value, '26500');
    form.dispatchEvent(new Event('click'));
    assert.equal(form.limit_price.value, '27200');
    form.quantity.value = '200';
    form.limit_price.value = '9910';
    form.dispatchEvent(new Event('input'));
    assert.equal(element('ticket-fee').textContent, '2.974 đ');
});

test('Tăng và giảm một bước là hai thao tác đảo nhau trên cả ba vùng giá', () => {
    const { step } = setup();
    let previous = 1000;
    while (previous < 100000) {
        const next = previous + (previous < 10000 ? 10 : previous < 50000 ? 50 : 100);
        assert.equal(step(previous, 1), next);
        assert.equal(step(next, -1), previous);
        previous = next;
    }
});
