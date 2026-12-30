<?php

namespace App\Queries;

use App\Models\Contract;
use App\Models\Measurement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ContractDashboardMetrics
{
    public function for(User $user): array
    {
        $contracts = Contract::query();
        $measurements = Measurement::query();
        if (! $user->hasRole('administrator')) {
            $contracts->where('agency_id', $user->agency_id);
            $measurements->whereHas('contract', fn (Builder $query): Builder => $query->where('agency_id', $user->agency_id));
        }

        return [
            'contracted_cents' => (int) (clone $contracts)->sum('amount_cents'),
            'executed_cents' => (int) (clone $measurements)->where('status', 'approved')->sum('amount_cents'),
            'pending_count' => (clone $measurements)->where('status', 'pending')->count(),
            'ending_soon_count' => (clone $contracts)->whereDate('starts_on', '<=', today())->whereBetween('ends_on', [today(), today()->addDays(30)])->count(),
        ];
    }
}
