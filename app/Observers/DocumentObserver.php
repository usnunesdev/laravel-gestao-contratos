<?php

namespace App\Observers;

use App\Models\AuditEvent;
use App\Models\Document;
use Illuminate\Support\Facades\Auth;

class DocumentObserver
{
    public function created(Document $document): void
    {
        AuditEvent::query()->create([
            'agency_id' => $document->contract->agency_id,
            'actor_id' => Auth::id(),
            'event' => 'document.uploaded',
            'subject_type' => Document::class,
            'subject_id' => $document->getKey(),
            'changes' => ['measurement_id' => $document->measurement_id, 'mime_type' => $document->mime_type, 'size_bytes' => $document->size_bytes],
            'occurred_at' => now(),
        ]);
    }
}
