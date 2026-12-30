<?php

namespace Tests\Feature\Contracts;

use App\Models\Agency;
use App\Models\Contract;
use App\Models\Document;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocumentDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_in_contract_agency_can_download_private_document(): void
    {
        Storage::fake('private');
        [$contract, $agency] = $this->contract();
        Role::findOrCreate('viewer', 'web');
        $viewer = User::factory()->create(['agency_id' => $agency->id]);
        $viewer->assignRole('viewer');
        Storage::disk('private')->put('contracts/'.$contract->id.'/fixture.pdf', 'synthetic PDF payload');
        $document = Document::query()->create(['contract_id' => $contract->id, 'uploaded_by' => $viewer->id, 'disk' => 'private', 'path' => 'contracts/'.$contract->id.'/fixture.pdf', 'original_name' => 'fixture.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 21]);

        $response = $this->actingAs($viewer)->get(route('documents.download', $document));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
    }

    public function test_user_from_another_agency_cannot_download_private_document(): void
    {
        Storage::fake('private');
        [$contract] = $this->contract();
        Role::findOrCreate('viewer', 'web');
        $otherAgency = Agency::query()->create(['code' => 'ORG-OTHER', 'name' => 'Área externa']);
        $viewer = User::factory()->create(['agency_id' => $otherAgency->id]);
        $viewer->assignRole('viewer');
        $document = Document::query()->create(['contract_id' => $contract->id, 'uploaded_by' => $viewer->id, 'disk' => 'private', 'path' => 'missing.pdf', 'original_name' => 'fixture.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 0]);

        $this->actingAs($viewer)->get(route('documents.download', $document))->assertForbidden();
    }

    private function contract(): array
    {
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor sintético']);
        $contract = Contract::query()->create(['agency_id' => $agency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-1', 'year' => (int) now()->year, 'object' => 'Contrato sintético', 'starts_on' => today()->subMonth(), 'ends_on' => today()->addMonth(), 'amount_cents' => 1_000_000]);

        return [$contract, $agency];
    }
}
