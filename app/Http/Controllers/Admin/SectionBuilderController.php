<?php
// app/Http/Controllers/Admin/SectionBuilderController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Criteria, CriteriaFramework, FrameworkSection, FrameworkSectionItem};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SectionBuilderController extends Controller
{
    public function index(Request $r)
    {
        // Chọn Năm học/Học kỳ (mặc định năm hiện tại)
        $year = $r->get('year') ?: $this->currentAcademicYear();
        $sem = (int) ($r->get('semester') ?: 1);

        // Lấy/ tạo khung theo năm & kỳ
        $fw = CriteriaFramework::firstOrCreate(
            ['academic_year' => $year, 'semester' => $sem],
            ['name' => "Khung DRL $year HK$sem", 'total_score' => 100, 'status' => 'draft']
        );

        // Nhóm cấp 1 (parent_id = null, level = 1) với children
        $groups = FrameworkSection::where('framework_id', $fw->id)
            ->whereNull('parent_id')
            ->where('level', 1)
            ->with([
                'children' => function ($q) {
                    $q->orderBy('sort_order')->withCount('items');
                }
            ])
            ->orderBy('sort_order')
            ->withCount('items')
            ->get();

        // Nhóm đang chọn (sid) -> hiện chi tiết tiêu chí
        $sid = (int) ($r->get('sid') ?: 0);
        $current = $sid ? FrameworkSection::where('framework_id', $fw->id)->find($sid) : null;

        $items = collect();
        if ($current) {
            $items = FrameworkSectionItem::where('section_id', $current->id)
                ->with('criteria')
                ->orderBy('sort_order')
                ->get();
        }



        // Danh sách tất cả tiêu chí để gán nhanh
        $allCriteria = Criteria::orderBy('sort_order')->orderBy('code')->get();

        // Tạo list năm học gợi ý
        $years = $this->suggestYears($year);

        // Gợi ý tên nhóm để tái sử dụng (lấy các tên không trùng)
        $suggestedTitles = FrameworkSection::whereNull('parent_id')
            ->select('title')
            ->distinct()
            ->orderBy('title')
            ->limit(20)
            ->pluck('title');

        return view('admin.section_builder.index', compact('fw', 'groups', 'current', 'items', 'allCriteria', 'year', 'sem', 'years', 'sid', 'suggestedTitles'));
    }

    public function storeGroup(Request $r)
    {
        $data = $r->validate([
            'framework_id' => 'required|integer|exists:criteria_frameworks,id',
            'title' => 'required|string|max:255',
            'max_points' => 'required|integer|min:0|max:1000',
            'sort_order' => 'nullable|integer|min:0|max:10000',
        ]);

        FrameworkSection::create([
            'framework_id' => $data['framework_id'],
            'code' => $this->nextGroupCode($data['framework_id']),
            'title' => $data['title'],
            'max_points' => $data['max_points'],
            'sort_order' => $data['sort_order'] ?? 0,
            'parent_id' => null,
            'level' => 1,
            'is_negative' => false,
        ]);

        return back()->with('ok', 'Đã thêm nhóm');
    }

    // NEW: Store sub-section (level 2)
    public function storeSubSection(Request $r)
    {
        $data = $r->validate([
            'parent_id' => 'required|integer|exists:framework_sections,id',
            'title' => 'required|string|max:255',
            'max_points' => 'required|integer|min:0|max:1000',
            'sort_order' => 'nullable|integer|min:0|max:10000',
        ]);

        $parent = FrameworkSection::findOrFail($data['parent_id']);

        // Generate unique code for sub-section
        $childCount = $parent->children()->count();
        $nextNum = $childCount + 1;
        $code = $parent->code . $nextNum . '.';

        // Check if code already exists, increment until we find unique one
        while (FrameworkSection::where('framework_id', $parent->framework_id)->where('code', $code)->exists()) {
            $nextNum++;
            $code = $parent->code . $nextNum . '.';
        }

        FrameworkSection::create([
            'framework_id' => $parent->framework_id,
            'code' => $code,
            'title' => $data['title'],
            'max_points' => $data['max_points'],
            'sort_order' => $data['sort_order'] ?? 0,
            'parent_id' => $parent->id,
            'level' => 2,
            'is_negative' => false,
        ]);

        return back()->with('ok', 'Đã thêm nhóm con');
    }

    public function updateGroup(Request $r, FrameworkSection $section)
    {
        $data = $r->validate([
            'title' => 'required|string|max:255',
            'max_points' => 'required|integer|min:0|max:1000',
            'sort_order' => 'nullable|integer|min:0|max:10000',
        ]);
        $section->update($data);
        return back()->with('ok', 'Đã cập nhật nhóm');
    }

    public function destroyGroup(FrameworkSection $section)
    {
        DB::transaction(function () use ($section) {
            FrameworkSectionItem::where('section_id', $section->id)->delete();
            $section->delete();
        });
        return back()->with('ok', 'Đã xoá nhóm');
    }

    public function storeItem(Request $r, FrameworkSection $section)
    {
        $data = $r->validate([
            'criteria_id' => 'nullable|integer|exists:criteria,id',
            'code' => 'nullable|string|max:20',
            'name' => 'nullable|string|max:500',
            'requires_proof' => 'nullable|boolean',
            'max_points' => 'required|integer|min:0|max:1000',
            'sort_order' => 'nullable|integer|min:0|max:10000',
            'input_type' => 'nullable|in:number,checkbox,text', // nếu muốn hiển thị kiểu nhập
        ]);

        // Nếu chưa chọn criteria có sẵn -> tạo nhanh từ code+name
        $criteriaId = $data['criteria_id'] ?? null;
        if (!$criteriaId) {
            $this->validate($r, [
                'code' => 'required|string|max:20|unique:criteria,code',
                'name' => 'required|string|max:500',
            ]);
            $criteria = Criteria::create([
                'code' => $data['code'],
                'name' => $data['name'],
                'requires_proof' => (bool) ($data['requires_proof'] ?? 0),
                'status' => 'active',
            ]);
            $criteriaId = $criteria->id;
        }

        FrameworkSectionItem::create([
            'section_id' => $section->id,
            'criteria_id' => $criteriaId,
            'max_points' => $data['max_points'],
            'sort_order' => $data['sort_order'] ?? 0,
            // Nếu bạn đã thêm 3 cột unit_points/unit_limit/right_note thì có thể map thêm ở đây
        ]);

        return back()->with('ok', 'Đã thêm tiêu chí con');
    }

    public function updateItem(Request $r, FrameworkSectionItem $item)
    {
        $data = $r->validate([
            'max_points' => 'required|integer|min:0|max:1000',
            'sort_order' => 'nullable|integer|min:0|max:10000',
        ]);
        $item->update($data);
        return back()->with('ok', 'Đã cập nhật tiêu chí');
    }

    public function destroyItem(FrameworkSectionItem $item)
    {
        $item->delete();
        return back()->with('ok', 'Đã xoá tiêu chí');
    }

    public function copyFromPrevious(Request $r)
    {
        $data = $r->validate([
            'to_year' => 'required|string',
            'to_sem' => 'required|integer',
            'from_year' => 'required|string',
            'from_sem' => 'required|integer',
        ]);

        $to = CriteriaFramework::firstOrCreate(
            ['academic_year' => $data['to_year'], 'semester' => $data['to_sem']],
            ['name' => "Khung DRL {$data['to_year']} HK{$data['to_sem']}", 'total_score' => 100, 'status' => 'draft']
        );
        $from = CriteriaFramework::where('academic_year', $data['from_year'])->where('semester', $data['from_sem'])->first();

        if (!$from)
            return back()->with('ok', 'Không tìm thấy khung nguồn');

        DB::transaction(function () use ($from, $to) {
            // Xoá nhóm + item của kỳ đích (tuỳ nhu cầu)
            FrameworkSectionItem::whereIn(
                'section_id',
                FrameworkSection::where('framework_id', $to->id)->pluck('id')
            )->delete();
            FrameworkSection::where('framework_id', $to->id)->delete();

            // Copy nhóm & item
            $fromGroups = FrameworkSection::where('framework_id', $from->id)->whereNull('parent_id')->orderBy('sort_order')->get();
            foreach ($fromGroups as $g) {
                $newG = $g->replicate(['framework_id', 'created_at', 'updated_at']);
                $newG->framework_id = $to->id;
                $newG->save();

                $items = FrameworkSectionItem::where('section_id', $g->id)->orderBy('sort_order')->get();
                foreach ($items as $it) {
                    FrameworkSectionItem::create([
                        'section_id' => $newG->id,
                        'criteria_id' => $it->criteria_id,
                        'max_points' => $it->max_points,
                        'sort_order' => $it->sort_order,
                        // copy thêm unit_points/unit_limit/right_note nếu DB bạn có
                    ]);
                }
            }
        });

        return back()->with('ok', 'Đã sao chép từ kỳ trước');
    }

    // Helpers
    private function currentAcademicYear(): string
    {
        $y = now()->year;
        $m = now()->month;
        // Giả định năm học bắt đầu từ 8
        return $m >= 8 ? "$y-" . ($y + 1) : (($y - 1) . "-" . $y);
    }

    private function suggestYears(string $around): array
    {
        // Sinh danh sách ±2 năm học quanh năm đang chọn
        [$a, $b] = explode('-', $around);
        $start = (int) $a - 2;
        $out = [];
        for ($i = 0; $i < 6; $i++) {
            $out[] = sprintf('%d-%d', $start + $i, $start + $i + 1);
        }
        return $out;
    }

    private function nextGroupCode(int $frameworkId): string
    {
        // Count existing level 1 groups to find next number
        $count = FrameworkSection::where('framework_id', $frameworkId)
            ->whereNull('parent_id')
            ->where('level', 1)
            ->count();

        // Find next available code number
        $nextNum = $count + 1;
        $code = $nextNum . '.';

        // Check if code already exists, increment until we find unique one
        while (FrameworkSection::where('framework_id', $frameworkId)->where('code', $code)->exists()) {
            $nextNum++;
            $code = $nextNum . '.';
        }

        return $code;
    }
    // --- Reuse Feature ---
    public function searchGroups(Request $r)
    {
        $q = trim($r->input('q'));

        $query = FrameworkSection::whereNull('parent_id')
            ->with(['framework', 'items', 'children.items']);

        if ($q) {
            $query->where('title', 'like', "%{$q}%");
        }

        $list = $query->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(function ($g) {
                // Count direct items + items in sub-groups
                $count = $g->items->count();
                foreach ($g->children as $child) {
                    $count += $child->items->count();
                }

                return [
                    'id' => $g->id,
                    'title' => $g->title,
                    'max_points' => $g->max_points,
                    'items_count' => $count,
                    'framework_name' => $g->framework ? $g->framework->name : 'Unknown',
                ];
            });

        return response()->json($list);
    }

    public function copyGroup(Request $r)
    {
        $data = $r->validate([
            'source_section_id' => 'required|integer|exists:framework_sections,id',
            'target_framework_id' => 'required|integer|exists:criteria_frameworks,id',
        ]);

        $source = FrameworkSection::with('items')->find($data['source_section_id']);
        if (!$source)
            return back()->withErrors('Không tìm thấy nhóm nguồn');

        // Tạo nhóm mới
        $newG = $source->replicate(['framework_id', 'created_at', 'updated_at']);
        $newG->framework_id = $data['target_framework_id'];
        $newG->code = $this->nextGroupCode($data['target_framework_id']);
        // Sort order = cuối cùng
        $maxSort = FrameworkSection::where('framework_id', $data['target_framework_id'])
            ->whereNull('parent_id')->max('sort_order') ?? 0;
        $newG->sort_order = $maxSort + 1;
        $newG->save();

        // Copy items
        foreach ($source->items as $it) {
            $newIt = $it->replicate(['section_id', 'created_at', 'updated_at']);
            $newIt->section_id = $newG->id;
            $newIt->save();
        }

        // Copy children (sub-sections)
        foreach ($source->children as $child) {
            $newChild = $child->replicate(['framework_id', 'created_at', 'updated_at']);
            $newChild->framework_id = $data['target_framework_id'];
            $newChild->parent_id = $newG->id;

            // Generate new code for child based on new parent
            $childCount = FrameworkSection::where('parent_id', $newG->id)->count();
            $nextNum = $childCount + 1;
            $newCode = $newG->code . $nextNum . '.';

            // Ensure unique code
            while (FrameworkSection::where('framework_id', $data['target_framework_id'])->where('code', $newCode)->exists()) {
                $nextNum++;
                $newCode = $newG->code . $nextNum . '.';
            }
            $newChild->code = $newCode;
            $newChild->save();

            // Copy items of child
            foreach ($child->items as $childItem) {
                $newChildItem = $childItem->replicate(['section_id', 'created_at', 'updated_at']);
                $newChildItem->section_id = $newChild->id;
                $newChildItem->save();
            }
        }

        return back()->with('ok', "Đã sao chép nhóm '{$source->title}' thành công");
    }
}
