@extends('layouts.app')

@section('title', 'Kết quả của tôi')

@push('styles')
    <style>
        .result-wrap {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }

        .result-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 16px;
        }

        .result-header {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 16px;
            color: #1f2937;
        }

        .score-big {
            font-size: 48px;
            font-weight: 700;
            color: #0d6efd;
            text-align: center;
            margin: 20px 0;
        }

        .classification {
            text-align: center;
            font-size: 18px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 4px;
            display: inline-block;
        }

        .classification.excellent {
            background: #d1fae5;
            color: #065f46;
        }

        .classification.good {
            background: #dbeafe;
            color: #1e40af;
        }

        .classification.average {
            background: #fef3c7;
            color: #92400e;
        }

        .classification.weak {
            background: #fee2e2;
            color: #991b1b;
        }

        .score-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .score-row:last-child {
            border-bottom: none;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-primary {
            background: #0d6efd;
            color: #fff;
        }

        .btn-primary:hover {
            background: #0b5ed7;
        }

        .btn-secondary {
            background: #6c757d;
            color: #fff;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-success {
            background: #198754;
            color: #fff;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 16px;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        .alert-info {
            background: #cfe2ff;
            color: #084298;
            border: 1px solid #b6d4fe;
        }

        .alert-success {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
        }
    </style>
@endpush

@section('content')
    <div class="result-wrap">
        <div class="result-header">
            📊 Kết quả rèn luyện - {{ $period->academic_year }} HK{{ $period->semester }}
        </div>

        @if(!$result)
            <div class="alert alert-warning">
                ⚠️ Kết quả chưa được công bố. Vui lòng quay lại sau.
            </div>
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">← Quay lại Dashboard</a>
        @else
            {{-- Card: Điểm tổng và xếp loại --}}
            <div class="result-card">
                <div style="text-align: center;">
                    <div style="color: #6b7280; font-size: 14px; margin-bottom: 8px;">Tổng điểm</div>
                    <div class="score-big">{{ $result->final_total ?? 0 }}</div>

                    @if($result->classification)
                        <div style="margin-top: 16px;">
                            @php
                                $classMap = [
                                    'Xuất sắc' => 'excellent',
                                    'Giỏi' => 'good',
                                    'Khá' => 'average',
                                    'Trung bình' => 'average',
                                    'Yếu' => 'weak',
                                ];
                                $classType = $classMap[$result->classification] ?? 'average';
                            @endphp
                            <span class="classification {{ $classType }}">{{ $result->classification }}</span>
                        </div>
                    @endif

                    @if($result->published_at)
                        <div style="color: #9ca3af; font-size: 12px; margin-top: 12px;">
                            Công bố lúc: {{ $result->published_at->format('d/m/Y H:i') }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- Card: Chi tiết điểm --}}
            @if($result)
                <div class="result-card">
                    <div style="font-weight: 600; margin-bottom: 12px;">Chi tiết điểm số</div>

                    <div class="score-row">
                        <span>Điểm tự chấm:</span>
                        <strong>{{ $result->total_self_score ?? 0 }}</strong>
                    </div>

                    @if(!is_null($result->total_chi_doan_score))
                        <div class="score-row">
                            <span>Điểm chi đoàn:</span>
                            <strong>{{ $result->total_chi_doan_score }}</strong>
                        </div>
                    @endif

                    @if(!is_null($result->total_lien_chi_score))
                        <div class="score-row">
                            <span>Điểm liên chi:</span>
                            <strong>{{ $result->total_lien_chi_score }}</strong>
                        </div>
                    @endif

                    @if(!is_null($result->total_doan_truong_score))
                        <div class="score-row">
                            <span>Điểm đoàn trường:</span>
                            <strong>{{ $result->total_doan_truong_score }}</strong>
                        </div>
                    @endif

                    <div class="score-row"
                        style="border-top: 2px solid #e5e7eb; margin-top: 8px; padding-top: 12px; font-weight: 600;">
                        <span>Tổng điểm cuối cùng:</span>
                        <strong style="color: #0d6efd; font-size: 18px;">{{ $result->final_total ?? 0 }}</strong>
                    </div>
                </div>
            @elseif($assessment)
                {{-- Fallback nếu chưa có kết quả tính toán nhưng đã có phiếu --}}
                <div class="result-card">
                    <div class="alert alert-warning">
                        Kết quả chưa được tính toán chính thức. Dưới đây là dữ liệu từ phiếu chấm:
                    </div>
                    <div class="score-row">
                        <span>Điểm tự chấm:</span>
                        <strong>{{ $assessment->self_score ?? 0 }}</strong>
                    </div>
                    {{-- ... (old fallback logic or keep simple) ... --}}
                </div>
            @endif

            {{-- Nhận xét (nếu có) --}}
            @if($result->final_note)
                <div class="result-card">
                    <div style="font-weight: 600; margin-bottom: 8px;">📝 Nhận xét</div>
                    <div style="color: #4b5563; line-height: 1.6;">{{ $result->final_note }}</div>
                </div>
            @endif

            {{-- Trạng thái xác nhận (chỉ hiển thị nếu kỳ yêu cầu xác nhận) --}}
            @if($period->confirm_required)
                @if($confirmed)
                    <div class="alert alert-success">
                        ✅ Bạn đã xác nhận kết quả lúc {{ \Carbon\Carbon::parse($confirmed->confirmed_at)->format('d/m/Y H:i') }}
                        <br>
                        <strong>Lựa chọn:</strong> {{ $confirmed->choice === 'agree' ? 'Đồng ý' : 'Không đồng ý' }}
                        @if($confirmed->note)
                            <br><strong>Ý kiến:</strong> {{ $confirmed->note }}
                        @endif
                    </div>
                @else
                    <div class="alert alert-info">
                        ℹ️ Bạn chưa xác nhận kết quả này. Vui lòng xác nhận để hoàn tất.
                    </div>
                @endif
            @endif

            {{-- Nút hành động --}}
            <div style="display: flex; gap: 12px; margin-top: 20px;">
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">← Quay lại</a>

                @if($period->confirm_required && !$confirmed)
                    <a href="{{ route('result.confirm.show', $period) }}" class="btn btn-primary">
                        ✓ Xác nhận kết quả
                    </a>
                @endif
            </div>
        @endif
    </div>
@endsection