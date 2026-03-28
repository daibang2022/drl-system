@extends('layouts.app')
@section('title', $fw->exists ? 'Cấu hình khung' : 'Tạo khung')
@section('content')
  <h1 style="margin:0 0 12px;font-size:20px;font-weight:600">{{ $fw->exists ? 'Cấu hình khung' : 'Tạo khung' }}</h1>

  @if(session('ok'))
    <div class="alert ok">{{ session('ok') }}</div>
  @endif
  @if($errors->any())
    <div class="alert" style="background:#fef2f2;color:#991b1b">{{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ $fw->exists ? route('admin.frameworks.update',$fw) : route('admin.frameworks.store') }}">
    @csrf @if($fw->exists) @method('PUT') @endif

    <div class="field">
      <label>Tên khung</label><br>
      <input name="name" value="{{ old('name',$fw->name) }}" required
             style="width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
    </div>

    <div class="field" style="display:flex;gap:12px">
      <div>
        <label>Tổng điểm</label><br>
        <input type="number" name="total_score" value="{{ old('total_score',$fw->total_score ?? 100) }}"
               style="width:160px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
      </div>
      <div>
        <label>Năm học</label><br>
        <input name="academic_year" value="{{ old('academic_year',$fw->academic_year) }}"
               style="width:160px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px" placeholder="2025-2026">
      </div>
      <div>
        <label>Học kỳ</label><br>
        <input type="number" name="semester" value="{{ old('semester',$fw->semester) }}"
               style="width:120px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px" min="1" max="3">
      </div>
      <div>
        <label>Trạng thái</label><br>
        <select name="status" style="border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
          @foreach(['draft','active','archived'] as $st)
            <option value="{{ $st }}" @selected(old('status',$fw->status)==$st)>{{ ucfirst($st) }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <div class="field">
      <label>Mô tả</label><br>
      <textarea name="description" rows="2"
                style="width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">{{ old('description',$fw->description) }}</textarea>
    </div>

    <div class="field" style="display:flex;gap:8px">
      <button class="btn">Lưu</button>
      <a class="btn secondary" href="{{ route('admin.frameworks.index') }}">Quay lại</a>
    </div>
  </form>

  @isset($items)
  <hr style="border:none;border-top:1px solid #e5e7eb;margin:18px 0">

  <h2 style="margin:0 0 12px;font-size:16px;font-weight:600">Tiêu chí trong khung</h2>

  <!-- Thêm tiêu chí vào khung -->
  <form method="POST" action="{{ route('admin.frameworks.items.store',$fw) }}">
    @csrf
    <div class="field">
      <label>Tiêu chí</label><br>
      <select name="criteria_id" required
              style="width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
        @foreach($allCriteria as $c)
          <option value="{{ $c->id }}">{{ $c->code }} — {{ Str::limit($c->name, 90) }}</option>
        @endforeach
      </select>
    </div>

    <div class="field" style="display:flex;gap:12px;flex-wrap:wrap">
      <div>
        <label>Điểm tối đa</label><br>
        <input type="number" name="max_points" required min="0"
               style="width:160px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
      </div>
      <div>
        <label>Thứ tự</label><br>
        <input type="number" name="sort_order" value="0" min="0"
               style="width:120px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
      </div>
      <div>
        <label>Điểm/hoạt động</label><br>
        <input type="number" name="unit_points" min="1"
               style="width:160px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
      </div>
      <div>
        <label>SL hoạt động tối đa</label><br>
        <input type="number" name="unit_limit" min="1"
               style="width:160px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
      </div>
      <div style="flex:1;min-width:240px">
        <label>Ghi chú phải</label><br>
        <input name="right_note" placeholder="02 đ/hoạt động, tối đa 10 đ"
               style="width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
      </div>
    </div>

    <div class="field">
      <button class="btn">+ Thêm tiêu chí</button>
    </div>
  </form>

  <!-- Danh sách tiêu chí đã gán -->
  <table style="width:100%;border-collapse:collapse">
    <thead>
      <tr>
        <th style="border-bottom:1px solid #e5e7eb;padding:8px">#</th>
        <th style="text-align:left;border-bottom:1px solid #e5e7eb;padding:8px">Tiêu chí</th>
        <th style="border-bottom:1px solid #e5e7eb;padding:8px">Max</th>
        <th style="border-bottom:1px solid #e5e7eb;padding:8px">Thứ tự</th>
        <th style="border-bottom:1px solid #e5e7eb;padding:8px">Ghi chú</th>
        <th style="border-bottom:1px solid #e5e7eb;padding:8px"></th>
      </tr>
    </thead>
    <tbody>
      @forelse($items as $i)
        <tr>
          <td style="padding:8px">{{ $loop->iteration }}</td>
          <td style="padding:8px">
            <div style="font-family:ui-monospace,Consolas,monospace">{{ $i->criteria->code }}</div>
            <div>{{ $i->criteria->name }}</div>
          </td>
          <td style="padding:8px;text-align:center">{{ $i->max_points }}</td>
          <td style="padding:8px;text-align:center">{{ $i->sort_order }}</td>
          <td style="padding:8px;color:#64748b">{{ $i->right_note }}</td>
          <td style="padding:8px;text-align:right">
            <form method="POST" action="{{ route('admin.frameworks.items.destroy',[$fw,$i]) }}" style="display:inline">
              @csrf @method('DELETE')
              <button class="btn secondary" onclick="return confirm('Gỡ tiêu chí này khỏi khung?')">Gỡ</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" style="padding:12px">Chưa có tiêu chí nào trong khung</td></tr>
      @endforelse
    </tbody>
  </table>
  @endisset
@endsection
