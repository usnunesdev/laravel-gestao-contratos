<?php

namespace Tests\Feature\Contracts;

use App\Filament\Resources\ContractResource\Pages\CreateContract;
use App\Models\Agency;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_contract_form_rejects_inverted_dates_and_zero_value(): void
    {
        Role::findOrCreate('inspector', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor Alfa']);
        $inspector = User::factory()->create(['agency_id' => $agency->id]);
        $inspector->assignRole('inspector');

        Livewire::actingAs($inspector)->test(CreateContract::class)
            ->fillForm(['supplier_id' => $supplier->id, 'number' => 'CT-INVALIDO', 'year' => (int) now()->year, 'object' => 'Contrato inválido', 'starts_on' => '2026-12-20', 'ends_on' => '2026-12-19', 'amount_cents' => '0,00'])
            ->call('create')
            ->assertHasFormErrors(['ends_on' => 'after_or_equal', 'amount_cents']);
    }

    public function test_contract_form_stores_brazilian_currency_as_integer_cents(): void
    {
        Role::findOrCreate('inspector', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor Alfa']);
        $inspector = User::factory()->create(['agency_id' => $agency->id]);
        $inspector->assignRole('inspector');

        Livewire::actingAs($inspector)->test(CreateContract::class)
            ->fillForm(['supplier_id' => $supplier->id, 'number' => 'CT-BRL', 'year' => (int) now()->year, 'object' => 'Contrato em reais', 'starts_on' => today()->toDateString(), 'ends_on' => today()->addMonth()->toDateString(), 'amount_cents' => '1.234,56'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('contracts', ['agency_id' => $agency->id, 'number' => 'CT-BRL', 'amount_cents' => 123_456]);
    }

    public function test_database_rejects_an_amount_of_zero_even_without_the_form(): void
    {
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor Alfa']);

        $this->expectException(QueryException::class);
        $agency->contracts()->create(['supplier_id' => $supplier->id, 'number' => 'CT-0', 'year' => (int) now()->year, 'object' => 'Valor inválido', 'starts_on' => today(), 'ends_on' => today()->addMonth(), 'amount_cents' => 0]);
    }

    public function test_contract_form_rejects_a_duplicate_number_in_the_same_agency_and_year(): void
    {
        Role::findOrCreate('inspector', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor Alfa']);
        $inspector = User::factory()->create(['agency_id' => $agency->id]);
        $inspector->assignRole('inspector');
        $agency->contracts()->create(['supplier_id' => $supplier->id, 'number' => 'CT-DUP', 'year' => (int) now()->year, 'object' => 'Contrato existente', 'starts_on' => today()->subMonth(), 'ends_on' => today()->addMonth(), 'amount_cents' => 100_000]);

        Livewire::actingAs($inspector)->test(CreateContract::class)
            ->fillForm(['supplier_id' => $supplier->id, 'number' => 'CT-DUP', 'year' => (int) now()->year, 'object' => 'Contrato repetido', 'starts_on' => today()->toDateString(), 'ends_on' => today()->addMonth()->toDateString(), 'amount_cents' => 100_000])
            ->call('create')
            ->assertHasFormErrors(['number' => 'unique']);
    }

    public function test_database_rejects_dates_outside_contract_order(): void
    {
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor Alfa']);

        $this->expectException(QueryException::class);
        $agency->contracts()->create(['supplier_id' => $supplier->id, 'number' => 'CT-DATE', 'year' => (int) now()->year, 'object' => 'Datas inválidas', 'starts_on' => today()->addMonth(), 'ends_on' => today(), 'amount_cents' => 100_000]);
    }
}
