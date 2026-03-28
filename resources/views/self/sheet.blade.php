@extends('layouts.app')

@section('title', 'Tự đánh giá rèn luyện')

@section('full')
    <div style="margin:0 24px;padding:20px 0;background:#f6f7f9;min-height:100vh">
        {{-- Nút quay lại Dashboard --}}
        <div style="margin:12px 0">
            <a href="{{ route('dashboard') }}" style="display:inline-flex;align-items:center;gap:6px;
                                                      padding:6px 12px;border-radius:999px;
                                                      border:1px solid #e5e7eb;background:#f9fafb;
                                                      color:#111827;text-decoration:none;font-size:14px">
                ← Quay lại Dashboard
            </a>
        </div>

        {{-- Flash message --}}
        @if(session('ok'))
            <div style="padding:8px 12px;border-radius:8px;background:#ecfdf5;color:#166534;margin-bottom:12px">
                {{ session('ok') }}
            </div>
        @endif

        @if($status === 'returned')
            <div
                style="padding:16px;border-radius:8px;background:#fee2e2;color:#b91c1c;margin-bottom:16px;border:1px solid #fca5a5">
                <div style="font-weight:700;font-size:16px;margin-bottom:4px">⚠️ PHIẾU BỊ TRẢ VỀ</div>
                <div>Lý do: <strong>{{ $return_note ?? 'Không có lý do chi tiết' }}</strong></div>
                <div style="margin-top:4px;font-size:14px">Vui lòng chỉnh sửa lại theo yêu cầu và nộp lại.</div>
            </div>
        @endif

        @if($status === 'submitted')
            <div
                style="padding:16px;border-radius:8px;background:#ecfdf5;color:#166534;margin-bottom:16px;border:1px solid #86efac">
                <div style="font-weight:700;font-size:16px;margin-bottom:4px">✅ ĐÃ GỬI PHIẾU</div>
                <div style="font-size:14px">Phiếu đã được gửi lên chi đoàn duyệt. Form đang ở chế độ chỉ xem.</div>
                <div style="margin-top:4px;font-size:14px">Bạn có thể nhấn "Sửa phiếu tự đánh giá" bên dưới để chỉnh sửa lại.
                </div>
            </div>
        @endif

        @php
            // Check if approved based on status
            // 'reviewed' means Chi Doan has scored and approved
            $isApproved = in_array($status, ['reviewed', 'chi_doan_approved', 'lien_chi_approved', 'final_approved']);
            // Disable inputs if submitted or approved
            $isLocked = $status === 'submitted' || $isApproved;
        @endphp

        @if($isApproved)
            <div
                style="padding:16px;border-radius:8px;background:#dbeafe;color:#1e40af;margin-bottom:16px;border:1px solid #93c5fd">
                <div style="font-weight:700;font-size:16px;margin-bottom:4px">🔒 PHIẾU ĐÃ ĐƯỢC DUYỆT</div>
                <div style="font-size:14px">Phiếu đã được chi đoàn duyệt. Không thể chỉnh sửa.</div>
            </div>
        @endif

        @if($errors->any())
            <div
                style="padding:12px;border-radius:8px;background:#fef2f2;color:#991b1b;margin-bottom:12px;border:1px solid #fecaca">
                <ul style="margin:0;padding-left:20px">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <h1 style="font-size:22px;font-weight:800;margin-bottom:12px">Tự đánh giá rèn luyện</h1>

        {{-- THÔNG TIN ĐOÀN VIÊN + KỲ --}}
        <div
            style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:14px 18px;margin-bottom:12px;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;font-size:14px">
            <div>
                <div style="font-size:12px;color:#6b7280;text-transform:uppercase">Họ tên</div>
                <div style="font-weight:700">{{ $user->full_name ?? $user->username }}</div>
            </div>

            <div>
                <div style="font-size:12px;color:#6b7280;text-transform:uppercase">MSSV</div>
                <div style="font-weight:700">{{ $user->student_code ?? '-' }}</div>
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
                <div style="font-weight:700">
                    {{ $period->academic_year ?? '—' }} / HK{{ $period->semester ?? '—' }}
                </div>
            </div>

            <div>
                <div style="font-size:12px;color:#6b7280;text-transform:uppercase">GPA học kỳ này</div>
                <input form="main-form" type="number" id="gpaInput" name="gpa" value="{{ old('gpa', $existingGpa ?? '') }}" step="0.01"
                    min="0" max="4" placeholder="0.00 - 4.00" onchange="autoSelectGPACriteria()" {{ $isLocked ? 'disabled' : '' }}
                    style="width:100%;padding:6px 8px;border-radius:6px;border:1px solid #d1d5db;font-weight:700">
            </div>
        </div>

        <form id="main-form" method="POST" action="{{ route('self.store', $period) }}" enctype="multipart/form-data">

            @csrf

            @php $rowIndex = 0; @endphp

            {{-- CÁC NHÓM TIÊU CHÍ / SECTION --}}
            @foreach($sections as $secIndex => $sec)
                @php
                    $sid = $sec['id'];
                    $groupSum = $sectionSums[$sid]['sum'] ?? 0;
                    $groupMax = $sectionSums[$sid]['max'] ?? ($sec['max_points'] ?? 0);
                @endphp

                <div style="background:#fff;border-radius:12px;border:1px solid #e5e7eb;margin-bottom:18px;overflow:hidden">

                    <div
                        style="display:flex;justify-content:space-between;align-items:center;padding:10px 16px;background:#f9fafb;border-bottom:1px solid #e5e7eb">
                        <div style="font-weight:700">
                            {{ $sec['code'] }} — {{ $sec['title'] }}
                        </div>
                        <div class="js-group-chip" data-section-id="{{ $sid }}" data-max="{{ $groupMax }}"
                            style="font-size:12px;font-weight:700;background:#dcfce7;color:#166534;border-radius:999px;padding:4px 10px">
                            <span class="js-group-current">{{ $groupSum }}</span> / {{ $groupMax }}
                        </div>
                    </div>

                    <table style="width:100%;border-collapse:collapse;font-size:14px">
                        <thead>
                            <tr>
                                <th style="padding:8px 10px;border-bottom:1px solid #e5e7eb;text-align:center;width:40px">#</th>
                                <th style="padding:8px 10px;border-bottom:1px solid #e5e7eb;width:240px">Tiêu chí</th>
                                <th style="padding:8px 10px;border-bottom:1px solid #e5e7eb">Mô tả / Ghi chú</th>
                                <th style="padding:8px 10px;border-bottom:1px solid #e5e7eb;text-align:center;width:80px">Điểm
                                    tối đa</th>
                                <th style="padding:8px 10px;border-bottom:1px solid #e5e7eb;text-align:center;width:120px">Điểm
                                    tự chấm</th>
                                <th style="padding:8px 10px;border-bottom:1px solid #e5e7eb;width:200px">Ghi chú</th>
                            </tr>
                        </thead>
                        <tbody>

                            {{-- ITEM trực tiếp của section gốc --}}
                            @foreach($sec['items'] as $idx => $item)
                                @php
                                    $i = $rowIndex++;
                                    $cid = $item['criteria_id'];
                                    $score = $oldScores[$cid] ?? 0;
                                    $max = $item['max_points'];
                                    $unit = $item['unit_points'];
                                @endphp
                                <tr>
                                    <td style="text-align:center;padding:8px 10px;border-top:1px solid #f3f4f6">
                                        {{ $idx + 1 }}
                                    </td>
                                    <td style="padding:8px 10px;border-top:1px solid #f3f4f6;font-weight:500">
                                        {{ $item['criteria']['code'] ?? '' }} — {{ $item['criteria']['name'] ?? '' }}
                                    </td>
                                    <td style="padding:8px 10px;border-top:1px solid #f3f4f6;color:#4b5563">
                                        {{ $item['right_note'] ?? '' }}
                                    </td>
                                    <td style="padding:8px 10px;border-top:1px solid #f3f4f6;text-align:center">
                                        {{ $max }}
                                    </td>
                                    <td style="padding:8px 10px;border-top:1px solid #f3f4f6;text-align:center">
                                        <input type="hidden" name="items[{{ $i }}][criteria_id]" value="{{ $cid }}">

                                    @php
                                        $code = $item['criteria']['code'] ?? '';
                                        $isGpaCriteria = in_array($code, ['CT111','CT112','CT113','CT114','CT115','CT116','CT117']);
                                    @endphp
                                    <input id="score-{{ $i }}" class="js-self-score" data-section-id="{{ $sid }}" type="number"
                                        name="items[{{ $i }}][self_score]" min="0" max="{{ $max }}"
                                        value="{{ old('items.' . $i . '.self_score', $score) }}"
                                        {{ ($isLocked || $isGpaCriteria) ? 'readonly' : '' }}
                                        style="width:70px;padding:4px 6px;border-radius:6px;border:1px solid #d1d5db;text-align:center;
                                               {{ $isGpaCriteria ? 'background:#f3f4f6;color:#6b7280;pointer-events:none;' : '' }}">

                                        @if(!is_null($unit))
                                            <div style="margin-top:4px;font-size:11px;color:#6b7280">
                                                <input class="js-qty" data-target="#score-{{ $i }}" data-unit-points="{{ $unit }}"
                                                    type="number" name="items[{{ $i }}][quantity]" min="0"
                                                    value="{{ old('items.' . $i . '.quantity') }}" {{ $isLocked ? 'disabled' : '' }}
                                                    style="width:60px;padding:2px 4px;border-radius:6px;border:1px solid #d1d5db;text-align:center">
                                                x {{ $unit }}đ/lần
                                                @if($item['unit_limit'])
                                                    , tối đa {{ $item['unit_limit'] }} lần
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding:8px 10px;border-top:1px solid #f3f4f6">
                                        @php
                                            // Tìm file đã nộp (nếu có) trong $assessmentsByCriteria
                                            $existingEv = null;
                                            if (isset($assessmentsByCriteria[$cid])) {
                                                $existingEv = $assessmentsByCriteria[$cid]->evidence_file ?? null;
                                            }
                                        @endphp

                                        @if(!empty($item['criteria']['requires_proof']))
                                            <div style="margin-bottom:4px;font-size:12px;color:#b91c1c">
                                                Minh chứng (bắt buộc nếu điểm > 0):
                                            </div>

                                            @if($existingEv)
                                                <div style="margin-bottom:4px">
                                                    {{-- Fix: Use controller route to serve file with correct headers --}}
                                                    <a href="{{ route('evidence.file', ['filename' => str_replace('evidence/', '', $existingEv)]) }}" target="_blank"
                                                        style="font-size:12px;color:#2563eb;text-decoration:underline">
                                                        [Xem file đã nộp]
                                                    </a>
                                                    @if(!$isApproved && $status !== 'submitted')
                                                    <button type="button" onclick="deleteEvidence('{{ $period->id }}', '{{ $cid }}')"
                                                        style="border:none;background:none;color:#dc2626;cursor:pointer;font-size:12px;text-decoration:underline;margin-left:8px">
                                                        [Xóa]
                                                    </button>
                                                    @endif
                                                </div>
                                            @else
                                                <input type="file" name="items[{{ $i }}][evidence]" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                                    style="margin-bottom:6px;display:block;font-size:12px">
                                            @endif
                                        @else
                                            {{-- Không yêu cầu minh chứng -> Không hiển thị nút upload --}}
                                            @if($existingEv)
                                                <div style="margin-bottom:6px">
                                                    <a href="{{ route('evidence.file', ['filename' => str_replace('evidence/', '', $existingEv)]) }}" target="_blank"
                                                        style="font-size:12px;color:#2563eb;text-decoration:underline">
                                                        [Xem file đã nộp (ẩn upload)]
                                                    </a>
                                                    @if(!$isApproved && $status !== 'submitted')
                                                    <button type="button" onclick="deleteEvidence('{{ $period->id }}', '{{ $cid }}')"
                                                        style="border:none;background:none;color:#dc2626;cursor:pointer;font-size:12px;text-decoration:underline;margin-left:8px">
                                                        [Xóa]
                                                    </button>
                                                    @endif
                                                </div>
                                            @endif
                                        @endif

                                        <input type="text" name="items[{{ $i }}][note]" value="{{ old('items.' . $i . '.note') }}"
                                            placeholder="Ghi chú..."
                                            style="width:100%;padding:4px 6px;border-radius:6px;border:1px solid #d1d5db">
                                    </td>
                                </tr>
                            @endforeach

                            {{-- CHILD SECTION + ITEM con --}}
                            @foreach($sec['children'] as $child)
                                <tr>
                                    <td colspan="6"
                                        style="padding:8px 10px;border-top:1px solid #e5e7eb;background:#f9fafb;font-weight:600">
                                        {{ $child['code'] }} — {{ $child['title'] }}
                                    </td>
                                </tr>

                                @foreach($child['items'] as $idx => $item)
                                    @php
                                        $i = $rowIndex++;
                                        $cid = $item['criteria_id'];
                                        $score = $oldScores[$cid] ?? 0;
                                        $max = $item['max_points'];
                                        $unit = $item['unit_points'];
                                    @endphp
                                    <tr>
                                        <td style="text-align:center;padding:8px 10px;border-top:1px solid #f3f4f6">
                                            {{ $idx + 1 }}
                                        </td>
                                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6;font-weight:500">
                                            {{ $item['criteria']['code'] ?? '' }} — {{ $item['criteria']['name'] ?? '' }}
                                        </td>
                                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6;color:#4b5563">
                                            {{ $item['right_note'] ?? '' }}
                                        </td>
                                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6;text-align:center">
                                            {{ $max }}
                                        </td>
                                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6;text-align:center">
                                            <input type="hidden" name="items[{{ $i }}][criteria_id]" value="{{ $cid }}">

                                            @php
                                                $code = $item['criteria']['code'] ?? '';
                                                $isGpaCriteria = in_array($code, ['CT111','CT112','CT113','CT114','CT115','CT116','CT117']);
                                            @endphp
                                            <input id="score-{{ $i }}" class="js-self-score" data-section-id="{{ $sid }}" type="number"
                                                name="items[{{ $i }}][self_score]" min="0" max="{{ $max }}"
                                                value="{{ old('items.' . $i . '.self_score', $score) }}"
                                                {{ ($isLocked || $isGpaCriteria) ? 'readonly' : '' }}
                                                style="width:70px;padding:4px 6px;border-radius:6px;border:1px solid #d1d5db;text-align:center;
                                                       {{ $isGpaCriteria ? 'background:#f3f4f6;color:#6b7280;pointer-events:none;' : '' }}">

                                            @if(!is_null($unit))
                                                <div style="margin-top:4px;font-size:11px;color:#6b7280">
                                                    <input class="js-qty" data-target="#score-{{ $i }}" data-unit-points="{{ $unit }}"
                                                        type="number" name="items[{{ $i }}][quantity]" min="0"
                                                        value="{{ old('items.' . $i . '.quantity') }}"
                                                        style="width:60px;padding:2px 4px;border-radius:6px;border:1px solid #d1d5db;text-align:center">
                                                    x {{ $unit }}đ/lần
                                                    @if($item['unit_limit'])
                                                        , tối đa {{ $item['unit_limit'] }} lần
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td style="padding:8px 10px;border-top:1px solid #f3f4f6">
                                            @php
                                                // Tìm file đã nộp (nếu có) trong $assessmentsByCriteria
                                                $existingEv = null;
                                                if (isset($assessmentsByCriteria[$cid])) {
                                                    $existingEv = $assessmentsByCriteria[$cid]->evidence_file ?? null;
                                                }
                                            @endphp

                                            @if(!empty($item['criteria']['requires_proof']))
                                                <div style="margin-bottom:4px;font-size:12px;color:#b91c1c">
                                                    Minh chứng (bắt buộc nếu điểm > 0):
                                                </div>

                                                @if($existingEv)
                                                    <div style="margin-bottom:4px">
                                                        {{-- Fix: Use controller route --}}
                                                        <a href="{{ route('evidence.file', ['filename' => str_replace('evidence/', '', $existingEv)]) }}" target="_blank"
                                                            style="font-size:12px;color:#2563eb;text-decoration:underline">
                                                            [Xem file đã nộp]
                                                        </a>
                                                        @if(!$isApproved && $status !== 'submitted')
                                                        <button type="button" onclick="deleteEvidence('{{ $period->id }}', '{{ $cid }}')"
                                                            style="border:none;background:none;color:#dc2626;cursor:pointer;font-size:12px;text-decoration:underline;margin-left:8px">
                                                            [Xóa]
                                                        </button>
                                                        @endif
                                                    </div>
                                                @else
                                                    <input type="file" name="items[{{ $i }}][evidence]" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                                        {{ $isLocked ? 'disabled' : '' }} style="margin-bottom:6px;display:block;font-size:12px">
                                                @endif
                                            @else
                                                {{-- Không yêu cầu minh chứng -> Không hiển thị nút upload --}}
                                                @if($existingEv)
                                                    <div style="margin-bottom:6px">
                                                        <a href="{{ route('evidence.file', ['filename' => str_replace('evidence/', '', $existingEv)]) }}" target="_blank"
                                                            style="font-size:12px;color:#2563eb;text-decoration:underline">
                                                            [Xem file đã nộp (ẩn upload)]
                                                        </a>
                                                        @if(!$isApproved && $status !== 'submitted')
                                                        <button type="button" onclick="deleteEvidence('{{ $period->id }}', '{{ $cid }}')"
                                                            style="border:none;background:none;color:#dc2626;cursor:pointer;font-size:12px;text-decoration:underline;margin-left:8px">
                                                            [Xóa]
                                                        </button>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endif

                                            <input type="text" name="items[{{ $i }}][note]" value="{{ old('items.' . $i . '.note') }}"
                                                placeholder="Ghi chú..." {{ $isLocked ? 'disabled' : '' }}
                                                style="width:100%;padding:4px 6px;border-radius:6px;border:1px solid #d1d5db">
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach

                        </tbody>
                    </table>
                </div>
            @endforeach

            {{-- TỔNG ĐIỂM --}}
            <div style="margin:16px 0;font-size:18px;font-weight:800;color:#166534">
                Tổng điểm tự chấm:
                <span id="js-total-current">{{ $totalScore }}</span>
                / {{ $maxTotalScore }}
            </div>

            {{-- NÚT LƯU / GỬI --}}
            @if($isApproved)
                {{-- Đã duyệt: không hiển thị nút nào --}}
                <div
                    style="margin-bottom:30px;padding:12px;background:#f3f4f6;border-radius:8px;text-align:center;color:#6b7280">
                    Phiếu đã được duyệt. Không thể chỉnh sửa.
                </div>
            @elseif($status === 'submitted')
                {{-- Đã gửi: chỉ hiển thị nút "Sửa phiếu" --}}
                <form method="POST" action="{{ route('self.unlock', $period) }}" style="margin-bottom:30px">
                    @csrf
                    <button type="submit"
                        style="border:none;background:#f59e0b;color:#fff;border-radius:999px;padding:10px 20px;font-weight:700;cursor:pointer">
                        ✏️ Sửa phiếu tự đánh giá
                    </button>
                </form>
            @else
                {{-- Draft hoặc Returned: hiển thị nút Lưu nháp + Gửi --}}
                <div style="display:flex;gap:12px;margin-bottom:30px">
                    <button type="submit" name="action" value="draft"
                        style="border:none;background:#e5e7eb;color:#111827;border-radius:999px;padding:8px 18px;font-weight:700;cursor:pointer">
                        Lưu nháp
                    </button>

                    <button type="submit" name="action" value="submit"
                        style="border:none;background:#16a34a;color:#fff;border-radius:999px;padding:8px 18px;font-weight:700;cursor:pointer">
                        Gửi lên chi đoàn duyệt
                    </button>
                </div>
            @endif
        </form>
    </div>

    {{-- ================= JS TÍNH ĐIỂM TỰ ĐỘNG ================= --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const scoreInputs = document.querySelectorAll('.js-self-score');
            const qtyInputs = document.querySelectorAll('.js-qty');
            const groupChips = document.querySelectorAll('.js-group-chip');
            const totalSpan = document.getElementById('js-total-current');

            function recalcGroup(sectionId) {
                let sum = 0;
                scoreInputs.forEach(inp => {
                    if (inp.dataset.sectionId === String(sectionId)) {
                        const v = parseFloat(inp.value);
                        if (!isNaN(v)) sum += v;
                    }
                });

                groupChips.forEach(chip => {
                    if (chip.dataset.sectionId === String(sectionId)) {
                        const max = parseFloat(chip.dataset.max || '0');
                        const span = chip.querySelector('.js-group-current');
                        span.textContent = sum;
                        // tự bảo vệ không vượt quá max (chỉ hiển thị)
                        if (!isNaN(max) && sum > max) {
                            span.textContent = max;
                        }
                    }
                });
            }

            function recalcTotal() {
                let total = 0;
                scoreInputs.forEach(inp => {
                    const v = parseFloat(inp.value);
                    if (!isNaN(v)) total += v;
                });
                if (totalSpan) totalSpan.textContent = total;
            }

            // Khi tự sửa điểm bằng tay
            scoreInputs.forEach(inp => {
                inp.addEventListener('input', () => {
                    recalcGroup(inp.dataset.sectionId);
                    recalcTotal();
                });
            });

            // Khi nhập "số lần" cho các tiêu chí tính theo đơn vị
            qtyInputs.forEach(qty => {
                const targetSelector = qty.dataset.target;
                const unitPoints = parseFloat(qty.dataset.unitPoints || '0');
                const scoreInput = document.querySelector(targetSelector);

                if (!scoreInput || isNaN(unitPoints)) return;

                function fromQty() {
                    // KHÔNG đụng vào các điểm cũ nếu ô quantity đang rỗng
                    if (qty.value === '') return;

                    let q = parseFloat(qty.value);
                    if (isNaN(q) || q < 0) q = 0;

                    let score = q * unitPoints;
                    const max = parseFloat(scoreInput.max || '100');
                    if (!isNaN(max) && score > max) score = max;

                    scoreInput.value = score;
                    scoreInput.dispatchEvent(new Event('input', { bubbles: true }));
                }

                qty.addEventListener('input', fromQty);
            });

            // Tính lại tổng lần đầu theo dữ liệu đang có (KHÔNG ép score = 0)
            const sectionIds = new Set();
            scoreInputs.forEach(inp => sectionIds.add(inp.dataset.sectionId));
            sectionIds.forEach(id => recalcGroup(id));
            recalcTotal();
        });

        // AUTO SELECT GPA CRITERIA
        function autoSelectGPACriteria() {
            const gpaInput = document.getElementById('gpaInput');
            if (!gpaInput) return;

            const gpa = parseFloat(gpaInput.value);
            if (isNaN(gpa) || gpa < 0 || gpa > 4) {
                alert('Vui lòng nhập GPA hợp lệ (0.00 - 4.00)');
                return;
            }

            // GPA criteria mapping
            const gpaCriteria = [
                { code: 'CT111', min: 3.6, max: 4.0, points: 30 },
                { code: 'CT112', min: 3.2, max: 3.6, points: 28 },
                { code: 'CT113', min: 2.5, max: 3.2, points: 26 },
                { code: 'CT114', min: 2.0, max: 2.5, points: 24 },
                { code: 'CT115', min: 1.5, max: 2.0, points: 20 },
                { code: 'CT116', min: 1.0, max: 1.5, points: 15 },
                { code: 'CT117', min: 0.0, max: 1.0, points: 0 }
            ];

            // Find matching criteria
            let matchedCriteria = null;
            for (const criteria of gpaCriteria) {
                if (gpa >= criteria.min && (gpa < criteria.max || (gpa === 4.0 && criteria.code === 'CT111'))) {
                    matchedCriteria = criteria;
                    break;
                }
            }

            if (!matchedCriteria) {
                alert('Không tìm thấy tiêu chí phù hợp với GPA này');
                return;
            }

            // Find all score inputs and their criteria codes
            const scoreInputs = document.querySelectorAll('.js-self-score');
            let updated = false;

            scoreInputs.forEach(input => {
                const row = input.closest('tr');
                if (!row) return;

                // Find criteria code in the row text (second column has criteria code and name)
                const criteriaCell = row.querySelector('td:nth-child(2)');
                if (!criteriaCell) return;

                const criteriaText = criteriaCell.textContent.trim();

                // Check if this is a GPA criteria
                const isGPACriteria = gpaCriteria.some(c => criteriaText.includes(c.code));

                if (isGPACriteria) {
                    // Reset all GPA criteria to 0
                    input.value = 0;

                    // Set the matched one
                    if (criteriaText.includes(matchedCriteria.code)) {
                        input.value = matchedCriteria.points;
                        updated = true;
                    }

                    // Trigger recalculation
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });

            if (updated) {
                alert(`✅ Đã tự động chọn ${matchedCriteria.code}: GPA ${matchedCriteria.min.toFixed(1)} - ${matchedCriteria.max.toFixed(1)} (${matchedCriteria.points} điểm)`);
            } else {
                alert('⚠️ Không tìm thấy tiêu chí GPA trong danh sách. Vui lòng kiểm tra lại.');
            }
        }

        // Auto-run on page load if GPA is already filled
        document.addEventListener('DOMContentLoaded', function () {
            const gpaInput = document.getElementById('gpaInput');
            if (gpaInput && gpaInput.value && parseFloat(gpaInput.value) > 0) {
                // Don't auto-run on load, let user trigger manually
                // autoSelectGPACriteria();
            }
        });

        // Delete evidence function
        window.deleteEvidence = function(periodId, criteriaId) {
            // Updated: Remove confirmation as per user request
            // if (!confirm('Bạn có chắc chắn muốn xóa minh chứng này không? Hành động này không thể hoàn tác.')) {
            //    return;
            // }

            const url = `/periods/${periodId}/self/evidence/${criteriaId}`;
            
            fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(response => {
                if (response.ok) {
                    alert('Đã xóa minh chứng thành công.');
                    location.reload(); // Reload to update UI
                } else {
                    return response.json().then(data => {
                        throw new Error(data.message || 'Có lỗi xảy ra khi xóa.');
                    });
                }
            })
            .catch(error => {
                alert('Lỗi: ' + error.message);
                console.error('Delete error:', error);
            });
        };
    </script>
@endsection