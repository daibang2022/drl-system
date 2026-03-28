@extends('layouts.app')
@section('title','Phân quyền')

@section('content')
<div class="container">
    {{-- Thông báo thành công --}}
    @if(session('success') || session('ok'))
        <div style="padding:8px 12px;border-radius:6px;background:#ecfdf5;color:#166534;margin-bottom:12px">
            {{ session('success') ?? session('ok') }}
        </div>
    @endif

    {{-- Thông báo lỗi chung --}}
    @if($errors->any())
        <div style="padding:8px 12px;border-radius:6px;background:#fef2f2;color:#991b1b;margin-bottom:12px">
            {{ $errors->first() }}
        </div>
    @endif

    <h2 style="margin:0 0 12px">
        Phân quyền cho: {{ $user->full_name ?? $user->username }}
    </h2>

    @php
        use App\Models\PositionType;

        $cur      = (int) old('position_type_id', $user->position_type_id);
        $deptId   = old('department_id', $user->department_id);
        $branchId = old('branch_id', $user->branch_id);

        $auth     = auth()->user();
        $authLevel = $auth ? (int) $auth->position_type_id : 0;

        /*
         * QUY ƯỚC ID:
         * 1: Đoàn viên
         * 2: Lớp / Chi đoàn
         * 3: Khoa / Liên chi
         * 4: Đoàn trường
         *
         * QUY TẮC PHÂN QUYỀN:
         * 4 (Đoàn trường) -> [3,2,1]
         * 3 (Liên chi)    -> [2,1]
         * 2 (Chi đoàn)    -> [1]
         * 1 (Đoàn viên)   -> []
         */
        $allowedLevels = match ($authLevel) {
            PositionType::DOAN_TRUONG => [PositionType::LIEN_CHI, PositionType::CHI_DOAN, PositionType::DOAN_VIEN],
            PositionType::LIEN_CHI    => [PositionType::CHI_DOAN, PositionType::DOAN_VIEN],
            PositionType::CHI_DOAN    => [PositionType::DOAN_VIEN],
            default                   => [],
        };
    @endphp

    {{-- DEBUG: xem thử đang đăng nhập cấp mấy và allowedLevels là gì --}}
    {{-- Xong khi ổn bạn có thể xoá 2 dòng dưới --}}
    <div style="font-size:12px;color:#6b7280;margin-bottom:8px">
        Debug: auth level = {{ $authLevel }}, allowed = [{{ implode(',', $allowedLevels) }}]
    </div>

    <form method="POST" action="{{ route('users.role.update', $user) }}">
        @csrf
        @method('PUT')

        {{-- Chỉ cho phân quyền khi cấp người đăng nhập > cấp của user này --}}
        @if($auth && $auth->position_type_id > $user->position_type_id)

            {{-- Cấp phân quyền --}}
            <div style="margin-bottom:12px">
                <label for="roleSelect" style="font-weight:700">Cấp phân quyền</label><br>
                <select
                    name="position_type_id"
                    id="roleSelect"
                    required
                    style="padding:8px 10px;border:1px solid #e5e7eb;border-radius:8px;min-width:260px"
                    onchange="toggleFields()"
                >
                    <option value="">Chọn cấp phân quyền</option>

                    @foreach($allowedLevels as $lv)
                        <option value="{{ $lv }}" {{ $cur === (int) $lv ? 'selected' : '' }}>
                            {{ PositionType::label($lv) }}
                        </option>
                    @endforeach
                </select>
                @error('position_type_id')
                    <div style="color:#b91c1c;font-size:12px;margin-top:4px">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            {{-- Khoa --}}
            <div id="deptWrap" style="margin-bottom:12px; display:none">
                <label for="departmentSelect" style="font-weight:700">Khoa (department)</label><br>
                <select
                    name="department_id"
                    id="departmentSelect"
                    style="padding:8px 10px;border:1px solid #e5e7eb;border-radius:8px;min-width:260px"
                >
                    <option value="">-- Chọn khoa --</option>
                    @foreach($deptOptions as $d)
                        <option value="{{ $d->id }}" {{ (int) $deptId === (int) $d->id ? 'selected' : '' }}>
                            {{ $d->name }}
                        </option>
                    @endforeach
                </select>
                @error('department_id')
                    <div style="color:#b91c1c;font-size:12px;margin-top:4px">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            {{-- Chi đoàn --}}
            <div id="branchWrap" style="margin-bottom:12px; display:none">
                <label for="branchSelect" style="font-weight:700">Chi đoàn (branch)</label><br>
                <select
                    name="branch_id"
                    id="branchSelect"
                    style="padding:8px 10px;border:1px solid #e5e7eb;border-radius:8px;min-width:260px"
                >
                    <option value="">-- Chọn chi đoàn --</option>
                    @foreach($branchOptions as $b)
                        <option
                            value="{{ $b->id }}"
                            data-dept="{{ $b->department_id }}"
                            {{ (int) $branchId === (int) $b->id ? 'selected' : '' }}
                        >
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
                <div style="color:#6b7280;font-size:12px;margin-top:6px">
                    * Nếu đã chọn Khoa, danh sách chi đoàn sẽ lọc theo khoa.
                </div>
                @error('branch_id')
                    <div style="color:#b91c1c;font-size:12px;margin-top:4px">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            {{-- Chức vụ (Position) --}}
            <div id="positionWrap" style="margin-bottom:12px; display:none">
                <label for="positionSelect" style="font-weight:700">Chức vụ (tùy chọn)</label><br>
                <select
                    name="position_name"
                    id="positionSelect"
                    style="padding:8px 10px;border:1px solid #e5e7eb;border-radius:8px;min-width:260px"
                >
                    <option value="">-- Chọn chức vụ --</option>
                    {{-- Đoàn trường (level 4) --}}
                    <option value="Bí thư Đoàn trường" data-level="4" {{ old('position_name', $user->position_name ?? '') === 'Bí thư Đoàn trường' ? 'selected' : '' }}>
                        Bí thư Đoàn trường
                    </option>
                    <option value="Phó Bí thư Đoàn trường" data-level="4" {{ old('position_name', $user->position_name ?? '') === 'Phó Bí thư Đoàn trường' ? 'selected' : '' }}>
                        Phó Bí thư Đoàn trường
                    </option>
                    
                    {{-- Đoàn Khoa (level 3) --}}
                    <option value="Bí thư Đoàn Khoa" data-level="3" {{ old('position_name', $user->position_name ?? '') === 'Bí thư Đoàn Khoa' ? 'selected' : '' }}>
                        Bí thư Đoàn Khoa
                    </option>
                    <option value="Phó Bí thư Đoàn Khoa" data-level="3" {{ old('position_name', $user->position_name ?? '') === 'Phó Bí thư Đoàn Khoa' ? 'selected' : '' }}>
                        Phó Bí thư Đoàn Khoa
                    </option>
                    
                    {{-- Chi đoàn / Lớp (level 2) --}}
                    <option value="Bí thư Chi đoàn" data-level="2" {{ old('position_name', $user->position_name ?? '') === 'Bí thư Chi đoàn' ? 'selected' : '' }}>
                        Bí thư Chi đoàn
                    </option>
                    <option value="Lớp trưởng" data-level="2" {{ old('position_name', $user->position_name ?? '') === 'Lớp trưởng' ? 'selected' : '' }}>
                        Lớp trưởng
                    </option>
                </select>
                <div style="color:#6b7280;font-size:12px;margin-top:6px">
                    * Chức vụ sẽ được lọc theo cấp phân quyền đã chọn.
                </div>
                @error('position_name')
                    <div style="color:#b91c1c;font-size:12px;margin-top:4px">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <button type="submit" class="btn" style="background:#2563eb;color:#fff">
                Lưu phân quyền
            </button>
            <a href="{{ route('users.index') }}"
               class="btn secondary"
               style="margin-left:8px;background:#e5e7eb;color:#111827;border-radius:8px;padding:8px 12px">
                Huỷ
            </a>
        @else
            <p>Không có quyền phân quyền cho người này.</p>
        @endif
    </form>
