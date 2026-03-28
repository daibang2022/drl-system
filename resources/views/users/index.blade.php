@extends('layouts.app')
@section('title', 'Quản lý tài khoản')

{{-- Nếu layout của bạn dùng @yield('content') thì sửa thành @section('content') --}}
@section('full')
    <div class="container">
        {{-- Nút quay lại Dashboard --}}
        <div style="margin-bottom:12px">
            <a href="{{ route('dashboard') }}" style="display:inline-flex;align-items:center;gap:6px;
                                                          padding:6px 12px;border-radius:999px;
                                                          border:1px solid #e5e7eb;background:#f9fafb;
                                                          color:#111827;text-decoration:none;font-size:14px">
                ← Quay lại Dashboard
            </a>
        </div>

        <h2 style="margin:0 0 16px">Quản lý tài khoản</h2>

        {{-- Thanh tìm kiếm + nút thêm tài khoản --}}
        <div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:12px">
            <form method="GET" action="{{ route('users.index') }}">
                <input name="s" value="{{ request('s') }}" placeholder="Tìm tên / MSSV / username"
                    style="padding:8px 10px;border:1px solid #e5e7eb;border-radius:8px;width:260px">
            </form>

            @can('create', App\Models\User::class)
                <a href="#" class="btn"
                    style="background:#16a34a;color:#fff;border-radius:8px;padding:8px 12px;text-decoration:none">
                    + Thêm tài khoản
                </a>
            @endcan
        </div>

        {{-- Bảng danh sách tài khoản --}}
        <div style="overflow:auto;background:#fff;border-radius:10px;border:1px solid #e5e7eb">
            <table style="width:100%;border-collapse:collapse">
                <thead>
                    <tr style="background:#f8fafc">
                        <th style="text-align:left;padding:10px 12px">Tên</th>
                        <th style="text-align:left;padding:10px 12px">MSSV / Tên đăng nhập</th>
                        <th style="text-align:left;padding:10px 12px">Vai trò</th>
                        <th style="text-align:left;padding:10px 12px">Chức vụ</th>
                        <th style="text-align:left;padding:10px 12px">Đơn vị</th>
                        <th style="text-align:left;padding:10px 12px">Trạng thái</th>
                        <th style="text-align:left;padding:10px 12px">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        <tr>
                            {{-- Tên --}}
                            <td style="padding:10px 12px">
                                {{ $u->full_name ?? '—' }}
                            </td>

                            {{-- MSSV / username --}}
                            <td style="padding:10px 12px">
                                {{ $u->student_code ?? $u->username }}
                            </td>

                            {{-- Vai trò theo position_type_id --}}
                            <td style="padding:10px 12px">
                                @php
                                    $role = match ((int) $u->position_type_id) {
                                        4 => 'Đoàn trường',
                                        3 => 'Khoa',
                                        2 => 'Lớp/Chi đoàn',
                                        1 => 'Đoàn viên',
                                        default => '—',
                                    };
                                @endphp
                                {{ $role }}
                            </td>

                            {{-- Chức vụ --}}
                            <td style="padding:10px 12px">
                                {{ $u->position_name ?? '—' }}
                            </td>

                            {{-- Đơn vị: ưu tiên chi đoàn, nếu không có thì dùng khoa --}}
                            <td style="padding:10px 12px">
                                {{ $u->branch->name ?? $u->department->name ?? '—' }}
                            </td>

                            {{-- Trạng thái --}}
                            <td style="padding:10px 12px">
                                @if($u->status === 'active')
                                    <span
                                        style="background:#ecfdf5;color:#065f46;border-radius:999px;padding:4px 10px;font-weight:700">
                                        Hoạt động
                                    </span>
                                @else
                                    <span
                                        style="background:#fef2f2;color:#991b1b;border-radius:999px;padding:4px 10px;font-weight:700">
                                        Khóa
                                    </span>
                                @endif
                            </td>

                            {{-- Cột HÀNH ĐỘNG: chỉ có nút "Phân quyền" --}}
                            <td style="padding:10px 12px">
                                @if(auth()->check() && auth()->user()->position_type_id > $u->position_type_id)
                                    <a href="{{ route('users.role.edit', $u) }}" class="btn"
                                        style="background:#2563eb;color:#fff;text-decoration:none;padding:6px 10px;border-radius:8px">
                                        Phân quyền
                                    </a>
                                @else
                                    <span style="color:#9ca3af;font-size:12px">
                                        Không thể phân quyền
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:14px;color:#6b7280">
                                Không có dữ liệu
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Phân trang --}}
        <div style="margin-top:12px">
            {{ $users->withQueryString()->links() }}
        </div>
    </div>
@endsection