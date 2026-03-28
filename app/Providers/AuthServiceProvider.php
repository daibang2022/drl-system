<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

// Models
use App\Models\User;
use App\Models\StudentSelfAssessment;
use App\Models\AssessmentResult;
use App\Models\EvidenceSubmission;
use App\Models\PositionType;

// Policies
use App\Policies\UserPolicy;
use App\Policies\StudentSelfAssessmentPolicy;
use App\Policies\AssessmentResultPolicy;
use App\Policies\EvidenceSubmissionPolicy;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class                  => UserPolicy::class,
        StudentSelfAssessment::class => StudentSelfAssessmentPolicy::class,
        AssessmentResult::class      => AssessmentResultPolicy::class,
        EvidenceSubmission::class    => EvidenceSubmissionPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        // Admin pass mọi quyền (nếu có cột role = 'admin')
        Gate::before(function (User $user, string $ability) {
            return ($user->role ?? null) === 'admin' ? true : null;
        });
        Gate::define('review-chi-doan', function (User $user) {
        return in_array((int) $user->position_type_id, [
            PositionType::CHI_DOAN,
            PositionType::DOAN_TRUONG,
        ]);
    });
        // ===== Các Gate theo cấp =====
        Gate::define('is-doan-truong', fn (User $u) =>
            (int) $u->position_type_id === PositionType::DOAN_TRUONG
        );

        Gate::define('is-lien-chi', fn (User $u) =>
            (int) $u->position_type_id === PositionType::LIEN_CHI
        );

        Gate::define('is-chi-doan', fn (User $u) =>
            (int) $u->position_type_id === PositionType::CHI_DOAN
        );

        Gate::define('is-doan-vien', fn (User $u) =>
            (int) $u->position_type_id === PositionType::DOAN_VIEN
        );

        // Quản trị kỳ đánh giá: chỉ Đoàn trường
        Gate::define('manage-periods', fn (User $u) =>
            (int) $u->position_type_id === PositionType::DOAN_TRUONG
        );

        // Kích hoạt theo khoa: Đoàn trường + Liên chi
        Gate::define('activate-period', function (User $u, int $departmentId): bool {
            return in_array((int) $u->position_type_id, [PositionType::DOAN_TRUONG, PositionType::LIEN_CHI], true)
                && (int) $u->department_id === (int) $departmentId;
        });

        // Duyệt theo chi đoàn
        Gate::define('review-branch', function (User $u, ?int $branchId): bool {
            return in_array(
                    (int) $u->position_type_id,
                    [PositionType::DOAN_TRUONG, PositionType::LIEN_CHI, PositionType::CHI_DOAN],
                    true
                )
                && $branchId !== null
                && (int) $u->branch_id === (int) $branchId;
        });

        // Duyệt theo khoa
        Gate::define('approve-dept', function (User $u, ?int $deptId): bool {
            return in_array((int) $u->position_type_id, [PositionType::DOAN_TRUONG, PositionType::LIEN_CHI], true)
                && $deptId !== null
                && (int) $u->department_id === (int) $deptId;
        });
    }
}
