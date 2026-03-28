{{-- resources/views/review/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Chi tiết phiếu rèn luyện – Đoàn trường')

@section('content')
<div class="container" style="max-width:1100px;margin:0 auto">

    {{-- Nút quay lại danh sách --}}
    <div style="margin:12px 0">
        <a href="{{ route('final.index', ['period_id' => $period->id]) }}"
           style="display:inline-flex;align-items:center;gap:6px;
                  padding:6px 12px;border-radius:999px;
                  border:1px solid #e5e7eb;background:#f9fafb;
                  color:#111827;text-decoration:none;font-size:14px">
            ← Quay lại danh sách duyệt
        </a>
    </div>

    {{-- Flash message --}}
    @if(session('ok'))
        <div style="padding:8px 12px;border-radius:8px;background:#ecfdf5;color:#166534;margin-bottom:12px">
            {{ session('ok') }}
        </div>
    @endif

    <h1 style="font-size:22px;font-weight:800;margin-bottom:14px">
        Phiếu rèn luyện – {{ $user->full_name }} ({{ $user->student_code }})
    </h1>

    {{-- Thông tin chung --}}
    <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;
                padding:14px 18px;margin-bottom:14px;display:grid;
                grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;font-size:14px">
        <div>
            <div style="font-size:12px;color:#6b7280;text-transform:uppercase">Họ tên</div>
            <div style="font-weight:700">{{ $user->full_name }}</div>
        </div>
        <div>
            <div style="font-size:12px;color:#6b7280;text-transform:uppercase">MSSV</div>
            <div style="font-weight:700">{{ $user->student_code }}</div>
        </div>
        <div>
            <div style="font-size:12px;color:#6b7280;text-transform:uppercase">Lớp</div>
            <div style="font-weight:700">{{ $user->class_name ?? '—' }}</div>
        </div>
        <div>
            <div style="font-size:12px;color:#6b7280;text-transform:uppercase">Chi đoàn</div>
            <div style="font-weight:700">{{ optional($user->branch)->name ?? '—' }}</div>
        </div>
        <div>
            <div style="font-size:12px;color:#6b7280;text-transform:uppercase">Năm học / Học kỳ</div>
            <div style="font-weight:700">{{ $period->academic_year }} / HK{{ $period->semester }}</div>
        </div>
        <div>
            <div style="font-size:12px;color:#6b7280;text-transform:uppercase">Ngày nộp</div>
            <div style="font-weight:700">
                {{ optional($self->submitted_at)->format('d/m/Y H:i') ?? 'Chưa nộp' }}
            </div>
        </div>
        <div>
            <div style="font-size:12px;color:#6b7280;text-transform:uppercase">Điểm tự chấm</div>
            <div style="font-weight:700">{{ $totalSelfScore ?? 0 }}</div>
        </div>
        <div>
            <div style="font-size:12px;color:#6b7280;text-transform:uppercase">Trạng thái</div>
            <div style="font-weight:700;text-transform:uppercase">
                {{ $self->status }}
            </div>
        </div>
    </div>

    {{-- Form duyệt --}}
    @php
        // Doan truong duyet khi status = approved (tuc la Lien chi da duyet xong)
        $canApproveHere = in_array($self->status, ['approved']);
    @endphp

    @if($self->status === 'returned')
         <div style="padding:16px;border-radius:8px;background:#fee2e2;color:#b91c1c;margin-bottom:16px;border:1px solid #fca5a5">
            <div style="font-weight:700;font-size:16px;margin-bottom:4px">⚠️ PHIẾU BỊ TRẢ VỀ</div>
            <div>Lý do: <strong>{{ $self->return_note ?? 'Không có lý do chi tiết' }}</strong></div>
        </div>
    @endif

    <form method="POST" action="{{ route('final.finalize-user', ['period' => $period->id, 'user' => $user->id]) }}">
        @csrf
        
        <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:14px 18px;margin-bottom:14px">
            <h2 style="font-size:18px;font-weight:700;margin-bottom:10px">Chi tiết đánh giá (Cấp Đoàn trường)</h2>
            
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;font-size:14px">
                    <thead>
                        <tr style="background:#f9fafb;text-align:left">
                            <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:35%">Nội dung tiêu chí</th>
                            <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:8%;text-align:center">Max</th>
                            <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:10%;text-align:center">SV</th>
                            <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:10%;text-align:center">Chi đoàn</th>
                            <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:10%;text-align:center">Khoa (LC)</th>
                            <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:10%;text-align:center">Trường (ĐT)</th>
                            <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:23%">Minh chứng / Ghi chú</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $it)
                            @php 
                                $crit = $it->criteria; 
                                // Logic Auto-fill Doan Truong
                                // Inherit from Lien Chi (fallback to CD -> Self)
                                $inheritedScore = $it->lien_chi_score ?? $it->chi_doan_score ?? $it->self_score;

                                // Condition: Status == approved (Pending DT) AND not graded yet (null or 0)
                                if ($it->status === 'approved' && ($it->doan_truong_score === null || $it->doan_truong_score == 0)) {
                                    $dtScore = $inheritedScore;
                                } else {
                                    $dtScore = $it->doan_truong_score;
                                }
                            @endphp
                            <tr>
                                <td style="padding:10px;border-bottom:1px solid #f3f4f6">
                                    <div style="font-weight:600">{{ $crit->name ?? 'Tiêu chí #' . $it->criteria_id }}</div>
                                    @if(!empty($crit->code))
                                        <div style="font-size:12px;color:#6b7280;margin-top:2px">Mã: {{ $crit->code }}</div>
                                    @endif
                                </td>
                                <td style="padding:10px;border-bottom:1px solid #f3f4f6;text-align:center">
                                    {{ $crit->max_points ?? '-' }}
                                </td>
                                <td style="padding:10px;border-bottom:1px solid #f3f4f6;text-align:center;font-weight:700;color:#6b7280">
                                    {{ $it->self_score }}
                                </td>
                                <td style="padding:10px;border-bottom:1px solid #f3f4f6;text-align:center;font-weight:700;color:#4b5563">
                                    {{ $it->chi_doan_score ?? '-' }}
                                </td>
                                <td style="padding:10px;border-bottom:1px solid #f3f4f6;text-align:center;font-weight:700;color:#1d4ed8">
                                    {{ $it->lien_chi_score ?? '-' }}
                                </td>
                                <td style="padding:10px;border-bottom:1px solid #f3f4f6;text-align:center">
                                    @if($canApproveHere)
                                        <input type="number" step="0.1"
                                               name="items[{{ $it->id }}][doan_truong_score]"
                                               value="{{ $dtScore }}"
                                               class="dt-score-input"
                                               max="{{ $crit->max_points ?? 100 }}"
                                               style="width:60px;padding:4px;text-align:center;border:1px solid #d1d5db;border-radius:4px;font-weight:700;color:#166534">
                                    @else
                                        <span style="font-weight:700;color:#166534">
                                            {{ $it->doan_truong_score ?? '-' }}
                                        </span>
                                    @endif
                                </td>
                                <td style="padding:10px;border-bottom:1px solid #f3f4f6">
                                    @if($it->evidence_file)
                                        <a href="{{ route('evidence.file', ['filename' => str_replace('evidence/', '', $it->evidence_file)]) }}" target="_blank"
                                           style="color:#2563eb;text-decoration:underline">Xem minh chứng</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr style="background:#f0fdf4">
                            <td style="padding:10px;font-weight:700;text-align:right">TỔNG CỘNG</td>
                            <td></td>
                            <td style="padding:10px;font-weight:700;text-align:center;color:#6b7280">
                                {{ $items->sum('self_score') }}
                            </td>
                            <td style="padding:10px;font-weight:700;text-align:center;color:#4b5563">
                                 {{ $items->sum('chi_doan_score') }}
                            </td>
                            <td style="padding:10px;font-weight:700;text-align:center;color:#1d4ed8">
                                {{ $items->sum('lien_chi_score') }}
                            </td>
                             <td style="padding:10px;font-weight:800;text-align:center;color:#166534;font-size:16px" id="total-dt-score">
                                {{ $items->sum(fn($i) => $i->doan_truong_score ?? $i->lien_chi_score ?? $i->chi_doan_score ?? $i->self_score) }}
                            </td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const inputs = document.querySelectorAll('.dt-score-input');
                const totalEl = document.getElementById('total-dt-score');
                function calcTotal() {
                    let sum = 0;
                    inputs.forEach(inp => { sum += parseFloat(inp.value) || 0; });
                    totalEl.innerText = sum.toFixed(1);
                }
                inputs.forEach(inp => inp.addEventListener('input', calcTotal));
                if(inputs.length > 0) calcTotal();
            });
        </script>
    
        @if($canApproveHere)
            {{-- Khu vực duyệt --}}
            <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:14px 18px; display: flex; gap: 16px; align-items: center">
                <h2 style="font-size:18px;font-weight:700;margin:0">Thao tác duyệt</h2>
    
                <button type="submit"
                        style="border:none;background:#16a34a;color:#fff;border-radius:999px;padding:8px 16px;cursor:pointer; font-weight: 700">
                    ✓ Chốt phiếu (Đoàn trường)
                </button>
            </div>
        @endif
        
    </form> {{-- End Form Chốt phiếu --}}

    @if($canApproveHere)
        {{-- Form Trả về (Tách riêng) --}}
        <div style="margin-top: 16px; padding: 0 18px">
            <form method="POST"
                  action="{{ route('final.return-user', ['period' => $period->id, 'user' => $user->id]) }}"
                  style="display: flex; gap: 8px; align-items: center">
                @csrf
                <input type="text" name="reason" placeholder="Lý do trả về..."
                       style="padding:6px 12px;border-radius:6px;border:1px solid #d1d5db;width:300px">
                <button type="submit"
                        style="border:none;background:#f97373;color:#fff;border-radius:999px;padding:8px 16px;cursor:pointer; font-weight: 700">
                    ↩ Trả về
                </button>
            </form>
        </div>
    @endif
@endsection
