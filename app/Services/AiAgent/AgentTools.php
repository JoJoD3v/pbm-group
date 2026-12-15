<?php

namespace App\Services\AiAgent;

use App\Models\AiAction;
use App\Models\Customer;
use App\Models\Work;
use App\Models\Worker;
use App\Services\WorkService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Tool a disposizione dell'agente.
 * Lettura: una sola query SELECT controllata. Scrittura: operazioni tipizzate che passano da
 * WorkService / regole dei model, eseguite solo dopo conferma dell'utente. Nessuna cancellazione.
 */
class AgentTools
{
    /** Tabelle mai leggibili dall'agente (credenziali, sessioni, infrastruttura). */
    public const BLOCKED_TABLES = [
        'users', 'sessions', 'password_reset_tokens', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs', 'migrations',
        'credit_cards', 'ai_actions', 'ai_messages',
    ];

    public const MAX_ROWS = 200;

    private const MAX_RESULT_CHARS = 30000;

    private const WORK_EDITABLE = [
        'data_esecuzione', 'indirizzo_partenza', 'indirizzo_destinazione',
        'costo_lavoro', 'modalita_pagamento', 'note',
    ];

    private const CUSTOMER_FIELDS = [
        'customer_type', 'full_name', 'codice_fiscale', 'ragione_sociale', 'partita_iva',
        'address', 'phone', 'email', 'latitude_customer', 'longitude_customer', 'note',
    ];

    public function __construct(private WorkService $works) {}

    public function isWrite(string $name): bool
    {
        return $name !== 'query_db';
    }

    // ---------------------------------------------------------------- lettura

