<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\{User, AssessmentPeriod, AssessmentResult};

class ResultDisagreedNotification extends Notification
{
    use Queueable;

    protected $student;
    protected $period;
    protected $result;
    protected $note;

    public function __construct(User $student, AssessmentPeriod $period, AssessmentResult $result, $note = null)
    {
        $this->student = $student;
        $this->period = $period;
        $this->result = $result;
        $this->note = $note;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'result_disagreed',
            'message' => "⚠️ {$this->student->full_name} ({$this->student->student_code}) không đồng ý với kết quả đánh giá",
            'student_id' => $this->student->id,
            'student_name' => $this->student->full_name,
            'student_code' => $this->student->student_code,
            'period_id' => $this->period->id,
            'period_name' => "{$this->period->academic_year} - HK{$this->period->semester}",
            'result_id' => $this->result->id,
            'classification' => $this->result->classification,
            'final_total' => $this->result->final_total,
            'student_note' => $this->note,
            'action_url' => route('review.show', ['period' => $this->period->id, 'user' => $this->student->id]),
            'action_text' => 'Xem chi tiết',
            'created_at' => now()->toDateTimeString(),
        ];
    }
}
