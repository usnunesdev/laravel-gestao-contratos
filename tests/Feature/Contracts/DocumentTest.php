<?php

namespace Tests\Feature\Contracts;

use App\Actions\Documents\StoreContractDocument;
use App\Models\Agency;
use App\Models\Contract;
use App\Models\Document;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_pdf_is_stored_privately_and_audited(): void
    {
        Storage::fake('private');
        Storage::fake('public');
        [$user, $contract] = $this->fixture();
        $upload = UploadedFile::fake()->createWithContent('medicao.pdf', "%PDF-1.7\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");

        $document = app(StoreContractDocument::class)->handle($user, $contract, $upload);

        $this->assertDatabaseHas('documents', ['id' => $document->id, 'disk' => 'private', 'mime_type' => 'application/pdf']);
        $this->assertDatabaseHas('audit_events', ['event' => 'document.uploaded', 'subject_id' => $document->id]);
        Storage::disk('private')->assertExists($document->path);
        Storage::disk('public')->assertMissing($document->path);
        $this->assertStringNotContainsString('medicao.pdf', $document->path);
    }

    public function test_pdf_extension_does_not_allow_non_pdf_content(): void
    {
        Storage::fake('private');
        [$user, $contract] = $this->fixture();
        $upload = UploadedFile::fake()->createWithContent('arquivo.pdf', '<?php echo "nao e pdf";');

        try {
            app(StoreContractDocument::class)->handle($user, $contract, $upload);
            $this->fail('Conteúdo que não é PDF deveria ser rejeitado.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('file', $exception->errors());
        }

        $this->assertSame(0, Document::query()->count());
    }

    public function test_upload_over_five_mib_is_rejected(): void
    {
        Storage::fake('private');
        [$user, $contract] = $this->fixture();
        $content = "%PDF-1.7\n".str_repeat('x', 5 * 1024 * 1024 + 1);
        $upload = UploadedFile::fake()->createWithContent('grande.pdf', $content);

        $this->expectException(ValidationException::class);
        app(StoreContractDocument::class)->handle($user, $contract, $upload);
    }

    public function test_user_cannot_attach_to_a_contract_from_another_agency(): void
    {
        Storage::fake('private');
        [$user] = $this->fixture();
        $otherAgency = Agency::query()->create(['code' => 'ORG-2', 'name' => 'Área Beta']);
        $supplier = Supplier::query()->create(['code' => 'FOR-2', 'name' => 'Fornecedor Beta']);
        $contract = Contract::query()->create(['agency_id' => $otherAgency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-2', 'year' => (int) now()->year, 'object' => 'Contrato de outra área', 'starts_on' => today()->subMonth(), 'ends_on' => today()->addMonth(), 'amount_cents' => 500_000]);

        $this->expectException(HttpException::class);
        app(StoreContractDocument::class)->handle($user, $contract, UploadedFile::fake()->createWithContent('medicao.pdf', "%PDF-1.7\n%%EOF"));
    }

    private function fixture(): array
    {
        Role::findOrCreate('inspector', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor Alfa']);
        $user = User::factory()->create(['agency_id' => $agency->id]);
        $user->assignRole('inspector');
        $contract = Contract::query()->create(['agency_id' => $agency->id, 'supplier_id' => $supplier->id, 'number' => 'CT-1', 'year' => (int) now()->year, 'object' => 'Contrato de demonstração', 'starts_on' => today()->subMonth(), 'ends_on' => today()->addMonth(), 'amount_cents' => 1_000_000]);

        return [$user, $contract];
    }
}
