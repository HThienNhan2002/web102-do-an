<?php

namespace App\Http\Controllers;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HoSoController extends Controller
{
    public function edit(Request $request): View
    {
        return view('ho-so', ['hoSo' => $request->user()]);
    }

    public function capNhat(Request $request): RedirectResponse
    {
        // Luôn lấy chủ hồ sơ từ phiên đăng nhập, kể cả khi biểu mẫu gửi thêm id.
        $hoSo = $request->user();
        $doiEmail = $request->input('email') !== $hoSo->email;

        $quyTac = [
            'name' => ['bail', 'required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'string', 'max:255', 'email', Rule::unique('users', 'email')->ignore($hoSo)],
            'dien_thoai' => ['bail', 'present', 'nullable', 'string', 'regex:/\A[0-9]{10}\z/'],
            'dia_chi' => ['bail', 'present', 'nullable', 'string', 'max:255'],
        ];

        if ($doiEmail) {
            $quyTac['current_password'] = ['bail', 'required', 'string', 'current_password'];
        }

        $duLieu = $request->validate($quyTac, [
            'name.required' => 'Nhập họ và tên.',
            'name.string' => 'Họ và tên phải là văn bản.',
            'name.max' => 'Họ và tên không được quá 100 ký tự.',
            'email.required' => 'Nhập email đăng nhập.',
            'email.string' => 'Nhập địa chỉ email hợp lệ.',
            'email.email' => 'Nhập địa chỉ email hợp lệ.',
            'email.max' => 'Email không được quá 255 ký tự.',
            'email.unique' => 'Email này đã được sử dụng.',
            'dien_thoai.present' => 'Thiếu ô số điện thoại. Hãy tải lại trang.',
            'dien_thoai.string' => 'Số điện thoại phải gồm đúng 10 chữ số.',
            'dien_thoai.regex' => 'Số điện thoại phải gồm đúng 10 chữ số.',
            'dia_chi.present' => 'Thiếu ô địa chỉ. Hãy tải lại trang.',
            'dia_chi.string' => 'Địa chỉ phải là văn bản.',
            'dia_chi.max' => 'Địa chỉ không được quá 255 ký tự.',
            'current_password.required' => 'Nhập mật khẩu hiện tại để đổi email.',
            'current_password.string' => 'Nhập mật khẩu hiện tại.',
            'current_password.current_password' => 'Mật khẩu hiện tại chưa đúng.',
        ]);

        // Chỉ ghi bốn trường hồ sơ. Thông tin trong từng đơn hàng được lưu riêng.
        $hoSo->name = $duLieu['name'];
        $hoSo->dien_thoai = $duLieu['dien_thoai'];
        $hoSo->dia_chi = $duLieu['dia_chi'];

        if ($doiEmail) {
            $hoSo->email = $duLieu['email'];
            $hoSo->email_verified_at = null;
        }

        try {
            $hoSo->saveOrFail();
        } catch (UniqueConstraintViolationException $e) {
            // Một tài khoản khác có thể vừa dùng email này sau lúc kiểm tra.
            throw ValidationException::withMessages(['email' => 'Email này đã được sử dụng.']);
        }

        return redirect()->route('ho-so.edit')->with('thong_bao', $doiEmail
            ? 'Đã lưu hồ sơ. Lần đăng nhập tiếp theo, hãy dùng email mới.'
            : 'Đã lưu hồ sơ.');
    }
}
