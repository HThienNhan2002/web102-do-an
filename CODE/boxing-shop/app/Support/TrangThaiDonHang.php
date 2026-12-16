<?php

namespace App\Support;

final class TrangThaiDonHang
{
    public const TEN = [
        'cho_xac_nhan' => 'Chờ xác nhận',
        'da_xac_nhan' => 'Đã xác nhận',
        'dang_giao' => 'Đang giao',
        'hoan_thanh' => 'Hoàn thành',
        'da_huy' => 'Đã hủy',
    ];

    // Dùng chung cho danh sách lựa chọn trong form và kiểm tra ở controller.
    public const CHUYEN = [
        'cho_xac_nhan' => ['da_xac_nhan', 'da_huy'],
        'da_xac_nhan' => ['dang_giao', 'da_huy'],
        'dang_giao' => ['hoan_thanh'],
        'hoan_thanh' => [],
        'da_huy' => [],
    ];

    public static function ten(?string $ma): string
    {
        return self::TEN[$ma] ?? 'Chưa xác định';
    }
}
