// Dữ liệu là [giây Unix, giá đồng], đã sắp theo thời điểm rồi id ở máy chủ.
const VISIBLE = 60;
const WEEK = 7 * 86400;
const format = new Intl.NumberFormat('vi-VN').format;
const clock = new Intl.DateTimeFormat('vi-VN', {
    timeZone: 'Asia/Ho_Chi_Minh', hourCycle: 'h23', hour: '2-digit', minute: '2-digit', second: '2-digit',
});
const calendar = new Intl.DateTimeFormat('vi-VN', {
    timeZone: 'Asia/Ho_Chi_Minh', day: '2-digit', month: '2-digit', year: 'numeric',
});

// Phản hồi chứa lại giây cuối. Thay cả nhóm để giữ các mẫu trùng giây, kể cả khi giá bằng nhau.
export function mergeSamples(current, batch, limit) {
    if (!batch.length || batch.at(-1)[0] < current.at(-1)?.[0]) return current;
    const start = current.findIndex(([time]) => time >= batch[0][0]);
    const prefix = start < 0 ? current : current.slice(0, start);
    return prefix.concat(batch).slice(-limit - 1);
}

function bucket(time, seconds) {
    // UTC+7. Tuần bắt đầu sáng thứ Hai, mốc Unix là thứ Năm.
    const offset = 7 * 3600 + (seconds === WEEK ? 3 * 86400 : 0);
    return Math.floor((time + offset) / seconds) * seconds - offset;
}

export function candles(samples, seconds, limit) {
    const bars = [];
    for (const [time, price] of samples.slice(-limit)) {
        const start = bucket(time, seconds);
        const bar = bars.at(-1);
        if (bar && bar.time === start) {
            bar.high = Math.max(bar.high, price);
            bar.low = Math.min(bar.low, price);
            bar.close = price;
            bar.count++;
        } else {
            bars.push({ time: start, open: price, high: price, low: price, close: price, count: 1 });
        }
    }
    if (samples.length > limit && bucket(samples.at(-limit - 1)[0], seconds) === bars[0].time) {
        // Bỏ cây đầu bị cắt. Nếu chỉ còn một cây thì đánh dấu để người dùng biết giới hạn dữ liệu.
        if (bars.length > 1) bars.shift();
        else bars[0].partial = true;
    }
    return bars.slice(-VISIBLE);
}

function svgNode(parent, name, attributes, label) {
    const node = document.createElementNS('http://www.w3.org/2000/svg', name);
    for (const [key, value] of Object.entries(attributes)) node.setAttribute(key, value);
    if (label !== undefined) node.textContent = label;
    parent.append(node);
    return node;
}

function priceScale(points, reference, top, bottom) {
    const min = Math.min(reference, ...points.map(p => p.low));
    const max = Math.max(reference, ...points.map(p => p.high));
    const target = Math.max(1, (max - min || max * .01) / 5);
    const power = 10 ** Math.floor(Math.log10(target));
    const step = [1, 2, 2.5, 5, 10].map(n => n * power).find(n => n >= target && Number.isInteger(n));
    const lo = Math.max(0, Math.floor(min / step) * step - (min === max ? 2 * step : 0));
    const hi = Math.ceil(max / step) * step + (min === max ? 2 * step : 0);
    const ticks = [];
    for (let value = lo; value <= hi; value += step) ticks.push(value);
    return { ticks, y: value => bottom - (value - lo) / (hi - lo) * (bottom - top) };
}

