<?php

namespace App\Filament\Resources\WaranJawatans\Widgets;

use App\Models\WaranJawatan;
use Filament\Widgets\StatsOverviewWidget;

class WaranJawatanStats extends StatsOverviewWidget
{
    protected string $view = 'filament.widgets.waran-jawatan-stats';

    public int $currentTotal = 0;

    public int $pengisian = 0;

    public int $kekosongan = 0;

    public float $pengisianPct = 0;

    public float $kekosonganPct = 0;

    public function mount(): void
    {
        $total = WaranJawatan::count();

        $this->currentTotal = $total;
        $this->pengisian = WaranJawatan::whereNotNull('pegawai_id')->count();
        $this->kekosongan = max(0, $total - $this->pengisian);
        $this->pengisianPct = $total ? round(($this->pengisian / $total) * 100, 1) : 0;
        $this->kekosonganPct = $total ? round(($this->kekosongan / $total) * 100, 1) : 0;
    }
}
