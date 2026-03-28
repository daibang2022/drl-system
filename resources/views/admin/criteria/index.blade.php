@extends('layouts.app')
@section('title','Tiêu chí')
@section('content')
  <h1 style="margin:0 0 12px;font-size:20px;font-weight:600">Tiêu chí</h1>

  @if(session('ok'))
    <div class="alert ok">{{ session('ok') }}</div>
  @endif

  <form method="GET" class="field" style="display:flex;gap:8px">
    <input name="s" value="{{ request('s') }}" placeholder="Tìm mã/tiêu chí..."
           style="flex:1;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
    <a href="{{ route('admin.criteria.create') }}" class="btn">+ Thêm tiêu chí</a>
  </form>

  <div style="overflow:auto">
    <table style="width:100%;border-collapse:collapse">
      <thead>
        <tr>
          <th style="text-align:left;border-bottom:1px solid #e5e7eb;padding:8px">Mã</th>
          <th style="text-align:left;border-bottom:1px solid #e5e7eb;padding:8px">Tên</th>
          <th style="border-bottom:1px solid #e5e7eb;padding:8px">Bằng chứng</th>
          <th style="border-bottom:1px solid #e5e7eb;padding:8px">Tự động</th>
          <th style="border-bottom:1px solid #e5e7eb;padding:8px">Trạng thái</th>
          <th style="border-bottom:1px solid #e5e7eb;padding:8px">Thứ tự</th>
          <th style="border-bottom:1px solid #e5e7eb;padding:8px"></th>
        </tr>
      </thead>
      <tbody>
        @forelse($list as $c)
          <tr>
            <td style="padding:8px">{{ $c->code }}</td>
            <td style="padding:8px">{{ $c->name }}</td>
            <td style="padding:8px;text-align:center">{{ $c->requires_proof ? '✔' : '—' }}</td>
            <td style="padding:8px;text-align:center">{{ $c->is_automatic ? ($c->auto_method ?? 'auto') : '—' }}</td>
            <td style="padding:8px;text-align:center">{{ $c->status }}</td>
            <td style="padding:8px;text-align:center">{{ $c->sort_order }}</td>
            <td style="padding:8px;text-align:right;white-space:nowrap">
              <a class="btn secondary" href="{{ route('admin.criteria.edit',$c) }}">Sửa</a>
              <form method="POST" action="{{ route('admin.criteria.destroy',$c) }}" style="display:inline">
                @csrf @method('DELETE')
                <button class="btn secondary" onclick="return confirm('Xoá tiêu chí này?')">Xoá</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" style="padding:12px">Chưa có tiêu chí</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="field">
    {{ $list->links() }}
  </div>
@endsection
