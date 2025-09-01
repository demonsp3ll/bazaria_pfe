<?php


namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StatementClosed extends Notification
{
    use Queueable;

    public $statementId; public $amount; public $currency; public $url;

    public function __construct($statementId, $amount, $currency, $url)
    { $this->statementId=$statementId; $this->amount=$amount; $this->currency=$currency; $this->url=$url; }

    public function via($notifiable){ return ['database']; }

    public function toArray($notifiable)
    {
        return [
            'kind' => 'statement.closed',
            'statement_id' => $this->statementId,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'title' => 'Statement closed',
            'body'  => "Payout due: {$this->amount} {$this->currency}",
            'url'   => $this->url,
            'icon'  => 'file-text',
        ];
    }
}
