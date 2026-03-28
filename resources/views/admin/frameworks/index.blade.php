@extends('layouts.app')
@section('title','Khung tiêu chí')
@section('content')
  <h1 style="margin:0 0 12px;font-size:20px;font-weight:600">Khung tiêu chí</h1>

  @if(session('ok'))
    <div class="alert ok">{{ session('ok') }}</div>
  @endif

  <div class="field" style="text-align:right">
    <a href="{{ route('admin.frameworks.create') }}" class="btn">+ Tạo khung</a>
  </div>

  <table style="width:100%;border-collapse:collapse">
    <thead>
      <tr>
        <th style="text-align:left;border-bottom:1px solid #e5e7eb;padding:8px">Tên khung</th>
        <th style="border-bottom:1px solid #e5e7eb;padding:8px">Tổng điểm</th>
        <th style="border-bottom:1px solid #e5e7eb;padding:8px">Năm</th>
        <th style="border-bottom:1px solid #e5e7eb;padding:8px">HK</th>
        <th style="border-bottom:1px solid #e5e7eb;padding:8px">Trạng thái</th>
        <th style="border-bottom:1px solid #e5e7eb;padding:8px"></th>
      </tr>
    </thead>
    <tbody>
      @forelse($list as $fw)
        <tr>
          <td style="padding:8px">{{ $fw->name }}</td>
          <td style="padding:8px;text-align:center">{{ $fw->total_score }}</td>
          <td style="padding:8px;text-align:center">{{ $fw->academic_year }}</td>
          <td style="padding:8px;text-align:center">{{ $fw->semester }}</td>
          <td style="padding:8px;text-align:center">{{ $fw->status }}</td>
          <td style="padding:8px;text-align:right;white-space:nowrap">
            <a class="btn secondary" href="{{ route('admin.frameworks.edit',$fw) }}">Cấu hình</a>
            <form method="POST" action="{{ route('admin.frameworks.destroy',$fw) }}" style="display:inline">
              @csrf @method('DELETE')
              <button class="btn secondary" onclick="return confirm('Xoá khung này?')">Xoá</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" style="padding:12px">Chưa có khung</td></tr>
      @endforelse
    </tbody>
  </table>

  <div class="field">{{ $list->links() }}</div>
@endsection
