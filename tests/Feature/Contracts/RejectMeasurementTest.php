<?php

namespace Tests\Feature\Contracts;

use App\Actions\Measurements\RejectMeasurement;
use App\Models\Agency;
use App\Models\Contract;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RejectMeasurementTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejection_records_reason_and_does_not_consume_balance(): void
    {
        Role::findOrCreate('manager', 'web');
        Role::findOrCreate('inspector', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor Alfa']);
        $manager = User::factory()->create(['agency_id' => $agency->id]);
        $manager->assignRole('manager');
        $inspector = User::factory()->create(['agency_id' => $agency->id]);
        $inspector->assignRole('inspector');
        $contract = Contract::query()->create(['agency_id' => $agency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-1', 'year' => (int) now()->year, 'object' => 'Contrato sintético', 'starts_on' => today()->subMonth(), 'ends_on' => today()->addMonth(), 'amount_cents' => 1_000_000]);
        $approved = $contract->measurements()->create(['number' => 1, 'service_date' => today()->subDays(3), 'description' => 'Serviço aprovado', 'amount_cents' => 325_000, 'author_id' => $inspector->id]);
        $approved->forceFill(['status' => 'approved', 'decided_by' => $manager->id, 'decided_at' => now()])->save();
        $pending = $contract->measurements()->create(['number' => 2, 'service_date' => today()->subDay(), 'description' => 'Entrega incompleta', 'amount_cents' => 400_000, 'author_id' => $inspector->id]);
        $pending->forceFill(['status' => 'pending'])->save();

        $result = app(RejectMeasurement::class)->handle($manager, $pending, 'Falta o relatório de execução.');

        $this->assertSame('rejected', $result->status);
        $this->assertSame(675_000, $contract->fresh()->balanceCents());
        $this->assertDatabaseHas('audit_events', ['event' => 'measurement.rejected', 'subject_id' => $pending->id]);
        $this->assertSame('Falta o relatório de execução.', $result->rejection_reason);
    }

    public function test_rejection_reason_must_have_ten_characters(): void
    {
        Role::findOrCreate('manager', 'web');
        Role::findOrCreate('inspector', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor Alfa']);
        $manager = User::factory()->create(['agency_id' => $agency->id]);
        $manager->assignRole('manager');
        $inspector = User::factory()->create(['agency_id' => $agency->id]);
        $inspector->assignRole('inspector');
        $contract = Contract::query()->create(['agency_id' => $agency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-1', 'year' => (int) now()->year, 'object' => 'Contrato sintético', 'starts_on' => today()->subMonth(), 'ends_on' => today()->addMonth(), 'amount_cents' => 1_000_000]);
        $pending = $contract->measurements()->create(['number' => 1, 'service_date' => today()->subDay(), 'description' => 'Entrega incompleta', 'amount_cents' => 100, 'author_id' => $inspector->id]);
        $pending->forceFill(['status' => 'pending'])->save();

        $this->expectException(ValidationException::class);
        app(RejectMeasurement::class)->handle($manager, $pending, 'Curto');
    }
}
