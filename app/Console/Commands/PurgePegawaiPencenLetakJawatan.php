<?php

namespace App\Console\Commands;

use App\Models\LetakJawatan;
use App\Models\Pegawai;
use App\Models\Pencen;
use App\Models\WaranJawatan;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class PurgePegawaiPencenLetakJawatan extends Command
{
    protected $signature = 'pegawai:purge-pencen-letak-jawatan';

    protected $description = 'Deactivate pegawai on pencen/letak effective date; soft-delete at +1 month; force-delete at +3 months';

    public function handle(): int
    {
        $today = Carbon::today();
        $softDeleteCutoff = $today->copy()->subMonth()->toDateString();
        $forceDeleteCutoff = $today->copy()->subMonths(3)->toDateString();

        $deactivated = $this->deactivateDuePegawai($today->toDateString());
        $softDeleted = $this->softDeleteDuePegawai($softDeleteCutoff);
        $forceDeleted = $this->forceDeleteDuePegawai($forceDeleteCutoff);

        $this->info("Deactivated: {$deactivated}. Soft-deleted: {$softDeleted}. Force-deleted: {$forceDeleted}.");

        return self::SUCCESS;
    }

    protected function deactivateDuePegawai(string $cutoff): int
    {
        $count = 0;

        foreach ($this->nokpsDueBy($cutoff) as $nokp) {
            $pegawai = Pegawai::withoutGlobalScopes()
                ->where('nokp', $nokp)
                ->first();

            if (! $pegawai) {
                continue;
            }

            $needsDeactivate = $pegawai->status !== Pegawai::STATUS_TIDAK_AKTIF
                || WaranJawatan::query()->where('pegawai_id', $pegawai->id)->exists();

            if (! $needsDeactivate) {
                continue;
            }

            $pegawai->update([
                'status' => Pegawai::STATUS_TIDAK_AKTIF,
            ]);

            WaranJawatan::query()
                ->where('pegawai_id', $pegawai->id)
                ->update(['pegawai_id' => null]);

            $count++;
            $this->info("Deactivated pegawai {$pegawai->nama} ({$pegawai->nokp}).");
        }

        return $count;
    }

    protected function softDeleteDuePegawai(string $cutoff): int
    {
        $count = 0;

        foreach ($this->nokpsDueBy($cutoff) as $nokp) {
            $pegawai = Pegawai::withoutGlobalScopes()
                ->where('nokp', $nokp)
                ->first();

            if (! $pegawai || $pegawai->trashed()) {
                continue;
            }

            if ($pegawai->status !== Pegawai::STATUS_TIDAK_AKTIF) {
                $pegawai->update([
                    'status' => Pegawai::STATUS_TIDAK_AKTIF,
                ]);

                WaranJawatan::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->update(['pegawai_id' => null]);
            }

            $pegawai->delete();
            $count++;
            $this->info("Soft-deleted pegawai {$pegawai->nama} ({$pegawai->nokp}).");
        }

        return $count;
    }

    protected function forceDeleteDuePegawai(string $cutoff): int
    {
        $count = 0;

        foreach ($this->nokpsDueBy($cutoff) as $nokp) {
            $pegawai = Pegawai::withoutGlobalScopes()
                ->withTrashed()
                ->where('nokp', $nokp)
                ->first();

            if (! $pegawai) {
                continue;
            }

            $nama = $pegawai->nama;
            $pegawai->forceDelete();
            $count++;
            $this->info("Force-deleted pegawai {$nama} ({$nokp}).");
        }

        return $count;
    }

    /**
     * @return Collection<int, string>
     */
    protected function nokpsDueBy(string $cutoff): Collection
    {
        $letakNokps = LetakJawatan::withoutGlobalScopes()
            ->whereNotNull('nokp')
            ->where('nokp', '!=', '')
            ->whereDate('tarikh_kuatkuasa', '<=', $cutoff)
            ->pluck('nokp');

        $pencenNokps = Pencen::withoutGlobalScopes()
            ->whereNotNull('nokp')
            ->where('nokp', '!=', '')
            ->where(function ($query) use ($cutoff): void {
                $query->whereDate('tarikh_kuatkuasa', '<=', $cutoff)
                    ->orWhere(function ($query) use ($cutoff): void {
                        $query->whereNull('tarikh_kuatkuasa')
                            ->whereDate('tarikh_pencen', '<=', $cutoff);
                    });
            })
            ->pluck('nokp');

        return $letakNokps
            ->merge($pencenNokps)
            ->filter()
            ->unique()
            ->values();
    }
}
