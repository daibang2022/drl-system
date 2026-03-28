@extends('layouts.app')

@section('content')
<div style="max-width: 1200px; margin: 0 auto; padding: 20px;">
    {{-- Nút quay lại Dashboard --}}
    <div style="margin-bottom: 12px;">
        <a href="{{ route('dashboard') }}" style="display:inline-flex;align-items:center;gap:6px;
                                              padding:6px 12px;border-radius:999px;
                                              border:1px solid #e5e7eb;background:#f9fafb;
                                              color:#111827;text-decoration:none;font-size:14px">
            ← Quay lại Dashboard
        </a>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h1 style="font-size: 28px; font-weight: 800;">🎓 Họp Xét Online</h1>
        @if(auth()->user()->isChiDoan())
            <a href="{{ route('review-meetings.create') }}" 
               style="padding: 12px 24px; background: #22c55e; color: white; border-radius: 10px; text-decoration: none; font-weight: 600;">
                ➕ Tạo Phiên Họp Mới
            </a>
        @endif
    </div>

    @if(session('ok'))
        <div style="padding: 14px; background: #dcfce7; color: #166534; border-radius: 10px; margin-bottom: 20px; font-weight: 600;">
            ✓ {{ session('ok') }}
        </div>
    @endif

    @if($meetings->isEmpty())
        <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 16px;">
            <div style="font-size: 64px; margin-bottom: 16px;">📋</div>
            <h3 style="color: #6b7280; font-weight: 600;">Chưa có phiên họp xét nào</h3>
            @if(auth()->user()->isChiDoan())
                <p style="color: #9ca3af; margin-top: 8px;">Bấm "Tạo Phiên Họp Mới" để bắt đầu</p>
            @endif
        </div>
    @else
        <div style="background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background: linear-gradient(135deg, #22c55e, #16a34a); color: white;">
                    <tr>
                        <th style="padding: 14px; text-align: left; font-weight: 700;">Kỳ Đánh Giá</th>
                        <th style="padding: 14px; text-align: left; font-weight: 700;">Trạng Thái</th>
                        <th style="padding: 14px; text-align: left; font-weight: 700;">Ngày Tạo</th>
                        <th style="padding: 14px; text-align: left; font-weight: 700;">Hành Động</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($meetings as $meeting)
                        <tr>
                            <td style="padding: 14px;">
                                <div style="font-weight: 700;">{{ $meeting->period->name ?? 'N/A' }}</div>
                                <div style="font-size: 12px; color: #6b7280;">Tạo bởi: {{ $meeting->creator->full_name ?? 'N/A' }}</div>
                                @if($meeting->google_meet_link)
                                    <div style="margin-top: 6px;">
                                        <a href="{{ $meeting->google_meet_link }}" target="_blank"
                                           style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #dbeafe; color: #1e40af; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600;">
                                            🎥 Tham gia Meet
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 14px;">
                                @if($meeting->status === 'draft')
                                    <span style="padding: 4px 12px; background: #f3f4f6; color: #6b7280; border-radius: 999px; font-size: 12px; font-weight: 600;">
                                        📝 Nháp
                                    </span>
                                @elseif($meeting->status === 'open')
                                    <span style="padding: 4px 12px; background: #dcfce7; color: #166534; border-radius: 999px; font-size: 12px; font-weight: 600;">
                                        ✅ Đang Mở
                                    </span>
                                @else
                                    <span style="padding: 4px 12px; background: #dbeafe; color: #1e40af; border-radius: 999px; font-size: 12px; font-weight: 600;">
                                        🔒 Đã Đóng
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 14px; color: #6b7280; font-size: 14px;">
                                {{ $meeting->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td style="padding: 14px;">
                                @if($meeting->status === 'draft' && auth()->user()->isChiDoan())
                                    <form action="{{ route('review-meetings.launch', $meeting) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" 
                                                style="padding: 8px 16px; background: #22c55e; color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;"
                                                onclick="return confirm('Phát động họp xét?')">
                                            🚀 Phát Động
                                        </button>
                                    </form>
                                    <a href="{{ route('review-meetings.statistics', $meeting) }}" 
                                       style="padding: 8px 16px; background: #f3f4f6; color: #111827; border-radius: 8px; text-decoration: none; font-weight: 600; margin-left: 8px;">
                                        ⚙️ Cấu Hình
                                    </a>
                                @elseif($meeting->status === 'open')
                                    <a href="{{ route('review-meetings.score', $meeting) }}" 
                                       style="padding: 8px 16px; background: #22c55e; color: white; border-radius: 8px; text-decoration: none; font-weight: 600;">
                                        ✏️ Chấm Điểm
                                    </a>
                                    @if(auth()->user()->isChiDoan())
                                        <a href="{{ route('review-meetings.statistics', $meeting) }}" 
                                           style="padding: 8px 16px; background: #3b82f6; color: white; border-radius: 8px; text-decoration: none; font-weight: 600; margin-left: 8px;">
                                            📊 Thống Kê
                                        </a>
                                    @endif
                                @else
                                    <a href="{{ route('review-meetings.statistics', $meeting) }}" 
                                       style="padding: 8px 16px; background: #f3f4f6; color: #111827; border-radius: 8px; text-decoration: none; font-weight: 600;">
                                        👁️ Xem Kết Quả
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
