<?php

namespace App\Http\Controllers;

use App\Models\AccountMapping;
use App\Models\DefaultCcEmail;
use App\Models\Entity;
use App\Models\Supplier;
use App\Rules\ValidSiretChecksum;
use App\Services\Referential\SiretLookupService;
use App\Services\Referential\SupplierReferentialImportService;
use App\Support\Siret;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReferentialController extends Controller
{
    public function index(): View
    {
        return view('referentiel.index', [
            'entities' => Entity::orderBy('name')->get(),
            'suppliers' => Supplier::with(['contacts', 'accountMappings.entity'])->orderBy('unified_name')->get(),
            'defaultCcEmails' => DefaultCcEmail::orderBy('email')->get(),
        ]);
    }

    public function storeEntity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:entities,name'],
        ]);

        Entity::create([
            'name' => $validated['name'],
        ]);

        return redirect()
            ->route('referentiel.index')
            ->with('status', "Entité « {$validated['name']} » créée.");
    }

    public function updateEntity(Request $request, Entity $entity): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('entities', 'name')->ignore($entity->id)],
        ]);

        $entity->update([
            'name' => $validated['name'],
        ]);

        return redirect()
            ->route('referentiel.index')
            ->with('status', "Entité « {$entity->name} » mise à jour.");
    }

    public function destroyEntity(Entity $entity): RedirectResponse
    {
        $name = $entity->name;
        $entity->delete();

        return redirect()
            ->route('referentiel.index')
            ->with('status', "Entité « {$name} » supprimée.");
    }

    public function storeSupplier(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'unified_name' => ['required', 'string', 'max:255', 'unique:suppliers,unified_name'],
            'primary_email' => ['required', 'email'],
            // Renseigné uniquement depuis l'écran d'aperçu de l'import
            // multi-fournisseurs (création sans quitter l'écran) ; absent du
            // formulaire Référentiel classique, d'où le nullable.
            'siret' => ['nullable', new ValidSiretChecksum, 'unique:suppliers,siret'],
        ]);

        $supplier = Supplier::create([
            'unified_name' => $validated['unified_name'],
            'active' => true,
            'siret' => $validated['siret'] ?? null,
        ]);

        $supplier->contacts()->create([
            'email' => $validated['primary_email'],
            'role' => 'primary',
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $supplier->id,
                'unified_name' => $supplier->unified_name,
            ], 201);
        }

        return redirect()
            ->route('referentiel.index')
            ->with('status', "Fournisseur « {$validated['unified_name']} » créé.");
    }

    public function updateSupplier(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'unified_name' => ['required', 'string', 'max:255', Rule::unique('suppliers', 'unified_name')->ignore($supplier->id)],
            'siret' => ['nullable', new ValidSiretChecksum, Rule::unique('suppliers', 'siret')->ignore($supplier->id)],
            'primary_email' => ['required', 'email'],
            'secondary_emails' => ['nullable', 'array'],
            'secondary_emails.*' => ['nullable', 'email'],
            'entity_ids' => ['nullable', 'array'],
            'entity_ids.*' => ['integer', 'exists:entities,id'],
        ]);

        $supplier->update([
            'unified_name' => $validated['unified_name'],
            'siret' => $validated['siret'] ?? null,
        ]);

        $supplier->contacts()->updateOrCreate(
            ['role' => 'primary'],
            ['email' => $validated['primary_email']]
        );

        // Un fournisseur peut avoir plusieurs e-mails secondaires, toujours
        // mis en copie à l'envoi (jamais en "À") : resynchronisés en entier
        // à chaque modification plutôt que diffés un par un, car ils ne sont
        // référencés nulle part ailleurs par identifiant.
        $supplier->contacts()->where('role', 'secondary')->delete();

        collect($validated['secondary_emails'] ?? [])
            ->map(fn (?string $email) => trim((string) $email))
            ->filter()
            ->unique()
            ->reject(fn (string $email) => strcasecmp($email, $validated['primary_email']) === 0)
            ->each(fn (string $email) => $supplier->contacts()->create(['email' => $email, 'role' => 'secondary']));

        $desiredEntityIds = collect($validated['entity_ids'] ?? [])->map(fn ($id) => (int) $id)->unique();
        $currentMappings = $supplier->accountMappings;
        $currentEntityIds = $currentMappings->pluck('entity_id')->unique();

        foreach ($currentMappings as $mapping) {
            if (! $desiredEntityIds->contains($mapping->entity_id)) {
                $mapping->update(['supplier_id' => null]);
            }
        }

        foreach ($desiredEntityIds as $entityId) {
            if (! $currentEntityIds->contains($entityId)) {
                // Pas de compte auxiliaire ici : un rattachement fait depuis
                // cette modale n'a pas de code réel, et en inventer un
                // n'aidait jamais le rapprochement automatique d'une balance
                // importée (voir migration make_account_mappings_account_code_nullable).
                AccountMapping::create([
                    'entity_id' => $entityId,
                    'supplier_id' => $supplier->id,
                ]);
            }
        }

        return redirect()
            ->route('referentiel.index')
            ->with('status', "Fournisseur « {$supplier->unified_name} » mis à jour.");
    }

    public function destroySupplier(Supplier $supplier): RedirectResponse
    {
        $name = $supplier->unified_name;
        $supplier->delete();

        return redirect()
            ->route('referentiel.index')
            ->with('status', "Fournisseur « {$name} » supprimé.");
    }

    /**
     * Ajoute un e-mail de l'équipe interne à la liste des Cc par défaut,
     * repris à chaque envoi/relance de circularisation (CampaignInvitationService,
     * CampaignReminderService) mais toujours modifiable ponctuellement.
     */
    public function storeDefaultCcEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'unique:default_cc_emails,email'],
        ], [
            'email.unique' => 'Cet e-mail est déjà dans la liste.',
        ]);

        DefaultCcEmail::create(['email' => $validated['email']]);

        return redirect()
            ->route('referentiel.index')
            ->with('status', "E-mail « {$validated['email']} » ajouté à la liste des Cc par défaut.");
    }

    public function destroyDefaultCcEmail(DefaultCcEmail $defaultCcEmail): RedirectResponse
    {
        $email = $defaultCcEmail->email;
        $defaultCcEmail->delete();

        return redirect()
            ->route('referentiel.index')
            ->with('status', "E-mail « {$email} » retiré de la liste des Cc par défaut.");
    }

    /**
     * Vérification en temps réel pendant la saisie du SIRET (écran
     * Référentiel) : format (14 chiffres) + clé de contrôle Luhn, unicité en
     * base, et existence réelle auprès de l'API publique de l'État (gratuite,
     * sans clé) — voir SiretLookupService. Cette dernière vérification est
     * purement indicative et n'empêche jamais la saisie : l'API peut être
     * indisponible ou ne pas référencer un établissement à diffusion non
     * publique.
     */
    public function checkSiret(Request $request, SiretLookupService $lookup): JsonResponse
    {
        $validated = $request->validate([
            'siret' => ['required', 'string'],
            'supplier_id' => ['nullable', 'integer'],
        ]);

        $siret = $validated['siret'];
        $validFormat = Siret::isValidFormat($siret);
        $validChecksum = $validFormat && Siret::isValidChecksum($siret);

        $alreadyUsed = $validFormat && Supplier::where('siret', $siret)
            ->when($validated['supplier_id'] ?? null, fn ($query, $id) => $query->where('id', '!=', $id))
            ->exists();

        $insee = ['checked' => false, 'exists' => null, 'company_name' => null];

        if ($validFormat && $validChecksum && ! $alreadyUsed) {
            $insee = $lookup->lookup($siret);
        }

        return response()->json([
            'valid_format' => $validFormat,
            'valid_checksum' => $validChecksum,
            'already_used' => $alreadyUsed,
            'insee_checked' => $insee['checked'],
            'insee_exists' => $insee['exists'],
            'insee_company_name' => $insee['company_name'],
        ]);
    }

    /**
     * Vérification en temps réel pendant la saisie du nom unifié (écran
     * Référentiel, modale de modification) : unicité en base, pour afficher
     * l'erreur dans la modale sans attendre la soumission du formulaire.
     */
    public function checkUnifiedName(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'unified_name' => ['required', 'string'],
            'supplier_id' => ['nullable', 'integer'],
        ]);

        $name = trim($validated['unified_name']);

        $available = $name !== '' && ! Supplier::where('unified_name', $name)
            ->when($validated['supplier_id'] ?? null, fn ($query, $id) => $query->where('id', '!=', $id))
            ->exists();

        return response()->json(['available' => $available]);
    }

    public function importSuppliers(Request $request, SupplierReferentialImportService $service): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls'],
        ]);

        $result = $service->import($validated['file']->getRealPath());

        $status = "{$result->suppliersCreated} fournisseur(s) créé(s), {$result->entitiesCreated} entité(s) créée(s), ".
            "{$result->suppliersAlreadyExisting} déjà existant(s), {$result->suppliersSkippedNoEmail} ignoré(s) faute d'e-mail de contact.";

        return redirect()
            ->route('referentiel.index')
            ->with('status', $status);
    }
}
