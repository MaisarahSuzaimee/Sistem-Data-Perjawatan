<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Waran extends Model
{
    protected $fillable = [
        'no_waran',
        'nama_waran',
        'tarikh_kuatkuasa',
        'jenis',
        'jik',
        'jik_tolak',
        'catatan',
        'parent_id',
    ];

    protected function casts(): array
    {
        return [
            'tarikh_kuatkuasa' => 'date',
        ];
    }

    protected function namaWaran(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => filled($value) ? mb_strtoupper(trim((string) $value), 'UTF-8') : null,
        );
    }

    // public function ptj()
    // {
    //     return $this->hasMany(Ptj::class);
    // }

    //     public function waranJawatan()
    // {
    //     return $this->hasMany(WaranJawatan::class, 'waran_id');
    // }

    public function waranJawatan()
    {
        return $this->hasMany(WaranJawatan::class, 'waran_id')
            ->with(['ptj', 'pegawai', 'aktiviti', 'jawatan']);
    }

    public function waranTolakJawatan()
    {
        return $this->hasMany(WaranJawatan::class, 'waran_tolak_id');
    }

    public function digantiOlehJawatan()
    {
        return $this->hasMany(WaranJawatan::class, 'menggantikan_waran_id');
    }

    public function hasAssignedPegawai(): bool
    {
        return $this->waranJawatan()
            ->withoutGlobalScopes()
            ->withTrashed()
            ->whereNotNull('pegawai_id')
            ->exists();
    }

    /**
     * @return Collection<int, array{label: string, inactive: bool}>
     */
    public function aktivitiListEntries(): Collection
    {
        $user = auth()->user();
        $items = $this->summaryJawatanQuery($user)->with('aktiviti')->get();

        return $items
            ->groupBy(
                fn ($wj) => $wj->aktiviti?->no_aktivit.' - '.$wj->aktiviti?->nama_aktiviti
            )
            ->map(function ($items, $aktivitiName): array {
                $count = $items->count();

                return [
                    'label' => $aktivitiName." ({$count})",
                    'inactive' => $items->every(fn ($item) => $item->status === 'removed'),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    public function aktivitiListItems(): Collection
    {
        return $this->aktivitiListEntries()
            ->map(function (array $entry): string {
                $class = $entry['inactive'] ? 'waran-summary-text is-inactive' : 'waran-summary-text';

                return "<span class='{$class}'>".e($entry['label']).'</span>';
            });
    }

    public function getAktivitiListAttribute()
    {
        return $this->aktivitiListItems()->join('<br>');
    }

    /**
     * @return Collection<int, array{label: string, inactive: bool}>
     */
    public function penempatanListEntries(): Collection
    {
        $user = auth()->user();
        $items = $this->summaryJawatanQuery($user)->with('ptj')->get();

        return $items
            ->groupBy(fn ($wj) => $wj->ptj?->nama_ptj)
            ->map(function ($items, $ptjName): array {
                $count = $items->count();

                return [
                    'label' => $ptjName." ({$count})",
                    'inactive' => $items->every(fn ($item) => $item->status === 'removed'),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    public function penempatanListItems(): Collection
    {
        return $this->penempatanListEntries()
            ->map(function (array $entry): string {
                $class = $entry['inactive'] ? 'waran-summary-text is-inactive' : 'waran-summary-text';

                return "<span class='{$class}'>".e($entry['label']).'</span>';
            });
    }

    public function getPenempatanListAttribute()
    {
        return $this->penempatanListItems()->join('<br>');
    }

    // public function getButiranListAttribute()
    // {
    //     $query = \App\Models\WaranJawatan::query();

    //     if ($this->jenis === 'tolak') {
    //         $items = $query->where('waran_tolak_id', $this->id)->get();
    //     } else {
    //         $items = $query->where('waran_id', $this->id)->get();
    //     }

    //     return $items
    //         ->groupBy('butiran')
    //         ->map(fn ($items, $butiran) =>
    //             $butiran . ' (' . $items->count() . ')'
    //         )
    //         ->values()
    //         ->join('<br>');
    // }

    public function getButiranListAttribute()
    {
        $items = $this->summaryJawatanQuery()->get();

        return $items
            ->groupBy('butiran')
            ->map(function ($items, $butiran) {

                $count = $items->count();

                // ONLY grey if ALL are inactive
                $isInactive = $items->every(fn ($item) => $item->status === 'removed');

                $class = $isInactive ? 'waran-summary-text is-inactive' : 'waran-summary-text';

                return "<span class='{$class}'>"
                    .$butiran." ({$count})"
                    .'</span>';
            })
            ->filter()
            ->join('<br>');

    }

    protected static function booted()
    {
        static::addGlobalScope('ptj_access', function (Builder $query) {

            $user = auth()->user();

            if (! $user) {
                return;
            }

            if (in_array($user->role, [1, 2])) {
                return;
            }

            $query->where(function ($q) use ($user) {

                // WaranJawatan belongs to user's PTJ
                $q->whereHas('waranJawatan', function ($sub) use ($user) {
                    $sub->where('ptj_id', $user->ptj_id);
                })

                // OR WaranJawatan has pegawai from user's PTJ
                    ->orWhereHas('waranJawatan.pegawai', function ($sub) use ($user) {
                        $sub->where('ptj_id', $user->ptj_id);
                    })

                // OR rejected waran jawatan
                    ->orWhereHas('waranTolakJawatan', function ($sub) use ($user) {
                        $sub->where('ptj_id', $user->ptj_id);
                    });

            });
        });

        static::deleting(function (Waran $waran): bool {
            return ! $waran->hasAssignedPegawai();
        });
    }

    // public function parent()
    // {
    //     return $this->belongsTo(Waran::class, 'parent_id');
    // }

    // public function children()
    // {
    //     return $this->hasMany(Waran::class, 'parent_id');
    // }

    private function summaryJawatanQuery(?User $user = null)
    {
        $query = WaranJawatan::query()->where('waran_id', $this->id);

        if ($user && ! $user->isSuperadmin() && ! $user->isAdmin()) {
            $query->where('ptj_id', $user->ptj_id);
        }

        return $query;
    }

    private function waranJawatanQuery()
    {
        $user = auth()->user();

        return WaranJawatan::query()
            ->when(! $user->isSuperadmin() && ! $user->isAdmin(), function ($q) use ($user) {
                $q->where('ptj_id', $user->ptj_id);
            });
    }

    // public function allWaranIds(): array
    // {
    //     return collect([$this->id])
    //         ->merge($this->children->pluck('id'))
    //         ->toArray();
    // }

    public function ptjDitambahCount(int $ptjId): int
    {
        return WaranJawatan::query()
            ->where('waran_id', $this->id)
            ->where('ptj_id', $ptjId)
            ->whereNull('deleted_at')
            ->where(function (Builder $query): void {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 'removed');
            })
            ->count();
    }

    public function ptjDitolakCount(int $ptjId): int
    {
        return WaranJawatan::query()
            ->withTrashed()
            ->where('waran_tolak_id', $this->id)
            ->where('ptj_id', $ptjId)
            ->where('status', 'removed')
            ->whereNotNull('deleted_at')
            ->count();
    }

    public function getJikCountAttribute()
    {
        $user = auth()->user();

        if ($user?->isUser() && filled($user->ptj_id)) {
            return $this->ptjDitambahCount((int) $user->ptj_id);
        }

        if ($user?->isSuperadmin() || $user?->isAdmin()) {
            return $this->jik;
        }

        return 0;
    }

    public function getIsiCountAttribute()
    {
        $user = auth()->user();
        $query = $this->waranJawatanQuery();

        if ($user?->isUser()) {
            $query->where('ptj_id', $user->ptj_id);
        }

        return $query
            ->where('waran_id', $this->id)
            ->whereNotNull('pegawai_id')
            ->where('status', 'active')
            ->count();
    }

    public function getKosongCountAttribute()
    {
        return (int) $this->jik_count - (int) $this->isi_count;
    }

    public function getStatusJikAttribute()
    {
        $k = (int) $this->kosong_count;

        return match (true) {
            $k > 0 => 'Kurang',
            $k < 0 => 'Lebih',
            default => 'Seimbang',
        };
    }

    public function getAktivitiNamaAttribute()
    {
        return $this->waranJawatan->first()?->aktiviti?->nama_aktiviti
            ?? 'Tiada Aktiviti';
    }

    protected $with = [
        'waranJawatan.aktiviti',
    ];
}
