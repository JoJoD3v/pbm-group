<?php

namespace Tests\Feature;

use App\Models\AiAction;
use App\Models\AiMessage;
use App\Models\Customer;
use App\Models\User;
use App\Models\Work;
use App\Models\Worker;
use App\Services\AiAgent\AgentTools;
use App\Services\AiAgent\AiAgent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class AiAgentTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['first_name' => 'T', 'last_name' => 'U', 'role' => $role]);
    }

    private function fixtures(): array
    {
        $customer = Customer::create(['customer_type' => 'fisica', 'full_name' => 'Mario Rossi', 'codice_fiscale' => 'RSSMRA', 'address' => 'Via Roma 1', 'phone' => '333', 'email' => 'm@r.it']);
        $worker = Worker::create(['id_worker' => 'W1', 'name_worker' => 'Luca', 'cognome_worker' => 'Bianchi', 'license_worker' => 'C', 'worker_email' => 'l@b.it']);
        $work = Work::create(['tipo_lavoro' => 'Trasporto', 'customer_id' => $customer->id, 'indirizzo_destinazione' => 'Via Milano 2', 'data_esecuzione' => now()]);

        return [$customer, $worker, $work];
    }

    /** Agente con risposte del modello scriptate, senza rete. */
    private function fakeAgent(array $responses): AiAgent
    {
        return new class(app(AgentTools::class), $responses) extends AiAgent
        {
            public array $sent = [];

            public function __construct(AgentTools $tools, private array $responses)
            {
                parent::__construct($tools);
            }

            protected function callModel(array $messages): array
            {
                $this->sent[] = $messages;

                return array_shift($this->responses);
            }
        };
    }

    public function test_sql_guard_blocks_writes_and_sensitive_tables(): void
    {
        $rejected = [
            'UPDATE works SET note = 1',
            'DELETE FROM works',
            'select 1; drop table works',
            'SELECT * FROM users',
            'select * from works -- x',
            'WITH x AS (SELECT 1) DELETE FROM works',
            'SELECT * FROM works FOR UPDATE',
            'SELECT * INTO OUTFILE \'/tmp/x\' FROM works',
            'SELECT table_name FROM information_schema.tables',
        ];
        foreach ($rejected as $sql) {
            try {
                AgentTools::guardSql($sql);
                $this->fail("Accettata: $sql");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        // Le parole chiave dentro stringhe letterali non bloccano
        $this->assertSame(
            "SELECT * FROM (SELECT * FROM customers WHERE ragione_sociale LIKE '%Update Srl%') AS agent_q LIMIT 200",
            AgentTools::guardSql("SELECT * FROM customers WHERE ragione_sociale LIKE '%Update Srl%';")
        );
    }

    public function test_query_db_returns_rows(): void
    {
        $this->fixtures();

        $json = json_decode(app(AgentTools::class)->query("SELECT COUNT(*) AS n FROM works WHERE tipo_lavoro = 'Trasporto'"), true);

        $this->assertSame(1, $json['righe']);
        $this->assertEquals(1, $json['dati'][0]['n']);
    }

    public function test_only_developers_can_open_agent(): void
    {
        $this->actingAs($this->user('amministratore'))->get(route('admin.ai-agent.index'))->assertRedirect('dashboard');
        $this->actingAs($this->user('sviluppatore'))->get(route('admin.ai-agent.index'))->assertOk();
        $this->actingAs($this->user('amministratore'))->postJson(route('admin.ai-agent.message'), ['message' => 'ciao'])->assertRedirect();
    }

    public function test_write_waits_for_confirmation_then_executes_and_logs(): void
    {
        [, $worker, $work] = $this->fixtures();
        $user = $this->user('sviluppatore');

        $agent = $this->fakeAgent([
            ['stop_reason' => 'tool_use', 'content' => [
                ['type' => 'text', 'text' => 'Assegno il lavoro.'],
                ['type' => 'tool_use', 'id' => 't1', 'name' => 'query_db', 'input' => ['sql' => 'SELECT id FROM workers']],
                ['type' => 'tool_use', 'id' => 't2', 'name' => 'assign_worker', 'input' => ['work_id' => $work->id, 'worker_id' => $worker->id]],
            ]],
            ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'Fatto.']]],
        ]);

        $out = $agent->send(AiAgent::emptyState(), 'assegna a Luca', $user->id);

        // Nulla scritto prima della conferma, anteprima leggibile
        $this->assertFalse($work->workers()->exists());
        $this->assertStringContainsString('Luca Bianchi', $out['pending'][0]);
        $this->assertStringContainsString('Mario Rossi', $out['pending'][0]);

        $out = $agent->resolve($out['state'], true, $user->id);

        $this->assertSame('Fatto.', $out['reply']);
        $this->assertTrue($work->workers()->whereKey($worker->id)->exists());
        $this->assertSame('Preso in Carico', $work->fresh()->status_lavoro);
        $this->assertSame(1, AiAction::where('tool', 'assign_worker')->where('success', true)->count());

        // Lettura e scrittura tornano al modello nello stesso messaggio utente
        $last = end($agent->sent);
        $results = end($last)['content'];
        $this->assertSame(['t1', 't2'], array_column($results, 'tool_use_id'));
        $this->assertNull($out['state']['pending']);
    }

    public function test_rejected_write_changes_nothing(): void
    {
        [, , $work] = $this->fixtures();
        $user = $this->user('sviluppatore');

        $agent = $this->fakeAgent([
            ['stop_reason' => 'tool_use', 'content' => [
                ['type' => 'tool_use', 'id' => 't1', 'name' => 'update_work_status', 'input' => ['work_id' => $work->id, 'status_lavoro' => 'Lavoro Annullato']],
            ]],
            ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'Ok, annullato.']]],
        ]);

        $out = $agent->send(AiAgent::emptyState(), 'annulla il lavoro', $user->id);
        $agent->resolve($out['state'], false, $user->id);

        $this->assertSame('In Sospeso', $work->fresh()->status_lavoro);
        $this->assertSame(0, AiAction::count());
        $this->assertTrue(end($agent->sent)[2]['content'][0]['is_error']);
    }

    public function test_failed_validation_is_reported_to_model(): void
    {
        $user = $this->user('sviluppatore');

        $result = app(AgentTools::class)->write('create_customer', ['customer_type' => 'fisica', 'address' => 'Via X'], $user->id);

        $this->assertTrue($result['is_error']);
        $this->assertStringContainsString('full_name', $result['content']);
        $this->assertSame(0, Customer::count());
        $this->assertSame(1, AiAction::where('success', false)->count());
    }

    public function test_web_controllers_still_work_after_refactor(): void
    {
        [$customer, $worker] = $this->fixtures();
        $this->actingAs($this->user('sviluppatore'));

        $this->post(route('works.store'), [
            'tipo_lavoro' => 'Smaltimento',
            'customer_id' => $customer->id,
            'nome_destinazione' => 'libero',
            'indirizzo_destinazione' => 'Via Discarica 3',
            'materiale_option' => 'libero',
            'materiale_libero' => 'Inerti',
            'data_esecuzione' => '2026-12-11 09:00',
        ])->assertRedirect(route('works.index'));

        $work = Work::where('tipo_lavoro', 'Smaltimento')->firstOrFail();
        $this->assertSame('Inerti', $work->materiale);

        $this->post(route('work.assignments.store'), ['work_id' => $work->id, 'worker_id' => $worker->id])
            ->assertSessionHas('success');
        $this->post(route('work.assignments.store'), ['work_id' => $work->id, 'worker_id' => $worker->id])
            ->assertSessionHas('error', 'Questo lavoro è già assegnato a un lavoratore.');
        $this->assertSame('Preso in Carico', $work->fresh()->status_lavoro);
    }

    public function test_conversation_is_logged_and_visible_in_history(): void
    {
        $dev = $this->user('sviluppatore');
        $this->app->instance(AiAgent::class, $this->fakeAgent([
            ['stop_reason' => 'tool_use', 'content' => [['type' => 'tool_use', 'id' => 't1', 'name' => 'query_db', 'input' => ['sql' => 'SELECT COUNT(*) AS n FROM works']]]],
            ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'Ci sono 0 lavori.']]],
            ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'Prego!']]],
        ]));

        $this->actingAs($dev)->postJson(route('admin.ai-agent.message'), ['message' => 'Quanti lavori?'])->assertOk();
        $this->actingAs($dev)->postJson(route('admin.ai-agent.message'), ['message' => 'Grazie'])->assertOk();

        $msgs = AiMessage::orderBy('id')->get();
        $this->assertCount(2, $msgs);
        $this->assertSame($msgs[0]->conversation_id, $msgs[1]->conversation_id);
        $this->assertSame('Ci sono 0 lavori.', $msgs[0]->reply);
        $this->assertSame('SELECT COUNT(*) AS n FROM works', $msgs[0]->tools[0]['input']['sql']);
        $this->assertNull($msgs[1]->tools);

        $this->actingAs($dev)->get(route('admin.ai-agent.history'))->assertOk()->assertSee('Quanti lavori?');
        $this->actingAs($dev)->get(route('admin.ai-agent.conversation', $msgs[0]->conversation_id))
            ->assertOk()->assertSee('Ci sono 0 lavori.')->assertSee('SELECT COUNT(*) AS n FROM works');
        $this->actingAs($this->user('amministratore'))->get(route('admin.ai-agent.history'))->assertRedirect();
    }
}
