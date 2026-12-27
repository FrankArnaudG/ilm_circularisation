<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Consultation du journal d'audit (CLAUDE.md §11/§13) : lecture seule, pour
 * que l'équipe interne puisse retracer qui a fait quoi, sur quel objet.
 * Réservé au rôle admin (EnsureUserIsAdmin, voir routes/web.php) : les
 * comptes agent n'y ont pas accès.
 */
class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $actionFilter = $request->query('action');

        $query = AuditLog::with('user')->orderByDesc('at');

        if ($actionFilter) {
            $query->where('action', $actionFilter);
        }

        return view('audit.index', [
            'entries' => $query->paginate(50)->withQueryString(),
            'actions' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action'),
            'actionFilter' => $actionFilter,
        ]);
    }
}
