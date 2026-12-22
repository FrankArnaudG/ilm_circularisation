<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Campaign extends Model
{
    /** @use HasFactory<\Database\Factories\CampaignFactory> */
    use HasFactory;

    protected $fillable = [
        'period',
        'cutoff_date',
        'due_date',
        'tolerance_cents',
        'reminder_schedule',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'cutoff_date' => 'date',
            'due_date' => 'date',
            'reminder_schedule' => 'array',
        ];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(CirculationRequest::class, 'campaign_id');
    }

    /**
     * Libellé affichable de la/des période(s) : la balance étant désormais
     * saisie sur un intervalle de dates (period_start/period_end), pas un
     * simple mois, on affiche cet intervalle plutôt que la clé technique
     * « period » (AAAA-MM), qui reste utilisée pour le regroupement interne
     * et les routes. Une campagne peut désormais mélanger plusieurs
     * périodes (chaque demande garde la sienne, voir `requests.period`) :
     * dans ce cas, on liste les périodes distinctes réellement couvertes.
     */
    public function getPeriodLabelAttribute(): string
    {
        $periods = $this->requests()->whereNotNull('period')->distinct()->pluck('period');

        if ($periods->isEmpty()) {
            $periods = collect([$this->period]);
        }

        return $periods->map(fn (string $period) => $this->singlePeriodLabel($period))->implode(', ');
    }

    private function singlePeriodLabel(string $period): string
    {
        $start = BalanceImport::where('period', $period)->min('period_start');
        $end = BalanceImport::where('period', $period)->max('period_end');

        if ($start === null || $end === null) {
            return $period;
        }

        return Carbon::parse($start)->format('d/m/Y').' – '.Carbon::parse($end)->format('d/m/Y');
    }
}
