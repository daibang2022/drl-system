<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Hiển thị trang đăng nhập
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Xử lý đăng nhập bằng USERNAME + PASSWORD
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required','string'],
            'password' => ['required','string'],
        ]);

        // (khuyến nghị) kiểm tra trạng thái tài khoản
        $user = User::where('username', $data['username'])->first();
        if (!$user || $user->status !== 'active') {
            return back()
                ->withErrors([
                    'username' => $user ? 'Tài khoản chưa kích hoạt' : 'Tài khoản hoặc mật khẩu không đúng',
                ])
                ->onlyInput('username');
        }

        // Đăng nhập: dùng trường "username" thay cho "email"
        if (! Auth::attempt(
            ['username' => $data['username'], 'password' => $data['password']],
            $request->boolean('remember')
        )) {
            return back()
                ->withErrors(['password' => 'Tài khoản hoặc mật khẩu không đúng'])
                ->onlyInput('username');
        }

        $request->session()->regenerate(); // chống session fixation
        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Đăng xuất
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
