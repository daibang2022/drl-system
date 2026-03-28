<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\{User, AssessmentPeriod};

class AssessmentSubmittedNotification extends Notification
{
    use Queueable;

    protected $student;
    protected $period;

    public function __construct(User $student, AssessmentPeriod $period)
    {
        $this->student = $student;
        $this->period = $period;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'assessment_submitted',
            'message' => "Đoàn viên {$this->student->full_name} ({$this->student->student_code}) đã nộp phiếu tự đánh giá",
            'student_id' => $this->student->id,
            'student_name' => $this->student->full_name,
            'student_code' => $this->student->student_code,
            'period_id' => $this->period->id,
            'period_name' => "{$this->period->academic_year} - HK{$this->period->semester}",
            'action_url' => route('review.show', [$this->period, $this->student]),
            'action_text' => 'Xem và duyệt',
            'created_at' => now()->toDateTimeString(),
        ];
    }
}
