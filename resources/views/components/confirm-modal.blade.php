<!-- Global Action Confirmation Modal (Thêm / Sửa / Xóa / Cập nhật) -->
<div id="global-confirm-overlay" style="display: none; position: fixed; inset: 0; z-index: 9999998; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 16px;">
    <div id="global-confirm-box" style="background: #ffffff; border-radius: 20px; width: 100%; max-width: 400px; padding: 24px; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.28); border: 1px solid #e2e8f0; font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; transform: scale(0.96); transition: transform 0.18s ease;">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 14px;">
            <div id="global-confirm-icon-wrap" style="width: 44px; height: 44px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 19px; flex-shrink: 0; background: #F3F0E6; color: #5C4632;">
                <i id="global-confirm-icon" class="fa-solid fa-circle-question"></i>
            </div>
            <div>
                <h3 id="global-confirm-title" style="margin: 0; font-size: 16px; font-weight: 800; color: #0f172a; line-height: 1.25;">Xác nhận thao tác</h3>
                <p id="global-confirm-subtitle" style="margin: 2px 0 0 0; font-size: 12px; color: #64748b; font-weight: 500;">Vui lòng kiểm tra trước khi thực hiện</p>
            </div>
        </div>

        <p id="global-confirm-message" style="margin: 0 0 20px 0; font-size: 13.5px; color: #334155; line-height: 1.5; font-weight: 500; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px;">
            Bạn có chắc chắn muốn thực hiện thao tác này không?
        </p>

        <div style="display: flex; justify-content: flex-end; gap: 10px;">
            <button type="button" id="global-confirm-cancel" style="padding: 9px 18px; border-radius: 12px; background: #f1f5f9; color: #475569; font-size: 13px; font-weight: 700; border: none; cursor: pointer; transition: background 0.15s;">
                Hủy bỏ
            </button>
            <button type="button" id="global-confirm-ok" style="padding: 9px 20px; border-radius: 12px; background: #F3F0E6; color: #1E293B; font-size: 13px; font-weight: 800; border: 1px solid #DFD9C8; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 6px 14px -3px rgba(92, 70, 50, 0.2); transition: opacity 0.15s;">
                <i id="global-confirm-btn-icon" class="fa-solid fa-check"></i>
                <span id="global-confirm-btn-text">Xác nhận</span>
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const overlay = document.getElementById('global-confirm-overlay');
    const box = document.getElementById('global-confirm-box');
    const iconWrap = document.getElementById('global-confirm-icon-wrap');
    const iconEl = document.getElementById('global-confirm-icon');
    const titleEl = document.getElementById('global-confirm-title');
    const msgEl = document.getElementById('global-confirm-message');
    const cancelBtn = document.getElementById('global-confirm-cancel');
    const okBtn = document.getElementById('global-confirm-ok');
    const okBtnText = document.getElementById('global-confirm-btn-text');
    const okBtnIcon = document.getElementById('global-confirm-btn-icon');

    let pendingForm = null;
    let pendingSubmitter = null;

    function closeConfirm() {
        overlay.style.display = 'none';
        pendingForm = null;
        pendingSubmitter = null;
    }

    function openConfirm(config, form, submitter) {
        pendingForm = form;
        pendingSubmitter = submitter || null;

        titleEl.textContent = config.title;
        msgEl.textContent = config.message;
        okBtnText.textContent = config.btnText;
        iconEl.className = config.icon;
        okBtnIcon.className = config.btnIcon;

        if (config.variant === 'danger') {
            iconWrap.style.background = '#fff1f2';
            iconWrap.style.color = '#e11d48';
            okBtn.style.background = '#e11d48';
            okBtn.style.color = '#ffffff';
            okBtn.style.boxShadow = '0 6px 14px -3px rgba(225, 29, 72, 0.35)';
        } else if (config.variant === 'success') {
            iconWrap.style.background = '#ecfdf5';
            iconWrap.style.color = '#059669';
            okBtn.style.background = '#059669';
            okBtn.style.color = '#ffffff';
            okBtn.style.boxShadow = '0 6px 14px -3px rgba(5, 150, 105, 0.35)';
        } else {
            iconWrap.style.background = '#F3F0E6';
            iconWrap.style.color = '#5C4632';
            okBtn.style.background = '#F3F0E6';
            okBtn.style.color = '#1E293B';
            okBtn.style.boxShadow = '0 6px 14px -3px rgba(92, 70, 50, 0.22)';
        }

        overlay.style.display = 'flex';
        requestAnimationFrame(() => {
            box.style.transform = 'scale(1)';
            okBtn.focus();
        });
    }

    cancelBtn.addEventListener('click', closeConfirm);
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closeConfirm();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.style.display === 'flex') closeConfirm();
    });

    okBtn.addEventListener('click', function () {
        if (!pendingForm) return;
        const form = pendingForm;
        const submitter = pendingSubmitter;
        closeConfirm();

        form.dataset.confirmed = '1';
        if (submitter && submitter.name) {
            let tempInput = form.querySelector('input[data-temp-submitter="1"]');
            if (!tempInput) {
                tempInput = document.createElement('input');
                tempInput.type = 'hidden';
                tempInput.dataset.tempSubmitter = '1';
                form.appendChild(tempInput);
            }
            tempInput.name = submitter.name;
            tempInput.value = submitter.value;
        }
        form.submit();
    });

    function detectActionConfig(form, submitter) {
        const customMsg = (submitter && submitter.dataset.confirm) || form.dataset.confirm;
        const customTitle = (submitter && submitter.dataset.confirmTitle) || form.dataset.confirmTitle;
        const customVariant = (submitter && submitter.dataset.confirmVariant) || form.dataset.confirmVariant;

        const action = (form.getAttribute('action') || '').toLowerCase();
        const methodInput = form.querySelector('input[name="_method"]');
        const spoofMethod = methodInput ? methodInput.value.toUpperCase() : 'POST';
        const statusInput = form.querySelector('input[name="status"], select[name="payment_status"]');
        const statusVal = statusInput ? statusInput.value.toLowerCase() : '';
        const submitterVal = (submitter && submitter.value) ? submitter.value.toLowerCase() : '';

        if (customMsg) {
            const isDanger = customVariant === 'danger' || /xóa|hủy|khóa/i.test(customMsg);
            return {
                title: customTitle || (isDanger ? 'Xác nhận hủy / xóa' : 'Xác nhận thực hiện'),
                message: customMsg,
                btnText: isDanger ? 'Đồng ý' : 'Xác nhận',
                icon: isDanger ? 'fa-solid fa-triangle-exclamation' : 'fa-solid fa-circle-check',
                btnIcon: isDanger ? 'fa-solid fa-trash-can' : 'fa-solid fa-check',
                variant: customVariant || (isDanger ? 'danger' : 'primary')
            };
        }

        if (spoofMethod === 'DELETE' || statusVal === 'cancelled' || submitterVal === 'cancel' || action.includes('/cancel')) {
            return {
                title: 'Xác nhận xóa / hủy',
                message: 'Bạn có chắc chắn muốn xóa hoặc hủy mục này không?',
                btnText: 'Xác nhận xóa',
                icon: 'fa-solid fa-trash-can',
                btnIcon: 'fa-solid fa-trash-can',
                variant: 'danger'
            };
        }

        if (spoofMethod === 'PUT' || spoofMethod === 'PATCH' || action.includes('/status') || action.includes('/seat-template')) {
            return {
                title: 'Xác nhận cập nhật',
                message: 'Bạn có chắc chắn muốn lưu các thay đổi vừa chỉnh sửa?',
                btnText: 'Lưu thay đổi',
                icon: 'fa-solid fa-pen-to-square',
                btnIcon: 'fa-solid fa-floppy-disk',
                variant: 'primary'
            };
        }

        if (action.includes('ban-ve-quay') || action.includes('bookings/counter')) {
            return {
                title: 'Xác nhận xuất vé',
                message: 'Xác nhận thông tin hành khách và xuất vé cho các ghế đã chọn?',
                btnText: 'Xuất vé ngay',
                icon: 'fa-solid fa-ticket',
                btnIcon: 'fa-solid fa-print',
                variant: 'success'
            };
        }

        return {
            title: 'Xác nhận thêm mới',
            message: 'Bạn có chắc chắn muốn thêm mới thông tin này vào hệ thống?',
            btnText: 'Thêm mới',
            icon: 'fa-solid fa-circle-plus',
            btnIcon: 'fa-solid fa-check',
            variant: 'success'
        };
    }

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.confirmed === '1') return;

        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method !== 'POST') return;

        if (form.hasAttribute('data-no-confirm')) return;

        const submitter = e.submitter || null;
        if (submitter && submitter.hasAttribute('data-no-confirm')) return;

        // Bỏ qua các form đăng nhập, đăng ký, đăng xuất, xác thực email
        const action = (form.getAttribute('action') || '').toLowerCase();
        if (
            action.endsWith('/login') ||
            action.endsWith('/register') ||
            action.endsWith('/logout') ||
            action.includes('/email/verif') ||
            action.includes('/forgot-password') ||
            action.includes('/reset-password')
        ) {
            return;
        }

        // Bỏ qua các modal xóa/hành động đã là hộp thoại xác nhận sẵn có
        if (form.closest('[x-show="showDeleteModal"], [x-show="showActionModal"]')) {
            return;
        }

        // Trên giao diện khách hàng, chỉ bật modal xác nhận khi form/nút có data-confirm hoặc hủy/xóa
        const isAdminArea = window.location.pathname.startsWith('/admin');
        const hasExplicitConfirm = (submitter && submitter.dataset.confirm) || form.dataset.confirm;
        const methodInput = form.querySelector('input[name="_method"]');
        const spoofMethod = methodInput ? methodInput.value.toUpperCase() : 'POST';
        const isCustomerDestructive = spoofMethod === 'DELETE' || action.includes('/cancel') || (submitter && submitter.value === 'cancel');

        if (!isAdminArea && !hasExplicitConfirm && !isCustomerDestructive) {
            return;
        }

        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            e.preventDefault();
            return;
        }

        e.preventDefault();
        const config = detectActionConfig(form, submitter);
        openConfirm(config, form, submitter);
    }, true);
})();
</script>
