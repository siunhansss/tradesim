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
    // Trình duyệt quay lại trang từ bộ nhớ đệm: mở khóa lại các nút.
    window.addEventListener('pageshow', (e) => {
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
        const step = Number(typeof input.dataset.stepFn === 'string' && window[input.dataset.stepFn]
            ? window[input.dataset.stepFn](Number(input.value || 0))
            : input.step || 1);
        const min = input.min !== '' ? Number(input.min) : -Infinity;
        const max = input.max !== '' ? Number(input.max) : Infinity;
        let value = Number(input.value || 0) + Number(btn.dataset.stepDir) * step;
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
        const row = e.target.closest('tr[data-href]');
        if (!row || e.target.closest('a, button, input, select, form, label')) return;
        if (e.ctrlKey || e.metaKey) window.open(row.dataset.href, '_blank');
        else window.location.href = row.dataset.href;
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
