<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewMeeting extends Model
{
    protected $fillable = [
        'period_id',
        'branch_id',
        'created_by',
        'status',
        'start_at',
        'end_at',
        'note',
        'google_meet_link',
        'google_event_id',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    public function period()
    {
        return $this->belongsTo(AssessmentPeriod::class, 'period_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function criteria()
    {
        return $this->hasMany(ReviewMeetingCriteria::class, 'meeting_id');
    }

    public function targets()
    {
        return $this->hasMany(ReviewMeetingTarget::class, 'meeting_id');
    }

    public function scores()
    {
        return $this->hasMany(ReviewMeetingScore::class, 'meeting_id');
    }
}
