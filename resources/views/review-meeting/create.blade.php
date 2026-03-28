@extends('layouts.app')

@section('content')
    <div style="max-width: 900px; margin: 0 auto; padding: 20px;">
        <div style="margin-bottom: 24px;">
            <a href="{{ route('review-meetings.index') }}" style="color: #6b7280; text-decoration: none; font-weight: 600;">
                ← Quay lại danh sách
            </a>
        </div>

        <div style="background: white; border-radius: 16px; padding: 32px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
            <h1 style="font-size: 28px; font-weight: 800; margin-bottom: 8px;">🎓 Tạo Phiên Họp Xét Online</h1>
            <p style="color: #6b7280; margin-bottom: 32px;">Chọn kỳ đánh giá và các tiêu chí cần họp xét</p>

            <form action="{{ route('review-meetings.store') }}" method="POST">
                @csrf

                <!-- Chọn kỳ đánh giá -->
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 8px; color: #111827;">
                        Kỳ Đánh Giá <span style="color: #dc2626;">*</span>
                    </label>
                    <select name="period_id" required
                        style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 15px;">
                        <option value="">-- Chọn kỳ đánh giá --</option>
                        @foreach($periods as $period)
                            <option value="{{ $period->id }}">{{ $period->academic_year }} / HK{{ $period->semester }}</option>
                        @endforeach
                    </select>
                    @error('period_id')
                        <p style="color: #dc2626; font-size: 13px; margin-top: 4px;">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Chọn tiêu chí -->
                <!-- Chọn tiêu chí -->
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 12px; color: #111827;">
                        Tiêu Chí Cần Họp Xét <span style="color: #dc2626;">*</span>
                    </label>
                    <p style="color: #6b7280; font-size: 14px; margin-bottom: 12px;">
                        Chọn các tiêu chí "khó chấm" cần đánh giá qua họp xét tập thể
                    </p>

                    @if($sections->isEmpty() && $criteria->isNotEmpty())
                        <!-- Fallback Legacy Criteria -->
                        <div
                            style="max-height: 400px; overflow-y: auto; border: 2px solid #e5e7eb; border-radius: 10px; padding: 12px;">
                            @php $grouped = $criteria->groupBy('category'); @endphp
                            @foreach($grouped as $cat => $items)
                                <div style="margin-bottom:12px;font-weight:700;background:#f3f4f6;padding:6px;">{{ $cat }}</div>
                                @foreach($items as $c)
                                    <label style="display:block;margin-left:12px;margin-bottom:4px;">
                                        <input type="checkbox" name="criteria_ids[]" value="{{ $c->id }}"> {{ $c->name }}
                                    </label>
                                @endforeach
                            @endforeach
                        </div>
                    @elseif($sections->isEmpty())
                        <div style="padding: 20px; background: #fef3c7; border-radius: 10px; color: #92400e;">
                            ⚠️ Chưa có khung tiêu chí cho kỳ này.
                        </div>
                    @else
                        <!-- Hierarchical Framework Sections -->
                        <div
                            style="max-height: 500px; overflow-y: auto; border: 2px solid #e5e7eb; border-radius: 10px; padding: 12px;">
                            @foreach($sections as $section)
                                <div style="margin-bottom: 16px;">
                                    <div
                                        style="font-weight: 800; color: #111827; background: #e5e7eb; padding: 8px; border-radius: 4px;">
                                        {{ $section->title }} ({{ $section->max_points }}đ)
                                    </div>

                                    {{-- Level 1 Items --}}
                                    @foreach($section->items as $item)
                                        <label
                                            style="display: flex; align-items: start; padding: 8px 12px; border-bottom: 1px solid #f3f4f6; cursor: pointer;">
                                            <input type="checkbox" name="criteria_ids[]" value="{{ $item->criteria_id }}"
                                                style="margin-top: 4px; margin-right: 12px; transform: scale(1.2);">
                                            <div>
                                                <div style="font-weight: 600;">{{ $item->criteria->name ?? 'Mục không tên' }}</div>
                                                <div style="font-size: 12px; color: #6b7280;">Max: {{ $item->max_points }}đ</div>
                                            </div>
                                        </label>
                                    @endforeach

                                    {{-- Children Sections (Level 2) --}}
                                    @foreach($section->children as $child)
                                        <div
                                            style="margin-left: 12px; margin-top: 8px; border-left: 3px solid #d1d5db; padding-left: 12px;">
                                            <div style="font-weight: 700; color: #374151; margin-bottom: 4px;">{{ $child->title }}</div>
                                            @foreach($child->items as $cItem)
                                                <label style="display: flex; align-items: start; padding: 6px 0; cursor: pointer;">
                                                    <input type="checkbox" name="criteria_ids[]" value="{{ $cItem->criteria_id }}"
                                                        style="margin-top: 3px; margin-right: 10px;">
                                                    <div>
                                                        <div>{{ $cItem->criteria->name ?? '...' }}</div>
                                                        <div style="font-size: 11px; color: #9ca3af;">{{ $cItem->max_points }}đ</div>
                                                    </div>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @error('criteria_ids')
                        <p style="color: #dc2626; font-size: 13px; margin-top: 4px;">{{ $message }}</p>
                    @enderror
                </div>

                <script>
                    // Simple Reload on Period Change to fetch new Framework
                    document.querySelector('select[name="period_id"]').addEventListener('change', function () {
                        const val = this.value;
                        if (val) {
                            window.location.href = "{{ route('review-meetings.create') }}?period_id=" + val;
                        }
                    });
                    // Set selected value from URL if present
                    const urlParams = new URLSearchParams(window.location.search);
                    const pid = urlParams.get('period_id');
                    if (pid) {
                        document.querySelector('select[name="period_id"]').value = pid;
                    }
                </script>

                <!-- Chọn đoàn viên -->
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 12px; color: #111827;">
                        Chọn Đoàn Viên Cần Họp Xét <span style="color: #dc2626;">*</span>
                    </label>
                    <p style="color: #6b7280; font-size: 14px; margin-bottom: 12px;">
                        Chọn các đoàn viên cần được đánh giá thông qua họp xét tập thể
                    </p>

                    @if($students->isEmpty())
                        <div style="padding: 20px; background: #fef3c7; border-radius: 10px; color: #92400e;">
                            ⚠️ Chi đoàn chưa có đoàn viên nào.
                        </div>
                    @else
                        <div style="margin-bottom: 12px; padding: 8px; background: #f3f4f6; border-radius: 6px;">
                            <label style="font-weight: 600; cursor: pointer; display: flex; align-items: center;">
                                <input type="checkbox" id="selectAllStudents"
                                    style="margin-right: 8px; width: 18px; height: 18px;">
                                Chọn tất cả ({{ $students->count() }} đoàn viên)
                            </label>
                        </div>

                        <div
                            style="max-height: 300px; overflow-y: auto; border: 2px solid #e5e7eb; border-radius: 10px; padding: 12px;">
                            @foreach($students as $student)
                                <label
                                    style="display: flex; align-items: center; padding: 8px; cursor: pointer; border-bottom: 1px solid #f3f4f6; transition: background 0.1s;"
                                    onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background='transparent'">
                                    <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="student-checkbox"
                                        style="margin-right: 12px; width: 16px; height: 16px;">
                                    <div>
                                        <div style="font-weight: 600; color: #111827;">{{ $student->full_name }}</div>
                                        <div style="font-size: 12px; color: #6b7280;">{{ $student->student_code }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    @error('student_ids')
                        <p style="color: #dc2626; font-size: 13px; margin-top: 4px;">{{ $message }}</p>
                    @enderror
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const selectAll = document.getElementById('selectAllStudents');
                        if (selectAll) {
                            selectAll.addEventListener('change', function () {
                                const checkboxes = document.querySelectorAll('.student-checkbox');
                                checkboxes.forEach(cb => cb.checked = this.checked);
                            });
                        }
                    });
                </script>

                <!-- Ghi chú -->
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 8px; color: #111827;">
                        Ghi Chú (Tùy chọn)
                    </label>
                    <textarea name="note" rows="3"
                        style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 15px; font-family: inherit;"
                        placeholder="Ví dụ: Họp xét các tiêu chí về ý thức và thái độ..."></textarea>
                    @error('note')
                        <p style="color: #dc2626; font-size: 13px; margin-top: 4px;">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Link Google Meet -->
                <div style="margin-bottom: 32px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 8px; color: #111827;">
                        🎥 Link Google Meet (Tùy chọn)
                    </label>
                    <p style="color: #6b7280; font-size: 14px; margin-bottom: 8px;">
                        Tạo link Meet tại <a href="https://meet.google.com" target="_blank"
                            style="color: #3b82f6; text-decoration: underline;">meet.google.com</a> và paste vào đây
                    </p>
                    <input type="url" name="google_meet_link"
                        style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 15px;"
                        placeholder="https://meet.google.com/abc-defg-hij">
                    @error('google_meet_link')
                        <p style="color: #dc2626; font-size: 13px; margin-top: 4px;">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Buttons -->
                <div style="display: flex; gap: 12px;">
                    <button type="submit"
                        style="flex: 1; padding: 14px; background: linear-gradient(135deg, #22c55e, #16a34a); color: white; border: none; border-radius: 10px; font-weight: 700; font-size: 16px; cursor: pointer;">
                        ✓ Tạo Phiên Họp (Nháp)
                    </button>
                    <a href="{{ route('review-meetings.index') }}"
                        style="padding: 14px 24px; background: #f3f4f6; color: #111827; border-radius: 10px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center;">
                        Hủy
                    </a>
                </div>

                <p style="color: #6b7280; font-size: 13px; margin-top: 16px;">
                    ℹ️ Sau khi tạo, phiên họp sẽ ở trạng thái <strong>Nháp</strong>. Bạn có thể phát động khi sẵn sàng.
                </p>
            </form>
        </div>
    </div>
@endsection