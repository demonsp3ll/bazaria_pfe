<?php


namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ConversationMessageAdded extends Notification
{
    use Queueable;

    public $conversationId;
    public $fromUserId;
    public $preview;
    public $url;

    public function __construct($conversationId, $fromUserId, $preview, $url)
    {
        $this->conversationId = $conversationId;
        $this->fromUserId = $fromUserId;
        $this->preview = $preview;
        $this->url = $url;
    }

    public function via($notifiable) { return ['database']; }

    public function toArray($notifiable)
    {
        return [
            'kind' => 'conversation.message',
            'conversation_id' => $this->conversationId,
            'from_user_id' => $this->fromUserId,
            'title' => 'New message',
            'body'  => $this->preview,
            'url'   => $this->url,
            'icon'  => 'message-square',
        ];
    }
}
