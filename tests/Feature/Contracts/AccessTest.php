<?php

namespace Tests\Feature\Contracts;

use App\Models\Agency;
use App\Models\Contract;
use App\Models\Supplier;
use App\Models\User;
use App\Policies\ContractPolicy;
use App\Policies\MeasurementPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_read_only_contracts_in_own_agency(): void
    {
        Role::findOrCreate('viewer', 'web');
        $firstAgency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $secondAgency = Agency::query()->create(['code' => 'ORG-2', 'name' => 'Área Beta']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor sintético']);
        $viewer = User::factory()->create(['agency_id' => $firstAgency->id]);
        $viewer->assignRole('viewer');
        $inScope = Contract::query()->create(['agency_id' => $firstAgency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-1', 'year' => 2026, 'object' => 'Contrato sintético', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'amount_cents' => 100_000]);
        $outOfScope = Contract::query()->create(['agency_id' => $secondAgency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-2', 'year' => 2026, 'object' => 'Outro contrato sintético', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'amount_cents' => 100_000]);
        $policy = new ContractPolicy;

        $this->assertTrue($policy->view($viewer, $inScope));
        $this->assertFalse($policy->view($viewer, $outOfScope));
        $this->assertFalse($policy->create($viewer));
        $this->assertTrue($policy->viewAny($viewer));

        $this->actingAs($viewer)->get('/admin/contracts')->assertOk()->assertDontSee('CT-2');
        $this->actingAs($viewer)->get('/admin/contracts/'.$outOfScope->id.'/edit')->assertNotFound();
    }

    public function test_administrator_can_manage_catalogs_and_read_all_areas_but_cannot_approve(): void
    {
        Role::findOrCreate('administrator', 'web');
        Role::findOrCreate('manager', 'web');
        Role::findOrCreate('inspector', 'web');
        $ownAgency = Agency::query()->create(['code' => 'ORG-ADMIN', 'name' => 'Área Administrativa']);
        $otherAgency = Agency::query()->create(['code' => 'ORG-OTHER', 'name' => 'Outra área']);
        $supplier = Supplier::query()->create(['code' => 'FOR-ADMIN', 'name' => 'Fornecedor sintético']);
        $administrator = User::factory()->create(['agency_id' => $ownAgency->id]);
        $administrator->assignRole('administrator');
        $contract = Contract::query()->create(['agency_id' => $otherAgency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-OTHER', 'year' => (int) now()->year, 'object' => 'Contrato sintético', 'starts_on' => today()->subMonth(), 'ends_on' => today()->addMonth(), 'amount_cents' => 100_000]);
        $manager = User::factory()->create(['agency_id' => $otherAgency->id]);
        $manager->assignRole('manager');
        $inspector = User::factory()->create(['agency_id' => $otherAgency->id]);
        $inspector->assignRole('inspector');
        $measurement = $contract->measurements()->create(['number' => 1, 'service_date' => today()->subDay(), 'description' => 'Medição sintética', 'amount_cents' => 100, 'author_id' => $inspector->id]);
        $measurement->forceFill(['status' => 'pending'])->save();

        $this->assertTrue((new ContractPolicy)->view($administrator, $contract));
        $this->assertFalse((new MeasurementPolicy)->decide($administrator, $measurement));
        $this->actingAs($administrator)->get('/admin/agencies')->assertOk();
        $this->actingAs($administrator)->get('/admin/suppliers')->assertOk();
        $this->actingAs($administrator)->get('/admin/users')->assertOk();
    }

    public function test_inspector_cannot_edit_a_contract_after_measurements_exist(): void
    {
        Role::findOrCreate('inspector', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor sintético']);
        $inspector = User::factory()->create(['agency_id' => $agency->id]);
        $inspector->assignRole('inspector');
        $contract = Contract::query()->create(['agency_id' => $agency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-1', 'year' => 2026, 'object' => 'Contrato sintético', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'amount_cents' => 100_000]);

        $this->assertTrue((new ContractPolicy)->create($inspector));
        $this->assertTrue((new ContractPolicy)->update($inspector, $contract));
        $contract->measurements()->create(['number' => 1, 'service_date' => '2026-03-01', 'description' => 'Medição sintética', 'amount_cents' => 100, 'author_id' => $inspector->id]);
        $this->assertFalse((new ContractPolicy)->update($inspector, $contract));
    }
}
