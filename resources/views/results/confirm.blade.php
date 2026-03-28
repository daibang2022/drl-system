@extends('layouts.app')

@section('title','Xác nhận kết quả')

@section('content')
  <h1 style="margin-top:0">Xác nhận kết quả rèn luyện</h1>

  @if(session('ok'))
    <div class="alert ok">{{ session('ok') }}</div>
  @endif

  <div class="field">
    <div><b>Tổng điểm:</b> {{ $res->final_total ?? '—' }}</div>
    <div><b>Xếp loại:</b> {{ $res->classification ?? '—' }}</div>
    <div style="color:#64748b;font-size:14px">
      Công bố lúc: {{ $res->published_at ?? '—' }}
    </div>
  </div>

  <form method="POST" action="{{ url('/periods/'.$res->assessment_period_id.'/result/confirm') }}">
    @csrf

    <div class="field">
      <label style="margin-right:16px">
        <input type="radio" name="choice" value="agree" required> Đồng ý kết quả
      </label>
      <label>
        <input type="radio" name="choice" value="disagree" required> Không đồng ý
      </label>
    </div>

    <div class="field">
      <textarea name="note" rows="3" style="width:100%" placeholder="Ý kiến (nếu có)"></textarea>
    </div>

    <button class="btn" type="submit">Gửi xác nhận</button>
    <a href="{{ url()->previous() }}" class="btn secondary" style="margin-left:8px">Quay lại</a>
  </form>
@endsection
