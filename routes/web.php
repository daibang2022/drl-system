<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Gate;

use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AssessmentPeriodController;

use App\Http\Controllers\SelfUiController;
use App\Http\Controllers\SelfAssessmentDraftController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\ResultConfirmController;
use App\Http\Controllers\MyResultController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ApproveController;
use App\Http\Controllers\FinalApproveController;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\ProfileController;

// ===== ADMIN AREA (chỉ Đoàn trường) =====
use App\Http\Controllers\Admin\SectionBuilderController;
use App\Http\Controllers\Admin\CriteriaController;
use App\Http\Controllers\Admin\CriteriaFrameworkController;
use App\Http\Controllers\Admin\FrameworkItemController;
use App\Http\Controllers\Admin\ResultAdminController;
use App\Http\Controllers\ChiDoanReviewController;
use App\Http\Controllers\LienChiReviewController;
use App\Http\Controllers\DoanTruongReviewController;


/*
|--------------------------------------------------------------------------
| CÁC ROUTE DUYỆT PHIẾU THEO CẤP (Chi đoàn / Liên chi / Đoàn trường)
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| CÁC ROUTE DUYỆT PHIẾU THEO CẤP (Chi đoàn / Liên chi / Đoàn trường)
|--------------------------------------------------------------------------
*/

// ================= Chi đoàn =================
Route::prefix('review')
    ->name('review.')
    ->middleware('can:is-chi-doan')
    ->group(function () {
        // Danh sách phiếu chờ duyệt (Chi đoàn) - KHÔNG cần period
        Route::get('/', [ChiDoanReviewController::class, 'index'])->name('index');

        // Các route cần check period open
        Route::middleware('ensure.period.open:period')->group(function () {
            Route::get('/{period}/{user}', [ChiDoanReviewController::class, 'show'])->name('show');
            Route::post('/{period}/{user}/approve', [ChiDoanReviewController::class, 'approve'])->name('approve-user');
            Route::post('/{period}/{user}/return', [ChiDoanReviewController::class, 'return'])->name('return-user');
        });
    });

// ================= Liên chi =================
Route::prefix('approve')
    ->name('approve.')
    ->middleware('can:is-lien-chi')
    ->group(function () {
        // Danh sách phiếu chờ duyệt (Liên chi)
        Route::get('/', [LienChiReviewController::class, 'index'])->name('index');

        // Các route cần check period open
        Route::middleware('ensure.period.open:period')->group(function () {
            Route::get('/{period}/{user}', [LienChiReviewController::class, 'show'])->name('show');
            Route::post('/{period}/{user}/approve', [LienChiReviewController::class, 'approve'])->name('approve-user');
            Route::post('/{period}/{user}/return', [LienChiReviewController::class, 'sendBack'])->name('return-user');
        });
    });

// ================= Đoàn trường =================
Route::prefix('final')
    ->name('final.')
    ->middleware('can:is-doan-truong')
    ->group(function () {
        // Danh sách phiếu (Đoàn trường)
        Route::get('/', [DoanTruongReviewController::class, 'index'])->name('index');

        // Các route cần check period open
        Route::middleware('ensure.period.open:period')->group(function () {
            Route::get('/{period}/{user}', [DoanTruongReviewController::class, 'show'])->name('show');
            Route::post('/{period}/{user}/finalize', [DoanTruongReviewController::class, 'finalize'])->name('finalize-user');
            Route::post('/{period}/{user}/return', [DoanTruongReviewController::class, 'sendBack'])->name('return-user');
        });
    });


