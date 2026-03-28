<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\{User, AssessmentPeriod};

class LienChiApprovedNotification extends Notification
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
            // Notification for Đoàn trường
            return [
                'type' => 'lien_chi_approved',
                'message' => "Phiếu đánh giá của {$this->student->full_name} ({$this->student->student_code}) đã được Liên chi duyệt",
                'student_id' => $this->student->id,
                'student_name' => $this->student->full_name,
                'student_code' => $this->student->student_code,
                'period_id' => $this->period->id,
                'period_name' => "{$this->period->academic_year} - HK{$this->period->semester}",
                'action_url' => route('final.show', [$this->period, $this->student]),
                'action_text' => 'Xem và duyệt cuối',
                'created_at' => now()->toDateTimeString(),
            ];
        } else {
            // Notification for Chi đoàn and Student
            return [
                'type' => 'lien_chi_approved',
                'message' => "Phiếu đánh giá của {$this->student->full_name} đã được Liên chi duyệt",
                'student_id' => $this->student->id,
                'student_name' => $this->student->full_name,
                'period_id' => $this->period->id,
                'period_name' => "{$this->period->academic_year} - HK{$this->period->semester}",
                'action_url' => route('result.confirm.show', $this->period),
                'action_text' => 'Xem kết quả',
                'created_at' => now()->toDateTimeString(),
            ];
        }
    }
}
