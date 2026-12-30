<?php

namespace Tests\Feature\Contracts;

use App\Models\Agency;
use App\Models\AuditEvent;
use App\Models\Contract;
use App\Models\Measurement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ConcurrentApprovalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('users')) {
            Artisan::call('migrate', ['--force' => true]);
        }
    }

    public function test_two_approvals_cannot_spend_the_same_remaining_balance(): void
    {
        Role::findOrCreate('manager', 'web');
        Role::findOrCreate('inspector', 'web');
        $suffix = bin2hex(random_bytes(4));
        $agency = Agency::query()->create(['code' => 'RACE-'.$suffix, 'name' => 'Área de concorrência']);
        $supplier = Supplier::query()->create(['code' => 'RACE-'.$suffix, 'name' => 'Fornecedor de teste']);
        $manager = User::factory()->create(['agency_id' => $agency->id]);
        $manager->assignRole('manager');
        $inspector = User::factory()->create(['agency_id' => $agency->id]);
        $inspector->assignRole('inspector');
        $contract = Contract::query()->create(['agency_id' => $agency->id, 'supplier_id' => $supplier->id, 'number' => 'RACE-'.$suffix, 'year' => 2026, 'object' => 'Teste concorrente', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'amount_cents' => 1_000_000]);
        $approved = Measurement::query()->create(['contract_id' => $contract->id, 'number' => 1, 'service_date' => '2026-03-01', 'description' => 'Saldo inicial executado', 'amount_cents' => 325_000, 'author_id' => $inspector->id]);
        $approved->forceFill(['status' => 'approved', 'decided_by' => $manager->id, 'decided_at' => now()])->save();
        $pending = [];
        foreach ([2, 3] as $number) {
            $measurement = Measurement::query()->create(['contract_id' => $contract->id, 'number' => $number, 'service_date' => '2026-03-05', 'description' => 'Pedido concorrente', 'amount_cents' => 400_000, 'author_id' => $inspector->id]);
            $measurement->forceFill(['status' => 'pending'])->save();
            $pending[] = $measurement;
        }

        $gate = sys_get_temp_dir().DIRECTORY_SEPARATOR.'contract-race-'.$suffix;
        $ready = [];
        $processes = [];
        $code = <<<'PHP'
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
file_put_contents($argv[1].'.ready.'.$argv[3], 'ready', LOCK_EX);
$deadline = microtime(true) + 10;
while (! file_exists($argv[1].'.go') && microtime(true) < $deadline) { usleep(1000); }
if (! file_exists($argv[1].'.go')) { echo 'barrier-timeout'; exit(3); }
try {
    app(App\Actions\Measurements\ApproveMeasurement::class)->handle(App\Models\User::findOrFail((int) $argv[2]), App\Models\Measurement::findOrFail((int) $argv[3]));
    echo 'approved';
    exit(0);
} catch (Illuminate\Validation\ValidationException) {
    echo 'insufficient';
    exit(2);
}
PHP;
        $database = config('database.connections.pgsql');
        foreach ([
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'pgsql',
            'DB_HOST' => $database['host'],
            'DB_PORT' => $database['port'],
            'DB_DATABASE' => $database['database'],
            'DB_USERNAME' => $database['username'],
            'DB_PASSWORD' => $database['password'],
        ] as $key => $value) {
            $code = 'putenv('.var_export($key.'='.$value, true).');'.PHP_EOL.$code;
        }

        try {
            foreach ($pending as $measurement) {
                $pipes = [];
                $process = proc_open([PHP_BINARY, '-r', $code, $gate, (string) $manager->id, (string) $measurement->id], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
                $this->assertIsResource($process);
                fclose($pipes[0]);
                $processes[] = ['process' => $process, 'pipes' => $pipes];
                $ready[] = $gate.'.ready.'.$measurement->id;
            }

            $deadline = microtime(true) + 10;
            while (count(array_filter($ready, 'file_exists')) !== count($ready) && microtime(true) < $deadline) {
                usleep(10_000);
            }
            $this->assertSame(count($ready), count(array_filter($ready, 'file_exists')), 'Os processos não chegaram à barreira de concorrência dentro do prazo.');
            file_put_contents($gate.'.go', 'go', LOCK_EX);

            $results = [];
            foreach ($processes as $index => $entry) {
                $stdout = stream_get_contents($entry['pipes'][1]);
                $stderr = stream_get_contents($entry['pipes'][2]);
                fclose($entry['pipes'][1]);
                fclose($entry['pipes'][2]);
                $results[] = proc_close($entry['process']);
                $processes[$index] = ['process' => null, 'pipes' => []];
                $this->assertContains($stdout, ['approved', 'insufficient'], $stderr);
            }

            sort($results);
            $this->assertSame([0, 2], $results);
            $this->assertSame(725_000, (int) $contract->measurements()->where('status', 'approved')->sum('amount_cents'));
            $this->assertSame(275_000, $contract->fresh()->balanceCents());
            $this->assertSame(1, $contract->measurements()->where('status', 'pending')->count());
            $this->assertSame(1, AuditEvent::query()->where('event', 'measurement.approved')->where('subject_type', Measurement::class)->whereIn('subject_id', collect($pending)->pluck('id'))->count());
        } finally {
            file_put_contents($gate.'.go', 'go', LOCK_EX);
            foreach ($processes as $entry) {
                if (is_resource($entry['pipes'][1] ?? null)) {
                    fclose($entry['pipes'][1]);
                }
                if (is_resource($entry['pipes'][2] ?? null)) {
                    fclose($entry['pipes'][2]);
                }
                if (is_resource($entry['process'] ?? null)) {
                    proc_terminate($entry['process']);
                    proc_close($entry['process']);
                }
            }
            foreach ([...$ready, $gate.'.go'] as $file) {
                @unlink($file);
            }
            DB::transaction(function () use ($agency, $supplier, $manager, $inspector, $contract): void {
                AuditEvent::query()->where('agency_id', $agency->id)->delete();
                $contract->documents()->delete();
                $contract->measurements()->delete();
                $contract->delete();
                $manager->delete();
                $inspector->delete();
                $supplier->delete();
                $agency->delete();
            });
        }
    }
}
