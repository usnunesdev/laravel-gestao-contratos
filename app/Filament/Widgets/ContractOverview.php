<?php

namespace App\Filament\Widgets;

use App\Queries\ContractDashboardMetrics;
use App\Support\MoneyFormatter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ContractOverview extends StatsOverviewWidget
{
    protected function getColumns(): int|array
    {
        return ['default' => 1, 'md' => 2, '2xl' => 3];
    }

    protected function getStats(): array
    {
        $metrics = app(ContractDashboardMetrics::class)->for(auth()->user());
        $contracted = $metrics['contracted_cents'];
        $executed = $metrics['executed_cents'];

        return [
            Stat::make('Valor contratado', $this->money($contracted)),
            Stat::make('Valor executado', $this->money($executed)),
            Stat::make('Saldo contratual', $this->money($contracted - $executed)),
            Stat::make('Medições pendentes', $metrics['pending_count'])->description('Contratos na sua área'),
            Stat::make('Vencimentos em 30 dias', $metrics['ending_soon_count']),
        ];
    }

    private function money(int $cents): string
    {
        return MoneyFormatter::formatBrl($cents);
    }
}
