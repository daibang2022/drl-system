<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssessmentPeriodRequest;
use App\Http\Requests\UpdateAssessmentPeriodRequest;
use App\Models\AssessmentPeriod;
use App\Models\SystemLog;
use App\Models\User;
use App\Models\PositionType;
use App\Notifications\PeriodOpenedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class AssessmentPeriodController extends Controller
{
    public function __construct()
    {
        // Chỉ Đoàn trường mới được quản lý kỳ
        $this->middleware('can:is-doan-truong');
    }

    /* ================== DANH SÁCH KỲ ================== */

    public function index(Request $request)
    {
        $q = $request->input('q');

        $list = AssessmentPeriod::query()
            ->when($q, function ($query, $q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('academic_year', 'like', "%{$q}%");
            })
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->withCount(['studentSelfAssessments', 'assessmentResults'])
            ->paginate(15);

        return view('periods.index', compact('list'));
    }

    /* ================== TẠO MỚI ================== */

    public function create()
    {
        return view('periods.create');
    }

    public function store(StoreAssessmentPeriodRequest $request)
    {
        $data = $request->validated();

        // Checkbox yêu cầu xác nhận SV
        $data['confirm_required'] = $request->boolean('confirm_required');

        // Nếu không yêu cầu xác nhận, nullify ngày xác nhận để tránh dữ liệu rác
        if (!$data['confirm_required']) {
            $data['confirm_start'] = null;
            $data['confirm_end'] = null;
        } else {
            // Nếu có yêu cầu, đảm bảo lưu ngày
            $data['confirm_start'] = $request->input('confirm_start');
            $data['confirm_end'] = $request->input('confirm_end');
        }

        // Nếu form không gửi status thì mặc định là not_started
        $data['status'] = $data['status'] ?? 'not_started';
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        $period = AssessmentPeriod::create($data);

        // Clear cache để dropdown hiển thị kỳ mới
        \Cache::forget('dashboard_period_options');
        \Cache::forget('dashboard_default_period');

        $this->logAction('create', $period, "Tạo kỳ đánh giá {$period->name}");

        return redirect()
            ->route('periods.index')
            ->with('ok', 'Đã tạo kỳ đánh giá.');
    }

    /* ================== SỬA KỲ ================== */

    public function edit(AssessmentPeriod $period)
    {
        return view('periods.edit', compact('period'));
    }

    public function update(UpdateAssessmentPeriodRequest $req, AssessmentPeriod $period)
    {
        $data = $req->validated();

        // Checkbox: nếu bỏ tích thì boolean() sẽ trả về false
        $data['confirm_required'] = $req->boolean('confirm_required');

        // Nếu form không gửi status thì giữ nguyên status cũ
        if (!array_key_exists('status', $data)) {
            $data['status'] = $period->status;
        }

        $data['updated_by'] = auth()->id();

        // KHÔNG chặn sửa start_date / end_date nữa
        $period->fill($data)->save();

        // Clear cache để dropdown cập nhật thông tin kỳ
        \Cache::forget('dashboard_period_options');
        \Cache::forget('dashboard_default_period');

        $this->logAction('update', $period, "Cập nhật kỳ #{$period->id}");

        return back()->with('ok', 'Đã cập nhật kỳ đánh giá.');
    }

    /* ================== MỞ / ĐÓNG KỲ ================== */

    public function open(Request $request, AssessmentPeriod $period)
    {
        if ($period->status !== 'open') {
            $period->update([
                'status' => 'open',
                'updated_by' => auth()->id(),
            ]);

            $this->logAction('open', $period, "Mở kỳ đánh giá #{$period->id}");

            // Gửi thông báo đến tất cả đoàn viên
            $this->notifyStudents($period);
        }

        return back()->with('ok', 'Đã mở kỳ đánh giá và gửi thông báo đến đoàn viên.');
    }

    public function close(Request $request, AssessmentPeriod $period)
    {
        if ($period->status !== 'closed') {
            $period->update([
                'status' => 'closed',
                'updated_by' => auth()->id(),
            ]);

            $this->logAction('close', $period, "Đóng kỳ đánh giá #{$period->id}");
        }

        return back()->with('ok', 'Đã đóng kỳ đánh giá.');
    }

    /* ================== XÓA KỲ ================== */

    public function destroy(Request $request, AssessmentPeriod $period)
    {
        // Chỉ cho xóa khi chưa bắt đầu HOẶC kỳ đã đóng nhưng chưa có dữ liệu
        $hasData = $period->studentSelfAssessments()->exists() || $period->assessmentResults()->exists();

        if ($period->status !== 'not_started' && $hasData) {
            abort(400, 'Kỳ đánh giá đã có dữ liệu, không thể xóa! Vui lòng liên hệ quản trị viên.');
        }

        $id = $period->id;
        $name = $period->name;

        $period->delete();

        // Clear cache để dropdown xóa kỳ đã bị xóa
        \Cache::forget('dashboard_period_options');
        \Cache::forget('dashboard_default_period');

        $this->logAction('delete', $period, "Xóa kỳ đánh giá #{$id} - {$name}");

        return redirect()
            ->route('periods.index')
            ->with('ok', 'Đã xóa kỳ đánh giá.');
    }

    /* ================== LOG HỆ THỐNG ================== */

    private function logAction(string $action, AssessmentPeriod $period, string $description): void
    {
        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'module' => 'assessment_periods',
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'status' => 'success',
            'created_at' => now(),
        ]);
    }

    /* ================== GỬI THÔNG BÁO ================== */

    private function notifyStudents(AssessmentPeriod $period): void
    {
        // Lấy tất cả đoàn viên (position_type_id = 1)
        $students = User::where('position_type_id', PositionType::DOAN_VIEN)
            ->where('status', 'active')
            ->get();

        // Gửi thông báo cho từng đoàn viên
        foreach ($students as $student) {
            $student->notify(new PeriodOpenedNotification($period));
        }

        // Log số lượng thông báo đã gửi
        \Log::info("Đã gửi thông báo mở kỳ #{$period->id} đến {$students->count()} đoàn viên");
    }
}
