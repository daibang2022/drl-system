<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\{User, AssessmentPeriod};

class DoanTruongFinalizedNotification extends Notification
{
    use Queueable;

    protected $student;
    protected $period;
    protected $finalScore;
    protected $classification;

    public function __construct(User $student, AssessmentPeriod $period, $finalScore = null, $classification = null)
    {
        $this->student = $student;
        $this->period = $period;
        $this->finalScore = $finalScore;
        $this->classification = $classification;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        $message = "Phiếu đánh giá của {$this->student->full_name} ({$this->student->student_code}) đã được duyệt cuối cùng";

        if ($this->finalScore) {
            $message .= " - Điểm: {$this->finalScore}";
        }

        if ($this->classification) {
            $message .= " - Xếp loại: {$this->classification}";
        }

        return [
            'type' => 'doan_truong_finalized',
            'message' => $message,
            'student_id' => $this->student->id,
            'student_name' => $this->student->full_name,
            'student_code' => $this->student->student_code,
            'period_id' => $this->period->id,
            'period_name' => "{$this->period->academic_year} - HK{$this->period->semester}",
            'final_score' => $this->finalScore,
            'classification' => $this->classification,
            'action_url' => route('result.confirm.show', $this->period),
            'action_text' => 'Xem kết quả',
            'created_at' => now()->toDateTimeString(),
        ];
    }
}
