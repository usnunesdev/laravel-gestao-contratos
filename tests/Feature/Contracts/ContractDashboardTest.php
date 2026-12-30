<?php

namespace Tests\Feature\Contracts;

use App\Models\Agency;
use App\Models\Contract;
use App\Models\Supplier;
use App\Models\User;
use App\Queries\ContractDashboardMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContractDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_inclusive_thirty_day_window_and_scopes_by_agency(): void
    {
        $this->travelTo(today()->setTime(12, 0));
        Role::findOrCreate('manager', 'web');
        Role::findOrCreate('administrator', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $otherAgency = Agency::query()->create(['code' => 'ORG-2', 'name' => 'Área Beta']);
        $supplier = Supplier::query()->create(['code' => 'FOR-1', 'name' => 'Fornecedor Alfa']);
        $manager = User::factory()->create(['agency_id' => $agency->id]);
        $manager->assignRole('manager');
        $admin = User::factory()->create(['agency_id' => $agency->id]);
        $admin->assignRole('administrator');

        $this->contract($agency, $supplier, 'CT-TODAY', today());
        $this->contract($agency, $supplier, 'CT-30', today()->addDays(30));
        $this->contract($agency, $supplier, 'CT-31', today()->addDays(31));
        $this->contract($agency, $supplier, 'CT-FUTURE-START', today()->addDays(20), today()->addDay());
        $this->contract($otherAgency, $supplier, 'CT-OTHER', today()->addDays(5));

        $managerMetrics = app(ContractDashboardMetrics::class)->for($manager);
        $adminMetrics = app(ContractDashboardMetrics::class)->for($admin);
        $admin->refresh();
        $this->assertTrue($admin->hasRole('administrator'));

        $this->assertSame(2, $managerMetrics['ending_soon_count']);
        $this->assertSame(3, $adminMetrics['ending_soon_count'], Contract::query()->whereDate('starts_on', '<=', today())->whereBetween('ends_on', [today(), today()->addDays(30)])->pluck('number')->implode(', '));
        $this->assertSame(4_000_000, $managerMetrics['contracted_cents']);
        $this->assertSame(5_000_000, $adminMetrics['contracted_cents']);
    }

    private function contract(Agency $agency, Supplier $supplier, string $number, $endsOn, $startsOn = null): Contract
    {
        return Contract::query()->create([
            'agency_id' => $agency->id,
            'supplier_id' => $supplier->id,
            'number' => $number,
            'year' => (int) now()->year,
            'object' => 'Contrato sintético de teste',
            'starts_on' => $startsOn ?? today()->subMonth(),
            'ends_on' => $endsOn,
            'amount_cents' => 1_000_000,
        ]);
    }
}
