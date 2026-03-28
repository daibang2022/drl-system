<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\ReviewMeeting;
use App\Models\ReviewMeetingCriteria;
use App\Models\ReviewMeetingTarget;
use App\Models\ReviewMeetingScore;
use App\Models\Criteria;
use App\Models\User;
use App\Models\PositionType;
use App\Models\StudentSelfAssessment;
use App\Notifications\ReviewMeetingLaunched;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ReviewMeetingController extends Controller
{
    /**
     * Danh sách phiên họp xét
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        if (!$user->branch_id) {
            abort(403, 'Bạn chưa thuộc Chi đoàn nào.');
        }

        $periodId = $request->input('period_id');

        $meetings = ReviewMeeting::where('branch_id', $user->branch_id)
            ->when($periodId, fn($q) => $q->where('period_id', $periodId))
            ->with(['period', 'creator'])
            ->orderByDesc('created_at')
            ->get();

        $periods = AssessmentPeriod::orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();

        return view('review-meeting.index', compact('meetings', 'periods'));
    }

    /**
     * Form tạo phiên họp xét
     */
    public function create(Request $request)
    {
        $user = auth()->user();

        if (!$user->isChiDoan()) {
            abort(403, 'Chỉ Bí thư mới có quyền tạo phiên họp xét.');
        }

        $periods = AssessmentPeriod::orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();

        // Determine selected period (or default to latest)
        $selectedPeriodId = $request->input('period_id', $periods->first()->id ?? 0);
        $period = $periods->firstWhere('id', $selectedPeriodId);

        $sections = collect();
        if ($period && $period->framework_id) {
            // Fetch hierarchical sections for the period's framework
            $sections = \App\Models\FrameworkSection::where('framework_id', $period->framework_id)
                ->whereNull('parent_id')
                ->orderBy('sort_order')
                ->with([
                    'items' => fn($q) => $q->orderBy('sort_order'),
                    'items.criteria',
                    'children' => fn($q) => $q->orderBy('sort_order'),
                    'children.items' => fn($q) => $q->orderBy('sort_order'),
                    'children.items.criteria'
                ])
                ->get();
        }

        // Keep legacy for fallback or if no framework
        $criteria = Criteria::where('status', 'active')->orderBy('category')->orderBy('sort_order')->get();

        // Lấy danh sách đoàn viên trong chi đoàn để chọn
        $students = User::where('branch_id', $user->branch_id)
            ->where('position_type_id', PositionType::DOAN_VIEN)
            ->orderBy('full_name')
            ->get();

        return view('review-meeting.create', compact('periods', 'period', 'sections', 'criteria', 'students'));
    }

    /**
     * Lưu phiên họp xét mới (draft)
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        if (!$user->isChiDoan()) {
            abort(403, 'Chỉ Bí thư mới có quyền tạo phiên họp xét.');
        }

        $validated = $request->validate([
            'period_id' => 'required|exists:assessment_periods,id',
            'criteria_ids' => 'required|array|min:1',
            'criteria_ids.*' => 'exists:criteria,id',
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:user,id',
            'note' => 'nullable|string|max:1000',
            'google_meet_link' => 'nullable|url|max:500',
        ]);

        $meeting = null;

        try {
            DB::transaction(function () use ($validated, $user, &$meeting) {
                // Tạo phiên họp
                $meeting = ReviewMeeting::create([
                    'period_id' => $validated['period_id'],
                    'branch_id' => $user->branch_id,
                    'created_by' => $user->id,
                    'status' => 'draft',
                    'note' => $validated['note'] ?? null,
                    'google_meet_link' => $validated['google_meet_link'] ?? null,
                ]);

                // Thêm tiêu chí
                foreach ($validated['criteria_ids'] as $criteriaId) {
                    ReviewMeetingCriteria::create([
                        'meeting_id' => $meeting->id,
                        'criteria_id' => $criteriaId,
                        'max_score' => 10 // Có thể lấy từ framework sau
                    ]);
                }

                // Thêm đoàn viên được chọn (đảm bảo không trùng lặp)
                $studentIds = array_unique($validated['student_ids']);

                foreach ($studentIds as $studentId) {
                    // Kiểm tra xem student có thuộc chi đoàn không để an toàn
                    $student = User::find($studentId);
                    if ($student && $student->branch_id == $user->branch_id) {
                        ReviewMeetingTarget::create([
                            'meeting_id' => $meeting->id,
                            'user_id' => $student->id,
                            'status' => 'pending'
                        ]);
                    }
                }
            });

            $message = 'Đã tạo phiên họp xét (trạng thái: Nháp). Bạn có thể phát động khi sẵn sàng.';
            if (!empty($validated['google_meet_link'])) {
                $message .= ' Link Google Meet đã được lưu.';
            }

            return redirect()->route('review-meetings.index')
                ->with('ok', $message);

        } catch (\Exception $e) {
            \Log::error('Create Meeting Error: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());

            return back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Tạo nhanh phiên họp xét cho 1 sinh viên (xử lý khiếu nại)
     */
    public function createForStudent(Request $request, AssessmentPeriod $period, User $user)
    {
        $auth = auth()->user();

        if (!$auth->isChiDoan() || $auth->branch_id != $user->branch_id) {
            abort(403, 'Bạn không có quyền thực hiện hành động này.');
        }

        try {
            $meeting = null;

            DB::transaction(function () use ($period, $user, $auth, &$meeting) {
                // 1. Tạo phiên họp
                $meeting = ReviewMeeting::create([
                    'period_id' => $period->id,
                    'branch_id' => $auth->branch_id,
                    'created_by' => $auth->id,
                    'name' => 'Họp xét lại: ' . $user->full_name,
                    'status' => 'draft',
                    'note' => 'Họp xét online do sinh viên không đồng ý với kết quả.',
                ]);

                // 2. Thêm tất cả tiêu chí từ FRAMEWORK
                if ($period->framework_id) {
                    $frameworkItems = \App\Models\FrameworkSectionItem::whereHas('section', function ($q) use ($period) {
                        $q->where('framework_id', $period->framework_id);
                    })->get();

                    $addedCriteria = []; // Tránh trùng lặp

                    foreach ($frameworkItems as $item) {
                        if (in_array($item->criteria_id, $addedCriteria)) {
                            continue;
                        }

                        ReviewMeetingCriteria::create([
                            'meeting_id' => $meeting->id,
                            'criteria_id' => $item->criteria_id,
                            'max_score' => $item->max_points ?? 10
                        ]);
                        $addedCriteria[] = $item->criteria_id;
                    }
                } else {
                    // Fallback: Lấy criteria active (legacy)
                    $criteria = Criteria::where('status', 'active')->get();
                    $addedCriteria = [];

                    foreach ($criteria as $crit) {
                        if (in_array($crit->id, $addedCriteria)) {
                            continue;
                        }

                        ReviewMeetingCriteria::create([
                            'meeting_id' => $meeting->id,
                            'criteria_id' => $crit->id,
                            'max_score' => 10
                        ]);
                        $addedCriteria[] = $crit->id;
                    }
                }

                // 3. Thêm sinh viên cần xét (Target)
                ReviewMeetingTarget::create([
                    'meeting_id' => $meeting->id,
                    'user_id' => $user->id,
                    'status' => 'pending'
                ]);

                // 4. Pre-fill scores với điểm cũ để tránh reset về 0
                $existingScores = StudentSelfAssessment::where('user_id', $user->id)
                    ->where('assessment_period_id', $period->id)
                    ->get()
                    ->keyBy('criteria_id');

                // Tạo ReviewMeetingScore cho từng tiêu chí, gán cho creator
                $meeting->load('criteria'); // Load relationship
                foreach ($meeting->criteria as $meetingCrit) {
                    $criteriaId = $meetingCrit->criteria_id;
                    $existingScore = $existingScores->get($criteriaId);

                    // Nếu có điểm chi đoàn cũ, điền vào
                    if ($existingScore && $existingScore->chi_doan_score !== null) {
                        ReviewMeetingScore::create([
                            'meeting_id' => $meeting->id,
                            'criterion_id' => $criteriaId,
                            'scorer_id' => $auth->id, // Creator (Chi Doan officer)
                            'target_id' => $user->id,
                            'score' => $existingScore->chi_doan_score
                        ]);
                    }
                }
            });

            return redirect()->route('review-meetings.index')
                ->with('ok', 'Đã tạo phiên họp xét lại cho ' . $user->full_name . '. Vui lòng bấm "Phát động" để bắt đầu.');

        } catch (\Exception $e) {
            return back()->with('error', 'Lỗi khi tạo phiên họp: ' . $e->getMessage());
        }
    }

    /**
     * Phát động họp xét (draft → open)
     */
    public function launch(ReviewMeeting $reviewMeeting)
    {
        $this->authorizeChairperson($reviewMeeting);

        if ($reviewMeeting->status !== 'draft') {
            return back()->with('error', 'Phiên họp đã được phát động hoặc đã đóng.');
        }

        $reviewMeeting->update([
            'status' => 'open',
            'start_at' => now()
        ]);

        // Gửi thông báo cho tất cả đoàn viên trong chi đoàn
        $members = User::where('branch_id', $reviewMeeting->branch_id)
            ->where('position_type_id', PositionType::DOAN_VIEN)
            ->get();

        Notification::send($members, new ReviewMeetingLaunched($reviewMeeting));

        return back()->with('ok', 'Đã phát động họp xét online! Thông báo đã được gửi đến ' . $members->count() . ' đoàn viên.');
    }

    /**
     * Màn hình đoàn viên chấm điểm
     */
    public function score(ReviewMeeting $reviewMeeting)
    {
        $user = auth()->user();

        if ($user->branch_id != $reviewMeeting->branch_id) {
            abort(403, 'Bạn không thuộc chi đoàn này.');
        }

        if ($reviewMeeting->status !== 'open') {
            abort(403, 'Phiên họp chưa mở hoặc đã đóng.');
        }

        // Lấy danh sách đoàn viên cần chấm (trừ chính mình)
        $targets = $reviewMeeting->targets()
            ->where('user_id', '!=', $user->id)
            ->with('user')
            ->get();

        // Lấy tiêu chí
        $criteria = $reviewMeeting->criteria()->with('criteria')->get();

        // Lấy điểm đã chấm của mình
        $myScores = ReviewMeetingScore::where('meeting_id', $reviewMeeting->id)
            ->where('scorer_id', $user->id)
            ->get()
            ->keyBy(fn($s) => $s->target_id . '_' . $s->criterion_id);

        // Tính progress
        $totalTargets = $targets->count();
        $scoredTargets = 0;

        foreach ($targets as $target) {
            $scoredCriteria = ReviewMeetingScore::where('meeting_id', $reviewMeeting->id)
                ->where('scorer_id', $user->id)
                ->where('target_id', $target->user_id)
                ->distinct('criterion_id')
                ->count('criterion_id');

            if ($scoredCriteria == $criteria->count()) {
                $scoredTargets++;
            }
        }

        $progress = $totalTargets > 0 ? round(($scoredTargets / $totalTargets) * 100) : 0;

        return view('review-meeting.score', compact(
            'reviewMeeting',
            'targets',
            'criteria',
            'myScores',
            'progress',
            'scoredTargets',
            'totalTargets'
        ));
    }

    /**
     * Lưu điểm chấm
     */
    public function submitScores(Request $request, ReviewMeeting $reviewMeeting)
    {
        $user = auth()->user();

        if ($reviewMeeting->status !== 'open') {
            return back()->with('error', 'Phiên họp đã đóng.');
        }

        $validated = $request->validate([
            'scores' => 'nullable|array',
            'scores.*' => 'nullable|numeric|min:0|max:100'
        ]);

        DB::transaction(function () use ($reviewMeeting, $user, $validated) {
            if (empty($validated['scores'])) {
                return;
            }

            foreach ($validated['scores'] as $key => $score) {
                // Bỏ qua nếu điểm trống
                if ($score === null || $score === '') {
                    continue;
                }

                // Key format: {target_id}_{criterion_id}
                list($targetId, $criterionId) = explode('_', $key);

                // Không cho tự chấm
                if ($targetId == $user->id) {
                    continue;
                }

                ReviewMeetingScore::updateOrCreate([
                    'meeting_id' => $reviewMeeting->id,
                    'criterion_id' => $criterionId,
                    'scorer_id' => $user->id,
                    'target_id' => $targetId,
                ], [
                    'score' => $score
                ]);
            }
        });

        return back()->with('ok', 'Đã lưu phiếu chấm điểm của bạn.');
    }

    /**
     * Thống kê kết quả (Chi đoàn)
     */
    public function statistics(ReviewMeeting $reviewMeeting)
    {
        // Cho phép xem nếu cùng chi đoàn (không cần là bí thư)
        if (auth()->user()->branch_id != $reviewMeeting->branch_id) {
            abort(403, 'Bạn không thuộc chi đoàn này.');
        }

        $targets = $reviewMeeting->targets()->with('user')->get();
        $criteria = $reviewMeeting->criteria()->with('criteria')->get();

        // Fix: Tổng số đoàn viên trong chi đoàn (người được phép chấm)
        $totalMembers = User::where('branch_id', $reviewMeeting->branch_id)
            ->where('position_type_id', PositionType::DOAN_VIEN)
            ->count();

        // Fallback nếu không xác định được
        if ($totalMembers == 0)
            $totalMembers = 1;

        // Tính thống kê cho từng target
        $stats = [];
        foreach ($targets as $target) {
            // Số người đã chấm
            $scoredBy = ReviewMeetingScore::where('meeting_id', $reviewMeeting->id)
                ->where('target_id', $target->user_id)
                ->distinct('scorer_id')
                ->count('scorer_id');

            $progress = $totalMembers > 1 ? round(($scoredBy / ($totalMembers - 1)) * 100) : 0;

            // Điểm TB từng tiêu chí
            $criteriaScores = [];
            foreach ($criteria as $crit) {
                $avg = ReviewMeetingScore::where('meeting_id', $reviewMeeting->id)
                    ->where('target_id', $target->user_id)
                    ->where('criterion_id', $crit->criteria_id)
                    ->avg('score');

                $criteriaScores[$crit->criteria_id] = $avg !== null ? round($avg, 1) : null;
            }

            $totalAvg = array_filter($criteriaScores);
            $totalAvg = !empty($totalAvg) ? round(array_sum($totalAvg), 1) : 0;

            $stats[$target->id] = [
                'progress' => $progress,
                'scored_by' => $scoredBy,
                'criteria_scores' => $criteriaScores,
                'total_avg' => $totalAvg
            ];
        }

        return view('review-meeting.statistics', compact(
            'reviewMeeting',
            'targets',
            'criteria',
            'stats',
            'totalMembers'
        ));
    }

    /**
     * Chi đoàn chỉnh tay điểm
     */
    public function adjustScore(Request $request, ReviewMeeting $reviewMeeting, ReviewMeetingTarget $target)
    {
        $this->authorizeChairperson($reviewMeeting);

        $validated = $request->validate([
            'adjusted_score' => 'required|numeric|min:0',
            'note' => 'nullable|string|max:500'
        ]);

        $target->update($validated);

        return back()->with('ok', 'Đã cập nhật điểm cho ' . $target->user->full_name);
    }

    /**
     * Chốt điểm họp xét (open → closed)
     */
    public function finalize(ReviewMeeting $reviewMeeting)
    {
        $this->authorizeChairperson($reviewMeeting);

        if ($reviewMeeting->status !== 'open') {
            return back()->with('error', 'Phiên họp chưa mở hoặc đã đóng.');
        }

        DB::transaction(function () use ($reviewMeeting) {
            // Đóng phiên họp
            $reviewMeeting->update([
                'status' => 'closed',
                'end_at' => now()
            ]);

            // Cập nhật StudentSelfAssessment
            foreach ($reviewMeeting->targets as $target) {
                foreach ($reviewMeeting->criteria as $crit) {
                    // Đếm số phiếu chấm cho tiêu chí này
                    $voteCount = ReviewMeetingScore::where('meeting_id', $reviewMeeting->id)
                        ->where('target_id', $target->user_id)
                        ->where('criterion_id', $crit->criteria_id)
                        ->count();

                    // CHỈ CẬP NHẬT nếu có người chấm (vote > 0)
                    // TUYỆT ĐỐI KHÔNG update nếu không ai chấm -> tránh reset về 0/NULL
                    if ($voteCount > 0) {
                        // Tính điểm TB
                        $avgScore = ReviewMeetingScore::where('meeting_id', $reviewMeeting->id)
                            ->where('target_id', $target->user_id)
                            ->where('criterion_id', $crit->criteria_id)
                            ->avg('score');

                        $finalScore = $avgScore; // Không dùng adjusted_score cho từng tiêu chí

                        StudentSelfAssessment::updateOrCreate([
                            'user_id' => $target->user_id,
                            'assessment_period_id' => $reviewMeeting->period_id,
                            'criteria_id' => $crit->criteria_id,
                        ], [
                            'chi_doan_score' => round($finalScore, 1),
                            'status' => 'reviewed',
                            'reviewed_by' => auth()->id(),
                            'reviewed_at' => now(),
                            'review_note' => 'Điểm từ họp xét online #' . $reviewMeeting->id
                        ]);
                    }
                }


                // 2. Tự động lấy điểm tự chấm (self_score) cho các tiêu chí KHÔNG được họp xét (unvoted)
                // Lấy danh sách các tiêu chí ĐÃ được chấm trong cuộc họp này
                $votedCriteriaIds = ReviewMeetingScore::where('meeting_id', $reviewMeeting->id)
                    ->where('target_id', $target->user_id)
                    ->pluck('criterion_id')
                    ->toArray();

                // Cập nhật các tiêu chí còn lại:
                // - Không nằm trong danh sách đã chấm
                // - Điểm đang là NULL hoặc 0 (do lỗi hoặc mặc định)
                // -> Gán bằng self_score
                StudentSelfAssessment::where('user_id', $target->user_id)
                    ->where('assessment_period_id', $reviewMeeting->period_id)
                    ->whereNotIn('criteria_id', $votedCriteriaIds)
                    ->where(function ($q) {
                        $q->whereNull('chi_doan_score')
                            ->orWhere('chi_doan_score', 0);
                    })
                    ->update(['chi_doan_score' => DB::raw('self_score')]);

                // CẬP NHẬT STATUS cho TẤT CẢ bản ghi của user (kể cả không được họp xét)
                // Để Liên Chi có thể truy cập
                StudentSelfAssessment::where('user_id', $target->user_id)
                    ->where('assessment_period_id', $reviewMeeting->period_id)
                    ->update([
                        'status' => 'reviewed',
                        'reviewed_by' => auth()->id(),
                        'reviewed_at' => now()
                    ]);

                // Cập nhật target status
                $target->update(['status' => 'approved']);
            }
        });

        return redirect()->route('review-meetings.index')
            ->with('ok', 'Đã chốt điểm họp xét! Điểm đã được cập nhật vào phiếu rèn luyện.');
    }

    /**
     * Họp xét chi tiết cho 1 sinh viên (giống meeting/show)
     */
    public function reviewStudent(ReviewMeeting $reviewMeeting, ReviewMeetingTarget $target)
    {
        $user = auth()->user();

        if ($user->branch_id != $reviewMeeting->branch_id) {
            abort(403, 'Bạn không thuộc chi đoàn này.');
        }

        if ($reviewMeeting->status !== 'open') {
            abort(403, 'Phiên họp chưa mở hoặc đã đóng.');
        }

        // Lấy thông tin sinh viên
        $student = $target->user;

        // Lấy tiêu chí
        $criteria = $reviewMeeting->criteria()->with('criteria')->get();

        // Lấy điểm tự chấm của sinh viên (nếu có)
        $selfScores = StudentSelfAssessment::where('user_id', $student->id)
            ->where('assessment_period_id', $reviewMeeting->period_id)
            ->whereIn('criteria_id', $criteria->pluck('criteria_id'))
            ->get()
            ->keyBy('criteria_id');

        // Lấy phiếu của user hiện tại
        $myVote = ReviewMeetingScore::where('meeting_id', $reviewMeeting->id)
            ->where('target_id', $target->user_id)
            ->where('scorer_id', $user->id)
            ->get()
            ->keyBy('criterion_id');

        // Thống kê votes cho sinh viên này
        $voteStats = [];
        $totalMembers = $reviewMeeting->targets()->count();

        foreach ($criteria as $crit) {
            $votes = ReviewMeetingScore::where('meeting_id', $reviewMeeting->id)
                ->where('target_id', $target->user_id)
                ->where('criterion_id', $crit->criteria_id)
                ->get();

            $voteStats[$crit->criteria_id] = [
                'count' => $votes->count(),
                'avg' => $votes->count() > 0 ? round($votes->avg('score'), 1) : null,
                'total_members' => $totalMembers - 1, // Trừ chính sinh viên
            ];
        }

        // Kiểm tra user đã vote chưa
        $hasVoted = $myVote->count() == $criteria->count();

        return view('review-meeting.review-student', compact(
            'reviewMeeting',
            'target',
            'student',
            'criteria',
            'selfScores',
            'myVote',
            'voteStats',
            'hasVoted',
            'totalMembers'
        ));
    }

    /**
     * Submit vote cho 1 sinh viên
     */
    public function submitStudentVote(Request $request, ReviewMeeting $reviewMeeting, ReviewMeetingTarget $target)
    {
        $user = auth()->user();

        if ($reviewMeeting->status !== 'open') {
            return back()->with('error', 'Phiên họp đã đóng.');
        }

        // Không cho tự chấm
        if ($target->user_id == $user->id) {
            return back()->with('error', 'Không thể tự chấm điểm cho mình.');
        }

        $validated = $request->validate([
            'scores' => 'nullable|array',
            'scores.*' => 'nullable|numeric|min:0|max:100'
        ]);

        DB::transaction(function () use ($reviewMeeting, $target, $user, $validated) {
            if (empty($validated['scores'])) {
                return;
            }

            foreach ($validated['scores'] as $criterionId => $score) {
                // Bỏ qua nếu điểm trống
                if ($score === null || $score === '') {
                    continue;
                }

                ReviewMeetingScore::updateOrCreate([
                    'meeting_id' => $reviewMeeting->id,
                    'criterion_id' => $criterionId,
                    'scorer_id' => $user->id,
                    'target_id' => $target->user_id,
                ], [
                    'score' => $score
                ]);
            }
        });

        return back()->with('ok', 'Đã lưu phiếu đánh giá cho ' . $target->user->full_name);
    }

    /**
     * Helper: Kiểm tra quyền Bí thư
     */
    private function authorizeChairperson(ReviewMeeting $meeting)
    {
        $user = auth()->user();

        if ($user->branch_id != $meeting->branch_id || !$user->isChiDoan()) {
            abort(403, 'Bạn không có quyền thực hiện hành động này.');
        }
    }
}
