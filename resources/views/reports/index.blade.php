@extends('layouts.app')
@section('title','Báo cáo kết quả')

@section('content')
<div class="container" style="max-width:1200px;margin:0 auto">

    {{-- Nút quay lại Dashboard --}}
    <div style="margin:12px 0 8px;">
        <a href="{{ route('dashboard') }}"
           style="display:inline-flex;align-items:center;gap:6px;
                  padding:6px 12px;border-radius:999px;border:1px solid #d1d5db;
                  background:#f9fafb;color:#111827;text-decoration:none;font-size:14px;">
            ← Quay lại Dashboard
        </a>
    </div>

    {{-- Hàng filter --}}
    <form method="GET" action="{{ route('reports.index') }}"
          style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:16px;background:#fff;
                 border-radius:12px;border:1px solid #e5e7eb;padding:12px 16px">

        {{-- Năm học --}}
        <div>
            <label style="font-size:13px;font-weight:600;display:block;margin-bottom:4px">Năm học</label>
            <select name="year"
                    style="min-width:130px;padding:6px 8px;border-radius:8px;border:1px solid #d1d5db">
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                        {{ $y }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Học kỳ --}}
        <div>
            <label style="font-size:13px;font-weight:600;display:block;margin-bottom:4px">Học kỳ</label>
            <select name="semester"
                    style="min-width:130px;padding:6px 8px;border-radius:8px;border:1px solid #d1d5db">
                @foreach($semesterOptions as $k => $label)
                    <option value="{{ $k }}" {{ (int)$semester === (int)$k ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Khoa --}}
        <div>
            <label style="font-size:13px;font-weight:600;display:block;margin-bottom:4px">Khoa</label>
            <select name="department_id"
                    style="min-width:160px;padding:6px 8px;border-radius:8px;border:1px solid #d1d5db">
                <option value="">Tất cả</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" {{ (int)$deptId === (int)$d->id ? 'selected' : '' }}>
                        {{ $d->name }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Lớp / Chi đoàn --}}
        <div>
            <label style="font-size:13px;font-weight:600;display:block;margin-bottom:4px">Lớp / Chi đoàn</label>
            <select name="branch_id"
                    style="min-width:160px;padding:6px 8px;border-radius:8px;border:1px solid #d1d5db">
                <option value="">Tất cả</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ (int)$branchId === (int)$b->id ? 'selected' : '' }}>
                        {{ $b->name }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Điểm >= --}}
        <div>
            <label style="font-size:13px;font-weight:600;display:block;margin-bottom:4px">Điểm ≥</label>
            <input type="number" name="min_score" min="0" max="100"
                   value="{{ $minScore }}"
                   style="width:120px;padding:6px 8px;border-radius:8px;border:1px solid #d1d5db">
        </div>

        {{-- Nút hành động --}}
        <div style="display:flex;align-items:flex-end;gap:8px;margin-left:auto">
            <button type="submit"
                    class="btn"
                    style="background:#15803d;color:#fff;border-radius:8px;padding:6px 14px">
                Lọc
            </button>

            <a href="{{ route('reports.export-excel', request()->query()) }}"
               class="btn"
               style="border-radius:8px;padding:6px 14px;border:1px solid #15803d;color:#15803d;
                      text-decoration:none;background:#f9fafb">
                Xuất Excel
            </a>

            <a href="{{ route('reports.export-pdf', request()->query()) }}"
               class="btn"
               style="border-radius:8px;padding:6px 14px;border:1px solid #15803d;color:#15803d;
                      text-decoration:none;background:#f9fafb">
                Xuất PDF
            </a>
        </div>
    </form>

    {{-- 4 card thống kê --}}
    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:16px">
        {{-- Xuất sắc --}}
        <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:14px 16px">
            <div style="font-size:13px;color:#6b7280;margin-bottom:8px">Xuất sắc (≥ 90)</div>
            <div style="font-size:28px;font-weight:700">{{ $stats['excellent'] }}</div>
            <div style="font-size:13px;color:#6b7280">đoàn viên</div>
        </div>
        {{-- Khá --}}
        <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:14px 16px">
            <div style="font-size:13px;color:#6b7280;margin-bottom:8px">Khá (80 - 89)</div>
            <div style="font-size:28px;font-weight:700">{{ $stats['good'] }}</div>
            <div style="font-size:13px;color:#6b7280">đoàn viên</div>
        </div>
        {{-- Trung bình --}}
        <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:14px 16px">
            <div style="font-size:13px;color:#6b7280;margin-bottom:8px">Trung bình (65 - 79)</div>
            <div style="font-size:28px;font-weight:700">{{ $stats['average'] }}</div>
            <div style="font-size:13px;color:#6b7280">đoàn viên</div>
        </div>
        {{-- Yếu --}}
        <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:14px 16px">
            <div style="font-size:13px;color:#6b7280;margin-bottom:8px">Yếu (&lt; 65)</div>
            <div style="font-size:28px;font-weight:700">{{ $stats['weak'] }}</div>
            <div style="font-size:13px;color:#6b7280">đoàn viên</div>
        </div>
    </div>

    {{-- Bảng tổng hợp --}}
    <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb">
        <table style="width:100%;border-collapse:collapse;font-size:14px">
            <thead>
                <tr style="background:#f9fafb">
                    <th style="padding:8px 10px;text-align:left;width:60px">STT</th>
                    <th style="padding:8px 10px;text-align:left">Đơn vị</th>
                    <th style="padding:8px 10px;text-align:center;width:120px">Tổng số đoàn viên</th>
                    <th style="padding:8px 10px;text-align:center;width:100px">Điểm TB</th>
                    <th style="padding:8px 10px;text-align:center;width:130px">Số phiếu chưa nộp</th>
                    <th style="padding:8px 10px;text-align:center;width:140px">Tỷ lệ hoàn thành</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $i => $row)
                    <tr>
                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6">{{ $i + 1 }}</td>
                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6">{{ $row->unit_name }}</td>
                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6;text-align:center">
                            {{ $row->total_members }}
                        </td>
                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6;text-align:center">
                            {{ $row->avg_score }}
                        </td>
                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6;text-align:center">
                            {{ $row->pending_count }}
                        </td>
                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6;text-align:center">
                            {{ $row->completion_rate }}%
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding:10px;color:#6b7280;text-align:center;border-top:1px solid #f3f4f6">
                            Không có dữ liệu
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
