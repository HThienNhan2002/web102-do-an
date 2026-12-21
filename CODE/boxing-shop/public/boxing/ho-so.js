'use strict';

(() => {
    const form = document.querySelector('[data-hs-form]');
    if (!form) return;

    const email = form.elements.namedItem('email');
    const matKhau = form.elements.namedItem('current_password');
    const xacNhan = form.querySelector('[data-hs-xac-nhan]');

    // Nếu JavaScript bị tắt, ô vẫn hiện và controller vẫn kiểm tra mật khẩu khi cần.
    function capNhatXacNhan() {
        const doiEmail = email.value.trim() !== email.dataset.emailGoc;
        xacNhan.hidden = !doiEmail;
        matKhau.disabled = !doiEmail;
        matKhau.required = doiEmail;
        if (!doiEmail) matKhau.value = '';
    }

    email.addEventListener('input', capNhatXacNhan);
    email.addEventListener('change', capNhatXacNhan);
    window.addEventListener('pageshow', capNhatXacNhan);
    capNhatXacNhan();
})();
