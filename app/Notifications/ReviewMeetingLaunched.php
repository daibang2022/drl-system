<?php

namespace App\Notifications;

use App\Models\ReviewMeeting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReviewMeetingLaunched extends Notification
{
    use Queueable;

    public $reviewMeeting;

    /**
     * Create a new notification instance.
     */
    public function __construct(ReviewMeeting $reviewMeeting)
    {
        $this->reviewMeeting = $reviewMeeting;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'review_meeting_launched',
            'meeting_id' => $this->reviewMeeting->id,
            'period_name' => $this->reviewMeeting->period->name ?? 'N/A',
            'message' => '🎓 Phiên họp xét online đã được phát động! Vui lòng vào chấm điểm.',
            'url' => url('/review-meetings/' . $this->reviewMeeting->id . '/score'),
            'created_at' => now()->format('d/m/Y H:i')
        ];
    }
}
