import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/**
 * Tăng độ mượt thao tác:
 * 1. Thanh tiến trình chuyển trang (Top Loading Bar)
 * 2. Prefetch thông minh khi rê chuột vào liên kết nội bộ
 * 3. Chống bấm đúp (Double-submit guard) kèm trạng thái loading
 */
(function initSmoothExperience() {
    const isAdminArea = window.location.pathname.startsWith('/admin');
    const barColor = isAdminArea ? '#ea580c' : '#2563eb';
    const prefetchedUrls = new Set();

    function getProgressBar() {
        let bar = document.getElementById('app-top-progress-bar');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'app-top-progress-bar';
            bar.style.cssText = [
                'position:fixed',
                'top:0',
                'left:0',
                'height:3px',
                'width:0%',
                `background:${barColor}`,
                'box-shadow:0 0 8px ' + barColor + '80',
                'z-index:99999',
                'pointer-events:none',
                'opacity:0',
                'transition:width 0.28s cubic-bezier(0.22,1,0.36,1), opacity 0.2s ease',
            ].join(';');
            document.body.appendChild(bar);
        }
        return bar;
    }

    function startProgress() {
        const bar = getProgressBar();
        bar.style.opacity = '1';
        bar.style.width = '25%';
        requestAnimationFrame(() => {
            setTimeout(() => {
                if (bar.style.opacity === '1') {
                    bar.style.width = '78%';
                }
            }, 90);
        });
    }

    function resetProgress() {
        const bar = document.getElementById('app-top-progress-bar');
        if (!bar) return;
        bar.style.width = '100%';
        setTimeout(() => {
            bar.style.opacity = '0';
            setTimeout(() => {
                bar.style.width = '0%';
            }, 200);
        }, 120);
    }

    function shouldInterceptLink(anchor, event) {
        if (!anchor || event.defaultPrevented) return false;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return false;
        const href = anchor.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return false;
        if (anchor.hasAttribute('download') || (anchor.getAttribute('target') && anchor.getAttribute('target') !== '_self')) return false;
        try {
            const url = new URL(anchor.href, window.location.origin);
            return url.origin === window.location.origin && url.href !== window.location.href;
        } catch {
            return false;
        }
    }

    document.addEventListener('click', (event) => {
        const anchor = event.target.closest('a[href]');
        if (shouldInterceptLink(anchor, event)) {
            startProgress();
        }
    });

    // Smart hover prefetch (chỉ tải trước các trang GET an toàn)
    let hoverTimer = null;
    document.addEventListener('pointerenter', (event) => {
        const anchor = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!anchor || anchor.hasAttribute('data-no-prefetch')) return;
        const href = anchor.getAttribute('href');
        if (!href || href.startsWith('#') || href.includes('/logout') || href.includes('/print')) return;
        if (anchor.getAttribute('target') === '_blank') return;

        let targetUrl;
        try {
            targetUrl = new URL(anchor.href, window.location.origin);
        } catch {
            return;
        }
        if (targetUrl.origin !== window.location.origin || prefetchedUrls.has(targetUrl.href) || targetUrl.href === window.location.href) {
            return;
        }

        hoverTimer = setTimeout(() => {
            prefetchedUrls.add(targetUrl.href);
            const link = document.createElement('link');
            link.rel = 'prefetch';
            link.href = targetUrl.href;
            document.head.appendChild(link);
        }, 80);
    }, true);

    document.addEventListener('pointerleave', () => {
        if (hoverTimer) {
            clearTimeout(hoverTimer);
            hoverTimer = null;
        }
    }, true);

    // Chống gửi form trùng lặp + hiển thị trạng thái đang xử lý
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.hasAttribute('data-no-loading')) {
            return;
        }

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        startProgress();

        const submitBtn = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitBtn && submitBtn.tagName === 'BUTTON') {
            submitBtn.dataset.originalHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-75', 'cursor-wait');
            const icon = submitBtn.querySelector('i');
            if (icon) {
                icon.dataset.originalClass = icon.className;
                icon.className = 'fa-solid fa-spinner fa-spin';
            }
        }
    });

    // Khôi phục trạng thái nếu người dùng bấm nút Back của trình duyệt (bfcache)
    window.addEventListener('pageshow', () => {
        resetProgress();
        document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
            delete form.dataset.submitting;
            form.querySelectorAll('button[disabled]').forEach((btn) => {
                if (btn.dataset.originalHtml) {
                    btn.innerHTML = btn.dataset.originalHtml;
                    delete btn.dataset.originalHtml;
                }
                btn.disabled = false;
                btn.classList.remove('opacity-75', 'cursor-wait');
            });
        });
    });
})();