    /** Esegue query_db. Restituisce JSON delle righe o lancia InvalidArgumentException. */
    public function query(string $sql): string
    {
        $wrapped = self::guardSql($sql);
        $connName = config('services.anthropic.db_connection') ?: null;
        $conn = DB::connection($connName);
        $mysql = in_array($conn->getDriverName(), ['mysql', 'mariadb']);

        // Su MySQL il controllo vero sono i GRANT dell'utente read-only: senza, niente letture
        if ($mysql && $connName === null) {
            throw new InvalidArgumentException('Lettura DB disabilitata: configura AI_AGENT_DB_CONNECTION=mysql_readonly.');
        }

        if ($mysql) {
            // Difesa in profondità oltre all'utente MySQL in sola lettura
            $conn->unprepared('SET SESSION MAX_EXECUTION_TIME=5000');
            $conn->unprepared('START TRANSACTION READ ONLY');
        }
        try {
            $rows = $conn->select($wrapped);
        } finally {
            if ($mysql) {
                $conn->unprepared('ROLLBACK');
            }
        }

        $json = json_encode(['righe' => count($rows), 'dati' => $rows], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if (strlen($json) > self::MAX_RESULT_CHARS) {
            $json = substr($json, 0, self::MAX_RESULT_CHARS).'… [troncato: restringi la query o seleziona meno colonne]';
        }

        return $json;
    }

    /**
     * Accetta una sola SELECT/WITH senza commenti, parole chiave di scrittura o tabelle bloccate.
     * Restituisce la query racchiusa con LIMIT. Il controllo vero resta l'utente DB in sola lettura.
     */
    public static function guardSql(string $sql): string
    {
        $sql = rtrim(trim($sql), "; \n\r\t");
        // Le stringhe letterali non contano per i controlli (es. un cliente chiamato "Update Srl")
        $scan = preg_replace("/'(?:[^'\\\\]|\\\\.|'')*'/s", "''", $sql);

        $fail = fn (string $why) => throw new InvalidArgumentException("Query rifiutata: $why");

        if ($sql === '') {
            $fail('vuota.');
        }
        // Le regole di escape dei letterali cambiano tra driver/sql_mode: niente backslash
        if (str_contains($sql, '\\')) {
            $fail('backslash non ammesso.');
        }
        // Doppi apici/backtick confondono la scansione dei letterali: stringhe solo con apici singoli
        if (strpbrk($sql, '"`') !== false) {
            $fail('usa apici singoli per le stringhe e nomi di tabella/colonna senza virgolette.');
        }
        if (! preg_match('/^(select|with)\b/i', $scan)) {
            $fail('sono ammesse solo SELECT (o WITH ... SELECT).');
        }
        if (str_contains($scan, ';')) {
            $fail('una sola istruzione per volta.');
        }
        if (preg_match('/--|\/\*|#/', $scan)) {
            $fail('commenti non ammessi.');
        }
        if (preg_match('/\b(insert|update|delete|drop|alter|create|truncate|replace\s+into|grant|revoke|rename|into|outfile|dumpfile|load_file|sleep|benchmark|lock|unlock|handler|call|execute|prepare|set|for\s+update|share\s+mode)\b/i', $scan, $m)) {
            $fail("parola chiave non ammessa ({$m[1]}).");
        }
        if (preg_match('/\b(information_schema|performance_schema|mysql|sys|sqlite_master)\b/i', $scan)) {
            $fail('schemi di sistema non ammessi.');
        }
        if (preg_match('/\b('.implode('|', self::BLOCKED_TABLES).')\b/i', $scan, $m)) {
            $fail("tabella non accessibile ({$m[1]}).");
        }

        return 'SELECT * FROM ('.$sql.') AS agent_q LIMIT '.self::MAX_ROWS;
    }

    /** Schema delle tabelle leggibili, per il system prompt. */
    public function schemaDescription(): string
    {
        $lines = [];
        foreach (Schema::getTables() as $table) {
            $name = $table['name'];
            if (in_array($name, self::BLOCKED_TABLES)) {
                continue;
            }
            $cols = array_map(
                fn ($c) => $c['name'].' '.$c['type_name'].($c['nullable'] ? '?' : ''),
                Schema::getColumns($name)
            );
            $lines[] = $name.'('.implode(', ', $cols).')';
        }
        sort($lines);

        return implode("\n", $lines);
    }

    // -------------------------------------------------------------- scrittura

    /** Testo leggibile di cosa farà la scrittura, mostrato all'utente prima della conferma. */
    public function preview(string $name, array $in): string
    {
        $rows = fn (array $data) => collect($data)
            ->reject(fn ($v) => $v === null || $v === '' || $v === [])
            ->map(fn ($v, $k) => "• $k: ".(is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v))
            ->implode("\n");

        return match ($name) {
            'create_work' => 'Crea lavoro '.($in['tipo_lavoro'] ?? '?').' per '.$this->customerLabel($in['customer_id'] ?? null)."\n"
                .$rows(collect($in)->except(['tipo_lavoro', 'customer_id'])->all()),
            'create_servizi_work' => 'Crea lavoro Servizi per '
                .(! empty($in['customer_id']) ? $this->customerLabel($in['customer_id']) : 'appaltatore #'.($in['appaltatore_id'] ?? '?'))."\n"
                .$rows(collect($in)->except(['customer_id', 'appaltatore_id'])->all()),
            'update_work' => 'Modifica '.$this->workLabel($in['work_id'] ?? null)."\n"
                .$this->diff(Work::find($in['work_id'] ?? null), collect($in)->only(self::WORK_EDITABLE)->all()),
            'update_work_status' => 'Cambia stato di '.$this->workLabel($in['work_id'] ?? null)
                .': «'.(Work::find($in['work_id'] ?? null)?->status_lavoro ?? '?').'» → «'.($in['status_lavoro'] ?? '?').'»',
            'assign_worker' => 'Assegna '.$this->workLabel($in['work_id'] ?? null).' a '.$this->workerLabel($in['worker_id'] ?? null),
            'unassign_worker' => 'Togli '.$this->workerLabel($in['worker_id'] ?? null).' da '.$this->workLabel($in['work_id'] ?? null),
            'create_customer' => "Crea cliente\n".$rows(collect($in)->only(self::CUSTOMER_FIELDS)->all()),
            'update_customer' => 'Modifica cliente '.$this->customerLabel($in['customer_id'] ?? null)."\n"
                .$this->diff(Customer::find($in['customer_id'] ?? null), collect($in)->only(self::CUSTOMER_FIELDS)->all()),
            default => "Operazione sconosciuta: $name",
        };
    }

    /**
     * Esegue una scrittura confermata e la registra in ai_actions.
     *
     * @return array{content: string, is_error: bool}
     */
    public function write(string $name, array $in, int $userId): array
    {
        $before = null;
        $after = null;

        try {
            [$before, $after] = DB::transaction(fn () => $this->doWrite($name, $in));
            $result = ['content' => json_encode(['ok' => true, 'record' => $after], JSON_UNESCAPED_UNICODE), 'is_error' => false];
        } catch (ValidationException $e) {
            $result = ['content' => 'Errore di validazione: '.json_encode($e->errors(), JSON_UNESCAPED_UNICODE), 'is_error' => true];
        } catch (InvalidArgumentException $e) {
            $result = ['content' => $e->getMessage(), 'is_error' => true];
        } catch (\Throwable $e) {
            report($e);
            $result = ['content' => 'Errore imprevisto durante il salvataggio, nessuna modifica applicata.', 'is_error' => true];
        }

        AiAction::create([
            'user_id' => $userId,
            'tool' => $name,
            'input' => $in,
            'before' => $before,
            'after' => $after,
            'success' => ! $result['is_error'],
            'error' => $result['is_error'] ? $result['content'] : null,
        ]);

        return $result;
    }

    /** @return array{0: ?array, 1: ?array} valori prima/dopo */
    private function doWrite(string $name, array $in): array
    {
        switch ($name) {
            case 'create_work':
                if (($in['tipo_lavoro'] ?? null) === 'Servizi') {
                    throw new InvalidArgumentException('Per i lavori Servizi usa create_servizi_work.');
                }

                return [null, $this->works->create($in)->fresh()->toArray()];

            case 'create_servizi_work':
                return [null, $this->works->createServizi($in)->fresh()->load('servizi')->toArray()];

            case 'update_work':
                $work = $this->findOrFail(Work::class, $in['work_id'] ?? null);
                $data = collect($in)->only(self::WORK_EDITABLE)->all();
                Validator::make($data, [
                    'data_esecuzione' => 'nullable|date',
                    'indirizzo_partenza' => 'nullable|string|max:255',
                    'indirizzo_destinazione' => 'nullable|string|max:255',
                    'costo_lavoro' => 'nullable|numeric|min:0',
                    'modalita_pagamento' => 'nullable|string|max:255',
                    'note' => 'nullable|string',
                ])->validate();
                if (array_key_exists('data_esecuzione', $data)) {
                    $data['data_esecuzione'] = $this->works->dataEsecuzione($data);
                }
                if ($work->customer_pacchetto_id && array_key_exists('costo_lavoro', $data)) {
                    throw new InvalidArgumentException('Il costo di un lavoro scalato da un pacchetto non si modifica.');
                }
                $before = $work->toArray();
                $work->update($data);

                return [$before, $work->fresh()->toArray()];

            case 'update_work_status':
                $work = $this->findOrFail(Work::class, $in['work_id'] ?? null);
                $before = $work->toArray();
                $this->works->updateStatus($work, (string) ($in['status_lavoro'] ?? ''));

                return [$before, $work->fresh()->toArray()];

            case 'assign_worker':
            case 'unassign_worker':
                $work = $this->findOrFail(Work::class, $in['work_id'] ?? null);
                $worker = $this->findOrFail(Worker::class, $in['worker_id'] ?? null);
                $before = $work->load('workers:id')->toArray();
                $name === 'assign_worker' ? $this->works->assign($work, $worker) : $this->works->unassign($work, $worker);

                return [$before, $work->fresh()->load('workers:id')->toArray()];

            case 'create_customer':
                $data = collect($in)->only(self::CUSTOMER_FIELDS)->all();
                Validator::make($data, Customer::rules($data['customer_type'] ?? null))->validate();

                return [null, Customer::create($data)->fresh()->toArray()];

            case 'update_customer':
                $customer = $this->findOrFail(Customer::class, $in['customer_id'] ?? null);
                $data = array_merge($customer->only(self::CUSTOMER_FIELDS), collect($in)->only(self::CUSTOMER_FIELDS)->all());
                Validator::make($data, Customer::rules($data['customer_type'] ?? null))->validate();
                $before = $customer->toArray();
                $customer->update($data);

                return [$before, $customer->fresh()->toArray()];
        }

        throw new InvalidArgumentException("Tool sconosciuto: $name");
    }

    private function findOrFail(string $model, $id)
    {
        return $model::find($id) ?? throw new InvalidArgumentException(class_basename($model)." #$id non trovato.");
    }

    private function diff(?object $model, array $changes): string
    {
        if (! $model) {
            return '• record non trovato';
        }

        return collect($changes)
            ->map(fn ($new, $k) => "• $k: «".($model->getRawOriginal($k) ?? '—').'» → «'.($new ?? '—').'»')
            ->implode("\n") ?: '• nessun campo modificabile indicato';
    }

    private function customerLabel($id): string
    {
        $c = Customer::find($id);

        return $c ? "«{$c->display_name}» (#{$c->id})" : "cliente #$id (non trovato)";
    }

    private function workerLabel($id): string
    {
        $w = Worker::find($id);

        return $w ? "«{$w->full_name}» (#{$w->id})" : "dipendente #$id (non trovato)";
    }

    private function workLabel($id): string
    {
        $w = Work::with('customer')->find($id);
        if (! $w) {
            return "lavoro #$id (non trovato)";
        }

        return "lavoro #{$w->id} {$w->tipo_lavoro} – ".($w->customer?->display_name ?? 'appaltatore')
            .' – '.($w->data_esecuzione?->format('d/m/Y H:i') ?? 'senza data');
    }

    // ------------------------------------------------------------ definizioni

    public function definitions(): array
    {
        $str = ['type' => 'string'];
        $num = ['type' => 'number'];
        $int = ['type' => 'integer'];
        $date = ['type' => 'string', 'description' => 'Formato YYYY-MM-DD HH:MM'];
        $pagamento = ['type' => 'string', 'enum' => ['Contanti', 'Bonifico', 'Assegno', 'Carta di Credito', 'Altro']];
        $obj = fn (array $props, array $required) => ['type' => 'object', 'properties' => $props, 'required' => $required];

        return [
            [
                'name' => 'query_db',
                'description' => 'Esegue UNA query SELECT (MySQL) sul database del gestionale e restituisce le righe in JSON (max '.self::MAX_ROWS.'). '
                    .'Usala per rispondere a qualsiasi domanda sui dati e per trovare gli ID prima di una scrittura. '
                    .'Niente commenti né più istruzioni. Stringhe solo tra apici singoli; niente doppi apici, backtick o backslash. Se servono molte righe, aggrega (COUNT, SUM, GROUP BY).',
                'inputSchema' => $obj(['sql' => $str], ['sql']),
            ],
            [
                'name' => 'create_work',
                'description' => 'Crea un lavoro di tipo Trasporto o Smaltimento (per Servizi usa create_servizi_work). '
                    .'nome_partenza/nome_destinazione indicano la fonte dell\'indirizzo: "cliente" (indirizzo del cliente), "cantiere" (warehouses, passa warehouse_id), '
                    .'"deposito" (discarica, solo destinazione, passa deposit_id), "libero". In ogni caso compila indirizzo_* e, se note, latitude_*/longitude_* copiandoli dal record scelto. '
                    .'Materiale: materiale_option "registrato" con material_id, oppure "libero" con materiale_libero. '
                    .'customer_pacchetto_id solo se il cliente vuole scalare un viaggio da un suo pacchetto (il costo diventa 0).',
                'inputSchema' => $obj([
                    'tipo_lavoro' => ['type' => 'string', 'enum' => ['Trasporto', 'Smaltimento']],
                    'customer_id' => $int,
                    'data_esecuzione' => $date,
                    'nome_partenza' => ['type' => 'string', 'enum' => ['cliente', 'cantiere', 'libero']],
                    'indirizzo_partenza' => $str,
                    'latitude_partenza' => $num,
                    'longitude_partenza' => $num,
                    'nome_destinazione' => ['type' => 'string', 'enum' => ['cliente', 'cantiere', 'deposito', 'libero']],
                    'indirizzo_destinazione' => $str,
                    'latitude_destinazione' => $num,
                    'longitude_destinazione' => $num,
                    'warehouse_id' => $int,
                    'deposit_id' => $int,
                    'materiale_option' => ['type' => 'string', 'enum' => ['registrato', 'libero']],
                    'material_id' => $int,
                    'materiale_libero' => $str,
                    'prezzo_materiale' => $num,
                    'quantita_materiale' => $num,
                    'iva_applicata' => ['type' => 'boolean'],
                    'costo_lavoro' => $num,
                    'modalita_pagamento' => $pagamento,
                    'customer_pacchetto_id' => $int,
                    'note' => $str,
                ], ['tipo_lavoro', 'customer_id', 'nome_destinazione', 'indirizzo_destinazione']),
            ],
            [
                'name' => 'create_servizi_work',
                'description' => 'Crea un lavoro di tipo Servizi con una o più righe servizio (tabella services). '
                    .'Indica customer_id OPPURE appaltatore_id, non entrambi. Il costo totale è calcolato dai prezzi dei servizi (+22% se iva_applicata) più costo_lavoro manuale.',
                'inputSchema' => $obj([
                    'customer_id' => $int,
                    'appaltatore_id' => $int,
                    'data_esecuzione' => $date,
                    'indirizzo_partenza' => $str,
                    'indirizzo_destinazione' => $str,
                    'costo_lavoro' => $num,
                    'modalita_pagamento' => $pagamento,
                    'note' => $str,
                    'servizi' => ['type' => 'array', 'items' => $obj([
                        'service_id' => $int,
                        'quantita' => $int,
                        'iva_applicata' => ['type' => 'boolean'],
                    ], ['service_id', 'quantita'])],
                ], ['servizi']),
            ],
            [
                'name' => 'update_work',
                'description' => 'Modifica campi di un lavoro esistente. Passa solo i campi da cambiare. '
                    .'Cliente, materiale, pacchetto e tipo di partenza/destinazione (cliente/cantiere/deposito) non si cambiano da qui: va fatto dal gestionale. Per lo stato usa update_work_status, per il dipendente assign_worker/unassign_worker.',
                'inputSchema' => $obj([
                    'work_id' => $int,
                    'data_esecuzione' => $date,
                    'indirizzo_partenza' => $str,
                    'indirizzo_destinazione' => $str,
                    'costo_lavoro' => $num,
                    'modalita_pagamento' => $pagamento,
                    'note' => $str,
                ], ['work_id']),
            ],
            [
                'name' => 'update_work_status',
                'description' => 'Cambia lo stato di un lavoro. Per annullare un lavoro usa "Lavoro Annullato" (i lavori non si cancellano).',
                'inputSchema' => $obj([
                    'work_id' => $int,
                    'status_lavoro' => ['type' => 'string', 'enum' => Work::STATUSES],
                ], ['work_id', 'status_lavoro']),
            ],
            [
                'name' => 'assign_worker',
                'description' => 'Assegna un lavoro non ancora assegnato a un dipendente (workers). Lo stato passa a "Preso in Carico" salvo lavori già completati. '
                    .'Se il lavoro ha già un dipendente, prima usa unassign_worker.',
                'inputSchema' => $obj(['work_id' => $int, 'worker_id' => $int], ['work_id', 'worker_id']),
            ],
            [
                'name' => 'unassign_worker',
                'description' => 'Toglie un dipendente da un lavoro. Se non resta nessuno assegnato, lo stato torna "In Sospeso".',
                'inputSchema' => $obj(['work_id' => $int, 'worker_id' => $int], ['work_id', 'worker_id']),
            ],
            [
                'name' => 'create_customer',
                'description' => 'Crea un cliente. customer_type "fisica" richiede full_name e codice_fiscale; "giuridica" richiede ragione_sociale e partita_iva. address, phone ed email sempre obbligatori.',
                'inputSchema' => $obj([
                    'customer_type' => ['type' => 'string', 'enum' => ['fisica', 'giuridica']],
                    'full_name' => $str,
                    'codice_fiscale' => $str,
                    'ragione_sociale' => $str,
                    'partita_iva' => $str,
                    'address' => $str,
                    'phone' => $str,
                    'email' => $str,
                    'latitude_customer' => $num,
                    'longitude_customer' => $num,
                    'note' => $str,
                ], ['customer_type', 'address', 'phone', 'email']),
            ],
            [
                'name' => 'update_customer',
                'description' => 'Modifica un cliente esistente. Passa solo i campi da cambiare.',
                'inputSchema' => $obj([
                    'customer_id' => $int,
                    'customer_type' => ['type' => 'string', 'enum' => ['fisica', 'giuridica']],
                    'full_name' => $str,
                    'codice_fiscale' => $str,
                    'ragione_sociale' => $str,
                    'partita_iva' => $str,
                    'address' => $str,
                    'phone' => $str,
                    'email' => $str,
                    'latitude_customer' => $num,
                    'longitude_customer' => $num,
                    'note' => $str,
                ], ['customer_id']),
            ],
        ];
    }
}
