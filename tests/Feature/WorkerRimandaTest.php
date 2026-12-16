<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Work;
use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkerRimandaTest extends TestCase
{
    use RefreshDatabase;

    private function rimanda(string $data): Carbon
    {
        $user = User::factory()->create(['first_name' => 'L', 'last_name' => 'B', 'role' => 'dipendente', 'email' => 'l@b.it']);
        $worker = Worker::create(['id_worker' => 'W1', 'name_worker' => 'Luca', 'cognome_worker' => 'Bianchi', 'license_worker' => 'C', 'worker_email' => 'l@b.it']);
        $work = Work::create(['tipo_lavoro' => 'Trasporto', 'indirizzo_destinazione' => 'Via Milano 2', 'data_esecuzione' => $data, 'status_lavoro' => 'Preso in Carico']);
        $work->workers()->attach($worker->id);

        $this->actingAs($user)->post(route('worker.jobs.rimanda', $work->id))
            ->assertRedirect(route('worker.jobs.show', $work->id));

        return Carbon::parse($work->fresh()->data_esecuzione);
    }

    public function test_feriale_va_al_giorno_dopo(): void
    {
        $this->assertSame('2026-12-17 09:30', $this->rimanda('2026-12-16 09:30')->format('Y-m-d H:i')); // mer -> gio
    }

    public function test_sabato_va_a_lunedi(): void
    {
        $this->assertSame('2026-12-21 09:30', $this->rimanda('2026-12-19 09:30')->format('Y-m-d H:i')); // sab -> lun
    }

    public function test_lavoro_iniziato_non_piu_accettato(): void
    {
        $user = User::factory()->create(['first_name' => 'L', 'last_name' => 'B', 'role' => 'dipendente', 'email' => 'l@b.it']);
        Worker::create(['id_worker' => 'W1', 'name_worker' => 'Luca', 'cognome_worker' => 'Bianchi', 'license_worker' => 'C', 'worker_email' => 'l@b.it']);
        $work = Work::create(['tipo_lavoro' => 'Trasporto', 'indirizzo_destinazione' => 'X', 'data_esecuzione' => now()]);

        $this->actingAs($user)->post(route('worker.jobs.status', $work->id), ['status_lavoro' => 'Lavoro Iniziato'])
            ->assertSessionHasErrors('status_lavoro');
    }
}
