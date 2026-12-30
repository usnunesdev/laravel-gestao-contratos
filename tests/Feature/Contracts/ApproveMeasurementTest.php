<?php

namespace Tests\Feature\Contracts;

use App\Actions\Measurements\ApproveMeasurement;
use App\Models\Agency;
use App\Models\AuditEvent;
use App\Models\Contract;
use App\Models\Measurement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ApproveMeasurementTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $inspector;

    private Contract $contract;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('manager', 'web');
        Role::findOrCreate('inspector', 'web');
        $agency = Agency::query()->create(['code' => 'TEST-1', 'name' => 'Área de teste']);
        $supplier = Supplier::query()->create(['code' => 'FOR-TEST', 'name' => 'Fornecedor de teste']);
        $this->manager = User::factory()->create(['agency_id' => $agency->id]);
        $this->manager->assignRole('manager');
        $this->inspector = User::factory()->create(['agency_id' => $agency->id]);
        $this->inspector->assignRole('inspector');
        $this->contract = Contract::query()->create(['agency_id' => $agency->id, 'supplier_id' => $supplier->id, 'number' => 'TEST-01', 'year' => 2026, 'object' => 'Contrato sintético de teste', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'amount_cents' => 1_000_000]);
    }

    public function test_approves_measurement_with_exact_remaining_balance_and_audits_once(): void
    {
        $approved = $this->measurement(1, 325_000, 'approved');
        $candidate = $this->measurement(2, 675_000, 'pending');

        $result = app(ApproveMeasurement::class)->handle($this->manager, $candidate);
        try {
            app(ApproveMeasurement::class)->handle($this->manager, $result);
            $this->fail('A transição concluída não pode ser repetida.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $this->assertSame('approved', $result->status);
        $this->assertSame(0, $this->contract->fresh()->balanceCents());
        $this->assertSame(1, AuditEvent::query()->where('subject_id', $candidate->id)->where('event', 'measurement.approved')->count());
    }

    public function test_rejects_approval_that_exceeds_balance(): void
    {
        $this->measurement(1, 325_000, 'approved');
        $candidate = $this->measurement(2, 675_001, 'pending');

        try {
            app(ApproveMeasurement::class)->handle($this->manager, $candidate);
            $this->fail('A aprovação acima do saldo deveria ser recusada.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('measurement', $exception->errors());
        }

        $this->assertSame('pending', $candidate->fresh()->status);
        $this->assertSame(0, AuditEvent::query()->where('event', 'measurement.approved')->where('subject_type', Measurement::class)->where('subject_id', $candidate->id)->count());
    }

    public function test_manager_from_another_agency_cannot_decide_measurement(): void
    {
        $otherAgency = Agency::query()->create(['code' => 'TEST-2', 'name' => 'Outra área de teste']);
        $otherManager = User::factory()->create(['agency_id' => $otherAgency->id]);
        $otherManager->assignRole('manager');
        $candidate = $this->measurement(1, 100, 'pending');

        $this->expectException(HttpException::class);
        app(ApproveMeasurement::class)->handle($otherManager, $candidate);
    }

    public function test_author_cannot_approve_their_own_measurement_even_when_they_are_a_manager(): void
    {
        $this->inspector->assignRole('manager');
        $candidate = $this->measurement(1, 100, 'pending');

        $this->expectException(HttpException::class);
        app(ApproveMeasurement::class)->handle($this->inspector, $candidate);
    }

    public function test_audit_failure_rolls_back_the_approval(): void
    {
        $candidate = $this->measurement(1, 100, 'pending');
        AuditEvent::creating(static function (AuditEvent $event): void {
            if ($event->event === 'measurement.approved') {
                throw new RuntimeException('Simulated audit storage failure');
            }
        });

        try {
            app(ApproveMeasurement::class)->handle($this->manager, $candidate);
            $this->fail('A falha de auditoria deveria cancelar a decisão.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated audit storage failure', $exception->getMessage());
        }

        $this->assertSame('pending', $candidate->fresh()->status);
    }

    private function measurement(int $number, int $amount, string $status): Measurement
    {
        $measurement = Measurement::query()->create([
            'contract_id' => $this->contract->id,
            'number' => $number,
            'service_date' => '2026-03-05',
            'description' => 'Serviço sintético de teste',
            'amount_cents' => $amount,
            'author_id' => $this->inspector->id,
        ]);
        $measurement->forceFill([
            'status' => $status,
            'decided_by' => $status === 'approved' ? $this->manager->id : null,
            'decided_at' => $status === 'approved' ? now() : null,
        ])->save();

        return $measurement;
    }
}
