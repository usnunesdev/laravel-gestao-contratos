<?php

namespace Tests\Feature\Contracts;

use App\Models\Agency;
use App\Models\Contract;
use App\Models\Document;
use App\Models\Supplier;
use App\Models\User;
use App\Policies\DocumentPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_is_visible_only_to_users_in_the_contract_agency(): void
    {
        Role::findOrCreate('viewer', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $otherAgency = Agency::query()->create(['code' => 'ORG-2', 'name' => 'Área Beta']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor sintético']);
        $contract = Contract::query()->create(['agency_id' => $agency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-1', 'year' => (int) now()->year, 'object' => 'Contrato sintético', 'starts_on' => today()->subMonth(), 'ends_on' => today()->addMonth(), 'amount_cents' => 1_000_000]);
        $document = Document::query()->create(['contract_id' => $contract->id, 'uploaded_by' => User::factory()->create(['agency_id' => $agency->id])->id, 'disk' => 'private', 'path' => 'contracts/1/fixture.pdf', 'original_name' => 'fixture.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 120]);
        $viewer = User::factory()->create(['agency_id' => $agency->id]);
        $viewer->assignRole('viewer');
        $otherViewer = User::factory()->create(['agency_id' => $otherAgency->id]);
        $otherViewer->assignRole('viewer');
        $policy = new DocumentPolicy;

        $this->assertTrue($policy->view($viewer, $document));
        $this->assertFalse($policy->view($otherViewer, $document));
        $this->assertFalse($policy->create($viewer));
    }
}
