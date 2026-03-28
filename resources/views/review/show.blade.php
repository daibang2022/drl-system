{{-- resources/views/review/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Chi tiết phiếu rèn luyện')

@section('full')
    <div style="max-width:1200px;margin:40px auto;padding:0 20px">

        {{-- Nút quay lại danh sách --}}
        <div style="margin:12px 0">
            <a href="{{ route('review.index', ['period_id' => $period->id]) }}" style="display:inline-flex;align-items:center;gap:6px;
                                              padding:6px 12px;border-radius:999px;
                                              border:1px solid #e5e7eb;background:#f9fafb;
                                              color:#111827;text-decoration:none;font-size:14px">
                ← Quay lại danh sách duyệt
            </a>
        </div>

        {{-- Flash message --}}
        @if(session('ok'))
            <div
                style="padding:12px 16px;border-radius:8px;background:#ecfdf5;color:#166534;margin-bottom:16px;font-weight:600;border:1px solid #a7f3d0">
                {{ session('ok') }}
            </div>
        @endif
        @if(session('error'))
            <div
                style="padding:12px 16px;border-radius:8px;background:#fef2f2;color:#991b1b;margin-bottom:16px;font-weight:600;border:1px solid #fecaca">
                {{ session('error') }}
            </div>
        @endif

        @if($self->status === 'returned')
            <div
                style="padding:16px;border-radius:8px;background:#fee2e2;color:#b91c1c;margin-bottom:16px;border:1px solid #fca5a5">
                <div style="font-weight:700;font-size:16px;margin-bottom:4px">⚠️ PHIẾU BỊ TRẢ VỀ</div>
                <div>Lý do: <strong>{{ $self->return_note ?? 'Không có lý do chi tiết' }}</strong></div>
            </div>
        @endif

        {{-- Alert: SV không đồng ý kết quả --}}
        @if(isset($confirmation) && $confirmation->choice === 'disagree')
            <div
                style="padding:16px;border-radius:8px;background:#fffbeb;color:#92400e;margin-bottom:16px;border:1px solid #fcd34d">
                <div style="font-weight:700;font-size:16px;margin-bottom:4px">⚠️ SINH VIÊN KHÔNG ĐỒNG Ý VỚI KẾT QUẢ</div>
                <div>Lý do: <strong>{{ $confirmation->note ?? 'Không có lý do chi tiết' }}</strong></div>
                <div style="margin-top:12px;display:flex;gap:10px;align-items:center;">
                    <span style="font-size:14px;color:#b45309">👉 Bạn có thể sửa điểm trực tiếp bên dưới hoặc:</span>
                    <form method="POST"
                        action="{{ route('review-meetings.quick-create', ['period' => $period->id, 'user' => $user->id]) }}">
                        @csrf
                        <button type="submit"
                            style="background:#d97706;color:#fff;border:none;padding:6px 12px;border-radius:6px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:4px;">
                            ⚡ Mở cuộc họp xét online
                        </button>
                    </form>
                </div>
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
                @php
                    $statusConfig = [
                        'draft' => ['text' => 'Nháp', 'bg' => '#f3f4f6', 'color' => '#374151'],
                        'submitted' => ['text' => 'Chờ duyệt', 'bg' => '#fef3c7', 'color' => '#d97706'],
                        'reviewed' => ['text' => 'Đã chấm', 'bg' => '#dbeafe', 'color' => '#1d4ed8'],
                        'approved' => ['text' => 'Đã duyệt', 'bg' => '#dcfce7', 'color' => '#15803d'],
                        'returned' => ['text' => 'Trả về', 'bg' => '#fee2e2', 'color' => '#b91c1c'],
                    ];
                    $st = $statusConfig[$self->status] ?? ['text' => $self->status, 'bg' => '#f3f4f6', 'color' => '#374151'];
                @endphp
                <span
                    style="display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;text-transform:uppercase;background:{{ $st['bg'] }};color:{{ $st['color'] }}">
                    {{ $st['text'] }}
                </span>
            </div>
        </div>

        {{-- Form duyệt (bao quanh cả bảng để submit điểm) --}}
        @php
            $hasDisagreement = isset($confirmation) && $confirmation->choice === 'disagree';
            // Cho phép duyệt nếu đang chờ (submitted, reviewed) HOẶC có khiếu nại (bất kể trạng thái nào)
            $canApproveHere = in_array($self->status, ['submitted', 'reviewed']) || $hasDisagreement;
        @endphp

        <form method="POST" action="{{ route('review.approve-user', ['period' => $period->id, 'user' => $user->id]) }}">
            @csrf

            {{-- Chi tiết điểm --}}
            <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:14px 18px;margin-bottom:14px">
                <h2 style="font-size:18px;font-weight:700;margin-bottom:10px">Chi tiết đánh giá</h2>

                <div style="overflow-x:auto">
                    <table style="width:100%;border-collapse:collapse;font-size:14px">
                        <thead>
                            <tr style="background:#f9fafb;text-align:left">
                                <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:35%">Nội dung tiêu chí</th>
                                <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:8%;text-align:center">Max</th>
                                <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:10%;text-align:center">SV</th>
                                <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:10%;text-align:center">Chi
                                    đoàn</th>
                                <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:10%;text-align:center">Khoa
                                    (LC)</th>
                                <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:10%;text-align:center">Trường
                                    (ĐT)</th>
                                <th style="padding:10px;border-bottom:1px solid #e5e7eb;width:23%">Minh chứng / Ghi chú</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                // Hàm helper hiển thị row
                                // Không thể khai báo function trong blade clean, dùng include hoặc lặp
                            @endphp

                            @foreach($sections as $sec)
                                {{-- Header nhóm lớn --}}
                                <tr style="background:#f3f4f6">
                                    <td colspan="7" style="padding:10px;font-weight:700;color:#111827">
                                        {{ $sec->title }} (Max: {{ $sec->max_points }})
                                    </td>
                                </tr>

                                {{-- Items trực tiếp của nhóm --}}
                                @foreach($sec->items as $fItem)
                                    @include('review.partials.row_item', ['fItem' => $fItem, 'assessments' => $assessments, 'canApproveHere' => $canApproveHere])
                                @endforeach

                                {{-- Sub-sections --}}
                                @foreach($sec->children as $child)
                                    <tr style="background:#f9fafb">
                                        <td colspan="7"
                                            style="padding:10px;padding-left:30px;font-style:italic;font-weight:600;color:#374151">
                                            {{ $child->title }} (Max: {{ $child->max_points }})
                                        </td>
                                    </tr>
                                    @foreach($child->items as $fItem)
                                        @include('review.partials.row_item', ['fItem' => $fItem, 'assessments' => $assessments, 'canApproveHere' => $canApproveHere])
                                    @endforeach
                                @endforeach
                            @endforeach

                            {{-- TỔNG CỘNG --}}
                            <tr style="background:#f0fdf4;border-top:2px solid #e5e7eb">
                                <td style="padding:10px;font-weight:700;text-align:right">TỔNG CỘNG</td>
                                <td></td>
                                <td style="padding:10px;font-weight:700;text-align:center;color:#6b7280">
                                    {{ $assessments->sum('self_score') }}
                                </td>
                                <td style="padding:10px;font-weight:800;text-align:center;color:#166534;font-size:16px"
                                    id="total-cd-score">
                                    {{ $assessments->sum(fn($i) => $i->chi_doan_score ?? $i->self_score) }}
                                </td>
                                <td style="padding:10px;font-weight:700;text-align:center;color:#1d4ed8">
                                    {{ $assessments->sum('lien_chi_score') }}
                                </td>
                                <td style="padding:10px;font-weight:700;text-align:center;color:#166534">
                                    {{ $assessments->sum('doan_truong_score') }}
                                </td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Khu vực duyệt --}}
            <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:14px 18px">
                <h2 style="font-size:18px;font-weight:700;margin-bottom:10px">Thao tác duyệt</h2>

                <div style="display:flex;gap:16px;flex-wrap:wrap">
                    @if($canApproveHere)
                        <button type="submit"
                            style="border:none;background:#16a34a;color:#fff;border-radius:999px;padding:8px 16px;cursor:pointer">
                            ✓ Duyệt và Lưu điểm
                        </button>
                        {{-- Nút Trả về --}}
                    @else
                        <button type="button"
                            style="border:none;background:#e5e7eb;color:#111827;border-radius:999px;padding:8px 16px;cursor:not-allowed"
                            disabled>
                            ✓ Đã duyệt
                        </button>
                    @endif
                </div>
            </div>
        </form>

        @if($canApproveHere)
            <div style="margin-top:10px;padding:0 18px">
                <form method="POST" action="{{ route('review.return-user', ['period' => $period->id, 'user' => $user->id]) }}">
                    @csrf
                    <div style="display:flex;gap:8px;align-items:center">
                        <input type="text" name="reason" placeholder="Lý do trả về..."
                            style="padding:6px 8px;border-radius:6px;border:1px solid #d1d5db;width:300px">
                        <button type="submit"
                            style="border:none;background:#f97373;color:#fff;border-radius:999px;padding:8px 16px;cursor:pointer">
                            ↩ Trả về cho sinh viên
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const inputs = document.querySelectorAll('.cd-score-input');
                const totalEl = document.getElementById('total-cd-score');

                function calcTotal() {
                    let sum = 0;
                    inputs.forEach(inp => {
                        let val = parseFloat(inp.value) || 0;
                        sum += val;
                    });
                    totalEl.innerText = sum.toFixed(1); // hoặc format tuỳ ý
                }

                inputs.forEach(inp => {
                    inp.addEventListener('input', calcTotal);
                });

                // Calculate initial total on page load
                calcTotal();
            });
        </script>

    </div>
@endsection