<div x-show="detailsOpen" x-cloak @keydown.escape.window="detailsOpen = false"
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4">
    <div @click.outside="detailsOpen = false" class="w-full max-w-lg rounded-lg bg-white dark:bg-gray-800 shadow-xl p-6 text-left">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Détail de la déclaration</h3>
            <button type="button" @click="detailsOpen = false" aria-label="Fermer" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
            <dt class="text-gray-500 dark:text-gray-400">Fournisseur</dt>
            <dd class="text-gray-900 dark:text-gray-100">{{ $line->request->supplier->unified_name }}</dd>

            <dt class="text-gray-500 dark:text-gray-400">Entité</dt>
            <dd class="text-gray-900 dark:text-gray-100">{{ $line->entity->name }}</dd>

            <dt class="text-gray-500 dark:text-gray-400">Sens déclaré</dt>
            <dd class="text-gray-900 dark:text-gray-100">
                {{ match ($line->declared_direction) {
                    'NOUS_DEVONS' => 'Nous devons au fournisseur',
                    'IL_NOUS_DOIT' => 'Le fournisseur nous doit',
                    'NUL' => 'Aucun solde',
                    default => '—',
                } }}
            </dd>

            <dt class="text-gray-500 dark:text-gray-400">Solde FRS</dt>
            <dd class="text-gray-900 dark:text-gray-100">{{ \App\Support\Money::formatEuros($line->normalized_balance ?? 0) }}</dd>

            <dt class="text-gray-500 dark:text-gray-400">Solde comptable</dt>
            <dd class="text-gray-900 dark:text-gray-100">{{ \App\Support\Money::formatEuros($line->book_balance_snapshot) }}</dd>

            <dt class="text-gray-500 dark:text-gray-400">Écart</dt>
            <dd class="text-gray-900 dark:text-gray-100">{{ \App\Support\Money::formatEuros($line->gap ?? 0) }}</dd>

            <dt class="text-gray-500 dark:text-gray-400">Statut</dt>
            <dd class="text-gray-900 dark:text-gray-100">
                {{ match ($line->status) {
                    'ECART_A_JUSTIFIER' => 'Écart à justifier',
                    'ECART_EXPLIQUE' => 'Écart expliqué',
                    'ECART_NON_EXPLIQUE' => 'Écart non expliqué',
                    'RECIPROQUE' => 'Réciproque',
                    'VALIDE' => 'Validé',
                    default => $line->status,
                } }}
            </dd>

            @if ($line->qualification)
                <dt class="text-gray-500 dark:text-gray-400">Qualification</dt>
                <dd class="text-gray-900 dark:text-gray-100">
                    {{ $line->qualification === 'EXPLIQUE' ? 'Expliqué' : 'Non expliqué' }}
                </dd>
            @endif

            <dt class="text-gray-500 dark:text-gray-400">Commentaire du fournisseur</dt>
            <dd class="text-gray-900 dark:text-gray-100 col-span-2">{{ $line->comment ?? '—' }}</dd>

            @if ($line->internal_note)
                <dt class="text-gray-500 dark:text-gray-400">Note interne (justificatif)</dt>
                <dd class="text-gray-900 dark:text-gray-100 col-span-2">{{ $line->internal_note }}</dd>
            @endif

            <dt class="text-gray-500 dark:text-gray-400">Pièce jointe</dt>
            <dd class="text-gray-900 dark:text-gray-100">
                @if ($line->file)
                    <a href="{{ route('reconciliation.view-file', $line) }}" data-no-swup target="_blank" rel="noopener" class="text-brand-600 hover:underline">
                        Visualiser
                    </a>
                    <span class="text-gray-300 dark:text-gray-600">·</span>
                    <a href="{{ route('reconciliation.download', $line) }}" data-no-swup class="text-brand-600 hover:underline">
                        Télécharger
                    </a>
                @else
                    —
                @endif
            </dd>
        </dl>

        @if ($line->messages->isNotEmpty())
            <div class="mt-5 pt-4 border-t border-gray-100 dark:border-gray-700">
                <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Conversation par mail</h4>
                <div class="space-y-2 max-h-48 overflow-auto">
                    @foreach ($line->messages as $message)
                        <div class="rounded-md border border-gray-200 dark:border-gray-700 px-3 py-2">
                            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $message->sender === 'fournisseur' ? 'Fournisseur' : 'Nous' }}
                                <span class="font-normal">· {{ $message->created_at->format('d/m/Y H:i') }}</span>
                            </p>
                            <p class="text-sm text-gray-800 dark:text-gray-200 whitespace-pre-line">{{ $message->body }}</p>
                            @if ($message->attachments->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($message->attachments as $attachment)
                                        <a href="{{ route('reconciliation.message.attachment.download', $attachment) }}" data-no-swup
                                            title="{{ $attachment->file->original_name }}"
                                            class="inline-flex items-center gap-1.5 pl-2 pr-2.5 py-1 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                                            <svg class="h-3.5 w-3.5 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 3a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5H7z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 3v5h5" />
                                            </svg>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mt-6 flex justify-between items-center">
            <a href="{{ route('reconciliation.message.compose', $line) }}"
                class="text-xs font-semibold text-brand-700 dark:text-brand-300 hover:underline">
                {{ $line->messages->isNotEmpty() ? 'Continuer la conversation' : 'Envoyer un mail' }}
            </a>
            <button type="button" @click="detailsOpen = false"
                class="px-3 py-2 rounded-md border border-gray-300 dark:border-gray-700 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                Fermer
            </button>
        </div>
    </div>
</div>