/*
|--------------------------------------------------------------------------
| Báo cáo (chỉ Đoàn trường)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'can:is-doan-truong'])->group(function () {
    // URL chính
    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])
        ->name('reports.export-excel');

    Route::get('/reports/export-pdf', [ReportController::class, 'exportPdf'])
        ->name('reports.export-pdf');

    // Alias cho URL cũ /bao-cao nếu menu đang dùng
    Route::get('/bao-cao', function () {
        return redirect()->route('reports.index');
    })->name('reports.alias');
});

// Debug Route (Public for troubleshooting)
require_once __DIR__ . '/debug_ghost.php';

/*
|--------------------------------------------------------------------------
| Guest routes (chưa đăng nhập)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:3,1');
});

/*
|--------------------------------------------------------------------------
| Auth routes (tất cả route bên dưới đều cần đăng nhập)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    // ===== Dashboard & Auth chung =====
    Route::get('/', [DashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard', fn() => redirect()->route('dashboard'))->name('dashboard.redirect');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::post('/toggle/activation', [DashboardController::class, 'toggleActivation'])
        ->name('toggle.activation');

    // ===== Hồ sơ cá nhân =====
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');

    // ===== Serve evidence files =====
    Route::get('/evidence/view/{filename}', [\App\Http\Controllers\EvidenceFileController::class, 'show'])
        ->where('filename', '.*')
        ->name('evidence.file');

    // ===== Quản lý tài khoản (URL: /users) =====
    Route::get('/users', [UserManagementController::class, 'index'])
        ->name('users.index')
        ->middleware('can:viewAny,App\Models\User');

    Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])
        ->name('users.edit');

    Route::put('/users/{user}', [UserManagementController::class, 'update'])
        ->name('users.update');

    Route::post('/users/{user}/lock', [UserManagementController::class, 'lock'])
        ->name('users.lock');

    Route::post('/users/{user}/unlock', [UserManagementController::class, 'unlock'])
        ->name('users.unlock');

    // ===== PHÂN QUYỀN TÀI KHOẢN =====
    Route::get('/users/{user}/role', [UserRoleController::class, 'edit'])
        ->name('users.role.edit');

    Route::put('/users/{user}/role', [UserRoleController::class, 'update'])
        ->name('users.role.update');

    /*
    |--------------------------------------------------------------------------
    | TỰ ĐÁNH GIÁ (cho MỌI tài khoản đã đăng nhập)
    |--------------------------------------------------------------------------
    */
    Route::middleware([
        'ensure.period.open:period',
        'ensure.dept.activated:period',
    ])->group(function () {

        // Form tự đánh giá chính
        Route::get('/periods/{period}/self', [SelfUiController::class, 'show'])
            ->name('self.index');

        // Lưu điểm tự chấm
        Route::post('/periods/{period}/self', [SelfUiController::class, 'save'])
            ->name('self.store');

        // Alias /sheet nếu chỗ khác còn dùng route cũ
        Route::get('/periods/{period}/sheet', function (\App\Models\AssessmentPeriod $period) {
            return redirect()->route('self.index', $period);
        })->name('self.sheet');

        Route::post('/periods/{period}/sheet', [SelfUiController::class, 'save'])
            ->name('self.sheet.save');

        // Lưu nháp tự đánh giá (nếu còn dùng)
        Route::post('/periods/{period}/self/draft', [SelfAssessmentDraftController::class, 'store'])
            ->name('self.draft.store');

        // Đính kèm minh chứng
        Route::post(
            '/periods/{period}/self/{assessment}/evidence',
            [EvidenceController::class, 'store']
        )->name('evidence.store');

        // Xóa minh chứng
        Route::delete(
            '/periods/{period}/evidence/{evidence}',
            [EvidenceController::class, 'destroy']
        )->name('evidence.destroy');

        // Xóa file minh chứng trong bảng student_self_assessments (New)
        Route::delete(
            '/periods/{period}/self/evidence/{criteria}',
            [SelfUiController::class, 'deleteEvidence']
        )->name('self.evidence.delete');

        // Unlock submitted assessment
        Route::post('/periods/{period}/self/unlock', [SelfUiController::class, 'unlock'])
            ->name('self.unlock');

        // Xác nhận kết quả tự đánh giá
        Route::get(
            '/periods/{period}/result/confirm',
            [ResultConfirmController::class, 'show']
        )->name('result.confirm.show');

        Route::post(
            '/periods/{period}/result/confirm',
            [ResultConfirmController::class, 'confirm']
        )->name('result.confirm');

        // Xem kết quả của tôi
        Route::get(
            '/periods/{period}/my-result',
            [MyResultController::class, 'show']
        )->name('my-result.show');
    });

    /*
    |--------------------------------------------------------------------------
    | CÁC ROUTE DUYỆT PHIẾU THEO CẤP (Chi đoàn / Liên chi / Đoàn trường)
    |--------------------------------------------------------------------------
    */
    // --- HỌP XÉT DUYỆT (MEETING) ---
    Route::get('/meetings', [MeetingController::class, 'index'])->name('meetings.index');
    Route::post('/meetings', [MeetingController::class, 'store'])->name('meetings.store');
    Route::get('/meetings/{meeting}', [MeetingController::class, 'show'])->name('meetings.show');
    Route::get('/meetings/{meeting}/poll', [MeetingController::class, 'poll'])->name('meetings.poll');

    // Actions on Items
    Route::get('/meetings/{meeting}/items/{item}', [MeetingController::class, 'selectItem'])->name('meetings.select-item');
    Route::post('/meetings/{meeting}/items/{item}/toggle', [MeetingController::class, 'toggleVoting'])->name('meetings.items.toggle');
    Route::post('/meetings/{meeting}/items/{item}/vote', [MeetingController::class, 'vote'])->name('meetings.items.vote');
    Route::post('/meetings/{meeting}/items/{item}/finalize', [MeetingController::class, 'finalizeItem'])->name('meetings.items.finalize');

    // Criteria Review Routes (Old System - Keep for backward compatibility)
    Route::get('/meetings/{meeting}/criteria', [MeetingController::class, 'criteriaReview'])->name('meetings.criteria-review');
    Route::post('/meetings/{meeting}/criteria/select', [MeetingController::class, 'selectCriteria'])->name('meetings.criteria.select');
    Route::post('/meetings/{meeting}/criteria/vote', [MeetingController::class, 'voteCriteria'])->name('meetings.criteria.vote');
    Route::post('/meetings/{meeting}/criteria/finalize', [MeetingController::class, 'finalizeCriteria'])->name('meetings.criteria.finalize');

    // --- REVIEW MEETING (New System) ---
    Route::prefix('review-meetings')->name('review-meetings.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ReviewMeetingController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\ReviewMeetingController::class, 'create'])->name('create')->middleware('can:is-chi-doan');
        Route::post('/', [\App\Http\Controllers\ReviewMeetingController::class, 'store'])->name('store')->middleware('can:is-chi-doan');

        // Quick Create for Disagreement
        Route::post('/quick-create/{period}/{user}', [\App\Http\Controllers\ReviewMeetingController::class, 'createForStudent'])
            ->name('quick-create')
            ->middleware('can:is-chi-doan');

        Route::post('/{reviewMeeting}/launch', [\App\Http\Controllers\ReviewMeetingController::class, 'launch'])->name('launch')->middleware('can:is-chi-doan');
        Route::get('/{reviewMeeting}/score', [\App\Http\Controllers\ReviewMeetingController::class, 'score'])->name('score');
        Route::post('/{reviewMeeting}/scores', [\App\Http\Controllers\ReviewMeetingController::class, 'submitScores'])->name('submit-scores');
        Route::get('/{reviewMeeting}/statistics', [\App\Http\Controllers\ReviewMeetingController::class, 'statistics'])->name('statistics');
        Route::post('/{reviewMeeting}/targets/{target}/adjust', [\App\Http\Controllers\ReviewMeetingController::class, 'adjustScore'])->name('adjust-score')->middleware('can:is-chi-doan');
        Route::post('/{reviewMeeting}/finalize', [\App\Http\Controllers\ReviewMeetingController::class, 'finalize'])->name('finalize')->middleware('can:is-chi-doan');

        // Họp xét chi tiết từng sinh viên
        Route::get('/{reviewMeeting}/student/{target}', [\App\Http\Controllers\ReviewMeetingController::class, 'reviewStudent'])->name('review-student');
        Route::post('/{reviewMeeting}/student/{target}/vote', [\App\Http\Controllers\ReviewMeetingController::class, 'submitStudentVote'])->name('submit-student-vote');
    });

    // --- NOTIFICATIONS ---
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [\App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::post('/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('mark-read');
        Route::post('/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
    });

    // --- Liên chi: duyệt sau khi Chi đoàn đã duyệt ---
    Route::middleware('can:is-lien-chi')->group(function () {
        Route::post('/periods/{period}/approve/user/{user}', [ApproveController::class, 'approveUser'])
            ->name('approve.approve-user');
    });

    // --- Đoàn trường: duyệt cuối cùng ---
    Route::middleware('can:is-doan-truong')->group(function () {
        Route::post('/periods/{period}/final/user/{user}', [FinalApproveController::class, 'finalizeUser'])
            ->name('final.finalize-user');
    });
});

