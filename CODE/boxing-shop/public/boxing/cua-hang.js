'use strict';

// Menu tài khoản vẫn mở được bằng thẻ details khi tắt JavaScript.
const taiKhoan = document.getElementById('tai-khoan');
if (taiKhoan) {
    document.addEventListener('click', (event) => {
        if (!taiKhoan.contains(event.target)) taiKhoan.open = false;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && taiKhoan.open) {
            taiKhoan.open = false;
            taiKhoan.querySelector('summary').focus();
        }
    });
}

// Giữ khung thẻ ổn định khi tệp ảnh chưa được chép sang máy khác.
function xuLyAnh(anh) {
    if (!anh.matches('img') || !anh.closest('.hinh')) return;
    const thayThe = document.createElement('span');
    thayThe.className = 'chua-co-anh';
    thayThe.textContent = 'Chưa tải được ảnh';
    anh.replaceWith(thayThe);
}
document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement) xuLyAnh(event.target);
}, true);
for (const anh of document.querySelectorAll('.hinh img')) {
    if (anh.complete && anh.naturalWidth === 0) xuLyAnh(anh);
}

const boLoc = document.getElementById('bo-loc');
if (boLoc && window.fetch && window.AbortController && window.DOMParser) {
    const ketQua = document.getElementById('ket-qua');
    const sapXep = document.getElementById('sap-xep');
    const tienDo = document.getElementById('tien-do');
    const loi = document.getElementById('loi-tim');
    let yeuCau = null;

    // Sắp xếp các thẻ trên trang, không đổi giá hoặc số lượng trong cơ sở dữ liệu.
    function xepLai() {
        const luoi = ketQua.querySelector('[data-luoi]');
        if (!luoi) return;
        const cacMau = Array.from(luoi.querySelectorAll('[data-san-pham]'));
        cacMau.sort((a, b) => {
            const x = a.dataset, y = b.dataset;
            if (sapXep.value === 'tang') return x.gia - y.gia || x.stt - y.stt;
            if (sapXep.value === 'giam') return y.gia - x.gia || x.stt - y.stt;
            if (sapXep.value === 'oz') return x.oz - y.oz || x.stt - y.stt;
            return x.stt - y.stt;
        });
        for (const mau of cacMau) luoi.append(mau);
    }

    function baoLoi(noiDung) {
        loi.textContent = noiDung;
        loi.hidden = false;
    }

    async function locSanPham() {
        // Nếu có hai lượt lọc liên tiếp, chỉ hiển thị kết quả mới nhất.
        if (yeuCau) yeuCau.abort();
        yeuCau = null;
        ketQua.setAttribute('aria-busy', 'false');
        loi.hidden = true;
        tienDo.textContent = '';
        if (!boLoc.reportValidity()) return;
        const duLieu = new FormData(boLoc);
        const tu = duLieu.get('gia_tu'), den = duLieu.get('gia_den');
        if (tu !== '' && den !== '' && Number(tu) > Number(den)) {
            baoLoi('Giá từ không được lớn hơn giá đến.');
            boLoc.elements.gia_den.focus();
            return;
        }

        const url = new URL(boLoc.action);
        for (const [ten, giaTri] of duLieu) {
            if (giaTri.trim() !== '') url.searchParams.set(ten, giaTri.trim());
        }

        const hienTai = new AbortController();
        yeuCau = hienTai;
        ketQua.setAttribute('aria-busy', 'true');
        tienDo.classList.remove('an');
        tienDo.textContent = 'Đang tìm sản phẩm…';
        try {
            // Nhờ chính controller hiện tại lọc, sau đó chỉ thay phần danh sách.
            const phanHoi = await fetch(url, {
                signal: hienTai.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
            });
            if (!phanHoi.ok) throw new Error();
            const html = await phanHoi.text();
            if (hienTai !== yeuCau) return;
            const trang = new DOMParser().parseFromString(html, 'text/html');
            const moi = trang.getElementById('ket-qua');
            if (!moi) throw new Error();
            ketQua.replaceChildren(...moi.childNodes);
            xepLai();
            const dem = ketQua.querySelector('[data-dem]');
            tienDo.classList.add('an');
            tienDo.textContent = dem ? dem.textContent : '';
            history.replaceState(null, '', url.href);
        } catch (e) {
            if (hienTai !== yeuCau) return;
            tienDo.textContent = '';
            baoLoi('Chưa thể tải danh sách. Hãy kiểm tra kết nối rồi lọc lại.');
        } finally {
            if (hienTai === yeuCau) {
                ketQua.setAttribute('aria-busy', 'false');
                yeuCau = null;
            }
        }
    }

    sapXep.closest('label').hidden = false;
    sapXep.addEventListener('change', xepLai);
    boLoc.addEventListener('submit', (event) => {
        event.preventDefault();
        locSanPham();
    });
    boLoc.elements.con_hang.addEventListener('change', locSanPham);
    const danhMucs = boLoc.querySelectorAll('input[name="danh_muc"]');
    for (const luaChon of danhMucs) {
        luaChon.addEventListener('change', locSanPham);
    }
    document.getElementById('san-pham').addEventListener('click', (event) => {
        const lienKet = event.target.closest('[data-xoa-loc]');
        if (!lienKet || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        for (const ten of ['tu_khoa', 'gia_tu', 'gia_den']) boLoc.elements[ten].value = '';
        boLoc.elements.con_hang.checked = false;
        for (const luaChon of danhMucs) luaChon.checked = luaChon.value === '';
        sapXep.value = 'mac-dinh';
        boLoc.elements.tu_khoa.focus({ preventScroll: true });
        locSanPham();
    });
    xepLai();
}
