'use strict';

(() => {
    // Bàn phím, nút cộng và nút trừ đều thay đổi cùng ô so_luong.
    for (const dem of document.querySelectorAll('[data-bo-dem]')) {
        const o = dem.querySelector('input');
        const giam = dem.querySelector('[data-giam]');
        const tang = dem.querySelector('[data-tang]');
        const min = Number(o.min);
        const max = Number(o.max);

        function doiNut() {
            giam.disabled = o.value !== '' && Number(o.value) <= min;
            tang.disabled = o.value !== '' && Number(o.value) >= max;
        }

        function thayDoi(buoc) {
            const so = Number(o.value);
            const moi = o.value !== '' && Number.isInteger(so) ? so + buoc : min;
            o.value = String(Math.min(max, Math.max(min, moi)));
            o.dispatchEvent(new Event('input', { bubbles: true }));
        }

        giam.addEventListener('click', () => thayDoi(-1));
        tang.addEventListener('click', () => thayDoi(1));
        o.addEventListener('input', doiNut);
        window.addEventListener('pageshow', doiNut);
        giam.hidden = tang.hidden = false;
        dem.classList.add('mh-san-sang');
        doiNut();
    }

    const chiTiet = document.querySelector('[data-tinh-tien]');
    if (chiTiet) {
        const o = chiTiet.querySelector('input[name="so_luong"]');
        const donGia = Number(chiTiet.dataset.donGia);
        const thanhTien = chiTiet.querySelector('[data-thanh-tien]');
        const them = chiTiet.querySelector('[data-them-gio]');
        const tinh = chiTiet.querySelector('[data-nut-tinh]');
        const tien = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 });

        function tinhTien() {
            const soDoi = Number(o.value);
            const hopLe = Number.isInteger(soDoi) && soDoi >= 1 && soDoi <= Number(o.max);
            them.disabled = !hopLe;
            thanhTien.classList.toggle('mh-sai', !hopLe);
            thanhTien.textContent = hopLe
                ? tien.format(soDoi * donGia) + ' đ'
                : 'Chọn từ 1 đến ' + o.max + ' đôi';
        }

        // Trình duyệt tắt JS vẫn còn nút GET để tính thành tiền trên máy chủ.
        o.addEventListener('input', tinhTien);
        window.addEventListener('pageshow', tinhTien);
        chiTiet.addEventListener('submit', (event) => {
            if (event.submitter === tinh) {
                event.preventDefault();
                tinhTien();
            }
        });
        tinhTien();
        tinh.hidden = true;
    }

    const gio = document.querySelector('[data-gio]');
    if (!gio) return;

    const cacDong = Array.from(gio.querySelectorAll('[data-dong]'));
    const nhac = gio.querySelector('[data-chua-luu]');
    const datHang = gio.querySelector('[data-dat-hang]');

    function kiemTraGio() {
        // Mỗi yêu cầu PATCH chỉ lưu một mẫu. Giữ tổng tiền do Laravel tính
        // và tránh làm mất thay đổi khi gửi biểu mẫu của mẫu khác.
        let dangSua = null;
        for (const dong of cacDong) {
            const o = dong.querySelector('input[name="so_luong"]');
            if (o && o.value !== o.defaultValue) {
                dangSua = dong;
                break;
            }
        }
        for (const dong of cacDong) {
            const sua = dong.querySelector('[data-sua]');
            if (sua) {
                sua.classList.toggle('mh-da-sua', dong === dangSua);
                sua.querySelector('[data-hoan]').hidden = dong !== dangSua;
            }
            dong.inert = dangSua !== null && dong !== dangSua;
        }
        nhac.hidden = !dangSua;
        if (datHang) datHang.hidden = !!dangSua;
    }

    for (const sua of gio.querySelectorAll('[data-sua]')) {
        const o = sua.querySelector('input[name="so_luong"]');
        sua.querySelector('[data-hoan] button').addEventListener('click', () => {
            o.value = o.defaultValue;
            o.dispatchEvent(new Event('input', { bubbles: true }));
            o.focus();
        });
    }

    gio.addEventListener('input', kiemTraGio);
    window.addEventListener('pageshow', kiemTraGio);
    kiemTraGio();
})();
