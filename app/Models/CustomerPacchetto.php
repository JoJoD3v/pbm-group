<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPacchetto extends Model
{
    protected $table = 'customer_pacchetti';

    protected $fillable = [
        'customer_id',
        'pacchetto_id',
        'viaggi_acquistati',
        'prezzo_pagato',
        'data_acquisto',
        'note',
    ];

    protected $casts = [
        'data_acquisto' => 'date',
        'prezzo_pagato' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function pacchetto()
    {
        return $this->belongsTo(Pacchetto::class);
    }

    // Lavori scalati da questo acquisto
    public function works()
    {
        return $this->hasMany(Work::class);
    }

    // Viaggi consumati: i lavori annullati non contano, così il viaggio torna disponibile
    public function scopeWithUtilizzati($query)
    {
        return $query->withCount(['works as utilizzati' => fn ($q) => $q->where('status_lavoro', '!=', 'Lavoro Annullato')]);
    }

    public function getUtilizzatiAttribute($value): int
    {
        return $value ?? $this->works()->where('status_lavoro', '!=', 'Lavoro Annullato')->count();
    }

    public function getResiduoAttribute(): int
    {
        return max(0, $this->viaggi_acquistati - $this->utilizzati);
    }

    public function getLabelAttribute(): string
    {
        return $this->pacchetto->nome.' – '.$this->pacchetto->categoria_label
            .' – residuo '.$this->residuo.'/'.$this->viaggi_acquistati;
    }
}
