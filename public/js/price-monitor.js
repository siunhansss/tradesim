// Chỉ làm mới vùng giám sát và lịch sử, giữ nguyên dữ liệu Admin đang nhập.
(() => {
    const root = document.getElementById('price-monitor');
    if (!root) return;
    const button = document.getElementById('refresh-monitor');
    const panel = document.getElementById('price-status');
    const history = document.getElementById('market-history');
    const warning = document.getElementById('monitor-error');
    let timer;
    let pending;

    async function refresh() {
        if (document.hidden || pending) return;
        clearTimeout(timer);
        const request = new AbortController();
        pending = request;
        button.disabled = true;
        const timeout = setTimeout(() => request.abort(), 10000);
        let retry = true;
        try {
            const response = await fetch(root.dataset.url, {
                credentials: 'same-origin', cache: 'no-store', signal: request.signal,
                headers: { Accept: 'application/json' },
            });
            if (response.status === 401 || response.status === 403 || response.redirected) {
                retry = false;
                throw new Error('unauthorized');
            }
            if (!response.ok) throw new Error('unavailable');
            const data = await response.json();
            if (request.signal.aborted || document.hidden) return;
            if (typeof data.panel !== 'string' || typeof data.history !== 'string') throw new Error('invalid');

            // Cả hai phần HTML do Blade dựng và escape ở route chỉ dành cho Admin.
            panel.innerHTML = data.panel;
            if (history.innerHTML !== data.history) history.innerHTML = data.history;
            document.getElementById('market-mode-label').textContent = data.market;
            document.getElementById('price-period').textContent = data.period;
            warning.hidden = true;
        } catch {
            if (document.hidden) return;
            warning.textContent = retry
                ? 'Chưa lấy được dữ liệu mới. Đang hiển thị kết quả cũ và sẽ tự thử lại.'
                : 'Phiên đăng nhập đã hết hoặc bạn không còn quyền truy cập. Hãy tải lại trang.';
            warning.hidden = false;
        } finally {
            clearTimeout(timeout);
            pending = null;
            button.disabled = false;
            if (!document.hidden && retry) timer = setTimeout(refresh, 5000);
        }
    }

    button.addEventListener('click', refresh);
    document.addEventListener('visibilitychange', () => {
        clearTimeout(timer);
        if (document.hidden) pending?.abort();
        else refresh();
    });
    if (!document.hidden) timer = setTimeout(refresh, 5000);
})();
