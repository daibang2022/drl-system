<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\{User, AssessmentPeriod};

class ChiDoanApprovedNotification extends Notification
{
    use Queueable;

    protected $student;
    protected $period;
    protected $direction; // 'up' or 'down'

    public function __construct(User $student, AssessmentPeriod $period, string $direction = 'up')
    {
        $this->student = $student;
        $this->period = $period;
        $this->direction = $direction;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        if ($this->direction === 'up') {
            // Notification for Liên chi
            return [
                'type' => 'chi_doan_approved',
                'message' => "Phiếu đánh giá của {$this->student->full_name} ({$this->student->student_code}) đã được Chi đoàn duyệt",
                'student_id' => $this->student->id,
                'student_name' => $this->student->full_name,
                'student_code' => $this->student->student_code,
                'period_id' => $this->period->id,
                'period_name' => "{$this->period->academic_year} - HK{$this->period->semester}",
                'action_url' => route('approve.show', [$this->period, $this->student]),
                'action_text' => 'Xem và duyệt',
                'created_at' => now()->toDateTimeString(),
            ];
        } else {
            // Notification for Student
            return [
                'type' => 'chi_doan_approved',
                'message' => "Phiếu tự đánh giá của bạn đã được Chi đoàn duyệt",
                'student_id' => $this->student->id,
                'period_id' => $this->period->id,
                'period_name' => "{$this->period->academic_year} - HK{$this->period->semester}",
                'action_url' => route('result.confirm.show', $this->period),
                'action_text' => 'Xem kết quả',
                'created_at' => now()->toDateTimeString(),
            ];
        }
    }
}