function drawSeries(svg, points, reference, isCandle, seconds) {
    const width = svg.clientWidth;
    const height = svg.clientHeight;
    const top = 19, bottom = height - 35, left = 8;
    const { ticks, y } = priceScale(points, reference, top, bottom);
    const axisWidth = Math.max(64, format(ticks.at(-1)).length * 7 + 15);
    const right = width - axisWidth;
    const slot = (right - left) / Math.max(points.length, 5);
    const x = i => right - (points.length - i - .5) * slot;
    const last = points.at(-1);
    const lastY = y(last.close);
    const tone = value => value > 0 ? 'var(--px-up)' : value < 0 ? 'var(--px-down)' : 'var(--px-ref)';
    const line = (x1, y1, x2, y2, stroke, extra = {}) =>
        svgNode(svg, 'line', { x1, y1, x2, y2, stroke, ...extra });

    svg.replaceChildren();
    svg.setAttribute('viewBox', [0, 0, width, height].join(' '));
    for (const value of ticks) {
        line(left, y(value), right, y(value), 'var(--ts-border)');
        if (Math.abs(y(value) - lastY) > 16) {
            svgNode(svg, 'text', { x: width - 5, y: y(value) + 4, 'text-anchor': 'end', fill: 'currentColor' }, format(value));
        }
    }
    const stride = Math.max(1, Math.ceil(62 / slot));
    const lastDate = calendar.format(last.time * 1000);
    for (let i = points.length - 1; i >= 0; i -= stride) {
        const t = points[i].time * 1000;
        const day = calendar.format(t);
        const time = clock.format(t);
        const label = day !== lastDate || (isCandle && seconds >= 86400)
            ? day.slice(0, 5) : isCandle ? time.slice(0, 5) : time;
        const labelX = Math.max(left + 24, x(i));
        if (i + stride < points.length && x(i + stride) - labelX < 55) continue;
        svgNode(svg, 'text', { x: labelX, y: height - 7, fill: 'currentColor', 'text-anchor': 'middle' }, label);
    }

    line(left, y(reference), right, y(reference), 'var(--px-ref)', { 'stroke-dasharray': '5 4' });
    const current = isCandle ? tone(last.close - last.open) : 'var(--ts-primary)';
    line(left, lastY, right, lastY, current, { 'stroke-dasharray': '2 4', opacity: .65 });
    if (isCandle) {
        const bodyWidth = Math.min(20, Math.max(1.5, slot * .65));
        points.forEach((bar, i) => {
            const color = tone(bar.close - bar.open);
            const start = y(bar.open), end = y(bar.close);
            line(x(i), y(bar.high), x(i), y(bar.low), color, { 'stroke-width': 1.2 });
            const h = Math.max(1.6, Math.abs(end - start));
            svgNode(svg, 'rect', {
                x: x(i) - bodyWidth / 2, y: (start + end - h) / 2, width: bodyWidth, height: h,
                rx: .6, fill: color, class: 'candle-body',
            });
        });
    } else {
        const gradient = svgNode(svgNode(svg, 'defs', {}), 'linearGradient', { id: 'price-fill', x2: 0, y2: 1 });
        for (const [offset, opacity] of [[0, .2], [1, .015]]) {
            svgNode(gradient, 'stop', { offset, 'stop-color': current, 'stop-opacity': opacity });
        }
        const path = points.map((p, i) => (i ? 'L' : 'M') + x(i) + ' ' + y(p.close)).join(' ');
        svgNode(svg, 'path', {
            d: path + ' L' + x(points.length - 1) + ' ' + bottom + ' H' + x(0) + ' Z', fill: 'url(#price-fill)',
        });
        svgNode(svg, 'path', {
            d: path, fill: 'none', stroke: current, 'stroke-width': 2, 'stroke-linejoin': 'round', class: 'price-line',
        });
        svgNode(svg, 'circle', { cx: x(points.length - 1), cy: lastY, r: 3.5, fill: current });
    }
    svgNode(svg, 'rect', { x: right + 2, y: lastY - 10, width: axisWidth - 2, height: 20, rx: 4, fill: current });
    svgNode(svg, 'text', {
        x: right + axisWidth / 2 + 1, y: lastY + 4, 'text-anchor': 'middle', 'font-weight': 600,
        fill: 'var(--ts-surface)',
    }, format(last.close));

    const guide = line(0, top, 0, bottom, 'var(--ts-muted)', { 'stroke-dasharray': '3 3', visibility: 'hidden' });
    return {
        nearest: px => Math.min(points.length - 1, Math.max(0, Math.round((px - x(0)) / slot))),
        highlight(index) {
            guide.setAttribute('visibility', index == null ? 'hidden' : 'visible');
            if (index != null) guide.setAttribute('transform', 'translate(' + x(index) + ' 0)');
        },
    };
}

