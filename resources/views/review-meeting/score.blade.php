@extends('layouts.app')

@section('full')
    <div style="max-width: 100%; margin: 0; padding: 12px;">
        <!-- Header -->
        <div
            style="background: linear-gradient(135deg, #22c55e, #16a34a); color: white; border-radius: 16px; padding: 24px; margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 style="font-size: 28px; font-weight: 800; margin: 0 0 8px;">✏️ Chấm Điểm Họp Xét</h1>
                    <p style="margin: 0; opacity: 0.9;">{{ $reviewMeeting->period->name ?? 'N/A' }}</p>
                    @if($reviewMeeting->google_meet_link)
                        <a href="{{ $reviewMeeting->google_meet_link }}" target="_blank"
                            style="display: inline-flex; align-items: center; gap: 6px; margin-top: 12px; padding: 10px 20px; background: rgba(255,255,255,0.2); color: white; border: 2px solid rgba(255,255,255,0.5); border-radius: 10px; text-decoration: none; font-weight: 700; backdrop-filter: blur(10px);">
                            🎥 Tham gia Google Meet
                        </a>
                    @endif
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 14px; opacity: 0.9; margin-bottom: 4px;">Tiến độ của bạn</div>
                    <div style="font-size: 32px; font-weight: 900;">{{ $progress }}%</div>
                    <div style="font-size: 13px; opacity: 0.9;">{{ $scoredTargets }}/{{ $totalTargets }} đoàn viên</div>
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

        <!-- Form chấm điểm -->
        <form action="{{ route('review-meetings.submit-scores', $reviewMeeting) }}" method="POST">
            @csrf

            <div style="background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                <!-- Table Header -->
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; min-width: 800px;">
                        <thead style="background: linear-gradient(135deg, #22c55e, #16a34a); color: white;">
                            <tr>
                                <th
                                    style="padding: 16px; text-align: left; font-weight: 700; position: sticky; left: 0; background: linear-gradient(135deg, #22c55e, #16a34a); z-index: 10;">
                                    Đoàn Viên
                                </th>
                                @foreach($criteria as $crit)
                                    <th style="padding: 16px; text-align: center; font-weight: 700; min-width: 120px;">
                                        <div>{{ $crit->criteria->name }}</div>
                                        <div style="font-size: 11px; opacity: 0.8; font-weight: 400; margin-top: 4px;">
                                            {{ $crit->criteria->code }} (0-{{ $crit->max_score }})
                                        </div>
                                    </th>
                                @endforeach
                                <th style="padding: 16px; text-align: center; font-weight: 700; min-width: 150px;">
                                    Hành Động
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($targets as $target)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td
                                        style="padding: 16px; font-weight: 700; position: sticky; left: 0; background: white; z-index: 5;">
                                        <div style="color: #111827;">{{ $target->user->full_name }}</div>
                                        <div style="font-size: 12px; color: #6b7280; font-weight: 400; margin-top: 2px;">
                                            {{ $target->user->student_code }}
                                        </div>
                                    </td>
                                    @foreach($criteria as $crit)
                                        @php
                                            $key = $target->user_id . '_' . $crit->criteria_id;
                                            $currentScore = $myScores[$key]->score ?? '';
                                        @endphp
                                        <td style="padding: 16px; text-align: center;">
                                            <input type="number" name="scores[{{ $key }}]" value="{{ $currentScore }}" min="0"
                                                max="{{ $crit->max_score }}" step="0.5" placeholder="0"
                                                style="width: 80px; padding: 10px; border: 2px solid #e5e7eb; border-radius: 8px; text-align: center; font-weight: 600; font-size: 15px;">
                                        </td>
                                    @endforeach
                                    <td style="padding: 16px; text-align: center;">
                                        <a href="{{ route('review-meetings.review-student', [$reviewMeeting, $target]) }}"
                                            style="padding: 8px 16px; background: #5b21b6; color: white; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px; display: inline-block;">
                                            📋 Chi Tiết
                                        </a>
                                    </td>
                                </tr>
                            @endforeach

                            {{-- Hàng Tổng TB --}}
                            @php
                                // Tính tổng TB cho mỗi tiêu chí
                                $criteriaAverages = [];
                                $grandTotal = 0;
                                foreach ($criteria as $crit) {
                                    $sum = 0;
                                    $count = 0;
                                    foreach ($targets as $target) {
                                        $key = $target->user_id . '_' . $crit->criteria_id;
                                        if (isset($myScores[$key]) && $myScores[$key]->score !== null) {
                                            $sum += $myScores[$key]->score;
                                            $count++;
                                        }
                                    }
                                    $avg = $count > 0 ? round($sum / $count, 1) : 0;
                                    $criteriaAverages[$crit->criteria_id] = $avg;
                                    $grandTotal += $avg;
                                }
                            @endphp
                            <tr style="border-top: 3px solid #22c55e; background: #f0fdf4;">
                                <td
                                    style="padding: 16px; font-weight: 800; color: #166534; position: sticky; left: 0; background: #f0fdf4; z-index: 5;">
                                    Tổng TB
                                </td>
                                @foreach($criteria as $crit)
                                    <td
                                        style="padding: 16px; text-align: center; font-weight: 700; color: #166534; font-size: 16px;">
                                        {{ $criteriaAverages[$crit->criteria_id] }}
                                    </td>
                                @endforeach
                                <td
                                    style="padding: 16px; text-align: center; font-weight: 800; color: #166534; font-size: 18px;">
                                    {{ round($grandTotal, 1) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Footer -->
                <div style="padding: 20px; background: #f9fafb; border-top: 1px solid #e5e7eb;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                        <div style="color: #6b7280; font-size: 14px;">
                            ℹ️ Điền điểm cho các đoàn viên khác. Bạn có thể sửa phiếu trước khi Chi đoàn chốt điểm.
                        </div>
                        <div style="display: flex; gap: 12px;">
                            <a href="{{ route('review-meetings.index') }}"
                                style="padding: 12px 24px; background: #f3f4f6; color: #111827; border-radius: 10px; text-decoration: none; font-weight: 600;">
                                Quay lại
                            </a>
                            <button type="submit"
                                style="padding: 12px 32px; background: linear-gradient(135deg, #22c55e, #16a34a); color: white; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; font-size: 15px;">
                                💾 Lưu Phiếu Chấm
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- Hướng dẫn -->
        <div style="margin-top: 24px; padding: 20px; background: #fffbeb; border-radius: 12px; border: 2px dashed #fbbf24;">
            <h3 style="margin: 0 0 12px; font-size: 16px; font-weight: 700; color: #92400e;">💡 Hướng Dẫn</h3>
            <ul style="margin: 0; padding-left: 20px; color: #92400e; line-height: 1.8;">
                <li>Điền điểm cho <strong>tất cả đoàn viên khác</strong> trong chi đoàn (không tự chấm mình)</li>
                <li>Điểm phải nằm trong khoảng <strong>0 đến max_score</strong> của từng tiêu chí</li>
                <li>Bạn có thể lưu nháp và quay lại sửa bất cứ lúc nào</li>
                <li>Sau khi Chi đoàn chốt điểm, bạn không thể sửa được nữa</li>
            </ul>
        </div>
    </div>

    <style>
        /* Sticky column on scroll */
        table {
            position: relative;
        }

        input[type="number"]:focus {
            outline: none;
            border-color: #22c55e;
            background: #ecfdf5;
        }

        /* Remove spinner */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            opacity: 1;
        }
    </style>
@endsection