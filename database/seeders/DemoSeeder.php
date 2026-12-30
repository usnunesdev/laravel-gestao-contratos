<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\Contract;
use App\Models\Measurement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        foreach (['administrator', 'manager', 'inspector', 'viewer'] as $name) {
            Role::findOrCreate($name, 'web');
        }

        $agency = Agency::query()->firstOrCreate(['code' => 'ORG-ALFA'], ['name' => 'Secretaria Horizonte']);
        $otherAgency = Agency::query()->firstOrCreate(['code' => 'ORG-BETA'], ['name' => 'Fundação Ipê']);
        $supplier = Supplier::query()->firstOrCreate(['code' => 'FOR-001'], ['name' => 'Serviços Nascente Ltda.']);
        Supplier::query()->firstOrCreate(['code' => 'FOR-002'], ['name' => 'Tecnologia Sabiá Ltda.']);

        $users = [
            ['Administração Demo', 'admin@example.test', 'administrator', $agency],
            ['Gestão Demo', 'gestor@example.test', 'manager', $agency],
            ['Fiscalização Demo', 'fiscal@example.test', 'inspector', $agency],
            ['Consulta Demo', 'consulta@example.test', 'viewer', $agency],
            ['Gestão Outra Área', 'outra-area@example.test', 'manager', $otherAgency],
        ];

        foreach ($users as [$name, $email, $role, $userAgency]) {
            $user = User::query()->firstOrCreate(['email' => $email], ['agency_id' => $userAgency->id, 'name' => $name, 'password' => Hash::make('demonstracao-local')]);
            $user->syncRoles([$role]);
        }

        $contract = Contract::query()->firstOrCreate(
            ['agency_id' => $agency->id, 'year' => (int) now()->year, 'number' => 'CT-042'],
            ['supplier_id' => $supplier->id, 'object' => 'Manutenção preventiva de equipamentos de escritório', 'starts_on' => today()->subDays(60), 'ends_on' => today()->addDays(120), 'amount_cents' => 1_000_000],
        );

        $fiscal = User::query()->where('email', 'fiscal@example.test')->firstOrFail();
        $managerId = User::query()->where('email', 'gestor@example.test')->value('id');
        $approved = Measurement::query()->firstOrCreate(['contract_id' => $contract->id, 'number' => 1], ['service_date' => today()->subDays(30), 'description' => 'Manutenção preventiva mensal', 'amount_cents' => 325_000, 'author_id' => $fiscal->id]);
        $approved->forceFill(['status' => 'approved', 'decided_by' => $managerId, 'decided_at' => now()->subDays(29)])->save();
        $firstPending = Measurement::query()->firstOrCreate(['contract_id' => $contract->id, 'number' => 2], ['service_date' => today()->subDays(2), 'description' => 'Substituição de componentes e mão de obra', 'amount_cents' => 400_000, 'author_id' => $fiscal->id]);
        $firstPending->forceFill(['status' => 'pending'])->save();
        $secondPending = Measurement::query()->firstOrCreate(['contract_id' => $contract->id, 'number' => 3], ['service_date' => today()->subDays(1), 'description' => 'Atendimento corretivo programado', 'amount_cents' => 400_000, 'author_id' => $fiscal->id]);
        $secondPending->forceFill(['status' => 'pending'])->save();
    }
}