function mount(svg) {
    const root = svg.closest('.ts-price');
    const modes = root.querySelectorAll('[data-mode]');
    const frame = root.querySelector('#price-frame');
    const readout = root.querySelector('#price-readout');
    const note = root.querySelector('#chart-note');
    const stale = root.querySelector('#price-stale');
    const limit = Number(svg.dataset.limit);
    let reference = Number(svg.dataset.reference);
    let samples = JSON.parse(document.getElementById('price-samples').textContent);
    let mode = 'line', points = [], drawing, selected = null;
    try {
        if (localStorage.getItem('ts-price-mode') === 'candle') mode = 'candle';
        const saved = localStorage.getItem('ts-price-frame');
        if ([...frame.options].some(o => o.value === saved)) frame.value = saved;
    } catch { /* Trình duyệt chặn bộ nhớ cục bộ. */ }

    function inspect(index) {
        if (!drawing) return;
        selected = index;
        drawing.highlight(index);
        const p = points[index ?? points.length - 1];
        const time = document.createElement('time');
        time.dateTime = new Date(p.time * 1000).toISOString();
        time.textContent = calendar.format(p.time * 1000) + ' · ' + clock.format(p.time * 1000);
        readout.replaceChildren(time);
        const fields = mode === 'line' ? [['Giá', p.close]]
            : [['Mở', p.open], ['Cao', p.high], ['Thấp', p.low], ['Đóng', p.close]];
        for (const [label, value] of fields) {
            const span = document.createElement('span');
            const number = document.createElement('strong');
            number.textContent = format(value);
            span.append(label + ' ', number);
            readout.append(span);
        }
    }

    function render() {
        const isCandle = mode === 'candle';
        const seconds = Number(frame.value);
        const inspected = selected == null ? null : points[selected]?.time;
        points = isCandle ? candles(samples, seconds, limit)
            : samples.slice(-VISIBLE).map(([time, close]) => ({ time, low: close, high: close, close }));
        for (const button of modes) button.setAttribute('aria-pressed', String(button.dataset.mode === mode));
        root.querySelector('#frame-selector').hidden = !isCandle;
        root.querySelector('#candle-key').hidden = !isCandle;
        root.querySelector('#price-count').textContent = points.length + (isCandle ? ' nến' : ' điểm giá');
        svg.setAttribute('aria-label', (isCandle ? 'Biểu đồ nến Nhật ' : 'Biểu đồ đường ') + svg.dataset.symbol);
        svg.dataset.since = String(samples.at(-1)?.[0] ?? 0);
        let message = '';
        if (!points.length) message = 'Chưa có lịch sử giá. Biểu đồ sẽ hiện khi có dữ liệu đầu tiên.';
        else if (points[0].partial) message = 'Nến này chỉ gồm ' + limit + ' giá gần nhất. Chọn khung ngắn hơn để xem chi tiết.';
        else if (isCandle && points.every(p => p.count === 1)) {
            message = 'Mỗi nến hiện chỉ có một giá nên thân nến là nét ngang. Hãy chọn khung dài hơn để gộp thêm giá.';
        }
        note.hidden = !message;
        note.textContent = message;
        if (!points.length || svg.clientWidth < 110) {
            svg.replaceChildren();
            readout.replaceChildren();
            drawing = null;
            return;
        }
        drawing = drawSeries(svg, points, reference, isCandle, seconds);
        const index = points.findIndex(p => p.time === inspected);
        inspect(index < 0 ? null : index);
    }

    function switchView(next) {
        mode = next;
        selected = null;
        try {
            localStorage.setItem('ts-price-mode', mode);
            localStorage.setItem('ts-price-frame', frame.value);
        } catch { /* Vẫn cho chuyển biểu đồ nếu không thể lưu. */ }
        render();
    }

    for (const button of modes) button.addEventListener('click', () => switchView(button.dataset.mode));
    frame.addEventListener('change', () => switchView('candle'));
    const pointer = event => {
        if (drawing) inspect(drawing.nearest(event.clientX - svg.getBoundingClientRect().left));
    };
    svg.addEventListener('pointermove', pointer);
    svg.addEventListener('pointerdown', pointer);
    svg.addEventListener('pointerleave', event => { if (event.pointerType !== 'touch') inspect(null); });
    svg.addEventListener('blur', () => inspect(null));
    svg.addEventListener('keydown', event => {
        if (event.key === 'Escape') return inspect(null);
        if (!drawing || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        const next = (selected ?? points.length - 1) + (event.key === 'ArrowRight' ? 1 : -1);
        inspect(Math.max(0, Math.min(points.length - 1, next)));
    });
    document.addEventListener('ts:quote', ({ detail }) => {
        if (detail.symbol !== svg.dataset.symbol || !Array.isArray(detail.samples)) return;
        stale.hidden = !detail.stale;
        if (detail.stale) stale.textContent = 'Giá của ' + detail.symbol + ' đã cũ. Kiểm tra thời gian cập nhật gần nhất.';
        reference = detail.reference_price;
        samples = mergeSamples(samples, detail.samples, limit);
        render();
    });
    new ResizeObserver(render).observe(svg);
    render();
}

if (typeof document !== 'undefined') mount(document.getElementById('priceChart'));
