<?php

namespace App\Http\Middleware;

use App\Models\AssessmentPeriod;
use Closure;
use Illuminate\Http\Request;

class EnsureDepartmentActivated
{
    /**
     * Đảm bảo user thuộc một khoa hợp lệ khi vào kỳ đánh giá.
     * Không còn kiểm tra kích hoạt theo khoa -> khoa nào cũng đánh giá được.
     */
    public function handle(Request $request, Closure $next, string $param = 'period')
    {
        $user = $request->user();

        // Nếu là Đoàn trường thì bỏ qua middleware này
        if (method_exists($user, 'isDoanTruong') && $user->isDoanTruong()) {
            return $next($request);
        }

        // User phải có khoa
        $deptId = (int) $user->department_id;
        if (!$deptId) {
            abort(403, 'Tài khoản chưa gắn khoa.');
        }

        // LẤY PERIOD TỪ ROUTE (CÓ THỂ LÀ ID HOẶC MODEL)
        $routeParam = $request->route($param);

        if ($routeParam instanceof AssessmentPeriod) {
            // Route model binding đã trả về model
            $period = $routeParam;
        } else {
            // Chỉ có ID → tìm trong DB (để tránh route sai ID)
            $periodId = (int) $routeParam;
            // Nếu route không truyền period hoặc null (trường hợp route optional?)
            if (!$periodId) {
                // Đôi khi route param không bắt buộc hoặc tên param khác?
                // Nhưng middleware này gắn vào route có {period}
                // Nếu không tìm thấy -> lỗi 404 (findOrFail)
            }
            $period = AssessmentPeriod::findOrFail($periodId);
        }

        // KHÔNG kiểm tra DepartmentPeriodActivation nữa
        // -> mọi khoa đều được tham gia đợt đánh giá này nếu có department_id

        // (Không bắt buộc) Gán period vào request nếu nơi khác cần dùng
        $request->attributes->set('assessment_period', $period);

        return $next($request);
    }
}
