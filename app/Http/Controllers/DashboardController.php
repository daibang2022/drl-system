<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\{
    AssessmentPeriod,
    Department,
    Branch,
    StudentSelfAssessment,
    User
};
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Nếu ai đó gọi index() thì forward sang dashboard()
     */
    public function index(Request $request)
    {
        return $this->dashboard($request);
    }

    /**
     * Dashboard chính
     */
    public function dashboard(Request $request)
    {
        /* -------------------------------------------------
         * 1. Kỳ mặc định - CACHED
         * ------------------------------------------------- */
        $defaultPeriod = \Cache::remember('dashboard_default_period', 300, function () {
            return AssessmentPeriod::where('status', 'open')
                ->orderByDesc('start_date')
                ->first()
                ?: AssessmentPeriod::where('status', 'not_started')
                    ->orderByDesc('start_date')
                    ->first()
                ?: AssessmentPeriod::orderByDesc('start_date')->first();
        });

        /* -------------------------------------------------
         * 2. Kỳ hiện tại: lấy theo period_id (CHÍNH LÀ ID)
         *    URL: /?period_id=2  -> find(2)
         * ------------------------------------------------- */
        $currentPeriod = $defaultPeriod;

        if ($request->filled('period_id')) {
            $byId = AssessmentPeriod::find($request->integer('period_id'));
            if ($byId) {
                $currentPeriod = $byId;
            }
        }

        /* -------------------------------------------------
         * 3. Danh sách kỳ cho combobox - CACHED
         * ------------------------------------------------- */
        $periodOptions = \Cache::remember('dashboard_period_options', 300, function () {
            return AssessmentPeriod::orderByDesc('academic_year')
                ->orderBy('semester')
                ->get()
                ->map(fn($p) => [
                    'id' => $p->id,
                    'label' => "{$p->academic_year} / HK{$p->semester}",
                ]);
        });

        /* Không có kỳ nào thì render dashboard rỗng */
        if (!$currentPeriod) {
            return view('dashboard', [
                'periodOptions' => $periodOptions,
                'currentPeriod' => null,
                'unitOptions' => collect(),
                'selectedUnit' => null,
                'summary' => (object) [
                    'status' => 'draft',
                    'status_text' => 'CHƯA GỬI',
                    'submitted_at' => null,
                    'current_score' => 0,
                    'max_score' => 100,
                    'deadline' => null,
                    'days_left' => null,
                    'days_left_text' => null,
                    'submitted' => 0,
                    'total' => 0,
                    'pending' => 0,
                ],
                'pendingList' => collect(),
            ]);
        }

        /* -------------------------------------------------
         * 4. Điểm tối đa của framework
         * ------------------------------------------------- */
        $maxScore = DB::table('criteria_frameworks')
            ->where('id', $currentPeriod->framework_id)
            ->value('total_score') ?? 100;

        /* -------------------------------------------------
         * 5. Danh sách chi đoàn theo quyền - CACHED
         * ------------------------------------------------- */
        $user = $request->user();
        $level = (int) ($user->position_type_id ?? \App\Models\PositionType::DOAN_VIEN);
        $dept = $user->department;
        $branch = $user->branch;

        $cacheKey = "dashboard_branches_{$level}_{$dept?->id}_{$branch?->id}";

        $branches = \Cache::remember($cacheKey, 300, function () use ($level, $dept, $branch) {
            $branchesQuery = Branch::query();

            if (Schema::hasColumn((new Branch)->getTable(), 'status')) {
                $branchesQuery->where('status', 'active');
            }

            // DOAN_VIEN (1) & CHI_DOAN (2): Chỉ thấy chi đoàn mình
            if ($level === \App\Models\PositionType::DOAN_VIEN || $level === \App\Models\PositionType::CHI_DOAN) {
                if ($branch) {
                    $branchesQuery->where('id', $branch->id);
                } else {
                    // Nếu user không có branch -> không thấy gì
                    $branchesQuery->whereRaw('0 = 1');
                }
            }
            // LIEN_CHI (3): Thấy các chi đoàn trong khoa
            elseif ($level === \App\Models\PositionType::LIEN_CHI) {
                if ($dept) {
                    $branchesQuery->where('department_id', $dept->id);
                }
            }
            // DOAN_TRUONG (4): Thấy tất cả (không filter thêm)

            return $branchesQuery->orderBy('name')->get();
        });

        $unitOptions = $branches->map(fn($b) => [
            'id' => $b->id,
            'label' => $b->name,
        ])->values();

        $allowedIds = $branches->pluck('id')->all();
        $selectedUnitId = (int) $request->input('unit_id', $allowedIds[0] ?? 0);

        if (!in_array($selectedUnitId, $allowedIds, true)) {
            $selectedUnitId = $allowedIds[0] ?? 0;
        }

        $selectedUnit = $selectedUnitId
            ? $branches->firstWhere('id', $selectedUnitId)
            : null;

        if (!$selectedUnit) {
            [$daysLeft, $daysLeftText] = $this->daysLeftData($currentPeriod->end_date);

            return view('dashboard', [
                'periodOptions' => $periodOptions,
                'currentPeriod' => $currentPeriod,
                'unitOptions' => $unitOptions,
                'selectedUnit' => null,
                'summary' => (object) [
                    'status' => 'draft',
                    'status_text' => 'CHƯA GỬI',
                    'submitted_at' => null,
                    'current_score' => 0,
                    'max_score' => $maxScore,
                    'deadline' => $currentPeriod->end_date
                        ? Carbon::parse($currentPeriod->end_date)->format('d/m/Y H:i')
                        : null,
                    'days_left' => $daysLeft,
                    'days_left_text' => $daysLeftText,
                    'submitted' => 0,
                    'total' => 0,
                    'pending' => 0,
                ],
                'pendingList' => collect(),
            ]);
        }

        /* -------------------------------------------------
         * 6. Số liệu theo chi đoàn
         * ------------------------------------------------- */
        $userTable = (new User)->getTable(); // thường là 'user'

        $total = User::where('branch_id', $selectedUnitId)
            ->when(
                Schema::hasColumn($userTable, 'status'),
                fn($q) => $q->where("$userTable.status", 'active')
            )
            ->count();

        $reviewStates = ['submitted', 'reviewed', 'approved', 'final'];

        // Xác định trạng thái "Chờ duyệt" tùy theo cấp
        // Chi đoàn (2) -> chờ 'submitted'
        // Liên chi (3) -> chờ 'reviewed'
        // Đoàn trường (4) -> chờ 'approved'

        $pendingStatus = 'submitted'; // Default for Chi Doan (2)

        if ($level === 3) { // Lien Chi
            $pendingStatus = 'reviewed';
        } elseif ($level === 4) { // Doan Truong
            $pendingStatus = 'approved';
        } elseif ($level === 1) { // Doan Vien
            $pendingStatus = 'none';
        }

        /* -------------------------------------------------
         * 6. Số liệu theo chi đoàn - SIMPLE OPTIMIZED QUERY
         * ------------------------------------------------- */
        /* -------------------------------------------------
         * 6. Số liệu theo chi đoàn - SIMPLE OPTIMIZED QUERY
         * ------------------------------------------------- */
        $cacheKey = "dashboard_stats_{$currentPeriod->id}_{$selectedUnitId}_{$pendingStatus}";

        // Fix: Reduce cache to 1s to reflect status changes immediately
        $stats = \Cache::remember($cacheKey, 1, function () use ($currentPeriod, $selectedUnitId, $reviewStates, $pendingStatus, $userTable) {
            // Get latest assessment IDs per user
            $latestIds = DB::table('student_self_assessments')
                ->select('user_id', DB::raw('MAX(id) as latest_id'))
                ->where('assessment_period_id', $currentPeriod->id)
                ->groupBy('user_id');

            // Single query with counts
            $result = DB::table('student_self_assessments as ssa')
                ->joinSub($latestIds, 'latest', function ($join) {
                    $join->on('ssa.id', '=', 'latest.latest_id');
                })
                ->join("{$userTable} as u", 'u.id', '=', 'ssa.user_id')
                ->where('u.branch_id', $selectedUnitId)
                ->when(Schema::hasColumn($userTable, 'status'), fn($q) => $q->where('u.status', 'active'))
                ->selectRaw("
                    COUNT(DISTINCT CASE WHEN ssa.status IN ('" . implode("','", $reviewStates) . "') THEN ssa.user_id END) as submitted_count,
                    COUNT(DISTINCT CASE WHEN ssa.status = ? THEN ssa.user_id END) as pending_count
                ", [$pendingStatus])
                ->first();

            return $result ?? (object) ['submitted_count' => 0, 'pending_count' => 0];
        });

        $submittedCount = (int) $stats->submitted_count;
        $pendingCount = (int) $stats->pending_count;

        // Pending list - separate lighter query
        // Fix: Reduce cache to 1s
        $pendingList = \Cache::remember("{$cacheKey}_list", 1, function () use ($currentPeriod, $selectedUnitId, $pendingStatus, $userTable) {
            $latestIds = DB::table('student_self_assessments')
                ->select('user_id', DB::raw('MAX(id) as latest_id'))
                ->where('assessment_period_id', $currentPeriod->id)
                ->groupBy('user_id');

            return DB::table('student_self_assessments as ssa')
                ->joinSub($latestIds, 'latest', function ($join) {
                    $join->on('ssa.id', '=', 'latest.latest_id');
                })
                ->join("{$userTable} as u", 'u.id', '=', 'ssa.user_id')
                ->where('ssa.status', $pendingStatus)
                ->where('u.branch_id', $selectedUnitId)
                ->when(Schema::hasColumn($userTable, 'status'), fn($q) => $q->where('u.status', 'active'))
                ->select('u.id as user_id', 'u.student_code', 'u.full_name')
                ->orderBy('u.full_name')
                ->limit(50)
                ->get();
        });

        /* -------------------------------------------------
         * 7. Tiến độ cá nhân - CACHED
         * ------------------------------------------------- */
        $personalCacheKey = "dashboard_personal_{$user->id}_{$currentPeriod->id}";

        $personalData = \Cache::remember($personalCacheKey, 30, function () use ($user, $currentPeriod, $reviewStates) {
            $agg = StudentSelfAssessment::where('user_id', $user->id)
                ->where('assessment_period_id', $currentPeriod->id)
                ->selectRaw('SUM(COALESCE(doan_truong_score, lien_chi_score, chi_doan_score, self_score, 0)) as score')
                ->first();

            $isSubmitted = StudentSelfAssessment::where('user_id', $user->id)
                ->where('assessment_period_id', $currentPeriod->id)
                ->whereIn('status', $reviewStates)
                ->exists();

            $submittedAtExists = Schema::hasColumn('student_self_assessments', 'submitted_at');

            $baseQuery = StudentSelfAssessment::where('user_id', $user->id)
                ->where('assessment_period_id', $currentPeriod->id)
                ->whereIn('status', $reviewStates);

            $firstSubmitAt = $submittedAtExists
                ? ($baseQuery->min('submitted_at') ?: (clone $baseQuery)->min('created_at'))
                : (clone $baseQuery)->min('created_at');

            $returnedItem = StudentSelfAssessment::where('user_id', $user->id)
                ->where('assessment_period_id', $currentPeriod->id)
                ->where('status', 'returned')
                ->first();

            return [
                'score' => (int) ($agg->score ?? 0),
                'is_submitted' => $isSubmitted,
                'first_submit_at' => $firstSubmitAt,
                'is_returned' => (bool) $returnedItem,
            ];
        });

        // Deadline calculation
        // Deadline calculation
        $effectiveEnd = $currentPeriod->end_date;
        [$daysLeft, $daysLeftText] = $this->daysLeftData($effectiveEnd);

        $status = $personalData['is_submitted'] ? 'submitted' : 'draft';
        $statusText = $personalData['is_submitted'] ? 'ĐÃ GỬI' : 'CHƯA GỬI';

        if ($personalData['is_returned']) {
            $status = 'returned';
            $statusText = 'BỊ TRẢ VỀ';
        }

        $summary = (object) [
            'status' => $status,
            'status_text' => $statusText,
            'submitted_at' => $personalData['first_submit_at'] ? Carbon::parse($personalData['first_submit_at'])->format('d/m/Y H:i') : null,
            'current_score' => $personalData['score'],
            'max_score' => (int) $maxScore,
            'deadline' => $effectiveEnd ? Carbon::parse($effectiveEnd)->format('d/m/Y H:i') : null,
            'days_left' => $daysLeft,
            'days_left_text' => $daysLeftText,
            'submitted' => $submittedCount,
            'total' => $total,
            'pending' => $pendingCount,
        ];

        /* -------------------------------------------------
         * 8. Kích hoạt theo khoa
         * ------------------------------------------------- */
        return view('dashboard', [
            'periodOptions' => $periodOptions,
            'currentPeriod' => $currentPeriod,
            'unitOptions' => $unitOptions,
            'selectedUnit' => $selectedUnit,
            'summary' => $summary,
            'pendingList' => $pendingList,
        ]);
    }

    /**
     * Tính số ngày còn lại / quá hạn
     */
    private function daysLeftData($end): array
    {
        if (!$end) {
            return [null, null];
        }

        $end = Carbon::parse($end)->endOfDay();
        $today = Carbon::today()->endOfDay();
        $diff = $today->diffInDays($end, false); // âm nếu quá hạn

        if ($diff > 0) {
            return [$diff, "Còn {$diff} ngày"];
        }

        if ($diff === 0) {
            return [0, "Hôm nay"];
        }

        return [$diff, "Quá hạn " . abs($diff) . " ngày"];
    }
}
