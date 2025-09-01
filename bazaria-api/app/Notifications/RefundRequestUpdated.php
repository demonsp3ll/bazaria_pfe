<?php


namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RefundRequestUpdated extends Notification
{
    use Queueable;

    public function __construct(
        public int $refundId,
        public string $status,
        public ?string $note,
        public string $link
    ) {}

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'kind'      => 'refund_request.updated',
            'title'     => "Refund request {$this->status}",
            'refund_id' => $this->refundId,
            'status'    => $this->status,
            'note'      => $this->note,
            'link'      => $this->link,
            'at'        => now()->toISOString(),
        ];
    }
}
