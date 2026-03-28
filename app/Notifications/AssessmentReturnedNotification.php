<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\{User, AssessmentPeriod};

class AssessmentReturnedNotification extends Notification
{
    use Queueable;

    protected $student;
    protected $period;
    protected $reason;
    protected $levelName; // "Chi đoàn", "Liên chi", "Đoàn trường"

    public function __construct(User $student, AssessmentPeriod $period, ?string $reason, string $levelName)
    {
        $this->student = $student;
        $this->period = $period;
        $this->reason = $reason ?? 'Không có lý do cụ thể';
        $this->levelName = $levelName;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'assessment_returned',
            'message' => "Phiếu đánh giá của bạn đã bị trả về bởi {$this->levelName}. Lý do: {$this->reason}",
            'student_id' => $this->student->id,
            'period_id' => $this->period->id,
            'period_name' => "{$this->period->academic_year} - HK{$this->period->semester}",
            'action_url' => route('self.index', ['period' => $this->period->id]),
            'action_text' => 'Xem và sửa lại',
            'created_at' => now()->toDateTimeString(),
            'is_danger' => true, // Flag for red styling if UI supports it
        ];
    }
}
