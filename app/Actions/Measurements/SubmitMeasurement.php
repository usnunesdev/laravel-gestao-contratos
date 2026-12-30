<?php

namespace App\Actions\Measurements;

use App\Enums\MeasurementStatus;
use App\Models\AuditEvent;
use App\Models\Measurement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitMeasurement
{
    public function handle(User $actor, Measurement $measurement): Measurement
    {
        return DB::transaction(function () use ($actor, $measurement): Measurement {
            $current = $measurement->newQuery()->findOrFail($measurement->getKey());
            $contract = $current->contract()->lockForUpdate()->firstOrFail();
            $current = $contract->measurements()->lockForUpdate()->findOrFail($measurement->getKey());

            abort_unless($actor->hasRole('inspector') && $actor->agency_id === $contract->agency_id && $actor->getKey() === $current->author_id, 403);

            if ($current->status !== MeasurementStatus::Draft->value) {
                throw ValidationException::withMessages(['measurement' => 'Somente uma medição em rascunho pode ser enviada.']);
            }

            if ($current->service_date->isFuture() || $current->service_date->lt($contract->starts_on) || $current->service_date->gt($contract->ends_on)) {
                throw ValidationException::withMessages(['service_date' => 'A data do serviço deve estar dentro da vigência do contrato.']);
            }

            $current->forceFill(['status' => MeasurementStatus::Pending])->save();
            AuditEvent::query()->create([
                'agency_id' => $contract->agency_id,
                'actor_id' => $actor->getKey(),
                'event' => 'measurement.submitted',
                'subject_type' => Measurement::class,
                'subject_id' => $current->getKey(),
                'changes' => ['status' => ['from' => 'draft', 'to' => 'pending']],
                'occurred_at' => now(),
            ]);

            return $current->refresh();
        });
    }
}
