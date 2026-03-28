<!-- resources/views/self/partials/evidence.blade.php -->
<div class="border rounded p-3 bg-gray-50">
  <div class="font-medium mb-2">Minh chứng</div>

  <form method="POST" action="{{ route('evidence.store', [$period->id, $ass->id]) }}" enctype="multipart/form-data" class="flex items-center gap-2">
    @csrf
    <input type="file" name="file" required class="border rounded px-2 py-1">
    <input type="text" name="description" placeholder="Mô tả (tuỳ chọn)" class="border rounded px-2 py-1 w-64">
    <label class="text-sm inline-flex items-center gap-1"><input type="checkbox" name="is_primary" value="1"> Ảnh minh chứng chính</label>
    <button class="bg-gray-800 text-white px-3 py-1 rounded">Tải lên</button>
  </form>

  @php $list = $ass->evidences()->latest()->get(); @endphp
  @if($list->isNotEmpty())
    <table class="mt-3 w-full text-sm">
      <thead>
        <tr class="text-left">
          <th>Tên file</th><th>Trạng thái</th><th>Kích thước</th><th>Ghi chú</th><th></th>
        </tr>
      </thead>
      <tbody>
      @foreach($list as $ev)
        <tr class="border-t">
          <td class="py-2">
            <a href="{{ Storage::disk('public')->url($ev->file_url) }}" target="_blank" class="text-blue-600 hover:underline">
              {{ $ev->file_name }}
            </a>
            @if($ev->is_primary) <span class="ml-1 text-xs text-emerald-700 border border-emerald-700 px-1 rounded">Primary</span> @endif
          </td>
          <td>{{ $ev->status }}</td>
          <td>{{ number_format(($ev->file_size ?? 0)/1024,1) }} KB</td>
          <td>{{ $ev->description }}</td>
          <td class="text-right">
            <form method="POST" action="{{ route('evidence.destroy', [$period->id, $ev->id]) }}"
                  onsubmit="return confirm('Xoá minh chứng này?')">
              @csrf @method('DELETE')
              <button class="text-red-600 hover:underline">Xoá</button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  @else
    <div class="text-gray-500 text-sm mt-2">Chưa có minh chứng.</div>
  @endif
</div>
