@extends('layouts.app')

@section('title', "Kết quả kỳ: {$period->name} (ID: {$period->id})")

@section('content')
<div class="container" style="max-width: 960px; margin: 0 auto">

    {{-- Nút quay lại Dashboard --}}
    <div style="margin:12px 0">
        <a href="{{ route('dashboard') }}"
           style="display:inline-block;background:#e5e7eb;color:#111827;border-radius:999px;padding:6px 14px;text-decoration:none;border:1px solid #d1d5db">
            ← Quay lại Dashboard
        </a>
    </div>

    <h1 style="font-size:22px;font-weight:800;margin-bottom:10px">
        Kết quả kỳ: {{ $period->name }} (ID: {{ $period->id }})
    </h1>

    <form method="POST" action="{{ route('admin.periods.results.compute', $period) }}" style="margin-bottom:12px">
        @csrf
        <button type="submit" class="btn btn-primary">Tính lại kết quả kỳ này</button>
    </form>

    {{-- BỘ LỌC KHOA / LỚP --}}
    <form method="GET"
          action="{{ route('admin.periods.results', $period) }}"
          style="display:flex;gap:10px;align-items:flex-end;margin-bottom:14px">
        <div>
            <label class="text-muted">Kỳ đánh giá</label><br>
            <select name="target_period_id"
                    onchange="this.form.submit()"
                    style="min-width:200px;border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px">
                @foreach($allPeriods as $p)
                    <option value="{{ $p->id }}" @selected($period->id == $p->id)>
                        {{ $p->academic_year }} - HK{{ $p->semester }} ({{ $p->name }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="text-muted">Khoa</label><br>
            <select name="department_id"
                    onchange="this.form.submit()
"
                    style="min-width:180px;border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px">
                <option value="">Tất cả khoa</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" @selected($deptId == $d->id)>
                        {{ $d->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="text-muted">Lớp / Chi đoàn</label><br>
            <select name="branch_id"
                    onchange="this.form.submit()"
                    style="min-width:180px;border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px">
                <option value="">Tất cả lớp</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" @selected($branchId == $b->id)>
                        {{ $b->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>

    <table style="width:100%;border-collapse:collapse">
        <thead>
        <tr style="background:#f9fafb">
            <th style="padding:6px 8px;width:40px">#</th>
            <th style="padding:6px 8px">MSSV</th>
            <th style="padding:6px 8px">Họ tên</th>
            <th style="padding:6px 8px">Khoa</th>
            <th style="padding:6px 8px">Lớp / Chi đoàn</th>
            <th style="padding:6px 8px;text-align:center">Tự chấm</th>
            <th style="padding:6px 8px;text-align:center">Chi đoàn</th>
            <th style="padding:6px 8px;text-align:center">Khoa</th>
            <th style="padding:6px 8px;text-align:center">Trường</th>
            <th style="padding:6px 8px;width:80px;text-align:right">Điểm cuối</th>
        </tr>
        </thead>
        <tbody>
        @php
            $curDept  = null;
            $curClass = null;
        @endphp

        @forelse($list as $idx => $row)
            @php
                $u   = $row->user;
                $dep = optional($u->department)->name ?? 'Chưa gán khoa';
                $cls = optional($u->branch)->name ?? 'Chưa gán lớp';
            @endphp

            {{-- Dòng tiêu đề KHOA khi đổi khoa --}}
            @if($u->department_id !== $curDept)
                <tr>
                    <td colspan="10" style="padding:8px 8px;background:#eef2ff;font-weight:700">
                        Khoa: {{ $dep }}
                    </td>
                </tr>
                @php
                    $curDept  = $u->department_id;
                    $curClass = null;
                @endphp
            @endif

            {{-- Dòng tiêu đề LỚP khi đổi lớp --}}
            @if($u->branch_id !== $curClass)
                <tr>
                    <td colspan="10" style="padding:6px 8px;background:#f3f4f6;font-weight:600">
                        &nbsp;&nbsp;Lớp / Chi đoàn: {{ $cls }}
                    </td>
                </tr>
                @php $curClass = $u->branch_id; @endphp
            @endif

            {{-- Dòng kết quả sinh viên --}}
            <tr>
                <td style="padding:4px 8px">{{ $idx + 1 }}</td>
                <td style="padding:4px 8px">{{ $u->student_code }}</td>
                <td style="padding:4px 8px">{{ $u->full_name }}</td>
                <td style="padding:4px 8px">{{ $dep }}</td>
                <td style="padding:4px 8px">{{ $cls }}</td>
                <td style="padding:4px 8px;text-align:center">{{ $row->total_self_score }}</td>
                <td style="padding:4px 8px;text-align:center">{{ $row->total_chi_doan_score ?? '-' }}</td>
                <td style="padding:4px 8px;text-align:center">{{ $row->total_lien_chi_score ?? '-' }}</td>
                <td style="padding:4px 8px;text-align:center">{{ $row->total_doan_truong_score ?? '-' }}</td>
                <td style="padding:4px 8px;text-align:right;font-weight:bold">{{ $row->final_total }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" style="padding:10px;color:#6b7280">
                    Chưa có dữ liệu kết quả.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>

</div>
@endsection