// ===== Quản trị kỳ đánh giá (Đoàn trường) =====
Route::middleware('can:is-doan-truong')->group(function () {

    Route::resource('periods', AssessmentPeriodController::class)->except(['show']);

    Route::post('/periods/{period}/open', [AssessmentPeriodController::class, 'open'])->name('periods.open');
    Route::post('/periods/{period}/close', [AssessmentPeriodController::class, 'close'])->name('periods.close');

    Route::prefix('admin')->name('admin.')->group(function () {

        // Trang kết quả 1 kỳ
        Route::get(
            '/periods/{period}/results',
            [\App\Http\Controllers\Admin\ResultAdminController::class, 'index']
        )
            ->name('periods.results'); // => admin.periods.results

        // Tính lại kết quả cả kỳ
        Route::post(
            '/periods/{period}/results/compute',
            [\App\Http\Controllers\Admin\ResultAdminController::class, 'computePeriod']
        )
            ->name('periods.results.compute'); // => admin.periods.results.compute

        // Tính lại 1 sinh viên (nếu có dùng)
        Route::post(
            '/periods/{period}/results/compute/{user}',
            [\App\Http\Controllers\Admin\ResultAdminController::class, 'computeUser']
        )
            ->name('periods.results.compute-user');

        // Publish kết quả
        Route::post(
            '/periods/{period}/results/publish',
            [\App\Http\Controllers\Admin\ResultAdminController::class, 'publish']
        )
            ->name('periods.results.publish');
    });
});


