<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewMeetingCriteria extends Model
{
    protected $table = 'review_meeting_criteria'; // Fix pluralization

    protected $fillable = [
        'meeting_id',
        'criteria_id',
        'max_score'
    ];

    public function meeting()
    {
        return $this->belongsTo(ReviewMeeting::class, 'meeting_id');
    }

    public function criteria()
    {
        return $this->belongsTo(Criteria::class, 'criteria_id');
    }
}
