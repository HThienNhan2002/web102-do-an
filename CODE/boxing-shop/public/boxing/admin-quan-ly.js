// Khi JavaScript bị tắt, tất cả liên kết vẫn hiện trong thanh điều hướng.
(() => {
    const nut = document.getElementById('nut-menu');
    const menu = document.getElementById('menu-admin');
    if (!nut || !menu) return;

    const manNho = window.matchMedia('(max-width: 920px)');
    function hienMenu(mo) {
        nut.hidden = !manNho.matches;
        menu.hidden = manNho.matches && !mo;
        nut.setAttribute('aria-expanded', String(!menu.hidden));
    }

    nut.addEventListener('click', () => hienMenu(menu.hidden));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !nut.hidden && !menu.hidden) {
            hienMenu(false);
            nut.focus();
        }
    });
    function doiKichThuoc() {
        const dangChon = menu.contains(document.activeElement);
        const dangBamNut = nut === document.activeElement;
        hienMenu(dangChon);
        if (dangBamNut && nut.hidden) {
            const link = menu.querySelector('[aria-current="page"]') || menu.querySelector('a');
            if (link) link.focus();
        }
    }
    if (manNho.addEventListener) manNho.addEventListener('change', doiKichThuoc);
    else manNho.addListener(doiKichThuoc);
    hienMenu(false);
})();

// Đến đúng mẫu sau khi đi từ danh sách sản phẩm sang trang quản lý danh mục.
(() => {
    if (!document.querySelector('.dm-admin')) return;
    function moMau() {
        if (!/^#mau-\d+$/.test(location.hash)) return;
        const mau = document.getElementById(location.hash.slice(1));
        if (!mau || !mau.matches('details.dm-san-pham')) return;
        mau.open = true;
        mau.scrollIntoView({block: 'start'});
    }
    moMau();
    window.addEventListener('hashchange', moMau);
})();

// Chỉ tạo ảnh xem trước trong trình duyệt. Máy chủ vẫn kiểm tra lại tệp khi lưu.
(() => {
    const truong = document.getElementById('hinh-anh');
    if (!truong) return;
    const anh = document.getElementById('anh-xem');
    const trong = document.getElementById('anh-trong');
    const bo = document.getElementById('bo-anh');
    const loi = document.getElementById('loi-anh');
    const cu = anh.getAttribute('src');
    let moi = null;

    function khoiPhuc() {
        if (moi) URL.revokeObjectURL(moi);
        moi = null;
        anh.hidden = !cu;
        if (cu) anh.src = cu;
        else anh.removeAttribute('src');
        trong.hidden = !!cu;
        bo.hidden = true;
        truong.setCustomValidity('');
        truong.removeAttribute('aria-invalid');
        loi.textContent = '';
    }

    function baoLoi(noiDung) {
        khoiPhuc();
        truong.setCustomValidity(noiDung);
        truong.setAttribute('aria-invalid', 'true');
        loi.textContent = noiDung;
        bo.hidden = false;
    }

    bo.addEventListener('click', () => {
        truong.value = '';
        khoiPhuc();
        truong.focus();
    });
    truong.addEventListener('change', () => {
        khoiPhuc();
        const tep = truong.files[0];
        if (!tep) return;
        if (tep.size > 2 * 1024 * 1024) {
            baoLoi('Dung lượng ảnh tối đa 2 MB.');
            return;
        }
        if (tep.type && !['image/jpeg', 'image/png', 'image/webp'].includes(tep.type)) {
            baoLoi('Chọn ảnh JPG, PNG hoặc WebP.');
            return;
        }
        moi = URL.createObjectURL(tep);
        anh.src = moi;
        anh.hidden = false;
        trong.hidden = true;
        bo.hidden = false;
    });
    anh.addEventListener('error', () => {
        if (moi && anh.getAttribute('src') === moi) {
            baoLoi('Không đọc được ảnh. Vui lòng chọn ảnh khác.');
        } else {
            anh.hidden = true;
            trong.hidden = false;
        }
    });
})();
