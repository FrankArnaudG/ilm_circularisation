<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Consultation du journal d'audit (CLAUDE.md §11/§13) : lecture seule, pour
 * que l'équipe interne puisse retracer qui a fait quoi, sur quel objet.
 * Pas encore restreint au rôle admin (aucune autre page de l'app n'impose
 * de contrôle par rôle pour l'instant) : simplification connue à lever au
 * durcissement sécurité (CLAUDE.md §5, étape 10).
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
