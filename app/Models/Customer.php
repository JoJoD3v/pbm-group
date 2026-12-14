<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_type',
        'full_name',
        'codice_fiscale',
        'ragione_sociale',
        'partita_iva',
        'address',
        'phone',
        'email',
        'latitude_customer',
        'longitude_customer',
        'note',
    ];

    /** Regole di validazione per tipo cliente (fisica|giuridica). */
    public static function rules(?string $type): array
    {
        $common = [
            'customer_type' => 'required|in:fisica,giuridica',
            'address' => 'required|string|max:255',
            // NOT NULL nel DB: senza required si otteneva un errore 500 invece del messaggio di validazione
            'phone' => 'required|string|max:50',
            'email' => 'required|email|max:255',
            'latitude_customer' => 'nullable|numeric',
            'longitude_customer' => 'nullable|numeric',
        ];

        return $type == 'fisica'
            ? $common + [
                'full_name' => 'required|string|max:255',
                'codice_fiscale' => 'required|string|max:50',
            ]
            : $common + [
                'ragione_sociale' => 'required|string|max:255',
                'partita_iva' => 'required|string|max:50',
                'codice_fiscale' => 'nullable|string|max:50',
            ];
    }

    // Pacchetti viaggi acquistati
    public function pacchetti()
    {
        return $this->hasMany(CustomerPacchetto::class);
    }

    public function getDisplayNameAttribute(): ?string
    {
        return $this->customer_type === 'fisica' ? $this->full_name : $this->ragione_sociale;
    }
}
