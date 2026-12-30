<?php

namespace App\Actions\Measurements;

use App\Enums\MeasurementStatus;
use App\Models\AuditEvent;
use App\Models\Measurement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveMeasurement
{
    public function handle(User $actor, Measurement $measurement): Measurement
    {
        return DB::transaction(function () use ($actor, $measurement): Measurement {
            $current = $measurement->newQuery()->with('contract')->findOrFail($measurement->getKey());
            $contract = $current->contract()->lockForUpdate()->firstOrFail();
            $current = $contract->measurements()->lockForUpdate()->findOrFail($measurement->getKey());

            abort_unless($actor->hasRole('manager') && $actor->agency_id === $contract->agency_id && $actor->getKey() !== $current->author_id, 403);
            if ($current->status !== MeasurementStatus::Pending->value) {
                throw ValidationException::withMessages(['measurement' => 'A medição não está pendente de análise.']);
            }

            $approved = (int) $contract->measurements()->where('status', MeasurementStatus::Approved->value)->sum('amount_cents');
            if ($approved + $current->amount_cents > $contract->amount_cents) {
                throw ValidationException::withMessages(['measurement' => 'O valor ultrapassa o saldo disponível do contrato.']);
            }

            $current->forceFill(['status' => MeasurementStatus::Approved, 'decided_by' => $actor->getKey(), 'decided_at' => now()])->save();
            AuditEvent::query()->create([
                'agency_id' => $contract->agency_id,
                'actor_id' => $actor->getKey(),
                'event' => 'measurement.approved',
                'subject_type' => Measurement::class,
                'subject_id' => $current->getKey(),
                'changes' => ['status' => ['from' => 'pending', 'to' => 'approved'], 'amount_cents' => $current->amount_cents],
                'occurred_at' => now(),
            ]);

            return $current->refresh();
        });
    }
}
