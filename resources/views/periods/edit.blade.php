@extends('layouts.app')

@section('title', 'Sửa kỳ học')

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

        .btn-light {
            background: #f8f9fa;
            border-color: #dee2e6;
            color: #212529;
        }

        .btn-light:hover {
            background: #e9ecef;
        }

        /* Badge trạng thái */
        .badge {
            display: inline-block;
            padding: 4px 12px;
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

        /* Alert */
        .alert {
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 14px;
            font-size: 13px;
        }

        .alert-success {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div class="page-title">✏️ Sửa kỳ học</div>
            <a href="{{ route('periods.index') }}" class="btn btn-light">← Quay lại</a>
        </div>

        {{-- Thông báo --}}
        @if(session('ok'))
            <div class="alert alert-success">
                ✓ {{ session('ok') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                ⚠️ {{ $errors->first() }}
            </div>
        @endif

        {{-- Form sửa kỳ --}}
        <form method="POST" action="{{ route('periods.update', $period) }}">
            @csrf
            @method('PUT')

            {{-- Giữ nguyên status --}}
            <input type="hidden" name="status" value="{{ old('status', $period->status ?? 'not_started') }}">

            {{-- Card: Thông tin chung --}}
            <div class="card">
                <div class="card-header">
                    📋 Thông tin kỳ học
                </div>
                <div class="card-body">
                    {{-- Hàng 1: Tên kỳ --}}
                    <div class="form-group" style="max-width: 100%; margin-bottom: 12px;">
                        <label class="form-label">Tên kỳ:</label>
                        <input type="text" name="name" value="{{ old('name', $period->name) }}" class="form-control"
                            required>
                    </div>

                    {{-- Hàng 2: Năm học & Kỳ --}}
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
                                        $selected = (old('academic_year', $period->academic_year) == $yearLabel) ? 'selected' : '';
                                        echo "<option value=\"$yearLabel\" $selected>$yearLabel</option>";
                                    }
                                @endphp
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kỳ:</label>
                            <select name="semester" class="form-select" required>
                                <option value="1" @selected(old('semester', $period->semester) == 1)>Kỳ 1</option>
                                <option value="2" @selected(old('semester', $period->semester) == 2)>Kỳ 2</option>
                                <option value="3" @selected(old('semester', $period->semester) == 3)>Kỳ 3 (Hè)</option>
                            </select>
                        </div>
                    </div>

                    {{-- Hàng 3: Thời gian --}}
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Ngày bắt đầu:</label>
                            <input type="date" name="start_date"
                                value="{{ old('start_date', optional($period->start_date)->format('Y-m-d')) }}"
                                class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ngày kết thúc:</label>
                            <input type="date" name="end_date"
                                value="{{ old('end_date', optional($period->end_date)->format('Y-m-d')) }}"
                                class="form-control" required>
                        </div>
                    </div>

                    {{-- Trạng thái hiện tại --}}
                    <div class="form-group" style="margin-top: 12px;">
                        <label class="form-label">Trạng thái hiện tại:</label>
                        <div>
                            @if($period->status === 'open')
                                <span class="badge badge-open">OPEN</span>
                            @elseif($period->status === 'closed')
                                <span class="badge badge-closed">CLOSED</span>
                            @else
                                <span class="badge badge-upcoming">Sắp tới</span>
                            @endif
                            <p style="font-size: 11px; color: #6c757d; margin-top: 4px;">
                                Để thay đổi trạng thái, sử dụng nút "Mở kỳ" / "Đóng kỳ" ở danh sách kỳ học.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card: Xác nhận sinh viên --}}
            <div class="card">
                <div class="card-header">
                    ✓ Xác nhận kết quả (tùy chọn)
                </div>
                <div class="card-body">
                    <label
                        style="display: inline-flex; align-items: center; gap: 6px; margin-bottom: 12px; cursor: pointer;">
                        <input type="checkbox" name="confirm_required" value="1" @checked(old('confirm_required', $period->confirm_required))>
                        <span style="font-size: 13px;">Yêu cầu sinh viên xác nhận kết quả</span>
                    </label>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Thời gian xác nhận từ:</label>
                            <input type="date" name="confirm_start"
                                value="{{ old('confirm_start', optional($period->confirm_start)->format('Y-m-d')) }}"
                                class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">đến:</label>
                            <input type="date" name="confirm_end"
                                value="{{ old('confirm_end', optional($period->confirm_end)->format('Y-m-d')) }}"
                                class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Nút lưu --}}
            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <a href="{{ route('periods.index') }}" class="btn btn-light">Hủy</a>
                <button type="submit" class="btn btn-primary">💾 Lưu thay đổi</button>
            </div>
        </form>
    </div>
@endsection