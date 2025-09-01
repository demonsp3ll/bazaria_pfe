<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $table = 'messages';

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'message',
        'attachments',
        'is_read',
        'read_at',

        'type',
        'visibility',
    ];

    protected $casts = [
        'attachments' => 'array',
        'is_read'     => 'boolean',
        'read_at'     => 'datetime',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
    ];

    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class, 'conversation_id'); }
    public function sender(): BelongsTo       { return $this->belongsTo(User::class, 'sender_id'); }
}
