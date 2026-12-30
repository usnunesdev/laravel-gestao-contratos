<div class="space-y-4">
    @forelse ($events as $event)
        <article class="flex gap-3 border-b border-gray-200 pb-4 last:border-0">
            <span class="mt-1 size-2 shrink-0 rounded-full bg-primary-500"></span>
            <div class="min-w-0 flex-1">
                <p class="font-medium text-gray-950 dark:text-white">
                    {{ match ($event->event) {
                        'contract.created' => 'Contrato cadastrado',
                        'contract.updated' => 'Contrato alterado',
                        'contract.deleted' => 'Contrato excluído',
                        'measurement.submitted' => 'Medição enviada para análise',
                        'measurement.approved' => 'Medição aprovada',
                        'measurement.rejected' => 'Medição recusada',
                        'document.uploaded' => 'Documento anexado',
                        default => $event->event,
                    } }}
                </p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $event->actor?->name ?? 'Rotina de demonstração' }} · {{ $event->occurred_at->format('d/m/Y H:i') }}</p>
                @if ($event->event === 'measurement.rejected' && filled($event->changes['reason'] ?? null))
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ $event->changes['reason'] }}</p>
                @endif
            </div>
        </article>
    @empty
        <p class="text-sm text-gray-600 dark:text-gray-300">Ainda não há eventos para este contrato.</p>
    @endforelse
</div>
