<div x-show="conversationOpen" x-cloak @keydown.escape.window="conversationOpen = false"
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4">
    <div @click.outside="conversationOpen = false" class="w-full max-w-lg rounded-lg bg-white dark:bg-gray-800 shadow-xl p-6 text-left">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Conversation par mail</h3>
            <button type="button" @click="conversationOpen = false" aria-label="Fermer" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div x-data x-ref="conversationThread"
            x-init="$nextTick(() => $refs.conversationThread.scrollTop = $refs.conversationThread.scrollHeight)"
            class="space-y-2 max-h-96 overflow-y-auto rounded-md bg-gray-50 dark:bg-gray-900/40 p-3">
            @foreach ($line->messages as $message)
                @php $isStaff = $message->sender !== 'fournisseur'; @endphp
                <div class="flex {{ $isStaff ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[85%] rounded-lg px-3 py-2 shadow-sm {{ $isStaff ? 'bg-brand-600 text-white' : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200' }}">
                        <p class="text-xs font-semibold mb-0.5 {{ $isStaff ? 'text-brand-100' : 'text-gray-500 dark:text-gray-400' }}">
                            {{ $isStaff ? 'Nous' : 'Fournisseur' }}
                            <span class="font-normal">· {{ $message->created_at->format('d/m/Y H:i') }}</span>
                        </p>
                        <p class="text-sm whitespace-pre-line">{{ $message->body }}</p>
                        @if ($message->attachments->isNotEmpty())
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($message->attachments as $attachment)
                                    <a href="{{ route('reconciliation.message.attachment.download', $attachment) }}" data-no-swup
                                        title="{{ $attachment->file->original_name }}"
                                        class="inline-flex items-center gap-2 max-w-[220px] pl-3 pr-3 py-1 rounded-md text-xs {{ $isStaff ? 'bg-brand-700/60 hover:bg-brand-700' : 'bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600' }}">
                                        <span class="truncate font-semibold {{ $isStaff ? 'text-white' : 'text-brand-700 dark:text-brand-300' }}">{{ $attachment->file->original_name }}</span>
                                        <span class="shrink-0 {{ $isStaff ? 'text-brand-100' : 'text-gray-500 dark:text-gray-400' }}">({{ number_format($attachment->file->size / 1024, 0) }} Ko)</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 flex justify-between items-center">
            <a href="{{ route('reconciliation.message.compose', $line) }}"
                class="text-xs font-semibold text-brand-700 dark:text-brand-300 hover:underline">
                Envoyer un autre mail
            </a>
            <button type="button" @click="conversationOpen = false"
                class="px-3 py-2 rounded-md border border-gray-300 dark:border-gray-700 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                Fermer
            </button>
        </div>
    </div>
</div>
