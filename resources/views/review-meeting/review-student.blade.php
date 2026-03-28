@extends('layouts.app')

@section('content')
<style>
    .review-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .review-header {
        background: linear-gradient(135deg, #5b21b6, #7c3aed);
        color: white;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 24px;
        text-align: center;
    }
    
    .student-card {
        background: white;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 24px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    
    .vote-section {
        background: #fff7ed;
        border: 2px solid #fb923c;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 24px;
    }
    
    .vote-btn {
        width: 100%;
        padding: 16px;
        border: none;
        border-radius: 12px;
        font-weight: 700;
        font-size: 16px;
        cursor: pointer;
        margin-bottom: 12px;
        transition: all 0.2s;
    }
    
    .btn-keep {
        background: #22c55e;
        color: white;
    }
    
    .btn-keep:hover {
        background: #16a34a;
        transform: translateY(-2px);
    }
    
    .btn-lower {
        background: #ef4444;
        color: white;
    }
    
    .btn-lower:hover {
        background: #dc2626;
        transform: translateY(-2px);
    }
    
    .results-card {
        background: white;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    
    .progress-bar {
        width: 100%;
        height: 32px;
        background: #f3f4f6;
        border-radius: 999px;
        overflow: hidden;
        margin-top: 8px;
    }
    
    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #22c55e, #16a34a);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 13px;
        transition: width 0.3s;
    }
    
    .criteria-item {
        background: white;
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 12px;
    }
    
    .score-input {
        width: 100%;
        padding: 12px;
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        font-size: 16px;
        font-weight: 600;
        text-align: center;
    }
    
    .score-input:focus {
        outline: none;
        border-color: #22c55e;
        background: #ecfdf5;
    }
</style>

<div class="review-container">
    <!-- Header -->
    <div class="review-header">
        <h1 style="font-size: 28px; font-weight: 800; margin: 0 0 8px;">
            📋 HỌP XÉT DUYỆT ĐIỂM RÈN LUYỆN
        </h1>
        <p style="margin: 0; opacity: 0.9;">
            {{ $reviewMeeting->period->name ?? 'N/A' }} | Chi Đoàn {{ auth()->user()->branch->name ?? 'N/A' }}
        </p>
    </div>

    @if(session('ok'))
        <div style="padding: 14px; background: #dcfce7; color: #166534; border-radius: 10px; margin-bottom: 20px; font-weight: 600;">
            ✓ {{ session('ok') }}
        </div>
    @endif

    @if(session('error'))
        <div style="padding: 14px; background: #fee2e2; color: #991b1b; border-radius: 10px; margin-bottom: 20px; font-weight: 600;">
            ⚠ {{ session('error') }}
        </div>
    @endif

    <!-- Student Info -->
    <div class="student-card">
        <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 16px;">
            <div style="font-size: 48px;">👤</div>
            <div style="flex: 1;">
                <h2 style="margin: 0 0 4px; font-size: 24px; font-weight: 800; color: #111827;">
                    Sinh Viên Đang Xét
                </h2>
                <div style="font-size: 18px; font-weight: 700; color: #5b21b6;">
                    **Họ và Tên:** {{ $student->full_name }}
                </div>
                <div style="font-size: 14px; color: #6b7280; margin-top: 4px;">
                    **Mã SV:** {{ $student->student_code }}
                </div>
            </div>
            <div style="text-align: right;">
                @php
                    $totalScore = $selfScores->sum('self_score');
                @endphp
                <div style="font-size: 14px; color: #6b7280;">**Điểm Chi Đoàn Duyệt (Trước họp):**</div>
                <div style="font-size: 32px; font-weight: 900; color: #f59e0b;">{{ $totalScore }} điểm</div>
                <div style="padding: 4px 12px; background: #fef3c7; color: #92400e; border-radius: 999px; font-size: 12px; font-weight: 600; display: inline-block; margin-top: 4px;">
                    **Xếp Loại Hiện Tại:** TỐT
                </div>
            </div>
        </div>
    </div>

    <!-- Voting Section -->
    @if($target->user_id != auth()->id())
        <div class="vote-section">
            <h3 style="margin: 0 0 16px; font-size: 20px; font-weight: 800; color: #ea580c;">
                📊 BỎ PHIẾU ĐÁNH GIÁ TIÊU CHÍ
            </h3>
            
            <form action="{{ route('review-meetings.submit-student-vote', [$reviewMeeting, $target]) }}" method="POST">
                @csrf
                
                @foreach($criteria as $crit)
                    @php
                        $selfScore = $selfScores[$crit->criteria_id]->self_score ?? 0;
                        $myScore = $myVote[$crit->criteria_id]->score ?? '';
                    @endphp
                    <div class="criteria-item">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                            <div style="flex: 1;">
                                <div style="font-weight: 700; color: #111827; font-size: 16px;">
                                    {{ $crit->criteria->name }}
                                </div>
                                <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                                    {{ $crit->criteria->code }} • Điểm tự chấm: <strong>{{ $selfScore }}</strong> / {{ $crit->max_score }}
                                </div>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 12px; align-items: center;">
                            <label style="flex: 1; font-weight: 600; color: #6b7280;">Điểm bạn chấm (0-{{ $crit->max_score }}):</label>
                            <input type="number" 
                                   name="scores[{{ $crit->criteria_id }}]" 
                                   value="{{ $myScore }}"
                                   min="0" 
                                   max="{{ $crit->max_score }}"
                                   step="0.5"
                                   class="score-input"
                                   style="width: 120px;"
                                   required
                                   placeholder="0">
                        </div>
                    </div>
                @endforeach

                <div style="margin-top: 24px; padding-top: 24px; border-top: 2px dashed #fb923c;">
                    <button type="submit" 
                            style="width: 100%; padding: 16px; background: linear-gradient(135deg, #22c55e, #16a34a); color: white; border: none; border-radius: 12px; font-weight: 700; font-size: 18px; cursor: pointer;">
                        💾 LƯU PHIẾU ĐÁNH GIÁ
                    </button>
                </div>
            </form>
        </div>
    @else
        <div style="padding: 24px; background: #f3f4f6; border-radius: 16px; text-align: center; margin-bottom: 24px;">
            <div style="font-size: 48px; margin-bottom: 12px;">🚫</div>
            <div style="font-weight: 700; font-size: 18px; color: #6b7280;">
                Bạn không thể tự đánh giá mình
            </div>
        </div>
    @endif

    <!-- Results -->
    <div class="results-card">
        <h3 style="margin: 0 0 20px; font-size: 20px; font-weight: 800; color: #2563eb;">
            📈 Kết Quả Bỏ Phiếu Hiện Tại
        </h3>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
            <div style="padding: 16px; background: #f0fdf4; border-radius: 12px; text-align: center;">
                <div style="font-size: 14px; color: #166534; margin-bottom: 4px;">Thành viên đã tham gia:</div>
                <div style="font-size: 32px; font-weight: 900; color: #16a34a;">
                    {{ $voteStats[$criteria->first()->criteria_id]['count'] ?? 0 }}/{{ $voteStats[$criteria->first()->criteria_id]['total_members'] ?? 0 }}
                </div>
            </div>
            <div style="padding: 16px; background: #fef2f2; border-radius: 12px; text-align: center;">
                <div style="font-size: 14px; color: #991b1b; margin-bottom: 4px;">Tỷ lệ đồng ý Hạ mức cần đạt:</div>
                <div style="font-size: 32px; font-weight: 900; color: #dc2626;">70%</div>
            </div>
        </div>

        @foreach($criteria as $crit)
            @php
                $stats = $voteStats[$crit->criteria_id];
                $avgScore = $stats['avg'] ?? 0;
                $count = $stats['count'];
                $total = $stats['total_members'];
                $percentage = $total > 0 ? round(($count / $total) * 100) : 0;
            @endphp
            <div style="margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <div style="font-weight: 700; color: #111827;">{{ $crit->criteria->name }}</div>
                    <div style="font-weight: 700; color: #16a34a;">
                        Điểm TB: {{ number_format($avgScore, 1) }} / {{ $crit->max_score }}
                    </div>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: {{ $percentage }}%;">
                        {{ $percentage }}% ({{ $count }} phiếu)
                    </div>
                </div>
            </div>
        @endforeach

        @if($voteStats[$criteria->first()->criteria_id]['count'] >= ($voteStats[$criteria->first()->criteria_id]['total_members'] * 0.7))
            <div style="padding: 16px; background: #fef3c7; border-radius: 12px; margin-top: 20px;">
                <div style="font-weight: 700; color: #92400e;">
                    ⚠ **Tình trạng:** Hiện tại tỷ lệ Đồng ý Hạ mức là **{{ round(($voteStats[$criteria->first()->criteria_id]['count'] / $voteStats[$criteria->first()->criteria_id]['total_members']) * 100) }}%** (< 70%). Theo Quy chế, **Xếp loại KHÔNG THAY ĐỔI** (vẫn là TỐT).
                </div>
            </div>
        @endif
    </div>

    <!-- Navigation -->
    <div style="margin-top: 24px; text-align: center;">
        <a href="{{ route('review-meetings.score', $reviewMeeting) }}" 
           style="padding: 12px 24px; background: #f3f4f6; color: #111827; border-radius: 10px; text-decoration: none; font-weight: 600; display: inline-block;">
            ← Quay lại danh sách sinh viên
        </a>
    </div>
</div>
@endsection
