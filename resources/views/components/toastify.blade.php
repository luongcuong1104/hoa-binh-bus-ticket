<!-- Compact & Clear Top-Right Toastify Notifications -->
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

<style>
    .toastify {
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif !important;
        background: #ffffff !important;
        color: #0f172a !important;
        border-radius: 14px !important;
        box-shadow: 0 16px 32px -6px rgba(15, 23, 42, 0.16), 0 4px 12px -2px rgba(15, 23, 42, 0.08) !important;
        padding: 12px 16px !important;
        min-width: 260px !important;
        max-width: 380px !important;
        z-index: 9999999 !important;
        position: fixed !important;
        border: 1.5px solid #e2e8f0 !important;
        overflow: hidden !important;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        opacity: 0;
        transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1) !important;
        transform: translateX(20px) scale(0.97) !important;
        cursor: default !important;
        text-shadow: none !important;
    }

    .toastify.on {
        opacity: 1 !important;
        transform: translateX(0) scale(1) !important;
    }

    html.dark .toastify {
        background: #1e293b !important;
        color: #f8fafc !important;
        border-color: #334155 !important;
    }

    .toastify.toast-type-success { border-color: #6ee7b7 !important; background: #f0fdf4 !important; }
    .toastify.toast-type-error   { border-color: #fda4af !important; background: #fff1f2 !important; }
    .toastify.toast-type-warning { border-color: #fcd34d !important; background: #fffbeb !important; }
    .toastify.toast-type-info    { border-color: #DFD9C8 !important; background: #F9F8F4 !important; }

    html.dark .toastify.toast-type-success { background: #064e3b !important; border-color: #10b981 !important; }
    html.dark .toastify.toast-type-error   { background: #4c0519 !important; border-color: #f43f5e !important; }
    html.dark .toastify.toast-type-warning { background: #451a03 !important; border-color: #f59e0b !important; }
    html.dark .toastify.toast-type-info    { background: #3b2d20 !important; border-color: #8C6D4F !important; }

    .toastify .toast-close {
        color: #64748b !important;
        font-size: 15px !important;
        line-height: 1 !important;
        padding: 4px 6px !important;
        border-radius: 8px !important;
        opacity: 0.7 !important;
        transition: all 0.15s ease !important;
        margin-left: 4px !important;
        cursor: pointer !important;
    }
    .toastify .toast-close:hover {
        color: #0f172a !important;
        opacity: 1 !important;
        background: rgba(15, 23, 42, 0.06) !important;
    }

    .toast-progress-bar {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 3px;
        width: 100%;
        transform-origin: left;
        animation: toastShrink linear forwards;
    }
    .toastify:hover .toast-progress-bar {
        animation-play-state: paused;
    }

    @keyframes toastShrink {
        from { transform: scaleX(1); }
        to   { transform: scaleX(0); }
    }
</style>

<script>
    window.simplifyToastText = function (raw) {
        if (!raw) return '';
        let text = String(raw).trim();
        if (text.includes('|')) {
            text = text.split('|')[0].trim();
        }
        const firstSentence = text.match(/^[^.!?\n]+[.!?]?/);
        if (firstSentence && text.length > 55) {
            text = firstSentence[0].trim();
        }
        if (text.length > 68) {
            text = text.slice(0, 65).trim() + '...';
        }
        return text;
    };

    window.showToast = function (message, type = 'info', duration = 3200) {
        if (!message) return;

        const shortMessage = window.simplifyToastText(message);

        let iconHtml = '<i class="fa-solid fa-info"></i>';
        let iconBg = '#5C4632';
        let progressColor = '#5C4632';
        let toastClass = 'toast-type-info';
        let textColor = '#5C4632';

        if (type === 'success') {
            iconHtml = '<i class="fa-solid fa-check"></i>';
            iconBg = '#10b981';
            progressColor = '#10b981';
            toastClass = 'toast-type-success';
            textColor = '#065f46';
        } else if (type === 'error' || type === 'danger') {
            iconHtml = '<i class="fa-solid fa-xmark"></i>';
            iconBg = '#e11d48';
            progressColor = '#e11d48';
            toastClass = 'toast-type-error';
            textColor = '#9f1239';
        } else if (type === 'warning') {
            iconHtml = '<i class="fa-solid fa-exclamation"></i>';
            iconBg = '#d97706';
            progressColor = '#d97706';
            toastClass = 'toast-type-warning';
            textColor = '#92400e';
        }

        const isDark = document.documentElement.classList.contains('dark');
        if (isDark) textColor = '#f8fafc';

        const htmlContent = `
            <div style="display: flex; align-items: center; gap: 12px; width: 100%;">
                <div style="width: 32px; height: 32px; border-radius: 9999px; background: ${iconBg}; color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 15px; box-shadow: 0 4px 10px -2px ${iconBg}66;">
                    ${iconHtml}
                </div>
                <div style="flex: 1; min-width: 0; font-size: 14.5px; font-weight: 700; color: ${textColor}; line-height: 1.35;">
                    ${shortMessage}
                </div>
            </div>
            <div class="toast-progress-bar" style="background: ${progressColor}; animation-duration: ${duration}ms;"></div>
        `;

        if (typeof Toastify === 'function') {
            Toastify({
                text: htmlContent,
                escapeMarkup: false,
                duration: duration,
                close: true,
                gravity: "top",
                position: "right",
                offset: { x: 16, y: 16 },
                stopOnFocus: true,
                className: toastClass
            }).showToast();
        }
    };

    window.toastSuccess = (msg, duration = 3000) => window.showToast(msg, 'success', duration);
    window.toastError = (msg, duration = 4000) => window.showToast(msg, 'error', duration);
    window.toastWarning = (msg, duration = 3500) => window.showToast(msg, 'warning', duration);
    window.toastInfo = (msg, duration = 3200) => window.showToast(msg, 'info', duration);

    document.addEventListener('DOMContentLoaded', function () {
        @if(session('success'))
            toastSuccess(@json(session('success')));
        @endif

        @if(session('error'))
            toastError(@json(session('error')));
        @endif

        @if(session('warning'))
            toastWarning(@json(session('warning')));
        @endif

        @if(session('info'))
            toastInfo(@json(session('info')));
        @endif

        @if(session('status') && !session('success'))
            @php
                $statusMsg = session('status');
                if ($statusMsg === 'verification-link-sent') {
                    $statusMsg = 'Đã gửi mã xác thực mới!';
                } elseif ($statusMsg === 'profile-updated') {
                    $statusMsg = 'Cập nhật hồ sơ thành công!';
                } elseif ($statusMsg === 'password-updated') {
                    $statusMsg = 'Đổi mật khẩu thành công!';
                }
            @endphp
            toastSuccess(@json($statusMsg));
        @endif

        @if(isset($errors) && $errors->any())
            toastError(@json($errors->first()), 4200);
        @endif
    });
</script>
