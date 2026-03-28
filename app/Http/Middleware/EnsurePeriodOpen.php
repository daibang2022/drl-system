<?php

namespace App\Http\Middleware;

use App\Models\AssessmentPeriod;
use Closure;
use Illuminate\Http\Request;

class EnsurePeriodOpen
{
    /**
     * @param  Request $request
     * @param  Closure $next
     * @param  string  $param  Tên tham số route, mặc định: period
     */
    public function handle(Request $request, Closure $next, string $param = 'period')
    {
        // Lấy tham số từ route: có thể là ID hoặc là model (do route model binding)
        $routeParam = $request->route($param);

        if ($routeParam instanceof AssessmentPeriod) {
            // Đã là model rồi
            $period = $routeParam;
        } else {
            // Chỉ là ID -> tìm trong DB
            $periodId = (int) $routeParam;
            $period   = AssessmentPeriod::findOrFail($periodId);
        }

        // ===== Các check cũ của bạn giữ nguyên =====

        // Yêu cầu trạng thái open
        if ($period->status !== 'open') {
            abort(403, 'Đợt đánh giá chưa mở.');
        }

        // Nếu có mốc ngày, kiểm tra theo thời gian hiện tại
        $now = now();

        if ($period->start_date && $now->lt($period->start_date)) {
            abort(403, 'Đợt đánh giá chưa đến thời gian mở.');
        }

        if ($period->end_date && $now->gt($period->end_date)) {
            abort(403, 'Đợt đánh giá đã kết thúc.');
        }

        // (Không bắt buộc) gán sẵn period vào request cho chỗ khác dùng
        $request->attributes->set('assessment_period', $period);

        return $next($request);
    }
}
