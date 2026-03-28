<?php

// app/Policies/EvidenceSubmissionPolicy.php
namespace App\Policies;

use App\Models\EvidenceSubmission;
use App\Models\StudentSelfAssessment;
use App\Models\User;

class EvidenceSubmissionPolicy
{
    public function create(User $user, StudentSelfAssessment $ass): bool
    {
        return $ass->user_id === $user->id && $ass->canEdit();
    }

    public function delete(User $user, EvidenceSubmission $evi): bool
    {
        // chỉ xóa khi minh chứng thuộc về user và assessment còn được sửa
        return $evi->user_id === $user->id
            && in_array(optional($evi->assessment)->status, ['draft','submitted']);
    }
}
