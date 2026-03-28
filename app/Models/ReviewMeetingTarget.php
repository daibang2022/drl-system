<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewMeetingTarget extends Model
{
    protected $table = 'review_meeting_targets'; // Fix pluralization

    protected $fillable = [
        'meeting_id',
        'user_id',
        'status',
        'final_score',
        'adjusted_score',
        'note'
    ];

    protected $casts = [
        'final_score' => 'decimal:2',
        'adjusted_score' => 'decimal:2',
    ];

    public function meeting()
    {
        return $this->belongsTo(ReviewMeeting::class, 'meeting_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
