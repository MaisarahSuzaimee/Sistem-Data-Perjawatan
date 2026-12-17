<?php

namespace App\Filament\Resources\Warans\Widgets;

use App\Models\Waran;
use Filament\Widgets\StatsOverviewWidget;

class WaranStats extends StatsOverviewWidget
{
    protected string $view = 'filament.widgets.waran-stats';

    public int $totalWaran = 0;

    public int $seimbang = 0;

    public int $tidakSeimbang = 0;

    public float $seimbangPct = 0;

    public float $tidakSeimbangPct = 0;

    public function mount(): void
    {
        // Same status_jik accessor as the Waran table (jik_count vs isi_count),
        // including PTJ-scoped counts for role=user and neutral warans with jenis=null.
        $warans = Waran::query()->get();

        $this->totalWaran = $warans->count();
        $this->seimbang = $warans
            ->filter(fn (Waran $waran): bool => $waran->status_jik === 'Seimbang')
            ->count();
        $this->tidakSeimbang = $this->totalWaran - $this->seimbang;
        $this->seimbangPct = $this->totalWaran
            ? round(($this->seimbang / $this->totalWaran) * 100, 1)
            : 0;
        $this->tidakSeimbangPct = $this->totalWaran
            ? round(($this->tidakSeimbang / $this->totalWaran) * 100, 1)
            : 0;
    }
}
