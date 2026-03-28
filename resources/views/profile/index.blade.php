@extends('layouts.app')
@section('title', 'Thông tin cá nhân')

@section('full')
    <div style="max-width:75vh;margin:0 auto;padding:20px 24px;background:#f6f7f9">

        @php
            /** @var \App\Models\User $user */
            $departmentName = optional($user->department)->name;   // Liên chi đoàn
            $branchName = optional($user->branch)->name;       // Chi đoàn
        @endphp

        <div style="
                                                        display:grid;
                                                        grid-template-columns: minmax(0,1fr) minmax(0,2fr);
                                                        gap:20px;
                                                    ">

            {{-- CỘT TRÁI: Thông tin cá nhân + Đổi mật khẩu --}}
            <div style="display:flex;flex-direction:column;gap:16px">

                {{-- Thông tin cá nhân --}}
                <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb">
                    <div style="padding:12px 16px;border-bottom:1px solid #e5e7eb;font-weight:700">
                        Thông tin cá nhân
                    </div>

                    <form method="POST" action="{{ route('profile.update') }}" style="padding:16px">
                        @csrf
                        @method('PUT')

                        {{-- Họ tên --}}
                        <div style="margin-bottom:10px">
                            <label style="display:block;font-size:14px;font-weight:600;margin-bottom:4px">
                                Họ tên
                            </label>
                            <input type="text" name="full_name" value="{{ old('full_name', $user->full_name) }}"
                                style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d1d5db">
                            @error('full_name')
                                <div style="color:#b91c1c;font-size:12px;margin-top:4px">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- MSSV --}}
                        <div style="margin-bottom:10px">
                            <label style="display:block;font-size:14px;font-weight:600;margin-bottom:4px">
                                MSSV
                            </label>
                            <input type="text" name="student_code" value="{{ old('student_code', $user->student_code) }}"
                                style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d1d5db">
                            @error('student_code')
                                <div style="color:#b91c1c;font-size:12px;margin-top:4px">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Liên chi đoàn (tự lấy theo department) --}}
                        <div style="margin-bottom:10px">
                            <label style="display:block;font-size:14px;font-weight:600;margin-bottom:4px">
                                Liên chi đoàn
                            </label>
                            <input type="text" value="{{ $departmentName }}" readonly
                                style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d1d5db;background:#f9fafb">
                            <div style="font-size:12px;color:#6b7280;margin-top:4px">
                                Trường tự gán theo khoa (department) – không chỉnh sửa tại đây.
                            </div>
                        </div>

                        {{-- Chi đoàn --}}
                        <div style="margin-bottom:10px">
                            <label style="display:block;font-size:14px;font-weight:600;margin-bottom:4px">
                                Chi đoàn
                            </label>
                            <input type="text" name="branch_name" value="{{ old('branch_name', $branchName) }}" readonly
                                style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d1d5db">
                            <div style="font-size:12px;color:#6b7280;margin-top:4px">
                                Trường tự gán theo Lớp (branch) – không chỉnh sửa tại đây.
                            </div>

                            @error('branch_name')
                                <div style="color:#b91c1c;font-size:12px;margin-top:4px">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Chức vụ --}}
                        <div style="margin-bottom:12px">
                            <label style="display:block;font-size:14px;font-weight:600;margin-bottom:4px">
                                Chức vụ
                            </label>
                            <input type="text" value="{{ $user->position_name ?? '—' }}" readonly
                                style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d1d5db;background:#f9fafb">
                            <div style="font-size:12px;color:#6b7280;margin-top:4px">
                                Chức vụ trong tổ chức đoàn. Liên hệ quản trị viên để thay đổi.
                            </div>
                        </div>

                        <button type="submit" class="btn"
                            style="margin-top:4px;background:#15803d;color:#fff;border-radius:8px;padding:8px 14px">
                            Lưu thay đổi
                        </button>
                    </form>
                </div>

                {{-- Đổi mật khẩu --}}
                <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb">
                    <div style="padding:12px 16px;border-bottom:1px solid #e5e7eb;font-weight:700">
                        Đổi mật khẩu
                    </div>

                    <form method="POST" action="{{ route('profile.password.update') }}" style="padding:16px">
                        @csrf
                        @method('PUT')

                        <div style="margin-bottom:10px">
                            <label style="display:block;font-size:14px;font-weight:600;margin-bottom:4px">
                                Mật khẩu hiện tại
                            </label>
                            <input type="password" name="current_password"
                                style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d1d5db">
                            @error('current_password')
                                <div style="color:#b91c1c;font-size:12px;margin-top:4px">{{ $message }}</div>
                            @enderror
                        </div>

                        <div style="margin-bottom:10px">
                            <label style="display:block;font-size:14px;font-weight:600;margin-bottom:4px">
                                Mật khẩu mới
                            </label>
                            <input type="password" name="password"
                                style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d1d5db">
                            @error('password')
                                <div style="color:#b91c1c;font-size:12px;margin-top:4px">{{ $message }}</div>
                            @enderror
                        </div>

                        <div style="margin-bottom:12px">
                            <label style="display:block;font-size:14px;font-weight:600;margin-bottom:4px">
                                Nhập lại mật khẩu mới
                            </label>
                            <input type="password" name="password_confirmation"
                                style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d1d5db">
                        </div>

                        <button type="submit" class="btn"
                            style="margin-top:4px;background:#15803d;color:#fff;border-radius:8px;padding:8px 14px">
                            Đổi mật khẩu
                        </button>
                    </form>
                </div>
            </div>

            {{-- CỘT PHẢI: Lịch sử đánh giá các kỳ trước --}}
            <div style="max-width:200vh">
                <div
                    style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;height:100%;display:flex;flex-direction:column">
                    <div style="padding:12px 16px;border-bottom:1px solid #e5e7eb;font-weight:700">
                        Lịch sử đánh giá các kỳ trước
                    </div>

                    <div style="flex:1;padding:12px 16px">
                        <div style="overflow-x:auto">
                            <table style="width:100%;border-collapse:collapse;font-size:14px">
                                <thead>
                                    <tr style="background:#f9fafb">
                                        <th style="text-align:left;padding:8px 10px">Năm học / Học kỳ</th>
                                        <th style="text-align:center;padding:8px 10px;width:80px">GPA</th>
                                        <th style="text-align:center;padding:8px 10px;width:100px">Điểm cuối</th>
                                        <th style="text-align:left;padding:8px 10px;width:140px">Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($histories as $h)
                                        @php
                                            // Get GPA from first assessment of this period
                                            $gpa = \App\Models\StudentSelfAssessment::where('user_id', $user->id)
                                                ->where('assessment_period_id', $h->period->id)
                                                ->whereNotNull('gpa')
                                                ->value('gpa');
                                        @endphp
                                        <tr>
                                            <td style="padding:8px 10px;border-top:1px solid #f3f4f6">
                                                {{ $h->period->academic_year }} / HK{{ $h->period->semester }}
                                            </td>
                                            <td
                                                style="padding:8px 10px;border-top:1px solid #f3f4f6;text-align:center;font-weight:600;color:#2563eb">
                                                {{ $gpa ? number_format($gpa, 2) : '-' }}
                                            </td>
                                            <td style="padding:8px 10px;border-top:1px solid #f3f4f6;text-align:center">
                                                {{ $h->final_total }}
                                            </td>
                                            <td style="padding:8px 10px;border-top:1px solid #f3f4f6">
                                                @if($h->classification)
                                                    <span style="font-weight:600">{{ $h->classification }}</span>
                                                @else
                                                    {{ $h->status }}
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" style="padding:10px;color:#6b7280;border-top:1px solid #f3f4f6">
                                                Chưa có dữ liệu kỳ trước.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div style="margin-top:8px;font-size:12px;color:#6b7280">
                            (Bảng này chỉ đọc, không chỉnh sửa)
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection