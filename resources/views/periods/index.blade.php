@extends('layouts.app')

@section('title', 'Quản lý kỳ học')

@push('styles')
    <style>
        .page-wrap {
            max-width: 980px;
            margin: 0 auto;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 13px;
        }

        .page-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 18px;
            color: #212529;
        }

        /* Card */
        .card {
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            margin-bottom: 18px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .04);
        }

        .card-header {
            padding: 8px 14px;
            border-bottom: 1px solid #dee2e6;
            background: #f8f9fa;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .card-body {
            padding: 14px;
        }

        /* Form */
        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 8px;
        }

        .form-group {
            flex: 1 1 0;
            min-width: 220px;
            margin-bottom: 8px;
        }

        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 4px;
            color: #495057;
            font-size: 12px;
        }

        .form-control,
        .form-select {
            display: block;
            width: 100%;
            padding: 6px 8px;
            border-radius: 4px;
            border: 1px solid #ced4da;
            font-size: 13px;
            line-height: 1.4;
        }

        /* Giới hạn chiều cao dropdown và cho phép cuộn */
        .form-select {
            max-height: 200px;
            overflow-y: auto;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border-radius: 4px;
            border: 1px solid transparent;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
        }

        .btn-primary:hover {
            background: #0b5ed7;
            border-color: #0b5ed7;
        }

        .btn-warning {
            background: #fd7e14;
            border-color: #fd7e14;
            color: #fff;
        }

        .btn-warning:hover {
            background: #e96b06;
            border-color: #e96b06;
        }

        .btn-danger {
            background: #dc3545;
            border-color: #dc3545;
            color: #fff;
        }

        .btn-danger:hover {
            background: #c82333;
            border-color: #c82333;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        thead th {
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            padding: 8px 10px;
            text-align: left;
            color: #495057;
        }

        tbody td {
            padding: 8px 10px;
            border-top: 1px solid #dee2e6;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #f5f5f5;
        }

        /* Badge trạng thái */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }

        .badge-open {
            background: #e9f7ef;
            color: #198754;
        }

        .badge-closed {
            background: #fdecea;
            color: #dc3545;
        }

        .badge-upcoming {
            background: #fff3cd;
            color: #856404;
        }

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
            }
        }
    </style>
@endpush

@section('content')
    <div class="page-wrap">

        {{-- Tiêu đề --}}
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
            <div class="page-title" style="margin-bottom: 0;">Quản lý kỳ học</div>
            <a href="{{ route('dashboard') }}" class="btn" style="background: #6c757d; color: white;">
                ← Quay lại Dashboard
            </a>
        </div>

        {{-- Card: Tạo kỳ học mới --}}
        <div class="card">
            <div class="card-header">
                <span>📅</span> Tạo kỳ học mới
            </div>
            <div class="card-body">
                {{-- Hiển thị lỗi validation --}}
                @if($errors->any())
                    <div
                        style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 12px;">
                        <strong>⚠️ Lỗi:</strong> {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('periods.store') }}" method="POST">
                    @csrf

                    {{-- Hàng 0: Tên kỳ --}}
                    <div class="form-group">
                        <label class="form-label">Tên kỳ (hiển thị):</label>
                        <input type="text" name="name" class="form-control" placeholder="VD: Học kỳ 1 Năm học 2025-2026"
                            required>
                    </div>

                    {{-- Hàng 1: Năm học & Kỳ --}}
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Năm học:</label>
                            <select name="academic_year" class="form-select" required>
                                @php
                                    $currentYear = date('Y');
                                    for ($i = -2; $i <= 5; $i++) {
                                        $startYear = $currentYear + $i;
                                        $endYear = $startYear + 1;
                                        $yearLabel = "$startYear-$endYear";
                                        $selected = ($yearLabel == '2025-2026') ? 'selected' : '';
                                        echo "<option value=\"$yearLabel\" $selected>$yearLabel</option>";
                                    }
                                @endphp
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kỳ:</label>
                            <select name="semester" class="form-select" required>
                                <option value="1">Kỳ 1</option>
                                <option value="2">Kỳ 2</option>
                                <option value="3">Kỳ 3</option>
                            </select>
                        </div>
                    </div>

                    {{-- Hàng 2: Ngày bắt đầu & kết thúc --}}
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Ngày bắt đầu:</label>
                            <input type="date" name="start_date" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ngày kết thúc:</label>
                            <input type="date" name="end_date" class="form-control" required>
                        </div>
                    </div>

                    {{-- Hàng 3: Trạng thái --}}
                    <div class="form-group" style="max-width: 260px;">
                        <label class="form-label">Trạng thái:</label>
                        <select name="status" class="form-select">
                            <option value="not_started">Sắp tới</option>
                            <option value="open">OPEN</option>
                            <option value="closed">Đã đóng</option>
                        </select>
                    </div>

                    {{-- Card: Xác nhận kết quả --}}
                    <div class="card" style="margin-top: 16px; border: 1px solid #ced4da;">
                        <div class="card-header" style="background: #e9ecef;">
                            <span>✓</span> Xác nhận kết quả (tùy chọn)
                        </div>
                        <div class="card-body">
                            <div class="form-group" style="margin-bottom: 12px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <input type="checkbox" name="confirm_required" id="confirm_required" value="1"
                                        style="width: 16px; height: 16px;">
                                    <label for="confirm_required" style="font-weight: 600; cursor: pointer; margin: 0;">
                                        Yêu cầu sinh viên xác nhận kết quả
                                    </label>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Thời gian xác nhận từ:</label>
                                    <input type="date" name="confirm_start" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">đến:</label>
                                    <input type="date" name="confirm_end" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>



                    <button type="submit" class="btn btn-primary">
                        💾 Tạo kỳ học
                    </button>
                </form>
            </div>
        </div>

        {{-- Card: Danh sách kỳ học --}}
        <div class="card">
            <div class="card-header">
                📋 Danh sách kỳ học
            </div>
            <div class="card-body" style="padding-top: 8px;">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th>Tên kỳ</th>
                            <th style="width: 140px;">Năm học</th>
                            <th style="width: 80px;">Kỳ</th>
                            <th>Thời gian</th>
                            <th style="width: 120px; text-align:center;">Trạng thái</th>
                            <th style="width: 150px; text-align:center;">Cập nhật trạng thái</th>
                            <th style="width: 120px; text-align:center;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($list as $p)
                            <tr>
                                <td>#{{ $p->id }}</td>
                                <td style="font-weight:600">{{ $p->name }}</td>
                                <td>{{ $p->academic_year }}</td>
                                <td>Kỳ {{ $p->semester }}</td>
                                <td>
                                    {{ $p->start_date?->format('d/m/Y') }}
                                    -
                                    {{ $p->end_date?->format('d/m/Y') }}
                                </td>
                                <td style="text-align:center;">
                                    @if($p->status === 'open')
                                        <span class="badge badge-open">OPEN</span>
                                    @elseif($p->status === 'closed')
                                        <span class="badge badge-closed">CLOSED</span>
                                    @else
                                        <span class="badge badge-upcoming">Sắp tới</span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    {{-- Button chuyển trạng thái --}}
                                    @if($p->status === 'open')
                                        <form action="{{ route('periods.close', $p) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-warning"
                                                style="font-size: 11px; padding: 4px 8px;">
                                                🔒 Đóng kỳ
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('periods.open', $p) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-primary"
                                                style="font-size: 11px; padding: 4px 8px;">
                                                🔓 Mở kỳ
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <form action="{{ route('periods.destroy', $p) }}" method="POST"
                                        style="display:inline-flex; gap:6px;">
                                        <a href="{{ route('periods.edit', $p) }}" class="btn btn-primary">
                                            ✏ Sửa
                                        </a>
                                        @csrf
                                        @method('DELETE')
                                        @if($p->status === 'not_started' || ($p->student_self_assessments_count + $p->assessment_results_count == 0))
                                            <button type="submit" class="btn btn-primary"
                                                onclick="return confirm('Xóa kỳ học này?');">
                                                🗑 Xóa
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-primary" style="opacity: 0.5; cursor: not-allowed;"
                                                title="Chỉ có thể xóa khi kỳ chưa bắt đầu hoặc chưa có dữ liệu">
                                                🗑 Xóa
                                            </button>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align:center; padding:16px; color:#6c757d;">
                                    Chưa có dữ liệu kỳ học
                                </td>
                            </tr>
                        @endforelse
                </table>

                @if($list->hasPages())
                    <div style="margin-top: 10px;">
                        {{ $list->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection