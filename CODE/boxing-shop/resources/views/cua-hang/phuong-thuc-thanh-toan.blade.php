@php
    $trucTuyen = old('phuong_thuc') === 'mo_phong';
    $tuChoi = old('ket_qua_mo_phong') === 'tu_choi';
@endphp
<fieldset class="tt-cach" id="thanh-toan">
    <legend>Phương thức thanh toán</legend>
    <label class="tt-chon">
        <input type="radio" name="phuong_thuc" value="cod" required @checked(!$trucTuyen)>
        <span>
            <strong>Thanh toán khi nhận hàng (COD)</strong>
            <small>Trả tiền hàng và phí giao hàng khi nhận găng.</small>
        </span>
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
            <rect x="2" y="5" width="20" height="14" rx="2"/>
            <circle cx="12" cy="12" r="3"/><path d="M6 12h.2M18 12h.2"/>
        </svg>
    </label>
    <label class="tt-chon">
        <input type="radio" name="phuong_thuc" value="mo_phong" @checked($trucTuyen)>
        <span>
            <strong>Thanh toán trực tuyến (mô phỏng)</strong>
            <small>Không cần thông tin thẻ. Không chuyển tiền thật.</small>
        </span>
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
            <rect x="2" y="4" width="20" height="16" rx="3"/><path d="M2 9h20M6 15h4"/>
        </svg>
    </label>
    <div class="tt-thu">
        <label for="ket-qua-mo-phong">Kết quả mô phỏng</label>
        <select id="ket-qua-mo-phong" name="ket_qua_mo_phong" aria-describedby="tt-goi-y">
            <option value="thanh_cong" @selected(!$tuChoi)>Thành công</option>
            <option value="tu_choi" @selected($tuChoi)>Bị từ chối</option>
        </select>
        <p id="tt-goi-y">Nếu giao dịch bị từ chối, giỏ hàng được giữ lại để bạn thử lại.</p>
    </div>
</fieldset>
