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
