<?php

namespace App\Http\Controllers;

use App\Models\AssessmentResult;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\Branch;
use App\Models\User;
use App\Models\StudentSelfAssessment;
use App\Models\PositionType;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // ====== Năm học + Học kỳ ======
        $years = AssessmentPeriod::select('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year')
            ->toArray();

        if (empty($years)) {
            $years = [date('Y') . '-' . (date('Y') + 1)];
        }

        $year = $request->input('year', $years[0]);
        $semester = (int) $request->input('semester', 1);

        $semesterOptions = [
            1 => 'Học kỳ 1',
            2 => 'Học kỳ 2',
        ];

        // ====== Filter khác ======
        $deptId = $request->input('department_id');
        $branchId = $request->input('branch_id');
        $minScore = (int) $request->input('min_score', 0);

        // Tìm period theo năm + học kỳ
        $period = AssessmentPeriod::where('academic_year', $year)
            ->where('semester', $semester)
            ->first();

        $periodId = $period?->id ?? null;

        $departments = Department::orderBy('name')->get();
        $branches = Branch::orderBy('name')->get();

        // ====== Tên bảng thực tế ======
        $userTable = (new User)->getTable();
        $arTable = (new AssessmentResult)->getTable();
        $selfTable = (new StudentSelfAssessment)->getTable();

        /*
         * ================= THỐNG KÊ 4 CARD (theo điểm) =================
         */
        $baseResultQuery = AssessmentResult::query()
            ->from("$arTable as ar")
            ->join("$userTable as u", 'ar.user_id', '=', 'u.id')
            ->when($periodId, fn($q) => $q->where('ar.assessment_period_id', $periodId))
            ->when($deptId, fn($q) => $q->where('ar.department_id', $deptId))
            ->when($branchId, fn($q) => $q->where('ar.branch_id', $branchId))
            ->when($minScore > 0, fn($q) => $q->where('ar.final_total', '>=', $minScore));

        $stats = [
            'excellent' => (clone $baseResultQuery)->where('ar.final_total', '>=', 90)->count(),
            'good' => (clone $baseResultQuery)->whereBetween('ar.final_total', [80, 89])->count(),
            'average' => (clone $baseResultQuery)->whereBetween('ar.final_total', [65, 79])->count(),
            'weak' => (clone $baseResultQuery)->where('ar.final_total', '<', 65)->count(),
        ];

        /*
         * ================= BẢNG TỔNG HỢP ĐƠN VỊ =================
         */
        $rows = User::query()
            ->from("$userTable as u")
            ->leftJoin('branches as b', 'u.branch_id', '=', 'b.id')
            ->leftJoin('departments as d', 'u.department_id', '=', 'd.id')
            ->leftJoin("$selfTable as s", function ($join) use ($periodId) {
                $join->on('s.user_id', '=', 'u.id');
                if ($periodId) {
                    $join->where('s.assessment_period_id', $periodId);
                }
            })
            ->leftJoin("$arTable as ar", function ($join) use ($periodId, $minScore) {
                $join->on('ar.user_id', '=', 'u.id');
                if ($periodId) {
                    $join->where('ar.assessment_period_id', $periodId);
                }
                if ($minScore > 0) {
                    $join->where('ar.final_total', '>=', $minScore);
                }
            })
            ->where('u.position_type_id', PositionType::DOAN_VIEN)
            ->when($deptId, fn($q) => $q->where('u.department_id', $deptId))
            ->when($branchId, fn($q) => $q->where('u.branch_id', $branchId))
            ->selectRaw('
                COALESCE(b.name, d.name, "Không rõ") as unit_name,
                COUNT(DISTINCT u.id) as total_members,
                COUNT(DISTINCT CASE WHEN s.id IS NOT NULL THEN u.id END) as submitted_members,
                ROUND(AVG(CASE WHEN s.id IS NOT NULL THEN ar.final_total END), 1) as avg_score
            ')
            ->groupBy('unit_name')
            ->orderBy('unit_name')
            ->get();

        $rows->transform(function ($row) {
            $submitted = (int) ($row->submitted_members ?? 0);
            $row->pending_count = max(0, (int) $row->total_members - $submitted);
            $row->completion_rate = $row->total_members > 0
                ? round($submitted / $row->total_members * 100)
                : 0;
            $row->avg_score = $row->avg_score !== null ? (float) $row->avg_score : 0.0;
            unset($row->submitted_members);
            return $row;
        });

        return view('reports.index', [
            'years' => $years,
            'year' => $year,
            'semesterOptions' => $semesterOptions,
            'semester' => $semester,
            'departments' => $departments,
            'branches' => $branches,
            'deptId' => $deptId,
            'branchId' => $branchId,
            'minScore' => $minScore,
            'stats' => $stats,
            'rows' => $rows,
        ]);
    }

    /**
     * Xuất báo cáo Excel (CSV format)
     */
    public function exportExcel(Request $request)
    {
        $year = $request->input('year');
        $semester = (int) $request->input('semester', 1);
        $deptId = $request->input('department_id');
        $branchId = $request->input('branch_id');
        $minScore = (int) $request->input('min_score', 0);

        $period = AssessmentPeriod::where('academic_year', $year)
            ->where('semester', $semester)
            ->first();

        $periodId = $period?->id ?? null;

        $userTable = (new User)->getTable();
        $arTable = (new AssessmentResult)->getTable();
        $selfTable = (new StudentSelfAssessment)->getTable();

        $rows = User::query()
            ->from("$userTable as u")
            ->leftJoin('branches as b', 'u.branch_id', '=', 'b.id')
            ->leftJoin('departments as d', 'u.department_id', '=', 'd.id')
            ->leftJoin("$selfTable as s", function ($join) use ($periodId) {
                $join->on('s.user_id', '=', 'u.id');
                if ($periodId) {
                    $join->where('s.assessment_period_id', $periodId);
                }
            })
            ->leftJoin("$arTable as ar", function ($join) use ($periodId, $minScore) {
                $join->on('ar.user_id', '=', 'u.id');
                if ($periodId) {
                    $join->where('ar.assessment_period_id', $periodId);
                }
                if ($minScore > 0) {
                    $join->where('ar.final_total', '>=', $minScore);
                }
            })
            ->where('u.position_type_id', PositionType::DOAN_VIEN)
            ->when($deptId, fn($q) => $q->where('u.department_id', $deptId))
            ->when($branchId, fn($q) => $q->where('u.branch_id', $branchId))
            ->selectRaw('
                COALESCE(b.name, d.name, "Không rõ") as unit_name,
                COUNT(DISTINCT u.id) as total_members,
                COUNT(DISTINCT CASE WHEN s.id IS NOT NULL THEN u.id END) as submitted_members,
                ROUND(AVG(CASE WHEN s.id IS NOT NULL THEN ar.final_total END), 1) as avg_score
            ')
            ->groupBy('unit_name')
            ->orderBy('unit_name')
            ->get();

        $rows->transform(function ($row) {
            $submitted = (int) ($row->submitted_members ?? 0);
            $row->pending_count = max(0, (int) $row->total_members - $submitted);
            $row->completion_rate = $row->total_members > 0
                ? round($submitted / $row->total_members * 100)
                : 0;
            $row->avg_score = $row->avg_score !== null ? (float) $row->avg_score : 0.0;
            unset($row->submitted_members);
            return $row;
        });

        $filename = "bao_cao_{$year}_hk{$semester}_" . date('YmdHis') . ".csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ];

        $callback = function () use ($rows) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM for UTF-8
            fputcsv($file, ['STT', 'Đơn vị', 'Tổng số đoàn viên', 'Điểm TB', 'Số phiếu chưa nộp', 'Tỷ lệ hoàn thành']);

            $stt = 1;
            foreach ($rows as $row) {
                fputcsv($file, [
                    $stt++,
                    $row->unit_name,
                    $row->total_members,
                    $row->avg_score,
                    $row->pending_count,
                    $row->completion_rate . '%'
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Xuất báo cáo PDF (HTML format)
     */
    public function exportPdf(Request $request)
    {
        $year = $request->input('year');
        $semester = (int) $request->input('semester', 1);
        $deptId = $request->input('department_id');
        $branchId = $request->input('branch_id');
        $minScore = (int) $request->input('min_score', 0);

        $period = AssessmentPeriod::where('academic_year', $year)
            ->where('semester', $semester)
            ->first();

        $periodId = $period?->id ?? null;

        $userTable = (new User)->getTable();
        $arTable = (new AssessmentResult)->getTable();
        $selfTable = (new StudentSelfAssessment)->getTable();

        $rows = User::query()
            ->from("$userTable as u")
            ->leftJoin('branches as b', 'u.branch_id', '=', 'b.id')
            ->leftJoin('departments as d', 'u.department_id', '=', 'd.id')
            ->leftJoin("$selfTable as s", function ($join) use ($periodId) {
                $join->on('s.user_id', '=', 'u.id');
                if ($periodId) {
                    $join->where('s.assessment_period_id', $periodId);
                }
            })
            ->leftJoin("$arTable as ar", function ($join) use ($periodId, $minScore) {
                $join->on('ar.user_id', '=', 'u.id');
                if ($periodId) {
                    $join->where('ar.assessment_period_id', $periodId);
                }
                if ($minScore > 0) {
                    $join->where('ar.final_total', '>=', $minScore);
                }
            })
            ->where('u.position_type_id', PositionType::DOAN_VIEN)
            ->when($deptId, fn($q) => $q->where('u.department_id', $deptId))
            ->when($branchId, fn($q) => $q->where('u.branch_id', $branchId))
            ->selectRaw('
                COALESCE(b.name, d.name, "Không rõ") as unit_name,
                COUNT(DISTINCT u.id) as total_members,
                COUNT(DISTINCT CASE WHEN s.id IS NOT NULL THEN u.id END) as submitted_members,
                ROUND(AVG(CASE WHEN s.id IS NOT NULL THEN ar.final_total END), 1) as avg_score
            ')
            ->groupBy('unit_name')
            ->orderBy('unit_name')
            ->get();

        $rows->transform(function ($row) {
            $submitted = (int) ($row->submitted_members ?? 0);
            $row->pending_count = max(0, (int) $row->total_members - $submitted);
            $row->completion_rate = $row->total_members > 0
                ? round($submitted / $row->total_members * 100)
                : 0;
            $row->avg_score = $row->avg_score !== null ? (float) $row->avg_score : 0.0;
            unset($row->submitted_members);
            return $row;
        });

        return view('reports.pdf', [
            'year' => $year,
            'semester' => $semester,
            'rows' => $rows,
        ]);
    }
}
