<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class TaiKhoanController extends Controller
{
    public function hienThiDangKy()
    {
        return view('dang-ky');
    }

    public function dangKy(Request $request)
    {
        $duLieu = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'email.unique' => 'Email đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Mật khẩu nhập lại không khớp.',
        ]);

        $user = new User();
        $user->name = $duLieu['name'];
        $user->email = $duLieu['email'];
        $user->password = Hash::make($duLieu['password']);
        $user->save();

        return redirect()->route('login')
            ->with('thong_bao', 'Đăng ký thành công. Vui lòng đăng nhập.');
    }

    public function hienThiDangNhap()
    {
        return view('dang-nhap');
    }

    public function dangNhap(Request $request)
    {
        $duLieu = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        if (Auth::attempt($duLieu)) {
            $request->session()->regenerate();

            return redirect()->intended('/')
                ->with('thong_bao', 'Đăng nhập thành công.');
        }

        return back()->withErrors([
            'email' => 'Email hoặc mật khẩu không chính xác.',
        ])->onlyInput('email');
    }

    public function dangXuat(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')
            ->with('thong_bao', 'Đăng xuất thành công.');
    }
}