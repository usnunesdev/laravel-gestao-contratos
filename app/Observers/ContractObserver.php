<?php

namespace App\Observers;

use App\Models\AuditEvent;
use App\Models\Contract;
use Illuminate\Support\Facades\Auth;

class ContractObserver
{
    private const AUDITED_FIELDS = ['supplier_id', 'number', 'year', 'object', 'starts_on', 'ends_on', 'amount_cents'];

    public function created(Contract $contract): void
    {
        $this->record($contract, 'contract.created', [
            'supplier_id' => $contract->supplier_id,
            'number' => $contract->number,
            'year' => $contract->year,
            'starts_on' => $contract->starts_on->toDateString(),
            'ends_on' => $contract->ends_on->toDateString(),
            'amount_cents' => $contract->amount_cents,
        ]);
    }

    public function updated(Contract $contract): void
    {
        $changes = [];
        foreach (array_intersect_key($contract->getChanges(), array_flip(self::AUDITED_FIELDS)) as $field => $value) {
            $previous = $contract->getOriginal($field);
            $changes[$field] = ['from' => $previous instanceof \DateTimeInterface ? $previous->format('Y-m-d') : $previous, 'to' => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value];
        }

        if ($changes !== []) {
            $this->record($contract, 'contract.updated', $changes);
        }
    }

    private function record(Contract $contract, string $event, array $changes): void
    {
        AuditEvent::query()->create([
            'agency_id' => $contract->agency_id,
            'actor_id' => Auth::id(),
            'event' => $event,
            'subject_type' => Contract::class,
            'subject_id' => $contract->getKey(),
            'changes' => $changes,
            'occurred_at' => now(),
        ]);
    }
}
