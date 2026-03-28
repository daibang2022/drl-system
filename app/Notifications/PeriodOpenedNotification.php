<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\AssessmentPeriod;

class PeriodOpenedNotification extends Notification
{
    use Queueable;

    protected $period;

    public function __construct(AssessmentPeriod $period)
    {
        $this->period = $period;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'period_opened',
            'message' => "📢 Kỳ đánh giá {$this->period->academic_year} - HK{$this->period->semester} đã được mở. Vui lòng nộp phiếu tự đánh giá trước ngày " . $this->period->end_date->format('d/m/Y'),
            'period_id' => $this->period->id,
            'period_name' => "{$this->period->academic_year} - HK{$this->period->semester}",
            'start_date' => $this->period->start_date->format('d/m/Y'),
            'end_date' => $this->period->end_date->format('d/m/Y'),
            'action_url' => route('self.index', $this->period),
            'action_text' => 'Nộp phiếu ngay',
            'created_at' => now()->toDateTimeString(),
        ];
    }
}
