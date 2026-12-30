<?php

namespace Tests\Feature\Contracts;

use App\Actions\Measurements\SubmitMeasurement;
use App\Models\Agency;
use App\Models\AuditEvent;
use App\Models\Contract;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SubmitMeasurementTest extends TestCase
{
    use RefreshDatabase;

    public function test_inspector_can_submit_own_draft_and_the_event_is_recorded(): void
    {
        [$inspector, $contract] = $this->fixture();
        $measurement = $contract->measurements()->create(['number' => 1, 'service_date' => today()->subDay(), 'description' => 'Serviço executado', 'amount_cents' => 250_000, 'author_id' => $inspector->id]);

        $result = app(SubmitMeasurement::class)->handle($inspector, $measurement);

        $this->assertSame('pending', $result->status);
        $this->assertDatabaseHas('audit_events', ['event' => 'measurement.submitted', 'subject_id' => $measurement->id, 'actor_id' => $inspector->id]);
    }

    public function test_measurement_outside_contract_term_cannot_be_submitted(): void
    {
        [$inspector, $contract] = $this->fixture();
        $measurement = $contract->measurements()->create(['number' => 1, 'service_date' => $contract->ends_on->addDay(), 'description' => 'Data fora da vigência', 'amount_cents' => 250_000, 'author_id' => $inspector->id]);

        try {
            app(SubmitMeasurement::class)->handle($inspector, $measurement);
            $this->fail('A data fora da vigência deveria ser recusada.');
        } catch (ValidationException) {
            $this->assertSame('draft', $measurement->fresh()->status);
            $this->assertFalse(AuditEvent::query()->where('subject_type', Measurement::class)->where('subject_id', $measurement->id)->exists());
        }
    }

    public function test_inspector_cannot_submit_a_draft_created_by_someone_else(): void
    {
        [$inspector, $contract] = $this->fixture();
        $otherInspector = User::factory()->create(['agency_id' => $inspector->agency_id]);
        $otherInspector->assignRole('inspector');
        $measurement = $contract->measurements()->create(['number' => 1, 'service_date' => today()->subDay(), 'description' => 'Serviço de outra pessoa', 'amount_cents' => 250_000, 'author_id' => $otherInspector->id]);

        $this->expectException(HttpException::class);
        app(SubmitMeasurement::class)->handle($inspector, $measurement);
    }

    private function fixture(): array
    {
        Role::findOrCreate('inspector', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor sintético']);
        $inspector = User::factory()->create(['agency_id' => $agency->id]);
        $inspector->assignRole('inspector');
        $contract = Contract::query()->create(['agency_id' => $agency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-1', 'year' => (int) now()->year, 'object' => 'Contrato sintético', 'starts_on' => today()->subMonth(), 'ends_on' => today()->addMonth(), 'amount_cents' => 1_000_000]);

        return [$inspector, $contract];
    }
}
