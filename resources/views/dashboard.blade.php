@extends('layouts.app')

@section('title', 'Dashboard - Đánh giá rèn luyện')

@push('styles')
<style>
  :root{
    --rail:#0f172a;--rail-ink:#94a3b8;--sidebar:#fff;--bg:#f6f7fb;--card:#fff;--ink:#111827;
    --muted:#6b7280;--brand:#16a34a;--primary:#2563eb;--ok:#16a34a;--warn:#f59e0b;--danger:#dc2626;
    --chip:#eef2ff;--chip-ink:#3730a3;--radius:14px;
  }
  *{box-sizing:border-box}
  html,body{height:100%}
  body{margin:0;background:var(--bg);color:var(--ink);font:14px/1.5 system-ui,Segoe UI,Roboto,Arial}
  .app{display:grid;grid-template-columns:56px 220px 1fr;min-height:100vh}
  @media (max-width: 992px){.app{grid-template-columns:56px 1fr}}
  .rail{background:var(--rail);color:var(--rail-ink);display:flex;flex-direction:column;align-items:center;padding:10px 0;gap:18px}
  .dot{width:8px;height:8px;border-radius:50%;background:#22d3ee;margin-top:8px}
  .rail .ico{width:28px;height:28px;border-radius:8px;background:#1f2937;display:flex;align-items:center;justify-content:center;color:#e5e7eb}
  .sidebar{background:var(--sidebar);border-right:1px solid #e5e7eb;padding:18px 14px;display:flex;flex-direction:column}
  .sb-title{font-weight:800;margin-bottom:12px}
  .nav{list-style:none;margin:0;padding:8px 0;display:grid;gap:6px}
  .nav a{display:flex;align-items:center;gap:10px;color:var(--ink);text-decoration:none;padding:10px 12px;border-radius:10px}
  .nav a .dot2{width:8px;height:8px;border-radius:50%;background:#9ca3af}
  .nav a.active{background:#ecfdf5}
  .nav a.active .lbl{color:#065f46;font-weight:700}
  .nav a.active .dot2{background:var(--brand)}
  .nav a.disabled{pointer-events:none;opacity:.5}
  .main{display:flex;flex-direction:column}
  .topbar{position:sticky;top:0;z-index:10;background:#ffffffb3;backdrop-filter:saturate(180%) blur(10px);border-bottom:1px solid #e5e7eb}
  .topbar-in{display:flex;align-items:center;justify-content:space-between;padding:12px 18px}


  .h1{font-size:18px;font-weight:800}
  .period-select select{appearance:none;background:#f8fafc;border:1px solid #e5e7eb;border-radius:10px;padding:8px 12px;font-weight:600}
  .userbox{display:flex;align-items:center;gap:10px}
  .avatar{width:28px;height:28px;border-radius:999px;background:#dbeafe;color:#1e40af;display:flex;align-items:center;justify-content:center;font-weight:800}
  .role{font-size:12px;color:var(--muted)}
  .logout{margin-left:8px;background:#f3f4f6;border:1px solid #e5e7eb;border-radius:999px;padding:6px 10px;cursor:pointer}
  .wrap{padding:18px}
  .grid{display:grid;gap:16px}
  @media (min-width:1024px){.grid{grid-template-columns:repeat(12,1fr)}}
  .card{background:var(--card);border-radius:var(--radius);box-shadow:0 2px 10px rgba(0,0,0,.06);padding:16px}
  .span-3{grid-column:span 12}
  @media (min-width:1024px){.span-3{grid-column:span 3}}
  .span-6{grid-column:span 12}
  @media (min-width:1024px){.span-6{grid-column:span 6}}
  .span-9{grid-column:span 12}
  @media (min-width:1024px){.span-9{grid-column:span 9}}
  .title{font-size:22px;font-weight:800;margin:0 0 12px}
  .muted{color:var(--muted)}
  .kpi{font-size:28px;font-weight:900;margin:6px 0}
  .chip{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:6px 12px;font-weight:700}
  .chip.ok{background:#ecfdf5;color:#065f46}
  .chip.warn{background:#fffbeb;color:#92400e}
  .chip.neu{background:#eef2ff;color:#3730a3}
  .chip.danger{background:#fee2e2;color:#b91c1c}
  .small{font-size:12px;color:var(--muted)}
  table{width:100%;border-collapse:collapse}
  th,td{padding:10px;border-bottom:1px solid #eee;text-align:left}
  th{color:#6b7280;text-transform:uppercase;font-size:12px;letter-spacing:.02em}
  .btn{display:inline-flex;align-items:center;gap:8px;border:none;border-radius:999px;padding:8px 12px;cursor:pointer;font-weight:700}
  .btn-approve{background:#dcfce7;color:#166534}
  .select{appearance:none;background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:8px 36px 8px 10px;position:relative}
  .select-wrap{position:relative;display:inline-block}
  .select-wrap:after{content:"▾";position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#6b7280}
  .hero{background:url('https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?q=80&w=1200&auto=format&fit=crop') center/cover;border-radius:var(--radius);min-height:160px;position:relative;overflow:hidden}
  .hero .tag{position:absolute;right:-34px;top:26px;background:#fff;border-radius:999px;padding:10px 34px;font-weight:900;transform:rotate(90deg);box-shadow:0 6px 20px rgba(0,0,0,.12)}
  /* Replace your existing grid setup with this improvement */
.app {
  display: grid;
  grid-template-columns: 56px 1fr;
  min-height: 100vh;
}

@media (min-width: 992px) {
  .app {
    grid-template-columns: 56px 220px 1fr;
  }
}

.sidebar {
  position: absolute;
  left: 56px; /* Sau rail */
  top: 0;
  bottom: 0;
  width: 220px;
  background: var(--sidebar);
  border-right: 1px solid #e5e7eb;
  padding: 18px 14px;
  display: flex; /* Always flex for transition */
  flex-direction: column;
  z-index: 100;
  box-shadow: 4px 0 24px rgba(0,0,0,0.1);
  transform: translateX(-100%); /* Hidden by default */
  transition: transform 0.3s ease;
  pointer-events: none; /* Disable interaction when hidden */
}

.sidebar.active {
  transform: translateX(0); /* Slide in */
  pointer-events: auto; /* Enable interaction when visible */
}

/* Overlay khi sidebar mở (mobile) */
.sidebar-overlay {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  z-index: 99;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.sidebar-overlay.active {
  display: block;
  opacity: 1;
}

.hamburger {
  display: block;
  font-size: 24px;
  background: none;
  border: none;
  cursor: pointer;
  margin-right: 12px;
  padding: 6px 10px;
  border-radius: 6px;
  transition: all 0.2s;
}

.hamburger:hover {
  background: rgba(0, 0, 0, 0.05);
}

.hamburger:active {
  transform: scale(0.95);
}

@media (min-width: 992px) {
  .sidebar {
    display: flex;
    flex-direction: column;
    position: static; /* Reset position on desktop */
    box-shadow: none;
    transform: translateX(0);
  }
  .hamburger {
    display: none;
  }
  .sidebar-overlay {
    display: none !important;
  }
}

</style>
@endpush

@section('full')
@php
    use App\Models\User;
    use App\Models\StudentSelfAssessment;
    use App\Models\PositionType;
    use Illuminate\Support\Facades\Route as RouteFacade;

    $user      = auth()->user();
    $hasPeriod = isset($currentPeriod) && $currentPeriod;
    $periodId  = $hasPeriod ? $currentPeriod->id : null;

    $periodOptions = $periodOptions ?? [];
    $unitOptions   = $unitOptions ?? [];

    $selectedUnitId = is_array($selectedUnit ?? null)
        ? ($selectedUnit['id'] ?? null)
        : (optional($selectedUnit)->id);

    // Tóm tắt chung (trạng thái phiếu, điểm, hạn)
    $sum = (object)[
        'status'        => $summary->status        ?? 'draft',
        'status_text'   => $summary->status_text   ?? 'CHƯA GỬI',
        'submitted_at'  => $summary->submitted_at  ?? null,
        'current_score' => (int)($summary->current_score ?? 0),
        'max_score'     => (int)($summary->max_score ?? 100),
        'deadline'      => $summary->deadline      ?? null,
        'days_left'     => $summary->days_left     ?? null,
        'submitted'     => (int)($summary->submitted ?? 0),
        'total'         => (int)($summary->total ?? 0),
        'pending'       => (int)($summary->pending ?? 0),
    ];

    // ===== Xác định route dùng để "Duyệt" theo cấp =====
    $posId = (int) ($user->position_type_id ?? PositionType::DOAN_VIEN);

    // Nếu là Cán bộ chi đoàn -> khóa chi đoàn theo branch_id của chính mình
    if ($posId === PositionType::CHI_DOAN && $user->branch_id) {
        $selectedUnitId = (int) $user->branch_id;

        // Chỉ giữ lại option đúng chi đoàn đó để dropdown không liệt kê các chi đoàn khác
        $unitOptions = collect($unitOptions)
            ->where('id', $selectedUnitId)
            ->values()
            ->all();
    }

    // route duyệt nhanh theo từng cấp
    $candidateRoute = null;
    if ($posId === PositionType::CHI_DOAN) {
        $candidateRoute = 'review.approve-user';      // Chi đoàn
    } elseif ($posId === PositionType::LIEN_CHI) {
        $candidateRoute = 'approve.approve-user';     // Liên chi
    } elseif ($posId === PositionType::DOAN_TRUONG) {
        $candidateRoute = 'final.finalize-user';      // Đoàn trường
    }

    $routeName = null;
    if ($candidateRoute && RouteFacade::has($candidateRoute)) {
        $routeName = $candidateRoute;
    }

    // route xem chi tiết theo từng cấp
    $detailRouteName = null;
    if ($posId === PositionType::CHI_DOAN && RouteFacade::has('review.show')) {
        $detailRouteName = 'review.show';
    } elseif ($posId === PositionType::LIEN_CHI && RouteFacade::has('approve.show')) {
        $detailRouteName = 'approve.show';
    } elseif ($posId === PositionType::DOAN_TRUONG && RouteFacade::has('final.show')) {
        $detailRouteName = 'final.show';
    }

    // route danh sách tổng hợp (List)
    $listRoute = '#';
    if ($posId === PositionType::CHI_DOAN && RouteFacade::has('review.index')) {
        $listRoute = route('review.index');
    } elseif ($posId === PositionType::LIEN_CHI && RouteFacade::has('approve.index')) {
        $listRoute = route('approve.index');
    } elseif ($posId === PositionType::DOAN_TRUONG && RouteFacade::has('final.index')) {
        $listRoute = route('final.index');
    }

    // Điều kiện hiển thị menu QL tài khoản
    $showUserMgmt = $posId > PositionType::DOAN_VIEN;

    // Năm/kỳ cho link QL tiêu chí
    $dashYear = $hasPeriod
        ? ($currentPeriod->academic_year ?? now()->format('Y') . '-' . (now()->year + 1))
        : (now()->month >= 8 ? now()->year . '-' . (now()->year + 1) : (now()->year - 1) . '-' . now()->year);
    $dashSem  = $hasPeriod ? ($currentPeriod->semester ?? 1) : 1;

    // Chip trạng thái
    $st         = strtolower($sum->status);
    $chipClass  = in_array($st, ['submitted','reviewed','approved','final']) ? 'ok'
                 : ($st === 'returned' ? 'danger' // Added returned
                 : ($st === 'open' ? 'neu' : 'warn'));
    $statusText = strtoupper($summary->status_text ?? ($chipClass === 'ok' ? 'ĐÃ GỬI' : 'ĐANG MỞ'));
@endphp


<div class="app">
  <!-- Overlay (mobile only) -->
  <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

  <!-- Rail trái -->
  <div class="rail">
    <div class="dot"></div>
    <div class="ico">🏠</div>
    <div class="ico">📝</div>
    <div class="ico">📄</div>
    <div class="ico">📊</div>
  </div>

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sb-title">Đoàn TN</div>
    <nav>
      <ul class="nav">
        <li>
          <a class="active" href="{{ route('dashboard') }}">
            <span class="dot2"></span><span class="lbl">Dashboard</span>
          </a>
        </li>

        <li>
          @if($hasPeriod)
            <a href="{{ route('self.index', ['period'=>$periodId]) }}">
              <span class="dot2"></span><span class="lbl">Đánh giá kỳ này</span>
            </a>
          @else
            <a class="disabled" href="#" onclick="return false;">
              <span class="dot2"></span><span class="lbl">Đánh giá kỳ này (chưa có kỳ)</span>
            </a>
          @endif
        </li>

        @if($posId !== PositionType::DOAN_VIEN)
        <li><a href="{{ $listRoute }}"><span class="dot2"></span><span class="lbl">Danh sách phiếu</span></a></li>
        @endif
        
        
        {{-- Menu Họp Xét Online (chỉ hiện cho Đoàn viên và Chi đoàn) --}}
        @if(in_array($posId, [PositionType::DOAN_VIEN, PositionType::CHI_DOAN]))
        <li>
          <a href="{{ route('review-meetings.index') }}">
            <span class="dot2"></span><span class="lbl">Họp Xét Online</span>
          </a>
        </li>
        @endif
        
        @if($posId === PositionType::DOAN_TRUONG)
        <li><a href="{{ url('/bao-cao') }}"><span class="dot2"></span><span class="lbl">Báo cáo</span></a></li>
        @endif

        @can('is-doan-truong')
        <li>
          <a href="{{ route('periods.index') }}">
            <span class="dot2"></span><span class="lbl">Quản lý kỳ đánh giá</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.section-builder', ['year'=>$dashYear,'semester'=>$dashSem]) }}">
            <span class="dot2"></span><span class="lbl">QL tiêu chí</span>
          </a>
        </li>
        @endcan

        @if($showUserMgmt)
        <li>
          <a href="{{ route('users.index') }}">
            <span class="dot2"></span><span class="lbl">Quản lý tài khoản</span>
          </a>
        </li>
        @endif
      </ul>
    </nav>
  </aside>

  <!-- Main -->
  <main class="main">
    <div class="topbar">
      <div class="topbar-in">
        <button onclick="toggleSidebar()" class="hamburger" style="font-size:24px;background:none;border:none;cursor:pointer;margin-right:12px">
          ☰
        </button>
        <div class="h1">Trang tổng quan</div>

        <div style="display:flex;align-items:center;gap:16px">
          <!-- Bộ lọc kỳ -->
          <div class="period-select">
            <form method="GET" action="{{ route('dashboard') }}">
              <div class="select-wrap">
                <select name="period_id" onchange="this.form.submit()">
                  @forelse($periodOptions as $op)
                    <option value="{{ $op['id'] }}"
                      {{ ($hasPeriod && $currentPeriod->id == $op['id']) ? 'selected' : '' }}>
                      {{ $op['label'] }}
                    </option>
                  @empty
                    <option value="">Chưa có kỳ</option>
                  @endforelse
                </select>
              </div>
            </form>
          </div>

          @can('is-doan-truong')
          <a href="{{ route('admin.section-builder',['year'=>$dashYear,'semester'=>$dashSem]) }}"
             class="logout" title="Quản lý tiêu chí">Quản lý tiêu chí</a>
          @endcan

          @if($showUserMgmt)
          <a href="{{ route('users.index') }}" class="logout" title="Quản lý tài khoản">Quản lý tài khoản</a>
          @endif

          {{-- Nút xem Kết quả kỳ này (Đoàn trường) --}}
          @can('is-doan-truong')
            @if($hasPeriod && $periodId)
              <a href="{{ route('admin.periods.results', ['period' => $periodId]) }}"
                 class="logout"
                 title="Xem kết quả kỳ này">
                Kết quả kỳ này
              </a>
            @endif
          @endcan

          <!-- Notification Bell -->
          @include('components.notification-bell')

          <!-- User -->
          <div class="userbox">
            <div class="avatar">{{ strtoupper(substr($user->full_name ?? $user->username ?? 'U',0,1)) }}</div>
            <div>
              <div style="font-weight:700">{{ $user->full_name ?? $user->username }}</div>
              <div class="role">
@switch((int) ($user->position_type_id ?? PositionType::DOAN_VIEN))
  @case(PositionType::DOAN_TRUONG) Đoàn trường @break
  @case(PositionType::LIEN_CHI)    Liên chi đoàn @break
  @case(PositionType::CHI_DOAN)    Cán bộ chi đoàn @break
  @default                         Đoàn viên
@endswitch
              </div>
            </div>

            <a href="{{ route('profile.show') }}" class="logout" style="text-decoration:none;">
              Hồ sơ
            </a>

            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button class="logout" type="submit">Đăng xuất</button>
            </form>
          </div>

        </div>
      </div>
    </div>

    <div class="wrap" style="padding-bottom:0">
      @if(session('ok'))
          <div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#064e3b;padding:12px;border-radius:12px;margin-bottom:16px">
              ✅ {{ session('ok') }}
          </div>
      @endif
      @if(session('error'))
          <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:12px;border-radius:12px;margin-bottom:16px">
              ⚠️ {{ session('error') }}
          </div>
      @endif
    </div>

    <div class="wrap">
      <div class="grid">
        <!-- Trạng thái kỳ này -->
        <div class="card span-3">
          <div class="muted">Trạng thái kỳ này</div>
          <div style="display:flex;align-items:center;gap:10px;margin-top:8px">
            <span class="chip {{ $chipClass }}">{{ $statusText }}</span>
          </div>
          @if(!empty($sum->submitted_at))
            <div class="small" style="margin-top:8px">Gửi lúc: {{ $sum->submitted_at }}</div>
          @endif
        </div>

        <!-- Tổng điểm hiện tại -->
        <div class="card span-3">
          <div class="muted">Tổng điểm hiện tại</div>
          <div class="kpi">{{ $sum->current_score }}/{{ $sum->max_score }}</div>
          <div class="small">Tự chấm + chi đoàn</div>
          @if($currentPeriod)
            <a href="{{ route('my-result.show', $currentPeriod) }}" 
               style="display:inline-block;margin-top:8px;padding:4px 12px;background:#0d6efd;color:#fff;border-radius:4px;text-decoration:none;font-size:12px;font-weight:600">
              📊 Xem chi tiết
            </a>
          @endif
        </div>

        <!-- Hạn cuối đánh giá -->
        <div class="card span-3">
          <div class="muted">Hạn cuối đánh giá</div>
          <div class="kpi">{{ $sum->deadline ?? '—' }}</div>
          @if(!is_null($sum->days_left))
            <div class="small">Còn {{ $sum->days_left }} ngày</div>
          @endif
        </div>

        <!-- Hero -->
        <div class="span-3 hero">
          <div class="tag">Đoàn viên</div>
        </div>

        <!-- Tình hình nộp phiếu chi đoàn -->
        <div class="card span-9">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:6px">
            <div class="muted" style="font-weight:700">Tình hình nộp phiếu chi đoàn</div>

            <form method="GET" action="{{ route('dashboard') }}">
              @if($hasPeriod && $periodId)
                  <input type="hidden" name="period_id" value="{{ $periodId }}">
              @endif

              @if($posId === PositionType::CHI_DOAN)
                  <input type="hidden" name="unit_id" value="{{ $selectedUnitId }}">
                  <div class="muted">
                      Chi đoàn: {{ optional($user->branch)->name ?? '—' }}
                  </div>
              @else
                  <div class="select-wrap">
                    <select name="unit_id" onchange="this.form.submit()">
                      @foreach($unitOptions as $u)
                        <option value="{{ $u['id'] }}" {{ ($selectedUnitId === $u['id']) ? 'selected':'' }}>
                          {{ $u['label'] }}
                        </option>
                      @endforeach
                    </select>
                  </div>
              @endif
            </form>

          </div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:8px">
            <div class="card" style="box-shadow:none;border:1px dashed #e5e7eb">
              <div class="muted">Đã nộp / Tổng</div>
              <div class="kpi" style="color:var(--ok)">{{ $sum->submitted }} / {{ $sum->total }}</div>
            </div>
            <div class="card" style="box-shadow:none;border:1px dashed #e5e7eb">
              <div class="muted">Phiếu chờ duyệt</div>
              <div class="kpi">{{ $sum->pending }}</div>
            </div>
          </div>

          <div style="margin-top:10px;font-weight:700">Phiếu chờ duyệt</div>
          <div style="overflow:auto">
            <table>
              <thead>
                <tr><th>MSSV</th><th>Họ tên</th><th>Trạng thái</th><th></th></tr>
              </thead>
              <tbody>
              @forelse($pendingList ?? [] as $row)
                @php
                    $uid = $row->id ?? ($row->user_id ?? null);
                @endphp
                <tr>
                  <td>{{ $row->student_code ?? '' }}</td>
                  <td>{{ $row->full_name ?? '' }}</td>
                  <td><span class="chip warn">Chờ duyệt</span></td>
                  <td style="text-align:right">
                    @if($uid && $periodId)
                        {{-- Nút duyệt chi tiết: /review/{period}/{user} (chỉ Chi đoàn) --}}
                        @if(!empty($detailRouteName))
                            <a href="{{ route($detailRouteName, ['period' => $periodId, 'user' => $uid]) }}"
                               class="btn"
                               style="margin-right:6px;background:#e5e7eb;color:#111827;text-decoration:none">
                                Duyệt chi tiết
                            </a>
                        @endif

                        {{-- Nút duyệt nhanh (POST) --}}
                        @if(!empty($routeName))
                            <form method="POST"
                                  action="{{ route($routeName, ['period' => $periodId, 'user' => $uid]) }}"
                                  onsubmit="return confirm('Bạn có chắc chắn muốn DUYỆT NHANH (lấy điểm cấp dưới)?')"
                                  style="display:inline">
                                @csrf
                                <input type="hidden" name="quick_approve" value="1">
                                <!-- Dashboard is essentially 'index' in this context regarding redirection logic, 
                                     or we can omit redirect_to if we want default behavior, 
                                     but controller checks 'redirect_to' == 'index' to return to list.
                                     Since this is DASHBOARD, let's keep it simple. 
                                     Wait, if we redirect to 'index', it goes to 'review.index' (List View).
                                     If we want to stay on Dashboard, we might need to handle 'redirect_to=dashboard'.
                                     However, the Controllers currently only check for 'index'.
                                     Let's update Controllers later if needed, for now let's use 'index' to go to list, 
                                     OR just let it redirect to 'review.show' (default) which isn't ideal for dashboard users.
                                     
                                     Actually, let's modify the controller to support 'dashboard' redirect or just stay on back().
                                     But the controller does explicit redirects.
                                     
                                     Let's stick to the requested "tự động duyệt nhanh" which implies speed.
                                     If I set redirect_to=index, they go to the list.
                                     The user said "ở dashboard không hiển thị", implying they want to DO it from dashboard.
                                     
                                     Let's use 'redirect_to' => 'dashboard' and update controller? 
                                     Or simply use success message and let the user decide.
                                     
                                     Let's use 'redirect_to' => 'index' for now as that is what I implemented in controllers.
                                     Going to the List view after approval is a reasonable flow.
                                -->
                                <input type="hidden" name="redirect_to" value="index">
                                <button type="submit" class="btn btn-approve" style="background:#eab308;color:#fff">
                                    ⚡ Duyệt nhanh
                                </button>
                            </form>
                        @endif
                    @else
                        <span class="small muted">Không có quyền duyệt</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="muted">Không có phiếu chờ duyệt</td>
                </tr>
              @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
// Toggle sidebar on mobile
function toggleSidebar() {
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.querySelector('.sidebar-overlay');
  const hamburger = document.querySelector('.hamburger');
  const isActive = sidebar.classList.toggle('active');
  
  // Toggle overlay
  overlay.classList.toggle('active', isActive);
  
  // Change hamburger icon
  if (isActive) {
    hamburger.innerHTML = '✕'; // Close icon
    hamburger.style.color = '#dc2626'; // Red color when open
  } else {
    hamburger.innerHTML = '☰'; // Menu icon
    hamburger.style.color = ''; // Reset color
  }
}

// Close sidebar when clicking outside (mobile only)
document.addEventListener('click', function(event) {
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.querySelector('.sidebar-overlay');
  const hamburger = document.querySelector('.hamburger');
  
  // Only on mobile (when hamburger is visible)
  if (window.innerWidth < 992) {
    // If click outside sidebar and hamburger
    if (!sidebar.contains(event.target) && !hamburger.contains(event.target)) {
      if (sidebar.classList.contains('active')) {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        hamburger.innerHTML = '☰';
        hamburger.style.color = '';
      }
    }
  }
});

// Reset hamburger icon on resize
window.addEventListener('resize', function() {
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.querySelector('.sidebar-overlay');
  const hamburger = document.querySelector('.hamburger');
  
  if (window.innerWidth >= 992) {
    sidebar.classList.remove('active');
    overlay.classList.remove('active');
    hamburger.innerHTML = '☰';
    hamburger.style.color = '';
  }
});
</script>
@endsection
