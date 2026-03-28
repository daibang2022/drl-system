@extends('layouts.app')

@section('full')
    <div style="max-width: 100%; margin: 0; padding: 12px;">
        <!-- Header -->
        <div
            style="background: linear-gradient(135deg, #064e3b, #047857); color: white; border-radius: 16px; padding: 24px; margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 style="font-size: 28px; font-weight: 800; margin: 0 0 8px;">📊 Thống Kê Họp Xét</h1>
                    <p style="margin: 0; opacity: 0.9;">{{ $reviewMeeting->period->name ?? 'N/A' }}</p>
                </div>
                <div style="text-align: right;">
                    <div
                        style="padding: 8px 16px; background: rgba(255,255,255,0.2); border-radius: 999px; font-weight: 700;">
                        @if($reviewMeeting->status === 'draft')
                            📝 Nháp
                        @elseif($reviewMeeting->status === 'open')
                            ✅ Đang Mở
                        @else
                            🔒 Đã Đóng
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if(session('ok'))
            <div
                style="padding: 14px; background: #dcfce7; color: #166534; border-radius: 10px; margin-bottom: 20px; font-weight: 600;">
                ✓ {{ session('ok') }}
            </div>
        @endif

        @if(session('error'))
            <div
                style="padding: 14px; background: #fee2e2; color: #991b1b; border-radius: 10px; margin-bottom: 20px; font-weight: 600;">
                ⚠ {{ session('error') }}
            </div>
        @endif

        <!-- Bảng thống kê -->
        <div
            style="background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 24px;">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; min-width: 1000px;">
                    <thead style="background: linear-gradient(135deg, #22c55e, #16a34a); color: white;">
                        <tr>
                            <th
                                style="padding: 16px; text-align: left; font-weight: 700; position: sticky; left: 0; background: linear-gradient(135deg, #22c55e, #16a34a); z-index: 10;">
                                Đoàn Viên
                            </th>
                            <th style="padding: 16px; text-align: center; font-weight: 700; min-width: 100px;">
                                Tiến Độ
                            </th>
                            @foreach($criteria as $crit)
                                <th style="padding: 16px; text-align: center; font-weight: 700; min-width: 120px;">
                                    <div>{{ $crit->criteria->name }}</div>
                                    <div style="font-size: 11px; opacity: 0.8; font-weight: 400; margin-top: 4px;">
                                        {{ $crit->criteria->code }}
                                    </div>
                                </th>
                            @endforeach

                            @if($reviewMeeting->status !== 'closed' && auth()->user()->isChiDoan())
                                <th style="padding: 16px; text-align: center; font-weight: 700; min-width: 120px;">
                                    Hành Động
                                </th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($targets as $target)
                            @php
                                $stat = $stats[$target->id];
                            @endphp
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td
                                    style="padding: 16px; font-weight: 700; position: sticky; left: 0; background: white; z-index: 5;">
                                    <div style="color: #111827;">{{ $target->user->full_name }}</div>
                                    <div style="font-size: 12px; color: #6b7280; font-weight: 400; margin-top: 2px;">
                                        {{ $target->user->student_code }}
                                    </div>
                                </td>
                                <td style="padding: 16px; text-align: center;">
                                    <div
                                        style="font-weight: 700; color: {{ $stat['progress'] >= 80 ? '#16a34a' : '#6b7280' }};">
                                        {{ $stat['progress'] }}%
                                    </div>
                                    <div style="font-size: 11px; color: #9ca3af; margin-top: 2px;">
                                        {{ $stat['scored_by'] }}/{{ $totalMembers - 1 }}
                                    </div>
                                </td>
                                @foreach($criteria as $crit)
                                    @php
                                        $avgScore = $stat['criteria_scores'][$crit->criteria_id] ?? null;
                                    @endphp
                                    <td style="padding: 16px; text-align: center;">
                                        @if($avgScore !== null)
                                            <div style="font-weight: 700; font-size: 16px; color: #111827;">
                                                {{ number_format($avgScore, 1) }}
                                            </div>
                                            <div style="font-size: 11px; color: #6b7280;">
                                                / {{ $crit->max_score }}
                                            </div>
                                        @else
                                            <span style="color: #d1d5db;">—</span>
                                        @endif
                                    </td>
                                @endforeach

                                @if($reviewMeeting->status !== 'closed' && auth()->user()->isChiDoan())
                                    <td style="padding: 16px; text-align: center;">
                                        <button
                                            onclick="openAdjustModal({{ $target->id }}, '{{ $target->user->full_name }}', {{ $target->adjusted_score ?? $stat['total_avg'] }})"
                                            style="padding: 6px 12px; background: #3b82f6; color: white; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">
                                            ✏️ Chỉnh
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach

                        {{-- Hàng Tổng TB --}}
                        @php
                            // Tính trung bình cho mỗi tiêu chí
                            $criteriaAverages = [];
                            foreach ($criteria as $crit) {
                                $sum = 0;
                                $count = 0;
                                foreach ($targets as $target) {
                                    $stat = $stats[$target->id];
                                    $avgScore = $stat['criteria_scores'][$crit->criteria_id] ?? null;
                                    if ($avgScore !== null) {
                                        $sum += $avgScore;
                                        $count++;
                                    }
                                }
                                $criteriaAverages[$crit->criteria_id] = $count > 0 ? round($sum / $count, 1) : 0;
                            }
                        @endphp
                        <tr style="border-top: 3px solid #22c55e; background: #f0fdf4;">
                            <td
                                style="padding: 16px; font-weight: 800; color: #166534; position: sticky; left: 0; background: #f0fdf4; z-index: 5;">
                                Tổng TB
                            </td>
                            <td style="padding: 16px; text-align: center; font-weight: 700; color: #166534;">
                                —
                            </td>
                            @foreach($criteria as $crit)
                                <td
                                    style="padding: 16px; text-align: center; font-weight: 700; color: #166534; font-size: 16px;">
                                    {{ $criteriaAverages[$crit->criteria_id] }}
                                </td>
                            @endforeach
                            @if($reviewMeeting->status !== 'closed')
                                <td style="padding: 16px;">
                                </td>
                            @endif
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Actions -->
        @if($reviewMeeting->status === 'open' && auth()->user()->isChiDoan())
            <div
                style="background: linear-gradient(135deg, #dc2626, #991b1b); color: white; border-radius: 16px; padding: 24px;">
                <h3 style="margin: 0 0 12px; font-size: 18px; font-weight: 800;">🔒 Chốt Điểm Họp Xét</h3>
                <p style="margin: 0 0 20px; opacity: 0.9; font-size: 14px;">
                    Sau khi chốt, điểm sẽ được lưu vào phiếu rèn luyện và không thể sửa. Vui lòng kiểm tra kỹ trước khi chốt.
                </p>
                <form action="{{ route('review-meetings.finalize', $reviewMeeting) }}" method="POST"
                    onsubmit="return confirm('⚠️ XÁC NHẬN CHỐT ĐIỂM?\n\nSau khi chốt:\n- Điểm sẽ được lưu vào StudentSelfAssessment\n- Phiên họp chuyển sang trạng thái Đã Đóng\n- Không thể sửa được nữa\n\nBạn có chắc chắn muốn chốt?')">
                    @csrf
                    <button type="submit"
                        style="padding: 14px 32px; background: white; color: #dc2626; border: none; border-radius: 10px; font-weight: 700; font-size: 16px; cursor: pointer;">
                        ✓ Chốt Điểm Toàn Bộ
                    </button>
                </form>
            </div>
        @elseif($reviewMeeting->status === 'closed')
            <div style="background: #dbeafe; color: #1e40af; border-radius: 16px; padding: 24px; text-align: center;">
                <div style="font-size: 48px; margin-bottom: 12px;">🎉</div>
                <h3 style="margin: 0 0 8px; font-size: 20px; font-weight: 800;">Phiên Họp Đã Đóng</h3>
                <p style="margin: 0; font-size: 14px;">
                    Điểm đã được lưu vào phiếu rèn luyện. Đoàn viên có thể xem kết quả ở chế độ chỉ đọc.
                </p>
            </div>
        @endif

        <div style="margin-top: 20px; text-align: center;">
            <a href="{{ route('review-meetings.index') }}"
                style="padding: 12px 24px; background: #f3f4f6; color: #111827; border-radius: 10px; text-decoration: none; font-weight: 600; display: inline-block;">
                ← Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- Modal chỉnh điểm -->
    <div id="adjustModal"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 16px; padding: 32px; max-width: 500px; width: 90%;">
            <h3 style="margin: 0 0 16px; font-size: 20px; font-weight: 800;">✏️ Chỉnh Điểm</h3>

            <form id="adjustForm" method="POST">
                @csrf
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 8px; color: #111827;">
                        Đoàn viên: <span id="targetName" style="color: #16a34a;"></span>
                    </label>
                    <input type="number" name="adjusted_score" id="adjustedScore" step="0.1" min="0" required
                        style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 16px; font-weight: 700;">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 8px; color: #111827;">
                        Ghi chú (tùy chọn)
                    </label>
                    <textarea name="note" rows="3"
                        style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 14px; font-family: inherit;"
                        placeholder="Lý do chỉnh điểm..."></textarea>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button type="button" onclick="closeAdjustModal()"
                        style="flex: 1; padding: 12px; background: #f3f4f6; color: #111827; border: none; border-radius: 10px; font-weight: 600; cursor: pointer;">
                        Hủy
                    </button>
                    <button type="submit"
                        style="flex: 1; padding: 12px; background: #22c55e; color: white; border: none; border-radius: 10px; font-weight: 700; cursor: pointer;">
                        Lưu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAdjustModal(targetId, targetName, currentScore) {
            document.getElementById('adjustModal').style.display = 'flex';
            document.getElementById('targetName').textContent = targetName;
            document.getElementById('adjustedScore').value = currentScore;
            document.getElementById('adjustForm').action = '{{ route("review-meetings.adjust-score", [$reviewMeeting, ":target"]) }}'.replace(':target', targetId);
        }

        function closeAdjustModal() {
            document.getElementById('adjustModal').style.display = 'none';
        }

        // Close on outside click
        document.getElementById('adjustModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeAdjustModal();
            }
        });
    </script>
@endsection