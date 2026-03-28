<?php
// app/Models/StudentSelfAssessment.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentSelfAssessment extends Model
{
    protected $fillable = [
        'user_id',
        'assessment_period_id',
        'criteria_id',
        'gpa',
        'self_score',
        'chi_doan_score',
        'lien_chi_score',
        'doan_truong_score',
        'note',
        'return_note',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
        'approved_by',
        'approved_at',
        'approve_note',
        'final_approved_by',
        'final_approved_at',
        'final_note',
        'system_score',
        'system_explain',
        'computed_at',
        'submitted_at',
        'submitted_at',
        'evidence_file',
        'evidence_file_name',
        'quantity',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
        'final_approved_at' => 'datetime',
        'submitted_at' => 'datetime',
        'computed_at' => 'datetime',
        'system_explain' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function period()
    {
        return $this->belongsTo(AssessmentPeriod::class, 'assessment_period_id');
    }
    public function criteria()
    {
        return $this->belongsTo(Criteria::class, 'criteria_id');
    }
    public function evidences()
    {
        return $this->hasMany(EvidenceSubmission::class, 'assessment_id');
    }

    public function canEdit(): bool
    {
        return in_array($this->status, ['draft', 'submitted']);
    }
}
