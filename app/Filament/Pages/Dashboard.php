<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Pegawais\PegawaiResource;
use App\Models\Aktiviti;
use App\Models\Hebahan;
use App\Models\Pegawai;
use App\Models\Program;
use App\Models\Ptj;
use App\Models\Waran;
use App\Models\WaranJawatan;
use App\Services\BuangPegawaiFromWaranService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

class Dashboard extends Page
{
    protected string $view = 'filament.pages.dashboard';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = -2;

    public bool $shouldOpenTransferNotice = false;

    public ?int $jikPtjId = null;

    public static function getRoutePath(Panel $panel): string
    {
        return '/';
    }

    public function mount(): void
    {
        $this->shouldOpenTransferNotice = $this->pendingTransferNotifications()->isNotEmpty();

        if ($this->canViewJikMengikutPtj() && ! $this->jikPtjId) {
            $this->jikPtjId = $this->firstJikPtjId();
        }
    }

    public function mountTransferNotice(): void
    {
        if (! $this->shouldOpenTransferNotice) {
            return;
        }

        $this->shouldOpenTransferNotice = false;

        if ($this->pendingTransferNotifications()->isNotEmpty()) {
            $this->mountAction('transferNotice');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('today')
                ->label(now()->locale('ms')->translatedFormat('d F Y'))
                ->disabled()
                ->color('gray')
                ->extraAttributes([
                    'style' => 'background:transparent;border:none;box-shadow:none;padding:0;cursor:default;opacity:1;font-weight:500;',
                ]),
            Action::make('transferNotice')
                ->label('Makluman Pegawai Baharu')
                ->color('primary')
                ->extraAttributes([
                    'class' => 'hidden',
                ])
                ->modalHeading('Makluman Pegawai Baharu')
                ->modalContent(fn (): HtmlString => new HtmlString(
                    Blade::render('filament.pages.partials.transfer-notice', [
                        'transfers' => $this->transferNoticeItems(),
                    ])
                ))
                ->modalSubmitActionLabel('Faham')
                ->modalCancelAction(false)
                ->action(function (): void {
                    $this->acknowledgeTransfers();
                }),
        ];
    }

    /**
     * @return Collection<int, DatabaseNotification>
     */
    protected function pendingTransferNotifications(): Collection
    {
        $user = auth()->user();

        if (! $user?->isUser()) {
            return collect();
        }

        return $user->unreadNotifications()
            ->get()
            ->filter(fn (DatabaseNotification $notification): bool => $this->isTransferNotification($notification))
            ->values();
    }

    /**
     * @return list<array{id: string, nama: string, nokp: string|null, body: string, url: string|null}>
     */
    protected function transferNoticeItems(): array
    {
        return $this->pendingTransferNotifications()
            ->map(function (DatabaseNotification $notification): array {
                $data = $notification->data;
                $viewData = $data['viewData'] ?? [];
                $pegawaiId = $viewData['pegawai_id'] ?? null;
                $pegawai = filled($pegawaiId)
                    ? Pegawai::withoutGlobalScopes()->find($pegawaiId)
                    : null;

                $viewUrl = null;

                foreach ($data['actions'] ?? [] as $action) {
                    if (($action['name'] ?? null) === 'view' && filled($action['url'] ?? null)) {
                        $viewUrl = $action['url'];
                        break;
                    }
                }

                if ($viewUrl === null && $pegawai) {
                    $viewUrl = PegawaiResource::getUrl('view', ['record' => $pegawai]);
                }

                return [
                    'id' => (string) $notification->id,
                    'nama' => $pegawai?->nama ?? 'Pegawai',
                    'nokp' => $pegawai?->nokp,
                    'body' => (string) ($data['body'] ?? ''),
                    'url' => $viewUrl,
                ];
            })
            ->all();
    }

    protected function isTransferNotification(DatabaseNotification $notification): bool
    {
        $data = $notification->data;

        if (($data['viewData']['category'] ?? null) === BuangPegawaiFromWaranService::TRANSFER_NOTIFICATION_CATEGORY) {
            return true;
        }

        return ($data['title'] ?? null) === BuangPegawaiFromWaranService::TRANSFER_NOTIFICATION_TITLE;
    }

