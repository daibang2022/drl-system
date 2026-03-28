<?php
// app/Models/AssessmentPeriod.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\CriteriaFramework;


class AssessmentPeriod extends Model
{
    protected $fillable = [
        'name',
        'semester',
        'academic_year',
        'framework_id',
        'department_id',
        'start_date',
        'end_date',
        'status',
        'description',
        'confirm_start',
        'confirm_end',
        'confirm_required',
        'created_by',
        'updated_by',
    ];
    protected static function booted()
    {
        // Giữ lại các hook khác (nếu có)

        static::saving(function (AssessmentPeriod $period) {
            // Nếu đã có framework_id thì giữ nguyên
            if (!empty($period->framework_id)) {
                return;
            }

            // Tìm khung theo năm học + học kỳ
            $frameworkId = CriteriaFramework::where('academic_year', $period->academic_year)
                ->where('semester', $period->semester)
                ->value('id');

            // Nếu tìm thấy thì tự gán
            if ($frameworkId) {
                $period->framework_id = $frameworkId;
            }
        });
    }
    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'confirm_start' => 'datetime',
        'confirm_end' => 'datetime',
        'confirm_required' => 'boolean',
    ];

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }
    public function notStarted(): bool
    {
        return $this->status === 'not_started';
    }

    // relationships (nếu có sẵn các model)
    public function framework()
    {
        return $this->belongsTo(CriteriaFramework::class, 'framework_id');
    }
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function studentSelfAssessments()
    {
        return $this->hasMany(StudentSelfAssessment::class);
    }
    public function assessmentResults()
    {
        return $this->hasMany(AssessmentResult::class);
    }
}
