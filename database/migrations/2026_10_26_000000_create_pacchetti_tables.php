<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pacchetti viaggi prepagati: catalogo, acquisti dei clienti e collegamento ai lavori scalati.
     */
    public function up(): void
    {
        Schema::create('pacchetti', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('categoria');
            $table->unsignedInteger('numero_viaggi');
            $table->decimal('prezzo', 10, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_pacchetti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('pacchetto_id')->constrained('pacchetti')->restrictOnDelete();
            $table->unsignedInteger('viaggi_acquistati');
            $table->decimal('prezzo_pagato', 10, 2)->default(0);
            $table->date('data_acquisto');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::table('works', function (Blueprint $table) {
            $table->foreignId('customer_pacchetto_id')->nullable()->after('appaltatore_id')
                ->constrained('customer_pacchetti')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_pacchetto_id');
        });

        Schema::dropIfExists('customer_pacchetti');
        Schema::dropIfExists('pacchetti');
    }
};
