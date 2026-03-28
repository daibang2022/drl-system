<?php

namespace App\Http\Controllers;

use App\Models\SystemLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /* ---------- LOGIN ---------- */
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $req)
    {
        $data = $req->validate([
            'username' => ['required','string','max:50'],
            'password' => ['required','string','max:255'],
            'remember' => ['nullable','boolean'],
        ]);

        $user = User::where('username', $data['username'])->first();

        if (!$user) {
            $this->writeLog(null, 'login', 'auth', 'Sai username', $req, 'failed');
            return back()->withErrors(['username' => 'Tài khoản hoặc mật khẩu không đúng'])->withInput();
        }

        // Nếu model không có isActive(), fallback sang cột status
        $isActive = method_exists($user, 'isActive') ? $user->isActive() : ($user->status ?? 'inactive') === 'active';
        if (!$isActive) {
            $this->writeLog($user->id, 'login', 'auth', 'Tài khoản chưa kích hoạt', $req, 'failed');
            return back()->withErrors(['username' => 'Tài khoản chưa được kích hoạt'])->withInput();
        }

        $remember = (bool) ($data['remember'] ?? false);

        if (Auth::attempt(['username' => $data['username'], 'password' => $data['password']], $remember)) {
            $req->session()->regenerate();
            $this->writeLog($user->id, 'login', 'auth', 'Đăng nhập thành công', $req, 'success');
            return redirect()->intended(route('dashboard'));
        }

        $this->writeLog($user->id, 'login', 'auth', 'Sai mật khẩu', $req, 'failed');
        return back()->withErrors(['password' => 'Tài khoản hoặc mật khẩu không đúng'])->withInput();
    }

    /* ---------- REGISTER ---------- */
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $req)
    {
        $data = $req->validate([
            'username'      => ['required','string','alpha_dash','min:4','max:50', Rule::unique('user','username')],
            'full_name'     => ['required','string','max:100'],
            'email'         => ['nullable','email','max:100', Rule::unique('user','email')],
            'student_code'  => ['nullable','string','max:20', Rule::unique('user','student_code')],
            'password'      => ['required','confirmed', Password::min(8)->letters()->numbers()->symbols()],
        ],[
            'username.unique'    => 'Tên đăng nhập đã tồn tại',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp',
        ]);

        // Giá trị mặc định
        $data['role'] = 'user';
        $data['status'] = 'active';
        $data['student_code'] = $data['student_code'] ?? strtoupper($data['username']);
        $data['position_type_id'] = $data['position_type_id'] ?? 1; // nếu có cột này
        $data['password'] = bcrypt($data['password']); // nếu Model đã có mutator thì bỏ dòng này

        $user = User::create($data);

        Auth::login($user);
        $req->session()->regenerate();

        $this->writeLog($user->id, 'register', 'auth', 'Đăng ký thành công', $req, 'success');

        return redirect()->intended(route('dashboard'))->with('success','Đăng ký thành công!');
    }

    /* ---------- LOGOUT ---------- */
    public function logout(Request $req)
    {
        $uid = optional(Auth::user())->id;
        Auth::logout();
        $req->session()->invalidate();
        $req->session()->regenerateToken();
        $this->writeLog($uid, 'logout', 'auth', 'Đăng xuất', $req, 'success');
        return redirect()->route('login');
    }

    /* ---------- HELPER ---------- */
    private function writeLog($userId, $action, $module, $desc, Request $req, $status='success')
    {
        // Đảm bảo bảng/Model SystemLog có các cột tương ứng
        SystemLog::create([
            'user_id'    => $userId,
            'action'     => $action,
            'module'     => $module,
            'description'=> $desc,
            'ip_address' => $req->ip(),
            'user_agent' => (string) $req->userAgent(),
            'status'     => $status,
            'created_at' => now(),
        ]);
    }
}
