<?php

namespace App\Http\Controllers;

use App\Models\{
    AssessmentPeriod,
    FrameworkSection,
    StudentSelfAssessment,
    Criteria,
    CriteriaFramework
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SelfUiController extends Controller
{
    /**
     * Hiển thị form tự đánh giá cho 1 kỳ
     * Route: GET /periods/{period}/sheet  (name: self.sheet)
     */
    public function show(AssessmentPeriod $period)
    {
        // 1. Xác định framework cho kỳ này
        $frameworkId = $this->resolveFrameworkId($period);

        if (!$frameworkId) {
            abort(
                404,
                'Chưa cấu hình khung tiêu chí cho kỳ '
                . $period->academic_year . ' / HK' . $period->semester
                . '. Vui lòng vào "Quản lý tiêu chí đánh giá" để tạo khung.'
            );
        }

        // 2. Lấy các section gốc của framework
        $roots = FrameworkSection::where('framework_id', $frameworkId)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();

        // 3. Eager load các quan hệ con
        $roots->load([
            'children' => fn($q) => $q->orderBy('sort_order'),
            'children.items' => fn($q) => $q->orderBy('sort_order'),
            'children.items.criteria',
            'items' => fn($q) => $q->orderBy('sort_order'),
            'items.criteria',
        ]);

        // 4. Chuẩn hoá sang mảng "phẳng" để đưa ra view
        $sections = $roots->map(function ($g) {
            return [
                'id' => $g->id,
                'code' => $g->code,
                'title' => $g->title,
                'max_points' => (int) $g->max_points,
                'is_negative' => (bool) ($g->is_negative ?? false),

                // Sub-sections
                'children' => $g->children->map(function ($s) {
                    return [
                        'id' => $s->id,
                        'code' => $s->code,
                        'title' => $s->title,
                        'max_points' => (int) $s->max_points,
                        'is_negative' => (bool) ($s->is_negative ?? false),
                        'items' => $s->items->map(function ($it) {
                            $crit = $it->criteria;
                            return [
                                'id' => $it->id,
                                'criteria_id' => (int) $it->criteria_id,
                                'max_points' => (int) $it->max_points,
                                'right_note' => $it->right_note,
                                'unit_points' => $it->unit_points ? (int) $it->unit_points : null,
                                'unit_limit' => $it->unit_limit ? (int) $it->unit_limit : null,
                                'criteria' => [
                                    'id' => $crit?->id ?? $it->criteria_id,
                                    'code' => $crit?->code ?? '',
                                    'name' => $crit?->name ?? '',
                                    'requires_proof' => (bool) ($crit?->requires_proof ?? false),
                                ],
                            ];
                        })->values(),
                    ];
                })->values(),

                // Items trực tiếp thuộc section gốc
                'items' => $g->items->map(function ($it) {
                    $crit = $it->criteria;
                    return [
                        'id' => $it->id,
                        'criteria_id' => (int) $it->criteria_id,
                        'max_points' => (int) $it->max_points,
                        'right_note' => $it->right_note,
                        'unit_points' => $it->unit_points ? (int) $it->unit_points : null,
                        'unit_limit' => $it->unit_limit ? (int) $it->unit_limit : null,
                        'criteria' => [
                            'id' => $crit?->id ?? $it->criteria_id,
                            'code' => $crit?->code ?? '',
                            'name' => $crit?->name ?? '',
                            'requires_proof' => (int) ($crit?->requires_proof ?? 0),

                        ],
                    ];
                })->values(),
            ];
        })->values();

        // 5. Điểm đã lưu của user cho kỳ hiện tại -> [criteria_id => self_score]
        $q = StudentSelfAssessment::query();

        foreach ($this->userKey() as $col => $val) {
            $q->where($col, $val);
        }
        $this->applyPeriodKeys($q, $period, $frameworkId);

        $rows = $q->get();

        // Check if ANY record is approved (robust against mixed statuses)
        $hasApproved = $rows->contains(function ($r) {
            // 'reviewed' -> Chi Doan Approved
            return in_array($r->status, ['reviewed', 'chi_doan_approved', 'lien_chi_approved', 'final_approved']);
        });

        if ($hasApproved) {
            return redirect()->route('my-result.show', $period)
                ->with('info', 'Phiếu của bạn đã được duyệt. Đây là kết quả hiện tại.');
        }

        // Determine effective status for view (if mixed, prefer approved > submitted > draft)
        // Logic: if not redirected above, it means no approved. But double check.
        // Actually, if we redirect above, we don't need this complex logic.
        // But if we remove redirection later, it's good to have.
        // For now, take the first status or 'draft'.
        $currentStatus = $rows->first()->status ?? 'draft';

        // Mỗi criteria_id -> bản ghi self_assessment (nếu đã có)
        $assessmentsByCriteria = $rows->keyBy(function ($r) {
            return (int) ($r->criteria_id ?? $r->criterion_id ?? 0);
        });

        $oldScores = $rows->mapWithKeys(function ($r) {
            $cid = $r->criteria_id ?? $r->criterion_id ?? null;

            if (!$cid && !empty($r->criteria_code ?? null)) {
                $cid = (int) (Criteria::where('code', $r->criteria_code)->value('id') ?? 0);
            }

            return $cid
                ? [(int) $cid => (float) ($r->self_score ?? 0)]
                : [];
        })->all(); // plain array

        // 6. Tính tổng điểm theo từng section + tổng toàn bảng
        $sectionSums = [];
        $totalScore = 0;
        $maxTotalScore = 0;

        foreach ($sections as $sec) {
            $groupSum = 0;
            $groupMax = (int) ($sec['max_points'] ?? 0);

            // Items trực tiếp
            foreach ($sec['items'] as $it) {
                $cid = (int) $it['criteria_id'];
                $groupSum += $oldScores[$cid] ?? 0;
            }

            // Items trong children
            foreach ($sec['children'] as $child) {
                foreach ($child['items'] as $it) {
                    $cid = (int) $it['criteria_id'];
                    $groupSum += $oldScores[$cid] ?? 0;
                }
            }

            $sectionSums[$sec['id']] = [
                'sum' => $groupSum,
                'max' => $groupMax,
            ];

            $totalScore += $groupSum;
            $maxTotalScore += $groupMax;
        }

        // 7. Tạo mảng $groups để view dùng (mỗi group là 1 section + tổng điểm)
        $groups = $sections->map(function ($sec) use ($sectionSums) {
            $sid = $sec['id'];

            $sum = $sectionSums[$sid]['sum'] ?? 0;
            $max = $sectionSums[$sid]['max'] ?? ($sec['max_points'] ?? 0);

            // copy lại và thêm các key mà Blade đang dùng
            $sec['name'] = $sec['title'] ?? ($sec['name'] ?? '');
            $sec['current_sum'] = $sum;
            $sec['max_total'] = $max;

            return $sec;
        });

        return view('self.sheet', [
            'period' => $period,
            'sections' => $sections,
            'oldScores' => $oldScores,
            'sectionSums' => $sectionSums,
            'totalScore' => $totalScore,
            'maxTotalScore' => $maxTotalScore,
            'groups' => $groups,
            'user' => auth()->user(),
            'assessmentsByCriteria' => $assessmentsByCriteria,
            'status' => $rows->first()->status ?? 'draft',
            'return_note' => $rows->first()->return_note ?? null,
            'review_note' => $rows->first()->review_note ?? null,
            // Load existing GPA
            'existingGpa' => \App\Models\AssessmentResult::where([
                'user_id' => auth()->id(),
                'assessment_period_id' => $period->id
            ])->value('gpa'),
        ]);
    }

    /**
     * Lưu điểm tự chấm
     * Route: POST /periods/{period}/sheet  (name: self.sheet.save)
     */
    public function save(Request $request, AssessmentPeriod $period)
    {
        $frameworkId = $this->resolveFrameworkId($period);

        if (!$frameworkId) {
            abort(
                404,
                'Chưa cấu hình khung tiêu chí cho kỳ '
                . $period->academic_year . ' / HK' . $period->semester
            );
        }

        // Check if already approved (Security Guard)
        $userId = auth()->id();
        $isApproved = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $userId)
            ->whereIn('status', ['reviewed', 'chi_doan_approved', 'lien_chi_approved', 'final_approved'])
            ->exists();

        if ($isApproved) {
            return back()->with('error', 'Phiếu đã được duyệt, không thể chỉnh sửa!');
            // OR: abort(403, 'Phiếu đã được duyệt');
        }

        // Validate cơ bản
        $dataValid = $request->validate([
            'items' => 'required|array',
            'items.*.criteria_id' => 'required|integer',
            'items.*.self_score' => 'nullable|numeric|min:0',
            'items.*.note' => 'nullable|string|max:500',
            'items.*.quantity' => 'nullable|integer|min:0',
            // Nới lỏng validate file để xử lý custom bên dưới
            'items.*.evidence' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx',
            'action' => 'nullable|string|in:draft,submit',
            'gpa' => 'nullable|numeric|min:0|max:4.0',
        ]);

        $action = $dataValid['action'] ?? $request->input('action', 'draft');
        $status = $action === 'submit' ? 'submitted' : 'draft';

        // Nếu là submit thì check kỹ logic minh chứng
        if ($action === 'submit') {
            $items = $request->input('items', []);
            $cids = collect($items)->pluck('criteria_id')->toArray();

            // Lấy danh sách tiêu chí yêu cầu minh chứng
            $requiredCids = Criteria::whereIn('id', $cids)
                ->where('requires_proof', true)
                ->pluck('id')
                ->toArray();

            // Check từng item
            foreach ($items as $index => $row) {
                $cid = (int) ($row['criteria_id'] ?? 0);
                $score = (float) ($row['self_score'] ?? 0);

                if (in_array($cid, $requiredCids) && $score > 0) {
                    // Nếu chưa có file upload mới
                    if (!$request->hasFile("items.$index.evidence")) {
                        // Check xem DB đã có file cũ chưa
                        $keys = array_merge($this->userKey(), $this->periodKeys($period, $frameworkId));
                        // Vì criteria_id check hơi phức tạp trong helper, nên check thủ công
                        $exists = StudentSelfAssessment::query()
                            ->where($keys)
                            ->where('criteria_id', $cid)
                            ->whereNotNull('evidence_file')
                            ->exists();

                        if (!$exists) {
                            return back()->withInput()->withErrors([
                                "items.$index.evidence" => "Tiêu chí dòng " . ($index + 1) . " yêu cầu minh chứng vì điểm > 0."
                            ]);
                        }
                    }
                }
            }
        }

        $periodKeys = $this->periodKeys($period, $frameworkId);
        $userKey = $this->userKey();

        // Save GPA
        $gpa = $request->input('gpa');
        if ($gpa !== null) {
            \App\Models\AssessmentResult::updateOrCreate(
                [
                    'user_id' => $userId,
                    'assessment_period_id' => $period->id
                ],
                [
                    'gpa' => $gpa,
                    // Make sure department/branch are set correctly if creating
                    'department_id' => auth()->user()->department_id,
                    'branch_id' => auth()->user()->branch_id,
                ]
            );
        }

        // DEBUG: Log all uploaded files
        \Illuminate\Support\Facades\Log::info('=== SAVE REQUEST DEBUG ===', [
            'action' => $action,
            'has_files' => $request->hasFile('items'),
            'all_files' => $request->allFiles(),
            'items_count' => count($dataValid['items'] ?? [])
        ]);

        DB::transaction(function () use ($dataValid, $periodKeys, $userKey, $status, $request) {
            $table = 'student_self_assessments';

            foreach ($dataValid['items'] as $index => $row) {
                if (!isset($row['criteria_id'])) {
                    continue;
                }

                $criteriaId = (int) $row['criteria_id'];
                $criteriaKey = $this->criteriaKey($criteriaId);

                $where = array_merge($userKey, $periodKeys, $criteriaKey);
                $score = isset($row['self_score']) ? (float) $row['self_score'] : 0;

                // Các field chắc chắn có
                $update = [
                    'self_score' => isset($row['self_score']) ? (float) $row['self_score'] : 0,
                    'status' => $status,
                ];

                // Ghi chú (nếu bảng có cột note)
                if (Schema::hasColumn($table, 'note') && array_key_exists('note', $row)) {
                    $update['note'] = $row['note'];
                }

                // Số lượng (nếu có cột quantity)
                if (Schema::hasColumn($table, 'quantity') && isset($row['quantity'])) {
                    $update['quantity'] = (int) $row['quantity'];
                }

                // Minh chứng (luôn xử lý nếu có file)
                if ($request->hasFile("items.$index.evidence")) {
                    $file = $request->file("items.$index.evidence");

                    if ($file->isValid()) {
                        // lưu vào storage/app/public/evidence
                        $path = $file->store('evidence', 'public');
                        $update['evidence_file'] = $path;
                        // Store original filename (new)
                        $update['evidence_file_name'] = $file->getClientOriginalName();

                        \Illuminate\Support\Facades\Log::info("Uploaded evidence for item $index: $path");
                    } else {
                        \Illuminate\Support\Facades\Log::error("Upload failed for item $index code: " . $file->getError());
                        // Có thể thêm xử lý lỗi trả về user nếu cần thiết
                    }
                }

                // Ghép thêm các key định danh (kỳ, user, tiêu chí)
                $update = array_merge(
                    $update,
                    $periodKeys,
                    $userKey,
                    $criteriaKey
                );

                // DEBUG LOG
                if ($score > 0) {
                    \Illuminate\Support\Facades\Log::info("Saving Item [$index]", [
                        'criteria_id' => $criteriaId,
                        'score_input' => $row['self_score'] ?? 'null',
                        'where' => $where,
                        'update_data' => $update
                    ]);
                }

                $res = StudentSelfAssessment::updateOrCreate($where, $update);
                if ($score > 0) {
                    \Illuminate\Support\Facades\Log::info("Saved Result [$index]", ['id' => $res->id, 'score' => $res->self_score]);
                }
            }
        });

        // Send notification to Chi Đoàn when student submits
        if ($status === 'submitted') {
            $user = auth()->user();

            // Find chi đoàn leaders for this student's branch
            $chiDoanLeaders = \App\Models\User::where('branch_id', $user->branch_id)
                ->where('position_type_id', 2) // 2 = Chi đoàn
                ->get();

            foreach ($chiDoanLeaders as $leader) {
                $leader->notify(new \App\Notifications\AssessmentSubmittedNotification($user, $period));
            }
        }

        $msg = $status === 'submitted'
            ? 'Đã gửi phiếu tự đánh giá lên chi đoàn duyệt.'
            : 'Đã lưu nháp phiếu tự đánh giá.';

        return back()->with('ok', $msg);
    }

    /* ================= Helpers ================= */

    /**
     * Tìm framework cho 1 kỳ:
     *  - ưu tiên assessment_periods.framework_id
     *  - nếu null thì dò theo academic_year + semester
     */
    private function resolveFrameworkId(AssessmentPeriod $period): ?int
    {
        if ($period->framework_id) {
            return (int) $period->framework_id;
        }

        return CriteriaFramework::where('academic_year', $period->academic_year)
            ->where('semester', $period->semester)
            ->value('id');
    }

    /**
     * Sinh key kỳ đánh giá cho bảng student_self_assessments
     */
    private function periodKeys(AssessmentPeriod $period, ?int $frameworkId = null): array
    {
        $frameworkId = $frameworkId ?? $period->framework_id;

        foreach (['assessment_period_id', 'period_id', 'ap_id'] as $c) {
            if (Schema::hasColumn('student_self_assessments', $c)) {
                return [$c => $period->id];
            }
        }

        if (Schema::hasColumn('student_self_assessments', 'framework_id') && $frameworkId) {
            return ['framework_id' => $frameworkId];
        }

        $keys = [];
        if (Schema::hasColumn('student_self_assessments', 'semester')) {
            $keys['semester'] = $period->semester;
        }
        if (Schema::hasColumn('student_self_assessments', 'academic_year')) {
            $keys['academic_year'] = $period->academic_year;
        }

        return $keys;
    }

    private function applyPeriodKeys($query, AssessmentPeriod $period, ?int $frameworkId = null): void
    {
        foreach ($this->periodKeys($period, $frameworkId) as $col => $val) {
            $query->where($col, $val);
        }
    }

    private function userKey(): array
    {
        $u = auth()->user();
        $table = 'student_self_assessments';

        if (Schema::hasColumn($table, 'user_id')) {
            return ['user_id' => $u->id];
        }
        if (Schema::hasColumn($table, 'student_id')) {
            return ['student_id' => ($u->student_id ?? $u->id)];
        }
        if (Schema::hasColumn($table, 'student_code') && !empty($u->student_code)) {
            return ['student_code' => $u->student_code];
        }
        if (Schema::hasColumn($table, 'username') && !empty($u->username)) {
            return ['username' => $u->username];
        }

        return [];
    }

    private function criteriaKey(int $criteriaId): array
    {
        $table = 'student_self_assessments';

        if (Schema::hasColumn($table, 'criteria_id')) {
            return ['criteria_id' => $criteriaId];
        }
        if (Schema::hasColumn($table, 'criterion_id')) {
            return ['criterion_id' => $criteriaId];
        }
        if (Schema::hasColumn($table, 'criteria_code')) {
            $code = optional(Criteria::find($criteriaId))->code ?? (string) $criteriaId;
            return ['criteria_code' => $code];
        }

        // fallback
        return ['criteria_id' => $criteriaId];
    }

    /**
     * Unlock submitted assessment to allow editing
     */
    public function unlock(Request $request, AssessmentPeriod $period)
    {
        $userId = auth()->id();

        // Check if assessment has been approved
        $hasApproved = StudentSelfAssessment::where('user_id', $userId)
            ->where('assessment_period_id', $period->id)
            ->whereNotNull('chi_doan_score')
            ->exists();

        if ($hasApproved) {
            return back()->withErrors('Phiếu đã được duyệt, không thể chỉnh sửa.');
        }

        // Change status back to draft
        StudentSelfAssessment::where('user_id', $userId)
            ->where('assessment_period_id', $period->id)
            ->where('status', 'submitted')
            ->update(['status' => 'draft']);

        return redirect()->route('self.index', $period)
            ->with('ok', 'Đã mở khóa phiếu. Bạn có thể chỉnh sửa lại.');
    }

    /**
     * Xóa file minh chứng đã upload
     */
    public function deleteEvidence(Request $request, AssessmentPeriod $period, int $criteria)
    {
        $userId = auth()->id();

        // Find the record
        $assessment = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $userId)
            ->where('criteria_id', $criteria)
            ->first();

        if (!$assessment || !$assessment->evidence_file) {
            return response()->json(['message' => 'Không tìm thấy file để xóa'], 404);
        }

        // Check permission (cannot delete if approved)
        if (in_array($assessment->status, ['chi_doan_approved', 'lien_chi_approved', 'final_approved'])) {
            return response()->json(['message' => 'Không thể xóa file khi phiếu đã được duyệt'], 403);
        }

        // Delete physical file
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($assessment->evidence_file)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($assessment->evidence_file);
        }

        // Update DB
        $assessment->evidence_file = null;
        $assessment->evidence_file_name = null;
        $assessment->save();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Đã xóa file thành công']);
        }

        return back()->with('ok', 'Đã xóa file minh chứng.');
    }
}
