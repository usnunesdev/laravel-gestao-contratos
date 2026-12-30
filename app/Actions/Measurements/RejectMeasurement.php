<?php

namespace App\Actions\Measurements;

use App\Enums\MeasurementStatus;
use App\Models\AuditEvent;
use App\Models\Measurement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectMeasurement
{
    public function handle(User $actor, Measurement $measurement, string $reason): Measurement
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 10 || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages(['reason' => 'Informe um motivo entre 10 e 1.000 caracteres.']);
        }

        return DB::transaction(function () use ($actor, $measurement, $reason): Measurement {
            $current = $measurement->newQuery()->with('contract')->findOrFail($measurement->getKey());
            $contract = $current->contract()->lockForUpdate()->firstOrFail();
            $current = $contract->measurements()->lockForUpdate()->findOrFail($measurement->getKey());
            abort_unless($actor->hasRole('manager') && $actor->agency_id === $contract->agency_id && $actor->getKey() !== $current->author_id, 403);

            if ($current->status !== MeasurementStatus::Pending->value) {
                throw ValidationException::withMessages(['measurement' => 'A medição não está pendente de análise.']);
            }

            $current->forceFill(['status' => MeasurementStatus::Rejected, 'decided_by' => $actor->getKey(), 'decided_at' => now(), 'rejection_reason' => $reason])->save();
            AuditEvent::query()->create([
                'agency_id' => $contract->agency_id,
                'actor_id' => $actor->getKey(),
                'event' => 'measurement.rejected',
                'subject_type' => Measurement::class,
                'subject_id' => $current->getKey(),
                'changes' => ['status' => ['from' => 'pending', 'to' => 'rejected'], 'reason' => $reason],
                'occurred_at' => now(),
            ]);

            return $current->refresh();
        });
    }
}