    public function acknowledgeTransfers(): void
    {
        $user = auth()->user();

        if (! $user?->isUser()) {
            return;
        }

        $ids = $this->pendingTransferNotifications()->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $user->unreadNotifications()
            ->whereIn('id', $ids)
            ->update(['read_at' => now()]);
    }

    public function getViewData(): array
    {
        $allWarans = Waran::with(['waranJawatan'])->get();

        $totalWaran = $allWarans->count();
        $totalPengisianSemasa = $allWarans->sum('isi_count');
        $totalKekosongan = $allWarans->sum('kosong_count');

        $recentWarans = Waran::with(['waranJawatan'])->latest()->take(5)->get();

        $waranByProgram = collect();
        $programs = Program::with('aktiviti')->get();
        foreach ($programs as $program) {
            $count = WaranJawatan::whereIn('aktiviti_id', $program->aktiviti->pluck('id'))->count();
            if ($count > 0) {
                $waranByProgram->push((object) [
                    'nama_program' => $program->nama_program,
                    'desc_program' => $program->desc_program,
                    'waran_count' => $count,
                ]);
            }
        }

        $recentHebahans = Hebahan::where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('dipaparkan_sehingga')
                    ->orWhere('dipaparkan_sehingga', '>=', now()->toDateString());
            })
            ->latest('tarikh_hebahan')
            ->take(5)
            ->get();

        $canViewJikMengikutPtj = $this->canViewJikMengikutPtj();
        $jikPtjId = $canViewJikMengikutPtj ? $this->selectedJikPtjId() : null;
        $jikMengikutPtjGroups = $jikPtjId
            ? $this->jikMengikutPtjGroups($jikPtjId)
            : collect();

        if ($canViewJikMengikutPtj) {
            $this->jikPtjId = $jikPtjId;
        }

        return [
            'totalWaran' => $totalWaran,
            'totalPengisianSemasa' => $totalPengisianSemasa,
            'totalKekosongan' => $totalKekosongan,
            'recentWarans' => $recentWarans,
            'waranByProgram' => $waranByProgram
                ->sortBy(fn ($item) => (int) filter_var($item->nama_program, FILTER_SANITIZE_NUMBER_INT))
                ->values(),
            'recentHebahans' => $recentHebahans,
            'canViewJikMengikutPtj' => $canViewJikMengikutPtj,
            'canChooseJikPtj' => $this->canChooseJikPtj(),
            'jikPtjName' => $jikPtjId
                ? (string) (Ptj::query()->whereKey($jikPtjId)->value('nama_ptj') ?? '')
                : '',
            'jikPtjOptions' => $this->canChooseJikPtj()
                ? $this->jikPtjOptions()
                : collect(),
            'jikMengikutPtjGroups' => $jikMengikutPtjGroups,
            'jikMengikutPtjTotals' => $this->jikMengikutPtjTotals($jikMengikutPtjGroups),
        ];
    }

    public function canViewJikMengikutPtj(): bool
    {
        $user = auth()->user();

        if ($user?->isSuperAdmin() || $user?->isAdmin()) {
            return true;
        }

        return (bool) ($user?->isUser() && filled($user->ptj_id));
    }

    public function canChooseJikPtj(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->isSuperAdmin() || $user?->isAdmin());
    }

    public function updatedJikPtjId(): void
    {
        if (! $this->canChooseJikPtj()) {
            $this->jikPtjId = $this->ownJikPtjId();
        }
    }

    /**
     * @return Collection<int, string>
     */
    protected function jikPtjOptions(): Collection
    {
        return Ptj::query()->orderBy('nama_ptj')->pluck('nama_ptj', 'id');
    }

    protected function firstJikPtjId(): ?int
    {
        if (! $this->canChooseJikPtj()) {
            return $this->ownJikPtjId();
        }

        $id = Ptj::query()->orderBy('nama_ptj')->value('id');

        return $id ? (int) $id : null;
    }

    protected function ownJikPtjId(): ?int
    {
        $id = auth()->user()?->ptj_id;

        if (! $id || ! Ptj::query()->whereKey($id)->exists()) {
            return null;
        }

        return (int) $id;
    }

    protected function selectedJikPtjId(): ?int
    {
        if (! $this->canChooseJikPtj()) {
            return $this->ownJikPtjId();
        }

        if ($this->jikPtjId && Ptj::query()->whereKey($this->jikPtjId)->exists()) {
            return $this->jikPtjId;
        }

        return $this->firstJikPtjId();
    }

    /**
     * @return Collection<int, array{waran_id: int, no_waran: string, rows: list<array{aktiviti: string, j: int, i: int, k: int, status: string}>}>
     */
    public function jikMengikutPtjGroups(int $ptjId): Collection
    {
        if (! $this->canChooseJikPtj() && $ptjId !== $this->ownJikPtjId()) {
            return collect();
        }

        $items = WaranJawatan::query()
            ->with(['waran:id,no_waran', 'aktiviti:id,no_aktivit,nama_aktiviti'])
            ->where('ptj_id', $ptjId)
            ->where(function ($query): void {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 'removed');
            })
            ->get(['id', 'waran_id', 'aktiviti_id', 'pegawai_id', 'status']);

        return $items
            ->groupBy('waran_id')
            ->map(function (Collection $waranItems, $waranId): array {
                $waran = $waranItems->first()?->waran;

                $rows = $waranItems
                    ->groupBy(fn (WaranJawatan $item): string => (string) ($item->aktiviti_id ?? 'none'))
                    ->map(function (Collection $aktivitiItems): array {
                        $j = $aktivitiItems->count();
                        $i = $aktivitiItems->filter(fn (WaranJawatan $item): bool => filled($item->pegawai_id))->count();
                        $k = $j - $i;
                        $aktiviti = $aktivitiItems->first()?->aktiviti;

                        return [
                            'aktiviti' => $this->aktivitiLabel($aktiviti),
                            'sort' => (string) ($aktiviti?->no_aktivit ?? ''),
                            'j' => $j,
                            'i' => $i,
                            'k' => $k,
                            'status' => ($j === $i && $k === 0) ? 'Lengkap' : 'Tidak Lengkap',
                        ];
                    })
                    ->sortBy('sort', SORT_NATURAL)
                    ->values()
                    ->map(fn (array $row): array => [
                        'aktiviti' => $row['aktiviti'],
                        'j' => $row['j'],
                        'i' => $row['i'],
                        'k' => $row['k'],
                        'status' => $row['status'],
                    ])
                    ->all();

                return [
                    'waran_id' => (int) $waranId,
                    'no_waran' => $waran?->no_waran ?: '-',
                    'sort' => (string) ($waran?->no_waran ?? ''),
                    'rows' => $rows,
                ];
            })
            ->sortBy('sort', SORT_NATURAL)
            ->values()
            ->map(fn (array $group): array => [
                'waran_id' => $group['waran_id'],
                'no_waran' => $group['no_waran'],
                'rows' => $group['rows'],
            ]);
    }

    /**
     * @param  Collection<int, array{waran_id: int, no_waran: string, rows: list<array{aktiviti: string, j: int, i: int, k: int, status: string}>}>  $groups
     * @return array{j: int, i: int, k: int, status: string}
     */
    public function jikMengikutPtjTotals(Collection $groups): array
    {
        $j = 0;
        $i = 0;

        foreach ($groups as $group) {
            foreach ($group['rows'] as $row) {
                $j += $row['j'];
                $i += $row['i'];
            }
        }

        $k = $j - $i;

        return [
            'j' => $j,
            'i' => $i,
            'k' => $k,
            'status' => ($j === $i && $k === 0) ? 'Lengkap' : 'Tidak Lengkap',
        ];
    }

    protected function aktivitiLabel(?Aktiviti $aktiviti): string
    {
        if (! $aktiviti) {
            return 'Tiada Aktiviti';
        }

        $label = trim(($aktiviti->no_aktivit ?? '').' - '.($aktiviti->nama_aktiviti ?? ''), ' -');

        return $label !== '' ? $label : 'Tiada Aktiviti';
    }
}
