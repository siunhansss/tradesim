/*
 * TradeSim – hành vi giao diện dùng chung (không cần build).
 * - Chế độ sáng/tối (lưu trên trình duyệt).
 * - Toast thông báo tự ẩn.
 * - data-confirm: hỏi xác nhận trước khi gửi form nguy hiểm.
 * - Khóa nút gửi khi đang xử lý, tránh bấm hai lần.
 * - Ô số có nút +/- (data-stepper).
 * - Ô tìm mã nhanh ở thanh trên.
 * - Dòng bảng bấm được (tr[data-href]).
 */
(function () {
    'use strict';

    const root = document.documentElement;
    const store = {
        get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* bỏ qua */ } },
    };

    // ---------- Sáng/tối ----------
    function applyTheme(theme) {
        root.setAttribute('data-bs-theme', theme);
        document.querySelectorAll('[data-theme-icon]').forEach((i) => {
            i.className = theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
        });
        document.dispatchEvent(new CustomEvent('ts:theme', { detail: theme }));
    }
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-theme-toggle]');
        if (!btn) return;
        const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        store.set('ts-theme', next);
        applyTheme(next);
    });
    applyTheme(root.getAttribute('data-bs-theme') || 'light');

    // ---------- Thu gọn / mở rộng menu bên ----------
    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-sidebar-toggle]')) return;
        const collapsed = root.classList.toggle('ts-collapsed');
        store.set('ts-sidebar', collapsed ? 'collapsed' : 'expanded');
        // Biểu đồ vẽ lại theo bề rộng mới.
        setTimeout(() => window.dispatchEvent(new Event('resize')), 220);
    });

    // Menu đang thu gọn: bấm icon mục cha thì mở rộng menu và mở luôn nhóm đó.
    document.addEventListener('click', (e) => {
        const parent = e.target.closest('.ts-nav-parent');
        if (!parent || !root.classList.contains('ts-collapsed') || window.innerWidth < 992) return;
        e.preventDefault();
        e.stopPropagation();
        root.classList.remove('ts-collapsed');
        store.set('ts-sidebar', 'expanded');
        const target = document.querySelector(parent.dataset.bsTarget);
        if (target && window.bootstrap) bootstrap.Collapse.getOrCreateInstance(target, { toggle: false }).show();
        setTimeout(() => window.dispatchEvent(new Event('resize')), 220);
    }, true);

    // ---------- Toast ----------
    function closeToast(el) {
        el.classList.add('hide');
        setTimeout(() => el.remove(), 260);
    }
    document.querySelectorAll('.ts-toast').forEach((el) => {
        const delay = Number(el.dataset.delay || 6000);
        if (delay > 0) setTimeout(() => closeToast(el), delay);
        el.querySelector('.btn-close')?.addEventListener('click', () => closeToast(el));
    });

    // ---------- Xác nhận và khóa nút gửi ----------
    document.addEventListener('submit', (e) => {
        const form = e.target;
        const msg = form.dataset.confirm;
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
            return;
        }
        if (form.dataset.noLock !== undefined || form.method.toLowerCase() === 'get') return;
        // Khóa sau khi trình duyệt đã chấp nhận gửi form.
        setTimeout(() => {
            form.querySelectorAll('button[type=submit], button:not([type])').forEach((b) => {
                if (b.disabled) return;
                b.disabled = true;
                if (!b.querySelector('.spinner-border')) {
                    b.insertAdjacentHTML('afterbegin', '<span class="spinner-border" aria-hidden="true"></span>');
                }
            });
        }, 0);
    });
    // Trình duyệt quay lại trang từ bộ nhớ đệm: mở khóa lại các nút và xóa trạng thái mã vừa nhấp.
    window.addEventListener('pageshow', (e) => {
        document.querySelectorAll('.ts-symbol.ts-clicked').forEach((el) => el.classList.remove('ts-clicked'));
        document.querySelectorAll('tr.ts-row-clicked').forEach((el) => el.classList.remove('ts-row-clicked'));
        if (!e.persisted) return;
        document.querySelectorAll('button[disabled] .spinner-border').forEach((s) => {
            s.parentElement.disabled = false;
            s.remove();
        });
    });

    // ---------- Ô số có nút +/- ----------
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-step-dir]');
        if (!btn) return;
        const wrap = btn.closest('.ts-stepper');
        const input = wrap?.querySelector('input');
        if (!input || input.disabled) return;
        const direction = Number(btn.dataset.stepDir);
        const current = Number(input.value || 0);
        // Tại ranh giới 10.000 và 50.000, bước giảm thuộc vùng giá ngay bên dưới.
        const step = Number(typeof input.dataset.stepFn === 'string' && window[input.dataset.stepFn]
            ? window[input.dataset.stepFn](direction < 0 ? current - 1 : current)
            : input.step || 1);
        const min = input.min !== '' ? Number(input.min) : -Infinity;
        const max = input.max !== '' ? Number(input.max) : Infinity;
        let value = current + direction * step;
        value = Math.min(max, Math.max(min, Math.round(value / step) * step));
        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });

    // ---------- Tìm mã nhanh ----------
    document.querySelectorAll('[data-symbol-search]').forEach((form) => {
        const input = form.querySelector('input');
        const base = form.dataset.symbolSearch;
        const symbols = new Set();
        const list = document.getElementById('ts-symbols');
        let loaded = false;
        // Tải danh sách mã lần đầu người dùng chạm vào ô tìm kiếm (hoặc ô mã ở bộ lọc).
        function loadSymbols() {
            if (loaded || !list) return;
            loaded = true;
            fetch(list.dataset.src, { headers: { Accept: 'application/json' } })
                .then((r) => r.json())
                .then((items) => {
                    list.innerHTML = '';
                    items.forEach((it) => {
                        symbols.add(it.symbol);
                        const o = document.createElement('option');
                        o.value = it.symbol;
                        o.label = it.name;
                        list.appendChild(o);
                    });
                })
                .catch(() => { loaded = false; });
        }
        document.addEventListener('focusin', (e) => { if (e.target.getAttribute && e.target.getAttribute('list') === 'ts-symbols') loadSymbols(); });
        form.addEventListener('submit', (e) => {
            const v = (input.value || '').trim().toUpperCase().split(' ')[0];
            if (symbols.has(v)) {
                e.preventDefault();
                window.location.href = base.replace(/\/$/, '') + '/' + encodeURIComponent(v);
            }
        });
        input.addEventListener('input', () => {
            const v = (input.value || '').trim().toUpperCase().split(' ')[0];
            if (symbols.has(v) && input.value.includes(' ')) form.requestSubmit();
        });
        // Phím tắt "/" để tìm mã.
        document.addEventListener('keydown', (e) => {
            if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) {
                e.preventDefault();
                input.focus();
            }
        });
    });

    // ---------- Dòng bảng bấm được ----------
    document.addEventListener('click', (e) => {
        const symbolLink = e.target.closest('a.ts-symbol');
        if (symbolLink) {
            document.querySelectorAll('.ts-symbol.ts-clicked').forEach((el) => el.classList.remove('ts-clicked'));
            symbolLink.classList.add('ts-clicked');
            return;
        }
        const row = e.target.closest('tr[data-href]');
        if (!row || e.target.closest('a, button, input, select, form, label')) return;
        document.querySelectorAll('tr.ts-row-clicked').forEach((el) => el.classList.remove('ts-row-clicked'));
        row.classList.add('ts-row-clicked');
        if (e.ctrlKey || e.metaKey) window.open(row.dataset.href, '_blank');
        else window.location.href = row.dataset.href;
    });

    // ---------- Nút sao theo dõi trên bảng giá ----------
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-watch-toggle]');
        if (!form) return;
        e.preventDefault();
        const btn = form.querySelector('.ts-star-btn');
        if (!btn || btn.disabled) return;
        const currentlyWatching = form.dataset.watching === '1';
        const token = document.querySelector('meta[name="csrf-token"]')?.content || form.querySelector('input[name="_token"]')?.value || '';
        btn.disabled = true;
        try {
            const res = await fetch(currentlyWatching ? form.dataset.destroyUrl : form.dataset.storeUrl, {
                method: currentlyWatching ? 'DELETE' : 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: currentlyWatching ? undefined : JSON.stringify({ stock_id: Number(form.dataset.stockId) }),
            });
            if (!res.ok) throw new Error(res.status);
            const data = await res.json();
            const next = Boolean(data.watching);
            document.querySelectorAll('form[data-watch-toggle][data-stock-id="' + form.dataset.stockId + '"]').forEach((f) => {
                f.dataset.watching = next ? '1' : '0';
                f.action = next ? f.dataset.destroyUrl : f.dataset.storeUrl;
                let methodInput = f.querySelector('input[name="_method"]');
                if (next && !methodInput) {
                    methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    methodInput.value = 'DELETE';
                    f.prepend(methodInput);
                } else if (!next && methodInput) {
                    methodInput.remove();
                }
                const b = f.querySelector('.ts-star-btn');
                if (b) {
                    b.classList.toggle('is-watching', next);
                    b.setAttribute('aria-pressed', next ? 'true' : 'false');
                    b.title = next ? 'Bỏ theo dõi' : 'Thêm vào theo dõi';
                    const icon = b.querySelector('i');
                    if (icon) icon.className = next ? 'bi bi-star-fill' : 'bi bi-star';
                }
            });
        } catch (err) {
            form.submit();
        } finally {
            btn.disabled = false;
        }
    });

    // ---------- Chuyển trang nhỏ trên bảng Diễn biến thị trường ----------
    document.addEventListener('click', (e) => {
        const dot = e.target.closest('[data-board-dot]');
        if (!dot) return;
        const card = dot.closest('[data-board-card]');
        if (!card) return;
        const target = dot.dataset.boardDot;
        card.querySelectorAll('[data-board-pane]').forEach((p) => {
            p.classList.toggle('is-active', p.dataset.boardPane === target);
        });
        card.querySelectorAll('[data-board-dot]').forEach((d) => {
            const active = d === dot;
            d.classList.toggle('is-active', active);
            d.setAttribute('aria-selected', active ? 'true' : 'false');
        });
    });

    // ---------- Hiện/ẩn mật khẩu ----------
    document.querySelectorAll('input[type=password]').forEach((input) => {
        const wrap = document.createElement('div');
        wrap.className = 'ts-pw';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ts-pw-toggle';
        btn.setAttribute('aria-label', 'Hiện mật khẩu');
        btn.innerHTML = '<i class="bi bi-eye"></i>';
        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        });
        wrap.appendChild(btn);
        // Giữ thông báo lỗi ngay dưới ô nhập.
        const fb = wrap.nextElementSibling;
        if (fb && fb.classList.contains('invalid-feedback') && input.classList.contains('is-invalid')) fb.classList.add('d-block');
    });

    // ---------- Chart.js: màu theo chế độ sáng/tối ----------
    window.tsChartColors = function () {
        const css = getComputedStyle(root);
        return {
            text: css.getPropertyValue('--ts-muted').trim(),
            grid: css.getPropertyValue('--ts-border').trim(),
            primary: css.getPropertyValue('--ts-primary').trim(),
            ref: css.getPropertyValue('--px-ref').trim(),
        };
    };
    window.tsChartDefaults = function () {
        if (!window.Chart) return;
        const c = window.tsChartColors();
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.color = c.text;
        Chart.defaults.borderColor = c.grid;
        Chart.defaults.animation.duration = 350;
    };
})();
