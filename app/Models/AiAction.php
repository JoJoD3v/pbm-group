<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Audit delle scritture eseguite dall'agente IA (chi, cosa, valori prima/dopo). */
class AiAction extends Model
{
    protected $fillable = ['user_id', 'tool', 'input', 'before', 'after', 'success', 'error'];

    protected $casts = [
        'input' => 'array',
        'before' => 'array',
        'after' => 'array',
        'success' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
