@extends('layouts.app')

@section('content')
    <h1 class="text-xl font-semibold mb-4">Tạo kỳ đánh giá</h1>

    {{-- Hiển thị lỗi validate --}}
    @if ($errors->any())
        <div class="mb-3 text-sm text-red-700 bg-red-50 border border-red-200 rounded px-3 py-2">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('periods.store') }}" class="space-y-4 max-w-xl">
        @csrf

        {{-- Tên kỳ --}}
        <div>
            <label class="block mb-1 font-medium">Tên kỳ</label>
            <input name="name" class="input w-full border rounded px-2 py-1" value="{{ old('name') }}" required>
            @error('name')
                <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
            @enderror
        </div>

        {{-- Học kỳ + Năm học --}}
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block mb-1 font-medium">Học kỳ</label>
                <select name="semester" class="input w-full border rounded px-2 py-1" required>
                    <option value="1" @selected(old('semester', 1) == 1)>HK 1</option>
                    <option value="2" @selected(old('semester') == 2)>HK 2</option>
                    <option value="3" @selected(old('semester') == 3)>HK Hè</option>
                </select>
                @error('semester')
                    <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label class="block mb-1 font-medium">Năm học</label>
                <select name="academic_year" class="input w-full border rounded px-2 py-1" required
                    style="appearance: auto; -webkit-appearance: menulist; -moz-appearance: menulist;">
                    @php
                        $currentYear = date('Y');
                        $years = [];
                        for ($i = -2; $i <= 5; $i++) {
                            $startYear = $currentYear + $i;
                            $endYear = $startYear + 1;
                            $years[] = "$startYear-$endYear";
                        }
                    @endphp
                    @foreach($years as $year)
                        <option value="{{ $year }}" @selected(old('academic_year', '2025-2026') == $year)>
                            {{ $year }}
                        </option>
                    @endforeach
                </select>
                @error('academic_year')
                    <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- Bắt đầu / Kết thúc đánh giá --}}
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block mb-1 font-medium">Ngày bắt đầu</label>
                <input type="date" name="start_date" class="input w-full border rounded px-2 py-1"
                    value="{{ old('start_date') }}" required>
                @error('start_date')
                    <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label class="block mb-1 font-medium">Ngày kết thúc</label>
                <input type="date" name="end_date" class="input w-full border rounded px-2 py-1"
                    value="{{ old('end_date') }}" required>
                @error('end_date')
                    <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- Xác nhận kết quả --}}
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block mb-1 font-medium">Yêu cầu sinh viên xác nhận kết quả?</label>
                <select name="confirm_required" class="input w-full border rounded px-2 py-1">
                    <option value="0" @selected(old('confirm_required', 0) == 0)>Không</option>
                    <option value="1" @selected(old('confirm_required') == 1)>Có</option>
                </select>
                @error('confirm_required')
                    <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block mb-1 font-medium">Bắt đầu xác nhận</label>
                <input type="date" name="confirm_start" class="input w-full border rounded px-2 py-1"
                    value="{{ old('confirm_start') }}">
                @error('confirm_start')
                    <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label class="block mb-1 font-medium">Kết thúc xác nhận</label>
                <input type="date" name="confirm_end" class="input w-full border rounded px-2 py-1"
                    value="{{ old('confirm_end') }}">
                @error('confirm_end')
                    <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- Trạng thái kỳ --}}
        <div>
            <label class="block mb-1 font-medium">Trạng thái ban đầu</label>
            <select class="input w-full border rounded px-2 py-1" name="status" required>
                <option value="not_started" @selected(old('status', 'not_started') == 'not_started')>
                    Chưa mở
                </option>
                <option value="open" @selected(old('status') == 'open')>
                    Đang mở
                </option>
                <option value="closed" @selected(old('status') == 'closed')>
                    Đã đóng
                </option>
            </select>
            @error('status')
                <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
            @enderror
        </div>

        {{-- Mô tả --}}
        <div>
            <label class="block mb-1 font-medium">Mô tả</label>
            <textarea name="description" class="input w-full border rounded px-2 py-1"
                rows="3">{{ old('description') }}</textarea>
            @error('description')
                <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
            @enderror
        </div>

        <button class="btn btn-primary px-4 py-2 bg-blue-600 text-white rounded">
            Lưu
        </button>
    </form>
@endsection