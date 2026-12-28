import './bootstrap';

import Alpine from 'alpinejs';
import flatpickr from 'flatpickr';
import { Vietnamese } from 'flatpickr/dist/l10n/vn.js';

window.Alpine = Alpine;

Alpine.start();

window.hbGoBack = function (fallbackUrl) {
    if (window.history.length > 1) {
        if (document.referrer) {
            try {
                if (new URL(document.referrer).origin !== window.location.origin) {
                    window.location.href = fallbackUrl;
                    return;
                }
            } catch {}
        }
        window.history.back();
        return;
    }
    window.location.href = fallbackUrl;
};

/**
 * Nâng cấp toàn bộ input[type="date"] & input[type="datetime-local"]
 * sang Flatpickr giao diện Xanh-Trắng-Hồng, hỗ trợ đồng bộ Alpine x-model.
 */
(function initSkyPinkDatePickers() {
    function enhanceDateInputs() {
        document.querySelectorAll('input[type="date"], input[type="datetime-local"], input[type="time"]').forEach((el) => {
            if (el._flatpickr || el.dataset.nativeDate === 'true' || el.dataset.nativeTime === 'true') return;

            const isTimeOnly = el.type === 'time';
            const isDateTime = el.type === 'datetime-local';
            const minDate = !isTimeOnly ? (el.getAttribute('min') || null) : null;
            const maxDate = !isTimeOnly ? (el.getAttribute('max') || null) : null;
            const initialValue = el.value;

            const fp = flatpickr(el, {
                locale: Vietnamese,
                noCalendar: isTimeOnly,
                enableTime: isDateTime || isTimeOnly,
                time_24hr: true,
                minuteIncrement: isTimeOnly ? 5 : 1,
                dateFormat: isTimeOnly ? 'H:i' : (isDateTime ? 'Y-m-d\\TH:i' : 'Y-m-d'),
                altInput: true,
                altFormat: isTimeOnly ? 'H:i' : (isDateTime ? 'H:i • d/m/Y' : 'd/m/Y'),
                defaultDate: initialValue || null,
                minDate: minDate,
                maxDate: maxDate,
                disableMobile: true,
                allowInput: false,
                onChange() {
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                },
                onReady(_selectedDates, _dateStr, instance) {
                    if (!instance.calendarContainer) return;

                    if (isTimeOnly) {
                        const header = document.createElement('div');
                        header.className = 'flex items-center justify-between px-3 py-2 bg-[#F3F0E6] border-b border-[#DFD9C8] text-[#5C4632] text-xs font-extrabold';
                        header.innerHTML = '<span class="flex items-center gap-1.5"><i class="fa-regular fa-clock text-[#5C4632]"></i><span>Chọn giờ (24h)</span></span><span class="text-[10px] font-bold text-[#5C4632]">HH : MM</span>';
                        instance.calendarContainer.prepend(header);

                        const footer = document.createElement('div');
                        footer.className = 'flex justify-end px-3 py-2 border-t border-[#DFD9C8] bg-[#F9F8F4]';
                        const okBtn = document.createElement('button');
                        okBtn.type = 'button';
                        okBtn.textContent = 'Xác nhận';
                        okBtn.className = 'px-3.5 py-1 rounded-lg bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] border border-[#DFD9C8] text-xs font-bold cursor-pointer';
                        okBtn.addEventListener('click', () => instance.close());
                        footer.appendChild(okBtn);
                        instance.calendarContainer.appendChild(footer);
                        return;
                    }

                    if (!isDateTime) return;
                    const footer = document.createElement('div');
                    footer.className = 'flex justify-end px-2 pb-1 pt-1.5 border-t border-[#DFD9C8] mt-1';
                    const okBtn = document.createElement('button');
                    okBtn.type = 'button';
                    okBtn.textContent = 'Xác nhận';
                    okBtn.className = 'px-3 py-1 rounded-lg bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] border border-[#DFD9C8] text-xs font-bold cursor-pointer';
                    okBtn.addEventListener('click', () => instance.close());
                    footer.appendChild(okBtn);
                    instance.calendarContainer.appendChild(footer);
                },
            });

            if (fp.altInput) {
                fp.altInput.style.cursor = 'pointer';
                if (el.placeholder) {
                    fp.altInput.placeholder = el.placeholder;
                } else {
                    fp.altInput.placeholder = isTimeOnly ? 'Chọn giờ' : (isDateTime ? 'Chọn giờ & ngày' : 'Chọn ngày');
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', enhanceDateInputs);
    } else {
        enhanceDateInputs();
    }
})();

/**
 * Tăng độ mượt thao tác:
 * 1. Thanh tiến trình chuyển trang (Top Loading Bar)
 * 2. Prefetch thông minh khi rê chuột vào liên kết nội bộ
 * 3. Chống bấm đúp (Double-submit guard) kèm trạng thái loading
 */
(function initSmoothExperience() {
    const prefetchedUrls = new Set();

    // Đồng bộ CSRF token giữa các tab đang mở để tránh lỗi 419 khi tab khác đăng nhập/đăng xuất
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    function applyCsrfToken(token) {
        if (!token) return;
        if (csrfMeta) csrfMeta.setAttribute('content', token);
        document.querySelectorAll('input[name="_token"]').forEach((input) => {
            input.value = token;
        });
    }
    if (csrfMeta && csrfMeta.content) {
        try {
            localStorage.setItem('app_csrf_token', csrfMeta.content);
        } catch {}
    }
    window.addEventListener('storage', (event) => {
        if (event.key === 'app_csrf_token' && event.newValue) {
            applyCsrfToken(event.newValue);
        }
    });
    window.addEventListener('focus', () => {
        try {
            const latestToken = localStorage.getItem('app_csrf_token');
            if (latestToken) applyCsrfToken(latestToken);
        } catch {}
    });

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
                'background-color:#F3F0E6',
                'box-shadow:0 0 8px rgba(243, 240, 230, 0.75)',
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