</div>

<script>
function toggleFields() {
    const roleSelect = document.getElementById('roleSelect');
    if (!roleSelect) return;

    const role = parseInt(roleSelect.value || '0', 10);
    const deptWrap     = document.getElementById('deptWrap');
    const branchWrap   = document.getElementById('branchWrap');
    const positionWrap = document.getElementById('positionWrap');

    // 4: Đoàn trường  -> ẩn cả dept/branch, hiện position
    // 3: Khoa         -> cần dept, hiện position
    // 2: Chi đoàn     -> cần branch, hiện position
    // 1: Đoàn viên    -> cần branch, ẩn position
    if (deptWrap) {
        deptWrap.style.display = (role === 3) ? '' : 'none';
    }
    if (branchWrap) {
        branchWrap.style.display = (role === 2 || role === 1) ? '' : 'none';
    }
    
    // Show position dropdown for levels 2, 3, 4 (hide for level 1 - Đoàn viên)
    if (positionWrap) {
        positionWrap.style.display = (role >= 2 && role <= 4) ? '' : 'none';
    }
    
    // Filter position options based on role level
    filterPositions(role);
}

function filterPositions(role) {
    const positionSelect = document.getElementById('positionSelect');
    if (!positionSelect) return;
    
    const options = positionSelect.querySelectorAll('option');
    options.forEach(opt => {
        if (!opt.value) {
            opt.style.display = ''; // Always show the empty option
            return;
        }
        const level = opt.getAttribute('data-level');
        // Show only positions matching the selected role level
        opt.style.display = (level === String(role)) ? '' : 'none';
    });
    
    // Reset selection if current selection is not visible
    const currentLevel = positionSelect.selectedOptions[0]?.getAttribute('data-level');
    if (currentLevel && currentLevel !== String(role)) {
        positionSelect.value = '';
    }
}

function filterBranches() {
    const deptSelect   = document.getElementById('departmentSelect');
    const branchSelect = document.getElementById('branchSelect');
    if (!deptSelect || !branchSelect) return;

    const deptId  = deptSelect.value;
    const options = branchSelect.querySelectorAll('option');

    options.forEach(opt => {
        if (!opt.value) return;
        const d = opt.getAttribute('data-dept');
        opt.style.display = (!deptId || d === deptId) ? '' : 'none';
    });
}

document.addEventListener('DOMContentLoaded', function () {
    toggleFields();
    const deptSelect = document.getElementById('departmentSelect');
    if (deptSelect) {
        deptSelect.addEventListener('change', filterBranches);
        filterBranches();
    }
});
</script>
@endsection
