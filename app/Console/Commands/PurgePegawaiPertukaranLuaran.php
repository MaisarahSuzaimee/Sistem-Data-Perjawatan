<?php

namespace App\Console\Commands;

use App\JenisPergerakan;
use App\Models\Pegawai;
use App\Models\PergerakanPegawai;
use App\Models\WaranJawatan;
use App\Services\BuangPegawaiFromWaranService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PurgePegawaiPertukaranLuaran extends Command
{
    protected $signature = 'pegawai:purge-pertukaran-luaran';

    protected $description = 'Apply due dalaman/luaran/penamatan putus sandang; soft-delete luaran at +1 month; force-delete luaran at +3 months';

    public function handle(BuangPegawaiFromWaranService $service): int
    {
        $today = Carbon::today();
        $softDeleteCutoff = $today->copy()->subMonth()->toDateString();
        $forceDeleteCutoff = $today->copy()->subMonths(3)->toDateString();

        $dalamanApplied = 0;
        $penamatanApplied = 0;
        $deactivated = 0;
        $softDeleted = 0;
        $forceDeleted = 0;

        PergerakanPegawai::query()
            ->where('jenis_pergerakan', JenisPergerakan::PERTUKARAN_DALAMAN->value)
            ->whereDate('tarikh_putus_sandang', '<=', $today->toDateString())
            ->orderBy('id')
            ->each(function (PergerakanPegawai $pergerakan) use ($service, &$dalamanApplied): void {
                $pegawai = Pegawai::withoutGlobalScopes()->find($pergerakan->pegawai_id);

                if (! $pegawai) {
                    return;
                }

                $pendingPtj = filled($pergerakan->ptj_lama_id)
                    && (int) $pegawai->ptj_id === (int) $pergerakan->ptj_lama_id;
                $pendingWaran = WaranJawatan::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->exists();

                if (! $pendingPtj && ! $pendingWaran) {
                    return;
                }

                $service->applyPertukaranDalamanPutusSandang($pergerakan);
                $dalamanApplied++;
                $this->info("Applied dalaman transfer for pegawai {$pegawai->nama} ({$pegawai->nokp}).");
            });

        PergerakanPegawai::query()
            ->where('jenis_pergerakan', JenisPergerakan::PENAMATAN_PERKHIDMATAN->value)
            ->whereDate('tarikh_putus_sandang', '<=', $today->toDateString())
            ->orderBy('id')
            ->each(function (PergerakanPegawai $pergerakan) use ($service, &$penamatanApplied): void {
                $pegawai = Pegawai::withoutGlobalScopes()->find($pergerakan->pegawai_id);

                if (! $pegawai) {
                    return;
                }

                $stillOnWaran = WaranJawatan::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->exists();

                if (! $stillOnWaran) {
                    return;
                }

                $waran = filled($pergerakan->waran_jawatan_id)
                    ? WaranJawatan::query()->find($pergerakan->waran_jawatan_id)
                    : null;

                $service->applyPenamatanPutusSandang($pegawai, $waran);
                $penamatanApplied++;
                $this->info("Detached waran for penamatan pegawai {$pegawai->nama} ({$pegawai->nokp}).");
            });

        Pegawai::query()
            ->whereHas('pergerakanPegawais', function ($query) use ($today): void {
                $query->where('jenis_pergerakan', JenisPergerakan::PERTUKARAN_LUARAN->value)
                    ->whereDate('tarikh_putus_sandang', '<=', $today->toDateString());
            })
            ->each(function (Pegawai $pegawai) use ($service, &$deactivated): void {
                $needsDeactivate = $pegawai->status !== Pegawai::STATUS_TIDAK_AKTIF
                    || WaranJawatan::query()->where('pegawai_id', $pegawai->id)->exists();

                if (! $needsDeactivate) {
                    return;
                }

                $service->applyPertukaranLuaranPutusSandang($pegawai);
                $deactivated++;
                $this->info("Deactivated pegawai {$pegawai->nama} ({$pegawai->nokp}).");
            });

        Pegawai::query()
            ->whereHas('pergerakanPegawais', function ($query) use ($softDeleteCutoff): void {
                $query->where('jenis_pergerakan', JenisPergerakan::PERTUKARAN_LUARAN->value)
                    ->whereDate('tarikh_putus_sandang', '<=', $softDeleteCutoff);
            })
            ->each(function (Pegawai $pegawai) use (&$softDeleted): void {
                $pegawai->delete();
                $softDeleted++;
                $this->info("Soft-deleted pegawai {$pegawai->nama} ({$pegawai->nokp}).");
            });

        Pegawai::withTrashed()
            ->whereHas('pergerakanPegawais', function ($query) use ($forceDeleteCutoff): void {
                $query->where('jenis_pergerakan', JenisPergerakan::PERTUKARAN_LUARAN->value)
                    ->whereDate('tarikh_putus_sandang', '<=', $forceDeleteCutoff);
            })
            ->each(function (Pegawai $pegawai) use (&$forceDeleted): void {
                $pegawai->forceDelete();
                $forceDeleted++;
                $this->info("Force-deleted pegawai {$pegawai->nama} ({$pegawai->nokp}).");
            });

        $this->info("Dalaman applied: {$dalamanApplied}. Penamatan detached: {$penamatanApplied}. Luaran deactivated: {$deactivated}. Soft-deleted: {$softDeleted}. Force-deleted: {$forceDeleted}.");

        return self::SUCCESS;
    }
}
