@if ($khach->email_verified_at !== null)
    <span class="nhan hoan_thanh">Đã xác minh email</span>
@else
    <span class="nhan cho_xac_nhan">Chưa xác minh email</span>
@endif
