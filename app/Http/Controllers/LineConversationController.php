<?php

namespace App\Http\Controllers;

use App\Models\CirculationLineMessageAttachment;
use App\Services\Reconciliation\LineConversationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Portail public du ticket de conversation ouvert sur un écart (voir
 * LineConversationService) : accessible sans connexion via un lien à usage
 * continu (conversation_token_hash, régénéré à chaque nouveau mail interne).
 * Même règle que le reste du portail : le solde comptable interne n'est
 * jamais affiché ici.
 */
class LineConversationController extends Controller
{
    public function show(string $token, LineConversationService $service): View|Response
    {
        $line = $service->findByToken($token);

        if ($line === null) {
            return response()->view('line-conversation.invalid', [], 404);
        }

        return view('line-conversation.show', [
            'token' => $token,
            'line' => $line,
        ]);
    }

    public function store(Request $request, string $token, LineConversationService $service): View|RedirectResponse|Response
    {
        $line = $service->findByToken($token);

        if ($line === null) {
            return response()->view('line-conversation.invalid', [], 404);
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240'],
        ], [
            'body.required' => 'Merci de saisir un message avant d\'envoyer.',
        ]);

        $service->reply($token, $validated['body'], $request->file('attachments', []));

        return redirect()
            ->route('line-conversation.show', $token)
            ->with('status', 'Votre message a bien été envoyé.');
    }

    public function downloadAttachment(string $token, CirculationLineMessageAttachment $attachment, LineConversationService $service): StreamedResponse
    {
        $line = $service->findByToken($token);

        abort_if($line === null || $attachment->message->line_id !== $line->id, 404);

        return Storage::disk('local')->download($attachment->file->storage_key, $attachment->file->original_name);
    }
}
