<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pacchetto extends Model
{
    public const CATEGORIE = [
        'calcinaccio' => 'Trasporto smaltimento calcinaccio',
        'rifiuto_speciale' => 'Trasporto smaltimento rifiuto speciale',
    ];

    protected $table = 'pacchetti';

    protected $fillable = [
        'nome',
        'categoria',
        'numero_viaggi',
        'prezzo',
        'note',
    ];

    protected $casts = [
        'prezzo' => 'decimal:2',
    ];

    // Acquisti del pacchetto da parte dei clienti
    public function acquisti()
    {
        return $this->hasMany(CustomerPacchetto::class);
    }

    public function getCategoriaLabelAttribute(): string
    {
        return self::CATEGORIE[$this->categoria] ?? $this->categoria;
    }
}
