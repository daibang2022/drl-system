@extends('layouts.app')
@section('title', $criteria->exists ? 'Sửa tiêu chí' : 'Thêm tiêu chí')
@section('content')
  <h1 style="margin:0 0 12px;font-size:20px;font-weight:600">{{ $criteria->exists ? 'Sửa tiêu chí' : 'Thêm tiêu chí' }}</h1>

  @if($errors->any())
    <div class="alert" style="background:#fef2f2;color:#991b1b">{{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ $criteria->exists ? route('admin.criteria.update',$criteria) : route('admin.criteria.store') }}">
    @csrf @if($criteria->exists) @method('PUT') @endif

    <div class="field">
      <label>Mã</label><br>
      <input name="code" value="{{ old('code',$criteria->code) }}" required
             style="width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
    </div>

    <div class="field">
      <label>Nhóm/Category</label><br>
      <input name="category" value="{{ old('category',$criteria->category) }}"
             style="width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
    </div>

    <div class="field">
      <label>Tên tiêu chí</label><br>
      <textarea name="name" rows="3" required
                style="width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">{{ old('name',$criteria->name) }}</textarea>
    </div>

    <div class="field">
      <label>Cần minh chứng?</label><br>
      <label><input type="radio" name="requires_proof" value="0" @checked(old('requires_proof',$criteria->requires_proof)==0)> Không</label>
      &nbsp;&nbsp;
      <label><input type="radio" name="requires_proof" value="1" @checked(old('requires_proof',$criteria->requires_proof)==1)> Có</label>
    </div>

    <div class="field">
      <label>Trạng thái</label><br>
      <select name="status" style="border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
        @foreach(['active','inactive'] as $st)
          <option value="{{ $st }}" @selected(old('status',$criteria->status)==$st)>{{ ucfirst($st) }}</option>
        @endforeach
      </select>
    </div>

    <div class="field">
      <label>Tự động?</label><br>
      <select name="is_automatic" style="border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
        <option value="0" @selected(old('is_automatic',$criteria->is_automatic)==0)>Không</option>
        <option value="1" @selected(old('is_automatic',$criteria->is_automatic)==1)>Có</option>
      </select>
    </div>

    <div class="field">
      <label>Phương thức auto</label><br>
      <input name="auto_method" value="{{ old('auto_method',$criteria->auto_method) }}"
             placeholder="conduct_sum / formula ..."
             style="width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
    </div>

    <div class="field">
      <label>Auto max points</label><br>
      <input type="number" name="auto_max_points" value="{{ old('auto_max_points',$criteria->auto_max_points) }}"
             style="width:200px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
    </div>

    <div class="field">
      <label>Thứ tự</label><br>
      <input type="number" name="sort_order" value="{{ old('sort_order',$criteria->sort_order) }}"
             style="width:200px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
    </div>

    <div class="field">
      <label>Auto config (JSON)</label><br>
      <textarea name="auto_config" rows="2" placeholder='{"category":"volunteer"}'
                style="width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">{{ old('auto_config', $criteria->auto_config ? json_encode($criteria->auto_config) : '') }}</textarea>
    </div>

    <div class="field" style="display:flex;gap:8px">
      <button class="btn">Lưu</button>
      <a class="btn secondary" href="{{ route('admin.criteria.index') }}">Huỷ</a>
    </div>
  </form>
@endsection
