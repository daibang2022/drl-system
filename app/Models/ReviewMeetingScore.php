<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewMeetingScore extends Model
{
    protected $table = 'review_meeting_scores'; // Fix pluralization

    protected $fillable = [
        'meeting_id',
        'criterion_id',
        'scorer_id',
        'target_id',
        'score',
        'comment'
    ];

    protected $casts = [
        'score' => 'decimal:2',
    ];

    public function meeting()
    {
        return $this->belongsTo(ReviewMeeting::class, 'meeting_id');
    }

    public function criterion()
    {
        return $this->belongsTo(Criteria::class, 'criterion_id');
    }

    public function scorer()
    {
        return $this->belongsTo(User::class, 'scorer_id');
    }

    public function target()
    {
        return $this->belongsTo(User::class, 'target_id');
    }
}
