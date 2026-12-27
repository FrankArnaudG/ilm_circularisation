<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Activation/désactivation des comptes internes (CLAUDE.md §3/§11) : un
 * compte fraîchement créé via /register démarre désactivé
 * (RegisteredUserController::store) et reste bloqué par
 * EnsureAccountIsActive tant qu'un administrateur ne l'active pas ici.
 * Réservé au rôle admin (EnsureUserIsAdmin).
 */
class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('q');

        $users = User::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function activate(User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $before = ['active' => $user->active];
        $user->update(['active' => true]);

        $auditLogger->log(auth()->id(), 'user.activated', $user, $before, ['active' => true]);

        return back()->with('status', "Compte de {$user->name} activé.");
    }

    public function deactivate(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => "Tu ne peux pas désactiver ton propre compte."]);
        }

        $before = ['active' => $user->active];
        $user->update(['active' => false]);

        $auditLogger->log(auth()->id(), 'user.deactivated', $user, $before, ['active' => false]);

        return back()->with('status', "Compte de {$user->name} désactivé.");
    }
}
