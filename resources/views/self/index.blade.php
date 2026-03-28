<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Tự đánh giá rèn luyện - {{ $period->name }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="bg-gray-100">
    <div class="max-w-6xl mx-auto py-8 px-6">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-bold">Tự đánh giá rèn luyện</h1>
            <a href="#" class="inline-flex items-center rounded-full bg-green-100 text-green-700 px-4 py-2 text-sm font-semibold shadow-sm hover:bg-green-200">
                BẢNG TỰ ĐÁNH GIÁ CỦA ĐOÀN VIÊN
            </a>
        </div>

        <!-- resources/views/self/index.blade.php -->

<!-- Thông tin người dùng -->
<div class="bg-white rounded-xl shadow p-5 grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div>
        <div class="text-xs text-gray-500 uppercase">Họ tên</div>
        <div class="font-semibold">{{ $user->full_name ?? '-' }}</div>
    </div>
    <div>
        <div class="text-xs text-gray-500 uppercase">MSSV</div>
        <div class="font-semibold">{{ $user->student_code ?? '-' }}</div>
    </div>
    <div>
        <div class="text-xs text-gray-500 uppercase">Lớp</div>
        <div class="font-semibold">{{ $user->class_code ?? '-' }}</div>
    </div>
    <div>
        <div class="text-xs text-gray-500 uppercase">Chi đoàn</div>
        <div class="font-semibold">{{ $user->branch ? $user->branch->name : '-' }}</div>
    </div>
    <div>
        <div class="text-xs text-gray-500 uppercase">Năm học - Học kỳ</div>
        <div class="font-semibold">{{ $period->academic_year ?? '-' }} / HK{{ $period->semester ?? '-' }}</div>
    </div>
</div>

        <!-- Thông báo lỗi -->
        @if(session('return_notice'))
            <div class="mb-4 rounded-lg border-l-4 border-yellow-500 bg-yellow-50 p-3 text-yellow-700">
                <strong>⚠ Bị trả lại:</strong> {{ session('return_notice') }}
            </div>
        @endif
        @if(session('ok'))
            <div class="mb-4 rounded-lg border-l-4 border-green-500 bg-green-50 p-3 text-green-700">
                {{ session('ok') }}
            </div>
        @endif
        @if($errors->any())
            <div class="mb-4 rounded-lg border-l-4 border-red-500 bg-red-50 p-3 text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Form tự đánh giá -->
        <form method="POST" action="{{ route('self.store', $period->id) }}" class="space-y-6">
            @csrf

            @foreach($groups as $cat => $rows)
                @php
                    $title = $catNames[$cat] ?? $cat;
                    $groupMax = $rows->sum('max_points');
                    $groupSelf = $rows->sum(function($row) use ($mine) {
                        $critId = $row->criteria->id;
                        return (int)optional($mine[$critId] ?? null)->self_score;
                    });
                @endphp
                <div class="bg-white rounded-xl shadow">
                    <!-- Group Header -->
                    <div class="flex items-center justify-between px-5 py-3 border-b">
                        <h2 class="font-semibold">{{$loop->iteration}}. {{ $title }}</h2>
                        <span class="inline-flex items-center text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700 px-2 py-1">
                            {{ $groupSelf }} / {{ $groupMax }}
                        </span>
                    </div>

                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="text-left px-4 py-3 w-10">#</th>
                                    <th class="text-left px-4 py-3 w-[18rem]">Tiêu chí</th>
                                    <th class="text-left px-4 py-3">Mô tả</th>
                                    <th class="text-center px-4 py-3 w-28">Điểm tối đa</th>
                                    <th class="text-center px-4 py-3 w-32">Điểm tự chấm</th>
                                    <th class="text-left px-4 py-3 w-64">Ghi chú</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($rows as $i => $item)
                                    @php
                                        $crit = $item->criteria;
                                        $exist  = $mine[$crit->id] ?? null;
                                        $index  = "{$cat}-{$i}";
                                    @endphp
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3">{{ $loop->parent->iteration }}.{{ $loop->iteration }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-medium">{{ $crit->code }} — {{ $crit->name }}</div>
                                            <div class="mt-1 flex gap-2 text-xs">
                                                @if($crit->requires_proof)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">Cần minh chứng</span>
                                                @endif
                                                @if($crit->is_automatic)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-purple-100 text-purple-700">Tự động</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-gray-600">
                                            {{ $crit->description ?? '—' }}
                                        </td>
                                        <td class="px-4 py-3 text-center font-medium">{{ $item->max_points }}</td>
                                        <td class="px-4 py-3 text-center">
                                            <input type="hidden" name="items[{{ $index }}][criteria_id]" value="{{ $crit->id }}">
                                            <input
                                                name="items[{{ $index }}][self_score]"
                                                type="number" min="0" max="{{ $item->max_points }}"
                                                value="{{ old("items.$index.self_score", $exist->self_score ?? 0) }}"
                                                class="w-24 rounded border px-2 py-1 text-center
                                                    {{ $crit->is_automatic ? 'bg-gray-100 text-gray-500 pointer-events-none' : '' }}"
                                                {{ $crit->is_automatic ? 'readonly' : '' }}>
                                        </td>
                                        <td class="px-4 py-3">
                                            <input
                                                name="items[{{ $index }}][note]"
                                                type="text"
                                                value="{{ old("items.$index.note", $exist->note ?? '') }}"
                                                placeholder="Ghi chú..."
                                                class="w-full rounded border px-3 py-1">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <!-- Actions -->
            <div class="sticky bottom-4 flex justify-end gap-3">
                <button
                    class="rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 font-semibold shadow">
                    Lưu nháp
                </button>
                <button
                    formaction="{{ route('self.submit', $period->id) }}"
                    class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 font-semibold shadow">
                    Nộp bài
                </button>
            </div>
        </form>
    </div>
</body>
</html>
