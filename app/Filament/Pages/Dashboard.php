<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Pegawais\PegawaiResource;
use App\Models\Hebahan;
use App\Models\Pegawai;
use App\Models\Program;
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

    public static function getRoutePath(Panel $panel): string
    {
        return '/';
    }

    public function mount(): void
    {
        $this->shouldOpenTransferNotice = $this->pendingTransferNotifications()->isNotEmpty();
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

        return [
            'totalWaran' => $totalWaran,
            'totalPengisianSemasa' => $totalPengisianSemasa,
            'totalKekosongan' => $totalKekosongan,
            'recentWarans' => $recentWarans,
            'waranByProgram' => $waranByProgram
                ->sortBy(fn ($item) => (int) filter_var($item->nama_program, FILTER_SANITIZE_NUMBER_INT))
                ->values(),
            'recentHebahans' => $recentHebahans,
        ];
    }
}
