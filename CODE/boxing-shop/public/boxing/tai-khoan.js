'use strict';

(() => {
    const form = document.querySelector('[data-tk-form]');
    if (!form) return;

    for (const khung of form.querySelectorAll('[data-tk-mat-khau]')) {
        const o = khung.querySelector('input');
        const nut = khung.querySelector('[data-tk-hien]');
        const ten = o.name === 'password' ? 'mật khẩu' : 'mật khẩu nhập lại';

        function hienMatKhau(hien) {
            o.type = hien ? 'text' : 'password';
            nut.setAttribute('aria-label', (hien ? 'Ẩn ' : 'Hiện ') + ten);
        }

        nut.hidden = false;
        nut.addEventListener('click', () => hienMatKhau(o.type === 'password'));
        window.addEventListener('pagehide', () => hienMatKhau(false));
        form.addEventListener('submit', () => hienMatKhau(false));
    }

    const matKhau = form.elements.namedItem('password');
    const nhapLai = form.elements.namedItem('password_confirmation');
    const canhBao = form.querySelector('#tk-khong-khop');
    if (!matKhau || !nhapLai || !canhBao) return;

    // Chỉ nhắc sau khi người dùng nhập xong hoặc gửi biểu mẫu.
    let daKiemTra = false;
    function kiemTra() {
        const sai = nhapLai.value !== '' && nhapLai.value !== matKhau.value;
        const hienLoi = daKiemTra && sai;
        nhapLai.setCustomValidity(sai ? canhBao.textContent.trim() : '');
        canhBao.hidden = !hienLoi;
        if (hienLoi) {
            nhapLai.setAttribute('aria-invalid', 'true');
            nhapLai.setAttribute('aria-describedby', canhBao.id);
        } else if (nhapLai.getAttribute('aria-describedby') === canhBao.id) {
            nhapLai.removeAttribute('aria-invalid');
            nhapLai.removeAttribute('aria-describedby');
        }
    }

    function hienKetQua() {
        daKiemTra = true;
        kiemTra();
    }

    matKhau.addEventListener('input', kiemTra);
    nhapLai.addEventListener('input', kiemTra);
    nhapLai.addEventListener('blur', hienKetQua);
    nhapLai.addEventListener('invalid', hienKetQua);
    window.addEventListener('pageshow', kiemTra);
    kiemTra();
})();
