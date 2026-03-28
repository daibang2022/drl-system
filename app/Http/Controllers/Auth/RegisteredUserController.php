<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;              // <--- THÊM DÒNG NÀY
use Illuminate\Validation\Rules\Password;   // vẫn giữ để dùng Password::min(...)
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Hiển thị trang đăng ký
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Xử lý submit đăng ký
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username'     => ['required','string','alpha_dash','min:4','max:50', Rule::unique('user','username')],
            'full_name'    => ['required','string','max:100'],
            'email'        => ['nullable','email','max:100', Rule::unique('user','email')],
            'student_code' => ['nullable','string','max:20'],
            'password'     => ['required','confirmed', Password::min(8)->letters()->numbers()->symbols()],
        ]);

        $user = User::create([
            'username'         => $validated['username'],
            'full_name'        => $validated['full_name'],
            'email'            => $validated['email'] ?? null,
            'student_code'     => $validated['student_code'] ?? null,
            'role'             => 'user',
            'position_type_id' => 4,
            'status'           => 'active',
            'password'         => Hash::make($validated['password']),
        ]);

        event(new Registered($user));
        Auth::login($user);

        return redirect()->intended(route('dashboard'));
    }
}
