@extends('layouts.app')
@section('title', 'Quản lý tiêu chí đánh giá')
@section('content')
  <style>
    .container {
      max-width: 1200px !important;
    }

    .card {
      background: #fff;
      border: 1px solid #e5e7eb;
      border-radius: 10px;
      padding: 14px
    }

    .muted {
      color: #6b7280
    }

    .btn {
      cursor: pointer;
      display: inline-block;
      background: #2563eb;
      color: #fff;
      border: none;
      border-radius: 6px;
      padding: 10px 14px;
      text-decoration: none
    }

    .btn-outline {
      background: #fff;
      border: 1px solid #94a3b8;
      color: #0f172a
    }

    .btn-danger {
      background: #fee2e2;
      color: #991b1b;
      border: 1px solid #fecaca
    }

    table {
      width: 100%;
      border-collapse: collapse
    }

    th,
    td {
      padding: 10px;
      border-bottom: 1px solid #eef0f3
    }

    thead th {
      background: #f8fafc;
      font-weight: 600
    }
  </style>

  <h2 style="margin:0 0 12px">Quản lý tiêu chí đánh giá</h2>

  {{-- ====== THANH ĐIỀU KHIỂN: KHÔNG LỒNG FORM ====== --}}
  <div class="card" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin-bottom:12px">

    {{-- ⬅️ Quay lại Dashboard --}}
    <a href="{{ url('/dashboard') }}" class="btn btn-outline" title="Quay lại Dashboard">← Quay lại</a>

    {{-- 1) Lọc Năm học / Học kỳ (GET) --}}
    <form method="GET" action="{{ route('admin.section-builder') }}" class="flex gap:8 items-end"
      style="display:flex;gap:12px;align-items:flex-end">
      <div>
        <label class="muted">Năm học</label><br>
        <select name="year" style="border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
          @foreach($years as $y)
            <option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="muted">Học kỳ</label><br>
        <select name="semester" style="border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
          <option value="1" @selected($sem == 1)>Học kỳ 1</option>
          <option value="2" @selected($sem == 2)>Học kỳ 2</option>
          <option value="3" @selected($sem == 3)>Hè</option>
        </select>
      </div>
      <button class="btn btn-outline" type="submit">Lọc</button>
    </form>

    {{-- 2) Thêm nhóm tiêu chí (POST) --}}
    <form method="POST" action="{{ route('admin.section-builder.group.store') }}" class="flex gap:8 items-end"
      style="display:flex;gap:12px;align-items:flex-end;margin-left:auto">
      @csrf
      <input type="hidden" name="framework_id" value="{{ $fw->id }}">
      <div>
        <label class="muted">Tên nhóm</label><br>
        <input required name="title" placeholder="Tên nhóm"
          style="width:220px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
      </div>
      <div>
        <label class="muted">Điểm tối đa</label><br>
        <input required type="number" name="max_points" min="0"
          style="width:140px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
      </div>
      <div>
        <label class="muted">Thứ tự</label><br>
        <input type="number" name="sort_order" min="0" value="0"
          style="width:120px;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
      </div>
      <button class="btn" type="submit">Thêm nhóm tiêu chí</button>
    </form>

    {{-- 3) Sao chép từ kỳ trước (POST) --}}
    <form method="POST" action="{{ route('admin.section-builder.copy') }}" class="flex gap:8 items-end"
      style="display:flex;gap:12px;align-items:flex-end">
      @csrf
      <input type="hidden" name="to_year" value="{{ $year }}">
      <input type="hidden" name="to_sem" value="{{ $sem }}">
      <div>
        <label class="muted">Năm nguồn</label><br>
        <select name="from_year" style="border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
          @foreach($years as $y)
            <option value="{{ $y }}">{{ $y }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="muted">Học kỳ nguồn</label><br>
        <select name="from_sem" style="border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
          <option value="1">HK1</option>
          <option value="2">HK2</option>
          <option value="3">Hè</option>
        </select>
      </div>
      <button class="btn btn-outline" type="submit">Sao chép từ kỳ trước</button>
    </form>

    {{-- 4) Tái sử dụng nhóm (Nút mở modal) --}}
    <button type="button" class="btn btn-outline" style="margin-left:12px"
      onclick="document.getElementById('reuseModal').style.display='flex'; searchGroups()">
      Tái sử dụng nhóm
    </button>

  </div>

  {{-- MODAL Tái sử dụng nhóm --}}
  <div id="reuseModal"
    style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);justify-content:center;align-items:center;z-index:999">
    <div style="background:#fff;padding:20px;border-radius:10px;width:700px;max-height:80vh;overflow-y:auto">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px">
        <h3 style="margin:0;font-size:18px">Tái sử dụng nhóm tiêu chí</h3>
        <button onclick="document.getElementById('reuseModal').style.display='none'" class="btn btn-outline"
          style="padding:4px 10px">✕</button>
      </div>

      <div style="display:flex;gap:10px;margin-bottom:10px">
        <input type="text" id="reuseSearch" placeholder="Nhập tên nhóm tiêu chí..."
          style="flex:1;border:1px solid #e5e7eb;padding:8px;border-radius:6px">
        <button onclick="searchGroups()" class="btn">Tìm kiếm</button>
      </div>

      {{-- Gợi ý tìm kiếm --}}
      <div style="margin-bottom:15px;display:flex;flex-wrap:wrap;gap:6px">
        @foreach($suggestedTitles ?? [] as $t)
          <span onclick="setSearch('{{ $t }}')"
            style="cursor:pointer;background:#f1f5f9;color:#475569;padding:4px 10px;border-radius:99px;font-size:12px;border:1px solid #e2e8f0;transition:all 0.2s"
            onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
            {{ $t }}
          </span>
        @endforeach
      </div>

      <div id="reuseResults"
        style="border:1px solid #e5e7eb;border-radius:6px;max-height:300px;overflow-y:auto;margin-bottom:15px">
        <div style="padding:15px;text-align:center;color:#6b7280" class="muted">Nhập từ khóa để tìm kiếm...</div>
      </div>
    </div>
  </div>

  <script>
    async function searchGroups() {
      const q = document.getElementById('reuseSearch').value;
      const resDiv = document.getElementById('reuseResults');
      resDiv.innerHTML = '<div style="padding:15px;text-align:center">Đang tìm...</div>';

      try {
        const res = await fetch(`{{ route('admin.section-builder.search-groups') }}?q=${encodeURIComponent(q)}`);
        const data = await res.json();

        if (data.length === 0) {
          resDiv.innerHTML = '<div style="padding:15px;text-align:center;color:#6b7280">Không tìm thấy nhóm nào.</div>';
          return;
        }

        let html = '<table style="width:100%"><thead><tr><th>Tên nhóm</th><th>Khung đánh giá</th><th>Điểm</th><th>Action</th></tr></thead><tbody>';
        data.forEach(g => {
          html += `<tr id="group-row-${g.id}">
                            <td>${g.title}<br><small class="muted">${g.items_count} tiêu chí con</small></td>
                            <td><small>${g.framework_name}</small></td>
                            <td style="text-align:center">${g.max_points}</td>
                            <td style="text-align:right;white-space:nowrap">
                                <form method="POST" action="{{ route('admin.section-builder.copy-group') }}" style="display:inline">
                                    @csrf
                                    <input type="hidden" name="source_section_id" value="${g.id}">
                                    <input type="hidden" name="target_framework_id" value="{{ $fw->id }}">
                                    <button type="submit" class="btn btn-outline" style="font-size:12px;padding:4px 8px">Chọn</button>
                                </form>
                                <button onclick="deleteGroup(${g.id})" class="btn btn-danger" style="font-size:12px;padding:4px 8px">Xóa</button>
                            </td>
                        </tr>`;
        });

        html += '</tbody></table>';
        resDiv.innerHTML = html;

      } catch (e) {
        console.error(e);
        resDiv.innerHTML = '<div style="padding:15px;text-align:center;color:red">Lỗi tìm kiếm.</div>';
      }
    }

    async function deleteGroup(groupId) {
      if (!confirm('Xóa nhóm này?')) return;

      const row = document.getElementById(`group-row-${groupId}`);
      if (row) {
        row.style.opacity = '0.5';
      }

      try {
        const res = await fetch(`/admin/section-builder/group/${groupId}`, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
          }
        });

        if (res.ok) {
          // Remove row from table
          if (row) {
            row.remove();
          }
          // Show success message
          alert('Đã xóa nhóm thành công');
        } else {
          alert('Lỗi khi xóa nhóm');
          if (row) {
            row.style.opacity = '1';
          }
        }
      } catch (e) {
        console.error(e);
        alert('Lỗi khi xóa nhóm');
        if (row) {
          row.style.opacity = '1';
        }
      }
    }

    function setSearch(txt) {
      document.getElementById('reuseSearch').value = txt;
      searchGroups();
    }
  </script>

  @if(session('ok'))
    <div class="card" style="background:#ecfdf5;border-color:#a7f3d0;color:#065f46;margin-bottom:12px">{{ session('ok') }}
    </div>
  @endif
  @if($errors->any())
    <div class="card" style="background:#fef2f2;border-color:#fecaca;color:#991b1b;margin-bottom:12px">
      {{ $errors->first() }}
    </div>
  @endif

  {{-- ====== DANH SÁCH NHÓM ====== --}}
  <div class="card" style="margin-bottom:12px">
    <div class="muted" style="text-align:right;margin-bottom:6px">Chọn “Chỉnh sửa” để xem tiêu chí con</div>
    <table>
      <thead>
        <tr>
          <th>Tên nhóm</th>
          <th style="width:120px">Điểm tối đa</th>
          <th style="width:120px">Số tiêu chí</th>
          <th style="width:220px">Hành động</th>
        </tr>
      </thead>
      <tbody>
        @forelse($groups as $g)
          {{-- Level 1: Main Section --}}
          <tr style="background:#f9fafb">
            <td><strong>{{ $g->code }} {{ $g->title }}</strong></td>
            <td style="text-align:center">{{ $g->max_points }}</td>
            <td style="text-align:center">{{ $g->items_count }}</td>
            <td style="text-align:right; white-space:nowrap">
              {{-- Form to add sub-section --}}
              <form method="POST" action="{{ route('admin.section-builder.sub-section.store') }}" style="display:inline">
                @csrf
                <input type="hidden" name="parent_id" value="{{ $g->id }}">
                <input name="title" placeholder="Tên nhóm con" required
                  style="width:200px;padding:4px 6px;border-radius:6px;border:1px solid #d1d5db">
                <input type="number" name="max_points" placeholder="Điểm" required
                  style="width:80px;padding:4px 6px;border-radius:6px;border:1px solid #d1d5db">
                <button class="btn btn-outline" type="submit" style="font-size:12px;padding:4px 8px">+ Thêm nhóm
                  con</button>
              </form>

              <form method="POST" action="{{ route('admin.section-builder.group.destroy', $g) }}" style="display:inline"
                onsubmit="return confirm('Xoá nhóm này?')">
                @csrf @method('DELETE')
                <button class="btn btn-danger" type="submit">Xóa</button>
              </form>
            </td>
          </tr>

          {{-- Level 2: Sub-sections --}}
          @foreach($g->children as $sub)
            <tr>
              <td style="padding-left:30px">→ {{ $sub->code }} {{ $sub->title }}</td>
              <td style="text-align:center">{{ $sub->max_points }}</td>
              <td style="text-align:center">{{ $sub->items_count }}</td>
              <td style="text-align:right; white-space:nowrap">
                <a class="btn btn-outline"
                  href="{{ route('admin.section-builder', ['year' => $year, 'semester' => $sem, 'sid' => $sub->id]) }}">Chỉnh
                  sửa</a>
                <form method="POST" action="{{ route('admin.section-builder.group.destroy', $sub) }}" style="display:inline"
                  onsubmit="return confirm('Xoá nhóm con này?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-danger" type="submit">Xóa</button>
                </form>
              </td>
            </tr>
          @endforeach
        @empty
          <tr>
            <td colspan="4" class="muted">Chưa có nhóm</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- ====== CHI TIẾT TIÊU CHÍ CỦA NHÓM ====== --}}
  @if($current)
    <div class="card">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
        {{-- ⬅️ Quay về danh sách nhóm (xóa tham số sid) --}}
        <a href="{{ route('admin.section-builder', ['year' => $year, 'semester' => $sem]) }}" class="btn btn-outline">← Danh
          sách
          nhóm</a>

        <h3 style="margin:0 0 0 6px;font-size:16px;font-weight:600">Chi tiết tiêu chí: {{ $current->code }}
          {{ $current->title }}
        </h3>

        {{-- Lưu sửa nhóm (PUT) --}}
        <form method="POST" action="{{ route('admin.section-builder.group.update', $current) }}"
          style="margin-left:auto; display:flex; gap:8px">
          @csrf @method('PUT')
          <input name="title" value="{{ $current->title }}"
            style="border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px;width:280px">
          <input type="number" name="max_points" value="{{ $current->max_points }}"
            style="border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px;width:120px">
          <input type="number" name="sort_order" value="{{ $current->sort_order }}"
            style="border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px;width:120px">
          <button class="btn btn-outline" type="submit">Lưu nhóm</button>
        </form>
      </div>

      {{-- Thêm tiêu chí con (POST) --}}
      <div style="text-align:right;margin-bottom:8px">
        <form method="POST" action="{{ route('admin.section-builder.item.store', $current) }}" style="display:inline-block"
          id="addCriteriaForm">
          @csrf
          <select name="criteria_id" style="border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px;min-width:260px">
            <option value="">-- Tạo mới từ mã + tên --</option>
            @foreach($allCriteria as $c)
              <option value="{{ $c->id }}">{{ $c->code }} — {{ Str::limit($c->name, 80) }}</option>
            @endforeach
          </select>
          <input name="code" placeholder="Mã (khi tạo mới)"
            style="border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px;width:120px">
          <input name="name" placeholder="Tên tiêu chí (khi tạo mới)"
            style="border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px;width:260px">
          <select name="requires_proof" style="border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px">
            <option value="0">Không minh chứng</option>
            <option value="1">Bắt buộc</option>
          </select>
          <input type="number" name="max_points" required placeholder="Điểm tối đa"
            style="border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px;width:140px">
          <input type="number" name="sort_order" placeholder="Thứ tự"
            style="border:1px solid #e5e7eb;border-radius:6px;padding:6px 10px;width:120px">
          <button class="btn" type="submit">Thêm tiêu chí con</button>
        </form>
      </div>

      <table>
        <thead>
          <tr>
            <th style="width:60px">TT</th>
            <th>Tên tiêu chí</th>
            <th>Mô tả</th>
            <th style="width:120px">Điểm tối đa</th>
            <th style="width:140px">Bắt buộc minh chứng?</th>
            <th style="width:90px">Thứ tự</th>
            <th style="width:200px">Hành động</th>
          </tr>
        </thead>
        <tbody>
          @forelse($items as $i)
            <tr>
              <td>{{ $loop->iteration }}</td>
              <td>{{ $i->criteria->code }}. {{ $i->criteria->name }}</td>
              <td class="muted">—</td>
              <td style="text-align:center">{{ $i->max_points }}</td>
              <td style="text-align:center">
                {{ $i->criteria->requires_proof == 1 ? 'Có' : 'Không' }}
              </td>


              <td style="text-align:center">{{ $i->sort_order }}</td>
              <td style="text-align:right; white-space:nowrap">
                {{-- Sửa nhanh max_points, sort_order (PUT) --}}
                <form method="POST" action="{{ route('admin.section-builder.item.update', $i) }}" style="display:inline">
                  @csrf @method('PUT')
                  <input type="number" name="max_points" value="{{ $i->max_points }}"
                    style="width:90px;border:1px solid #e5e7eb;border-radius:6px;padding:4px 8px">
                  <input type="number" name="sort_order" value="{{ $i->sort_order }}"
                    style="width:80px;border:1px solid #e5e7eb;border-radius:6px;padding:4px 8px">
                  <button class="btn btn-outline" type="submit">Sửa</button>
                </form>
                {{-- Xoá tiêu chí khỏi nhóm (DELETE) --}}
                <form method="POST" action="{{ route('admin.section-builder.item.destroy', $i) }}" style="display:inline"
                  onsubmit="return confirm('Xoá tiêu chí này?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-danger" type="submit">Xóa</button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="muted">Nhóm chưa có tiêu chí</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  @endif
@endsection