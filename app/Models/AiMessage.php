<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Storico conversazioni con Teppy: un record per ogni richiesta (domanda o conferma) e relativa risposta. */
class AiMessage extends Model
{
    public const RETENTION_DAYS = 90;

    protected $fillable = ['user_id', 'conversation_id', 'kind', 'input', 'reply', 'tools', 'pending', 'error'];

    protected $casts = [
        'tools' => 'array',
        'pending' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
