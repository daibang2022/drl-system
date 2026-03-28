@extends('layouts.app')

@section('title', 'Duyệt phiếu rèn luyện – Cấp ' . (auth()->user()->position_type_id == 4 ? 'Đoàn trường' : 'Liên chi'))

@push('styles')
    <style>
        .filter-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
            background: #fff;
            padding: 16px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
            align-items: end;
        }

        .filter-item label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }

        .filter-item select,
        .filter-item input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            background: #f9fafb;
            transition: all 0.2s;
        }

        .filter-item select:focus,
        .filter-item input:focus {
            border-color: #2563eb;
            outline: none;
            ring: 2px solid #bfdbfe;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            padding: 20px;
            border-radius: 12px;
            border: 1px solid transparent;
        }

        .stat-card.blue {
            background: #eff6ff;
            border-color: #dbeafe;
        }

        .stat-card.yellow {
            background: #fffbeb;
            border-color: #fef3c7;
        }

        .stat-card.green {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }

        .stat-card.red {
            background: #fef2f2;
            border-color: #fee2e2;
        }

        .stat-label {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .stat-card.blue .stat-label {
            color: #1e40af;
        }

        .stat-card.yellow .stat-label {
            color: #92400e;
        }

        .stat-card.green .stat-label {
            color: #166534;
        }

        .stat-card.red .stat-label {
            color: #b91c1c;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            line-height: 1;
        }

        .stat-card.blue .stat-value {
            color: #1e3a8a;
        }

        .stat-card.yellow .stat-value {
            color: #78350f;
        }

        .stat-card.green .stat-value {
            color: #14532d;
        }

        .stat-card.red .stat-value {
            color: #7f1d1d;
        }

        .table-card {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .main-table {
            width: 100%;
            border-collapse: collapse;
        }

        .main-table th {
            background: #f9fafb;
            text-align: left;
            padding: 12px 16px;
            font-size: 12px;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: 700;
            border-bottom: 1px solid #e5e7eb;
        }

        .main-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #f3f4f6;
            color: #111827;
            font-size: 14px;
            vertical-align: middle;
        }

        .main-table tr:last-child td {
            border-bottom: none;
        }

        .main-table tr:hover {
            background: #f9fafb;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge.submitted {
            background: #f3f4f6;
            color: #4b5563;
        }

        /* neutral */
        .badge.reviewed {
            background: #eff6ff;
            color: #1d4ed8;
        }

        /* info */
        .badge.approved {
            background: #fff7ed;
            color: #c2410c;
        }

        /* warning (waiting for school) */
        .badge.final {
            background: #f0fdf4;
            color: #15803d;
        }

        /* success */
        .badge.returned {
            background: #fef2f2;
            color: #b91c1c;
        }

        /* danger */

        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }

        .action-btn:hover {
            transform: translateY(-1px);
        }

        .btn-view {
            background: #eff6ff;
            color: #2563eb;
        }

        .btn-approve {
            background: #f0fdf4;
            color: #16a34a;
        }

        .btn-return {
            background: #fef2f2;
            color: #dc2626;
        }

        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 640px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .filter-bar {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('full')
    <div class="container-fluid" style="width:100%;padding:24px 24px 40px 24px;box-sizing:border-box">

        {{-- Breadcrumb / Back --}}
        <div style="margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between;">
            <div>

                <h1 style="font-size:24px;font-weight:900;color:#111827;margin:0">
                    Duyệt phiếu rèn luyện – Cấp {{ auth()->user()->position_type_id == 4 ? 'Đoàn trường' : 'Liên chi' }}
                </h1>
            </div>
            <a href="{{ route('dashboard') }}" class="btn"
                style="background:#f3f4f6;color:#374151;text-decoration:none;padding:8px 16px;border-radius:8px;font-weight:600">
                ← Quay lại Dashboard
            </a>
        </div>

        {{-- Flash --}}
        @if(session('ok'))
            <div
                style="background:#ecfdf5;border:1px solid #bbf7d0;color:#166534;padding:12px;border-radius:10px;margin-bottom:20px;display:flex;align-items:center;gap:10px">
                <span>✅</span> {{ session('ok') }}
            </div>
        @endif

        {{-- Filter Bar --}}
        @php
            $routeIndex = auth()->user()->position_type_id == 4 ? 'final.index' : 'approve.index';
        @endphp
        <form method="GET" action="{{ route($routeIndex) }}" class="filter-bar">

            {{-- Năm học / Kỳ --}}
            <div class="filter-item">
                <label>Năm học / Học kỳ</label>
                <select name="period_id" onchange="this.form.submit()">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $periodId == $p->id ? 'selected' : '' }}>
                            {{ $p->academic_year }} / HK{{ $p->semester }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Khoa (Chỉ hiện cho Đoàn trường) --}}
            @if(auth()->user()->position_type_id == 4)
                <div class="filter-item">
                    <label>Khoa / Đơn vị</label>
                    <select name="department_id" onchange="this.form.submit()">
                        <option value="0">--- Tất cả khoa ---</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}" {{ $departmentId == $d->id ? 'selected' : '' }}>
                                {{ $d->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @else
                {{-- Liên chi: hiện tên khoa readonly --}}
                <div class="filter-item">
                    <label>Khoa / Đơn vị</label>
                    <input type="text" value="{{ auth()->user()->department->name ?? '—' }}" disabled
                        style="background:#f3f4f6;color:#6b7280;cursor:not-allowed">
                </div>
            @endif

            {{-- Trạng thái --}}
            <div class="filter-item">
                <label>Trạng thái phiếu</label>
                <select name="status" onchange="this.form.submit()">
                    <option value="">Tất cả</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Chờ duyệt</option>
                    <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Đã duyệt</option>
                    <option value="returned" {{ $status === 'returned' ? 'selected' : '' }}>Bị trả về</option>
                </select>
            </div>

            {{-- Tìm kiếm --}}
            <div class="filter-item" style="flex-grow:2">
                <label>Tìm kiếm</label>
                <div style="display:flex;gap:8px">
                    <input type="text" name="q" value="{{ $keyword }}" placeholder="Nhập MSSV hoặc họ tên...">
                    <button type="submit"
                        style="background:#2563eb;color:#fff;border:none;padding:0 20px;border-radius:8px;font-weight:600;cursor:pointer">
                        Áp dụng
                    </button>
                </div>
            </div>
        </form>

        {{-- Stats Cards --}}
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-label">Tổng số phiếu</div>
                <div class="stat-value">{{ $total }}</div>
            </div>
            <div class="stat-card yellow">
                <div class="stat-label">Chờ duyệt</div>
                <div class="stat-value">{{ $pending }}</div>
            </div>
            <div class="stat-card green">
                <div class="stat-label">Đã duyệt</div>
                <div class="stat-value">{{ $approved }}</div>
            </div>
            <div class="stat-card red">
                <div class="stat-label">Bị trả về</div>
                <div class="stat-value">{{ $returned }}</div>
            </div>
        </div>

        {{-- Data Table --}}
        <div class="table-card">
            <table class="main-table">
                <thead>
                    <tr>
                        <th style="width:50px">STT</th>
                        <th style="width:100px">MSSV</th>
                        <th>Họ tên đoàn viên</th>
                        <th style="width:140px">Lớp / Chi đoàn</th>
                        {{-- 3 Cột điểm --}}
                        <th style="text-align:center;width:80px">SV</th>
                        <th style="text-align:center;width:80px">C.Đoàn</th>
                        <th style="text-align:center;width:80px">Khoa</th>
                        <th style="text-align:center;width:80px">Trường</th>

                        <th style="text-align:center;width:110px">Xếp loại</th>
                        <th style="text-align:center;width:140px">Trạng thái</th>
                        <th style="text-align:center;width:120px">Ngày nộp</th>
                        <th style="text-align:right;width:140px">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($list as $i => $row)
                        @php
                            $st = $row->status;
                            // CSS class
                            $badgeClass = match ($st) {
                                'submitted' => 'submitted',
                                'reviewed' => 'reviewed',
                                'approved' => 'approved',
                                'final' => 'final',
                                'returned' => 'returned',
                                default => ''
                            };

                            $statusText = $statusMap[$st]['text'] ?? $st;

                            // Action routes
                            $routeShow = auth()->user()->position_type_id == 4
                                ? route('final.show', ['period' => $periodId, 'user' => $row->user_id])
                                : route('approve.show', ['period' => $periodId, 'user' => $row->user_id]);

                            $routeApprove = auth()->user()->position_type_id == 4
                                ? route('final.finalize-user', ['period' => $periodId, 'user' => $row->user_id])
                                : route('approve.approve-user', ['period' => $periodId, 'user' => $row->user_id]);

                            $routeReturn = auth()->user()->position_type_id == 4
                                ? route('final.return-user', ['period' => $periodId, 'user' => $row->user_id])
                                : route('approve.return-user', ['period' => $periodId, 'user' => $row->user_id]);

                            // Điều kiện duyệt
                            // Liên chi duyệt khi status = reviewed
                            // Đoàn trường duyệt khi status = approved
                            $canApprove = false;
                            if (auth()->user()->position_type_id == 3 && $st === 'reviewed')
                                $canApprove = true;
                            if (auth()->user()->position_type_id == 4 && $st === 'approved')
                                $canApprove = true;

                        @endphp
                        <tr>
                            <td>{{ $list->firstItem() + $i }}</td>
                            <td style="font-weight:600;color:#374151">{{ $row->student_code }}</td>
                            <td style="font-weight:600">{{ $row->full_name }}</td>
                            <td style="color:#6b7280">{{ $row->class_name ?? '—' }}</td>

                            {{-- Điểm 4 cấp --}}
                            <td style="text-align:center;font-weight:700;color:#6b7280">{{ (float) $row->self_score }}</td>
                            <td style="text-align:center;font-weight:700;color:#4b5563">{{ (float) $row->chi_doan_score }}</td>
                            <td style="text-align:center;font-weight:700;color:#1d4ed8">{{ (float) $row->lien_chi_score }}</td>
                            <td style="text-align:center;font-weight:700;color:#166534">{{ (float) $row->doan_truong_score }}
                            </td>

                            <td style="text-align:center;font-weight:600">{{ $row->final_class ?? '—' }}</td>
                            <td style="text-align:center">
                                <span class="badge {{ $badgeClass }}">
                                    {{ $statusText }}
                                </span>
                            </td>
                            <td style="text-align:center;color:#6b7280;font-size:13px">
                                {{ optional($row->submitted_at)->format('d/m/Y') ?? '—' }}
                            </td>
                            <td style="text-align:right">
                                <div style="display:flex;align-items:center;justify-content:flex-end;gap:6px">
                                    {{-- Nút xem --}}
                                    <a href="{{ $routeShow }}" class="action-btn btn-view" title="Xem chi tiết">
                                        👁️
                                    </a>

                                    @if($canApprove)
                                        {{-- Nút duyệt --}}
                                        {{-- Nút duyệt (Quick Approve) --}}
                                        <form method="POST" action="{{ $routeApprove }}"
                                            onsubmit="return confirm('Xác nhận DUYỆT NHANH (lấy điểm cấp dưới)?')">
                                            @csrf
                                            <input type="hidden" name="quick_approve" value="1">
                                            <input type="hidden" name="redirect_to" value="index">
                                            <button type="submit" class="action-btn btn-approve"
                                                title="Duyệt nhanh (lấy điểm cấp dưới)">
                                                ⚡
                                            </button>
                                        </form>

                                        {{-- Nút trả về --}}
                                        <form method="POST" action="{{ $routeReturn }}">
                                            @csrf
                                            <input type="hidden" name="reason" value="Yêu cầu chỉnh sửa (Duyệt nhanh)">
                                            <button type="submit" class="action-btn btn-return" title="Trả về">
                                                ✕
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" style="text-align:center;padding:40px;color:#9ca3af">
                                <div style="font-size:48px;margin-bottom:10px">📭</div>
                                <div>Không có phiếu rèn luyện nào trong kỳ đánh giá này.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div style="margin-top:20px;display:flex;justify-content:center">
            {{ $list->links() }}
        </div>

    </div>
@endsection