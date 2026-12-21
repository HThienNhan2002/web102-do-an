'use strict';

(() => {
    const vung = document.querySelector('[data-khu-ma]');
    if (!vung) return;

    const form = vung.closest('form');
    const oMa = vung.querySelector('[name="ma_nhap"]');
    const apDung = vung.querySelector('.mg-ap-dung');
    if (!form) return;

    // Tránh để Enter trong ô họ tên, điện thoại vô tình gửi nút áp dụng hoặc bỏ mã.
    form.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || event.isComposing || event.target.tagName !== 'INPUT') return;
        event.preventDefault();
        if (event.target === oMa && apDung) apDung.click();
    });

    // Cùng với nút đặt hàng, tạm khóa đổi mã khi có số đôi chưa được lưu.
    const gio = vung.closest('[data-gio]');
    if (gio) {
        const nut = vung.querySelector('button');
        const khoaKhiSua = () => {
            const dangSua = Array.from(gio.querySelectorAll('[data-sua] input[name="so_luong"]'))
                .some((o) => o.value !== o.defaultValue);
            nut.disabled = dangSua;
            if (oMa) oMa.disabled = dangSua;
        };
        gio.addEventListener('input', khoaKhiSua);
        window.addEventListener('pageshow', khoaKhiSua);
        khoaKhiSua();
    }
})();
