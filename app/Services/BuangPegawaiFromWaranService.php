<?php

namespace App\Services;

use App\Filament\Resources\Pegawais\PegawaiResource;
use App\JenisPergerakan;
use App\Models\LetakJawatan;
use App\Models\Pegawai;
use App\Models\Pencen;
use App\Models\PergerakanPegawai;
use App\Models\PertukaranLuaran;
use App\Models\Ptj;
use App\Models\User;
use App\Models\WaranJawatan;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuangPegawaiFromWaranService
{
    public const TRANSFER_NOTIFICATION_TITLE = 'Makluman Pegawai Baharu';

    public const TRANSFER_NOTIFICATION_CATEGORY = 'pertukaran_dalaman';

    public const PENAMATAN_PREREQUISITE_MESSAGE = 'Sila tambah maklumat pegawai di bahagian Penamatan Perkhidmatan atau Letak Jawatan terlebih dahulu.';

    /**
     * Detach pegawai from waran jawatan and record pergerakan.
     *
     * @param  array{
     *     jenis_pergerakan: int|string,
     *     ptj_id?: int|string|null,
     *     tarikh_putus_sandang?: string|null,
     *     kementerian_jabatan?: string|null,
     *     catatan?: string|null
     * }  $data
     */
    public function handle(WaranJawatan $record, array $data, ?User $actor = null): void
    {
        $actor ??= auth()->user();

        if ($actor?->isUser() && $record->is_kup) {
            throw ValidationException::withMessages([
                'pegawai_id' => 'Nama penyandang KUP tidak boleh diubah.',
            ]);
        }

        $jenis = JenisPergerakan::tryFrom((int) ($data['jenis_pergerakan'] ?? 0));

        if ($jenis === null) {
            throw ValidationException::withMessages([
                'jenis_pergerakan' => 'Jenis pergerakan diperlukan.',
            ]);
        }

        $pegawai = Pegawai::withoutGlobalScopes()->with('jawatan_gred')->find($record->pegawai_id);

        if (! $pegawai) {
            $record->update(['pegawai_id' => null]);

            return;
        }

        match ($jenis) {
            JenisPergerakan::PERTUKARAN_DALAMAN => $this->handlePertukaranDalaman($record, $pegawai, $data, $actor),
            JenisPergerakan::PERTUKARAN_LUARAN => $this->handlePertukaranLuaran($record, $pegawai, $data),
            JenisPergerakan::PENAMATAN_PERKHIDMATAN => $this->handlePenamatanPerkhidmatan($record, $pegawai, $data),
            JenisPergerakan::RALAT => $this->handleRalat($record, $pegawai, $data),
            default => throw ValidationException::withMessages([
                'jenis_pergerakan' => 'Jenis pergerakan ini belum tersedia.',
            ]),
        };
    }

    /**
     * Correction: detach pegawai from waran immediately without changing pegawai status/PTJ
     * and without creating a pergerakan_pegawai record.
     *
     * @param  array{catatan?: string|null}  $data
     */
    protected function handleRalat(WaranJawatan $record, Pegawai $pegawai, array $data): void
    {
        $record->update(['pegawai_id' => null]);
    }

    public function hasPenamatanRecord(Pegawai $pegawai): bool
    {
        return $this->findPencenForPegawai($pegawai) !== null
            || $this->findLetakJawatanForPegawai($pegawai) !== null;
    }

    public function findPencenForPegawai(Pegawai $pegawai): ?Pencen
    {
        /** @var Pencen|null $match */
        $match = $this->latestMatchingRecord(Pencen::class, $pegawai);

        return $match;
    }

    public function findLetakJawatanForPegawai(Pegawai $pegawai): ?LetakJawatan
    {
        /** @var LetakJawatan|null $match */
        $match = $this->latestMatchingRecord(LetakJawatan::class, $pegawai);

        return $match;
    }

    /**
     * @param  class-string<Pencen|LetakJawatan>  $modelClass
     */
    protected function latestMatchingRecord(string $modelClass, Pegawai $pegawai): Pencen|LetakJawatan|null
    {
        if (filled($pegawai->nokp)) {
            $match = $modelClass::withoutGlobalScopes()
                ->where('nokp', $pegawai->nokp)
                ->orderByDesc('id')
                ->first();

            if ($match) {
                return $match;
            }
        }

        if (blank($pegawai->nokp) && filled($pegawai->nama)) {
            return $modelClass::withoutGlobalScopes()
                ->where('nama', $pegawai->nama)
                ->orderByDesc('id')
                ->first();
        }

        return null;
    }

    /**
     * @param  array{
     *     tarikh_putus_sandang?: string|null,
     *     catatan?: string|null
     * }  $data
     */
    protected function handlePenamatanPerkhidmatan(WaranJawatan $record, Pegawai $pegawai, array $data): void
    {
        $pencen = $this->findPencenForPegawai($pegawai);
        $letakJawatan = $this->findLetakJawatanForPegawai($pegawai);

        if ($pencen === null && $letakJawatan === null) {
            throw ValidationException::withMessages([
                'jenis_pergerakan' => self::PENAMATAN_PREREQUISITE_MESSAGE,
            ]);
        }

        if (blank($data['tarikh_putus_sandang'] ?? null)) {
            throw ValidationException::withMessages([
                'tarikh_putus_sandang' => 'Tarikh putus sandang diperlukan.',
            ]);
        }

        $previousPtjId = filled($pegawai->ptj_id) ? (int) $pegawai->ptj_id : null;

        if ($previousPtjId === null) {
            throw ValidationException::withMessages([
                'ptj_id' => 'PTJ semasa pegawai tidak dijumpai.',
            ]);
        }

        $putusSandang = Carbon::parse($data['tarikh_putus_sandang'])->startOfDay();
        $isDue = $putusSandang->lessThanOrEqualTo(now()->startOfDay());

        DB::transaction(function () use ($record, $pegawai, $previousPtjId, $pencen, $letakJawatan, $data, $isDue): void {
            PergerakanPegawai::create([
                'pegawai_id' => $pegawai->id,
                'pencen_id' => $pencen?->id,
                'letak_jawatan_id' => $letakJawatan?->id,
                'ptj_lama_id' => $previousPtjId,
                'ptj_baru_id' => null,
                'waran_jawatan_id' => $record->id,
                'jenis_pergerakan' => JenisPergerakan::PENAMATAN_PERKHIDMATAN,
                'tarikh_putus_sandang' => $data['tarikh_putus_sandang'],
                'catatan' => filled($data['catatan'] ?? null) ? $data['catatan'] : null,
            ]);

            if ($isDue) {
                $this->applyPenamatanPutusSandang($pegawai, $record);
            }
        });
    }

    /**
     * Detach pegawai from waran jawatan after putus sandang (no status change).
     */
    public function applyPenamatanPutusSandang(Pegawai $pegawai, ?WaranJawatan $record = null): void
    {
        if ($record && (int) $record->pegawai_id === (int) $pegawai->id) {
            $record->update(['pegawai_id' => null]);

            return;
        }

        WaranJawatan::query()
            ->where('pegawai_id', $pegawai->id)
            ->update(['pegawai_id' => null]);
    }

    /**
     * @param  array{
     *     ptj_id?: int|string|null,
     *     tarikh_putus_sandang?: string|null,
     *     catatan?: string|null
     * }  $data
     */
    protected function handlePertukaranDalaman(WaranJawatan $record, Pegawai $pegawai, array $data, ?User $actor): void
    {
        $newPtjId = filled($data['ptj_id'] ?? null) ? (int) $data['ptj_id'] : null;

        if ($newPtjId === null) {
            throw ValidationException::withMessages([
                'ptj_id' => 'PTJ diperlukan.',
            ]);
        }

        if (blank($data['tarikh_putus_sandang'] ?? null)) {
            throw ValidationException::withMessages([
                'tarikh_putus_sandang' => 'Tarikh putus sandang diperlukan.',
            ]);
        }

        $previousPtjId = filled($pegawai->ptj_id) ? (int) $pegawai->ptj_id : null;

        if ($previousPtjId === null) {
            throw ValidationException::withMessages([
                'ptj_id' => 'PTJ semasa pegawai tidak dijumpai.',
            ]);
        }

        $putusSandang = Carbon::parse($data['tarikh_putus_sandang'])->startOfDay();
        $isDue = $putusSandang->lessThanOrEqualTo(now()->startOfDay());

        DB::transaction(function () use ($record, $pegawai, $previousPtjId, $newPtjId, $data, $isDue, $actor): void {
            $pergerakan = PergerakanPegawai::create([
                'pegawai_id' => $pegawai->id,
                'ptj_lama_id' => $previousPtjId,
                'ptj_baru_id' => $newPtjId,
                'waran_jawatan_id' => $record->id,
                'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_DALAMAN,
                'tarikh_putus_sandang' => $data['tarikh_putus_sandang'],
                'catatan' => filled($data['catatan'] ?? null) ? $data['catatan'] : null,
            ]);

            if ($isDue) {
                $this->applyPertukaranDalamanPutusSandang($pergerakan, $actor);
            }
        });
    }

    /**
     * Detach from waran and transfer pegawai to ptj_baru after putus sandang.
     */
    public function applyPertukaranDalamanPutusSandang(PergerakanPegawai $pergerakan, ?User $actor = null): void
    {
        if ($pergerakan->jenis_pergerakan !== JenisPergerakan::PERTUKARAN_DALAMAN) {
            return;
        }

        $pegawai = Pegawai::withoutGlobalScopes()->find($pergerakan->pegawai_id);

        if (! $pegawai) {
            return;
        }

        $previousPtjId = filled($pergerakan->ptj_lama_id) ? (int) $pergerakan->ptj_lama_id : null;
        $newPtjId = filled($pergerakan->ptj_baru_id) ? (int) $pergerakan->ptj_baru_id : null;

        if ($newPtjId === null) {
            return;
        }

        $alreadyOnDestination = (int) $pegawai->ptj_id === $newPtjId;
        $stillAssignedAnywhere = WaranJawatan::query()
            ->where('pegawai_id', $pegawai->id)
            ->exists();

        if ($alreadyOnDestination && ! $stillAssignedAnywhere) {
            return;
        }

        $shouldNotify = $previousPtjId !== null
            && $previousPtjId !== $newPtjId
            && ! $alreadyOnDestination;

        DB::transaction(function () use ($pegawai, $pergerakan, $newPtjId): void {
            $pegawai->update([
                'ptj_id' => $newPtjId,
                'bahagian_id' => null,
                'unit_id' => null,
                'subunit_id' => null,
                'ada_unit' => 0,
                'ada_subunit' => 0,
            ]);

            if (filled($pergerakan->waran_jawatan_id)) {
                WaranJawatan::query()
                    ->whereKey($pergerakan->waran_jawatan_id)
                    ->where('pegawai_id', $pegawai->id)
                    ->update(['pegawai_id' => null]);
            }

            WaranJawatan::query()
                ->where('pegawai_id', $pegawai->id)
                ->update(['pegawai_id' => null]);
        });

        if ($shouldNotify) {
            $this->notifyDestinationPtj($pegawai->fresh(), $actor, $previousPtjId, $newPtjId);
        }
    }

    /**
     * @param  array{
     *     tarikh_putus_sandang?: string|null,
     *     kementerian_jabatan?: string|null,
     *     catatan?: string|null
     * }  $data
     */
    protected function handlePertukaranLuaran(WaranJawatan $record, Pegawai $pegawai, array $data): void
    {
        if (blank($data['tarikh_putus_sandang'] ?? null)) {
            throw ValidationException::withMessages([
                'tarikh_putus_sandang' => 'Tarikh putus sandang diperlukan.',
            ]);
        }

        if (blank($data['kementerian_jabatan'] ?? null)) {
            throw ValidationException::withMessages([
                'kementerian_jabatan' => 'Kementerian / Jabatan Baru diperlukan.',
            ]);
        }

        $previousPtjId = filled($pegawai->ptj_id) ? (int) $pegawai->ptj_id : null;

        if ($previousPtjId === null) {
            throw ValidationException::withMessages([
                'ptj_id' => 'PTJ semasa pegawai tidak dijumpai.',
            ]);
        }

        if (blank($pegawai->nama) || blank($pegawai->nokp)) {
            throw ValidationException::withMessages([
                'pegawai_id' => 'Nama dan No. KP pegawai diperlukan.',
            ]);
        }

        $jawatanGred = $pegawai->jawatan_gred;
        $jawatanId = filled($jawatanGred?->jawatan_id) ? (int) $jawatanGred->jawatan_id : null;
        $gredId = filled($jawatanGred?->gred_id) ? (int) $jawatanGred->gred_id : null;

        if ($jawatanId === null || $gredId === null) {
            throw ValidationException::withMessages([
                'pegawai_id' => 'Jawatan dan gred pegawai diperlukan untuk pertukaran luaran.',
            ]);
        }

        $putusSandang = Carbon::parse($data['tarikh_putus_sandang'])->startOfDay();
        $isDue = $putusSandang->lessThanOrEqualTo(now()->startOfDay());

        DB::transaction(function () use ($record, $pegawai, $previousPtjId, $jawatanId, $gredId, $data, $isDue): void {
            $pertukaranLuaran = PertukaranLuaran::create([
                'ptj_id' => $previousPtjId,
                'jawatan_id' => $jawatanId,
                'gred_id' => $gredId,
                'nama' => $pegawai->nama,
                'nokp' => $pegawai->nokp,
                'kementerian_jabatan' => $data['kementerian_jabatan'],
            ]);

            PergerakanPegawai::create([
                'pegawai_id' => $pegawai->id,
                'pertukaran_luaran_id' => $pertukaranLuaran->id,
                'ptj_lama_id' => $previousPtjId,
                'ptj_baru_id' => null,
                'waran_jawatan_id' => $record->id,
                'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN,
                'tarikh_putus_sandang' => $data['tarikh_putus_sandang'],
                'catatan' => filled($data['catatan'] ?? null) ? $data['catatan'] : null,
            ]);

            if ($isDue) {
                $this->applyPertukaranLuaranPutusSandang($pegawai, $record);
            }
        });
    }

    /**
     * Set status tidak aktif and detach pegawai from the waran jawatan.
     */
    public function applyPertukaranLuaranPutusSandang(Pegawai $pegawai, ?WaranJawatan $record = null): void
    {
        $pegawai->update([
            'status' => Pegawai::STATUS_TIDAK_AKTIF,
        ]);

        if ($record && (int) $record->pegawai_id === (int) $pegawai->id) {
            $record->update(['pegawai_id' => null]);

            return;
        }

        WaranJawatan::query()
            ->where('pegawai_id', $pegawai->id)
            ->update(['pegawai_id' => null]);
    }

    /**
     * Cancel active pertukaran luaran: soft-delete rows and restore status aktif (no waran re-attach).
     */
    public function cancelPertukaranLuaran(Pegawai $pegawai): void
    {
        $pergerakans = PergerakanPegawai::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('jenis_pergerakan', JenisPergerakan::PERTUKARAN_LUARAN->value)
            ->get();

        if ($pergerakans->isEmpty()) {
            throw ValidationException::withMessages([
                'pegawai_id' => 'Tiada pertukaran luaran aktif untuk dibatalkan.',
            ]);
        }

        DB::transaction(function () use ($pegawai, $pergerakans): void {
            foreach ($pergerakans as $pergerakan) {
                if ($pergerakan->pertukaran_luaran_id) {
                    PertukaranLuaran::query()
                        ->whereKey($pergerakan->pertukaran_luaran_id)
                        ->get()
                        ->each(fn (PertukaranLuaran $luaran) => $luaran->forceDelete());
                }

                $pergerakan->forceDelete();
            }

            $pegawai->update([
                'status' => Pegawai::STATUS_AKTIF,
            ]);
        });
    }

    protected function notifyDestinationPtj(Pegawai $pegawai, ?User $actor, int $previousPtjId, int $newPtjId): void
    {
        $recipients = User::query()
            ->where('role', 3)
            ->where('ptj_id', $newPtjId)
            ->where('status', true)
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $sourcePtjName = Ptj::query()->find($previousPtjId)?->nama_ptj ?? 'PTJ lain';
        $destinationPtjName = Ptj::query()->find($newPtjId)?->nama_ptj ?? 'PTJ baharu';

        Notification::make()
            ->title(self::TRANSFER_NOTIFICATION_TITLE)
            ->body("Telah berpindah dari {$sourcePtjName} ke {$destinationPtjName}.")
            ->success()
            ->viewData([
                'category' => self::TRANSFER_NOTIFICATION_CATEGORY,
                'pegawai_id' => $pegawai->id,
                'ptj_lama_id' => $previousPtjId,
                'ptj_baru_id' => $newPtjId,
            ])
            ->actions([
                Action::make('view')
                    ->label('Lihat Pegawai')
                    ->url(PegawaiResource::getUrl('view', ['record' => $pegawai]))
                    ->markAsRead(),
            ])
            ->sendToDatabase($recipients);
    }
}
