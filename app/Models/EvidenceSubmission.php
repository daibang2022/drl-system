<?php

// app/Models/EvidenceSubmission.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvidenceSubmission extends Model
{
    protected $fillable = [
        'assessment_id','user_id','assessment_period_id','criteria_id',
        'file_url','file_name','file_type','file_size','checksum',
        'description','is_primary','status',
        'reviewed_by','reviewed_at','reviewer_note','submitted_at',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'reviewed_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function assessment(){ return $this->belongsTo(StudentSelfAssessment::class, 'assessment_id'); }
    public function user(){ return $this->belongsTo(User::class); }
}