/*
|--------------------------------------------------------------------------
| ADMIN AREA (chỉ Đoàn trường): Section builder, tiêu chí, khung
|--------------------------------------------------------------------------
*/
Route::middleware('can:is-doan-truong')
    ->prefix('admin')->name('admin.')
    ->group(function () {

        // Section Builder
        Route::get('section-builder', [SectionBuilderController::class, 'index'])
            ->name('section-builder');

        Route::post(
            'section-builder/group',
            [SectionBuilderController::class, 'storeGroup']
        )->name('section-builder.group.store');

        Route::post(
            '/admin/section-builder/sub-section',
            [App\Http\Controllers\Admin\SectionBuilderController::class, 'storeSubSection']
        )->name('section-builder.sub-section.store');
        Route::put(
            'section-builder/group/{section}',
            [SectionBuilderController::class, 'updateGroup']
        )->name('section-builder.group.update');

        Route::delete(
            'section-builder/group/{section}',
            [SectionBuilderController::class, 'destroyGroup']
        )->name('section-builder.group.destroy');

        Route::post(
            'section-builder/{section}/item',
            [SectionBuilderController::class, 'storeItem']
        )->name('section-builder.item.store');

        Route::put(
            'section-builder/item/{item}',
            [SectionBuilderController::class, 'updateItem']
        )->name('section-builder.item.update');

        Route::delete(
            'section-builder/item/{item}',
            [SectionBuilderController::class, 'destroyItem']
        )->name('section-builder.item.destroy');

        Route::post(
            'section-builder/copy',
            [SectionBuilderController::class, 'copyFromPrevious']
        )->name('section-builder.copy');

        Route::get(
            'section-builder/search-groups',
            [SectionBuilderController::class, 'searchGroups']
        )->name('section-builder.search-groups');

        Route::post(
            'section-builder/copy-group',
            [SectionBuilderController::class, 'copyGroup']
        )->name('section-builder.copy-group');

        // Tiêu chí & Khung
        Route::resource('criteria', CriteriaController::class)->except(['show']);
        Route::resource('frameworks', CriteriaFrameworkController::class)->except(['show']);

        Route::post(
            'frameworks/{framework}/items',
            [FrameworkItemController::class, 'store']
        )->name('frameworks.items.store');

        Route::put(
            'frameworks/{framework}/items/{item}',
            [FrameworkItemController::class, 'update']
        )->name('frameworks.items.update');

        Route::delete(
            'frameworks/{framework}/items/{item}',
            [FrameworkItemController::class, 'destroy']
        )->name('frameworks.items.destroy');
    });

// ===== Debug quyền =====
Route::get('/debug/roles', function () {
    $u = auth()->user() ?: abort(401);

    return [
        'user' => [
            'id' => $u->id,
            'username' => $u->username,
            'position_type_id' => $u->position_type_id,
            'department_id' => $u->department_id,
            'branch_id' => $u->branch_id,
        ],
        'abilities' => [
            'is-doan-truong' => Gate::allows('is-doan-truong'),
            'is-lien-chi' => Gate::allows('is-lien-chi'),
            'is-chi-doan' => Gate::allows('is-chi-doan'),
            'is-doan-vien' => Gate::allows('is-doan-vien'),
        ],
    ];

});

