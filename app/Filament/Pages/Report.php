<?php

namespace App\Filament\Pages;

use App\Models\Aktiviti;
use App\Models\Gred;
use App\Models\Jawatan;
use App\Models\Kumpulan;
use App\Models\Program;
use App\Models\Ptj;
use App\Models\WaranJawatan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class Report extends Page implements HasTable
{
    use InteractsWithTable;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        return $user !== null && in_array((int) $user->role, [1, 2, 3], true);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && in_array((int) $user->role, [1, 2, 3], true);
    }

    protected string $view = 'filament.pages.report';

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    protected static ?string $navigationLabel = 'Senarai Laporan';

    protected static ?string $title = 'Senarai Laporan';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 15;

    public function table(Table $table): Table
    {
        return $table
            ->defaultPaginationPageOption(5)
            ->paginationPageOptions([5, 10, 25, 50, 100])
            ->columns([
                TextColumn::make('id')
                    ->label('Bil')
                    ->extraHeaderAttributes(['style' => 'width: 60px'])
                    ->extraCellAttributes(['style' => 'width: 60px']),

                TextColumn::make('name')
                    ->label('Nama Laporan')
                    ->sortable()
                    ->searchable()
                    ->wrap(),
            ])
            ->records(function () {

                $search = $this->getTableSearch();

                $data = [
                    [
                        'id' => 1,
                        'name' => 'L1: Data Keseluruhan Mengikut PTJ',
                        // 'description' => 'Senarai semua pegawai dalam sistem',
                    ],
                    [
                        'id' => 2,
                        'name' => 'L2: Data Perjawatan Kontrak',
                        // 'description' => 'Laporan waran jawatan terkini',
                    ],
                    [
                        'id' => 3,
                        'name' => 'L3: Data Mengikut Kumpulan Mengikut PTJ',
                        // 'description' => 'Senarai jawatan kosong',
                    ],
                    [
                        'id' => 4,
                        'name' => 'L4: Data Keseluruhan Mengikut Jawatan',
                        // 'description' => 'Senarai jawatan kosong',
                    ],
                    [
                        'id' => 5,
                        'name' => 'L5: Laporan JIK Mengikut Jawatan',
                        // 'description' => 'Senarai jawatan kosong',
                    ],
                    [
                        'id' => 6,
                        'name' => 'L6: Laporan JIK Mengikut Gred',
                        // 'description' => 'Senarai jawatan kosong',
                    ],
                    [
                        'id' => 7,
                        'name' => 'L7: Laporan Maklumat Perjawatan Dan Penyandang Mengikut Jawatan',
                        // 'description' => 'Senarai jawatan kosong',
                    ],
                    [
                        'id' => 8,
                        'name' => 'L8: Laporan Kedudukan Perjawatan Dan Pengisian Mengikut Program / Aktiviti ',
                        // 'description' => 'Senarai jawatan kosong',
                    ],
                    [
                        'id' => 9,
                        'name' => 'L9: Laporan JIK Mengikut Gred Gaji',
                    ],
                ];

                if (! $search) {
                    return $data;
                }

                return collect($data)
                    ->filter(function ($item) use ($search) {
                        return str_contains(strtolower($item['name']), strtolower($search));
                        // || str_contains(strtolower($item['description']), strtolower($search));
                    })
                    ->values()
                    ->toArray();
            })
            ->actions([

                Action::make('download')
                    ->label('Muat Turun')
                    ->icon('heroicon-o-arrow-down-tray')

                    ->form(function ($record) {

                        return match ($record['id']) {

                            4 => [
                                Select::make('kumpulan_id')
                                    ->label('Pilih SKIM PERKHIDMATAN (Kumpulan)')
                                    ->options(
                                        Kumpulan::query()
                                            ->orderBy('id')
                                            ->pluck('nama_kumpulan', 'id')
                                    )
                                    ->searchable()
                                    ->required(),
                            ],

                            5 => [
                                Select::make('jawatan_id')
                                    ->label('Pilih Jawatan')
                                    ->options(fn (): array => $this->l7JawatanOptions())
                                    ->searchable()
                                    ->required(),
                            ],

                            6 => [
                                Select::make('jawatan_id')
                                    ->label('Pilih Jawatan')
                                    ->options(fn (): array => $this->l7JawatanOptions())
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set) => $set('gred_combination', null))
                                    ->required(),
                                // L5-style exact waran gred_ids combinations, e.g. U9/U10.
                                Select::make('gred_combination')
                                    ->label('Pilih Gred Mengikut Waran')
                                    ->options(fn (Get $get): array => $this->gredCombinationOptionsForJawatan($get('jawatan_id')))
                                    ->searchable()
                                    ->required(),
                            ],

                            7 => [
                                Select::make('jawatan_id')
                                    ->label('Pilih Jawatan')
                                    ->options(fn (): array => $this->l7JawatanOptions())
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set) => $set('gred_ids', null))
                                    ->required(),
                                Select::make('gred_ids')
                                    ->label('Pilih Gred (Waran)')
                                    ->multiple()
                                    ->options(fn (Get $get): array => $this->l7GredOptions($get('jawatan_id')))
                                    ->searchable()
                                    ->visible(fn (Get $get): bool => filled($get('jawatan_id')))
                                    ->required(fn (Get $get): bool => filled($get('jawatan_id'))),
                            ],

                            8 => [
                                Select::make('program_id')
                                    ->label('Pilih Program')
                                    ->options(fn (): array => $this->l8ProgramOptions())
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('aktiviti_id', null);
                                        $set('ptj_id', null);
                                    })
                                    ->required(),
                                Select::make('aktiviti_id')
                                    ->label('Pilih Aktiviti')
                                    ->options(fn (Get $get): array => $this->l8ActivityOptions($get('program_id')))
                                    ->searchable()
                                    ->live()
                                    ->visible(fn (Get $get): bool => filled($get('program_id')))
                                    ->required(fn (Get $get): bool => filled($get('program_id')))
                                    ->afterStateUpdated(fn (Set $set) => $set('ptj_id', null)),
                                Select::make('ptj_id')
                                    ->label('Pilih PTJ')
                                    ->helperText('Biarkan kosong jika ingin mengeksport semua data PTJ tanpa tapisan.')
                                    ->options(fn (Get $get): array => $this->l8PtjOptions($get('aktiviti_id')))
                                    ->searchable()
                                    ->live()
                                    ->visible(fn (Get $get): bool => ! auth()->user()?->isPtjScoped()
                                        && filled($get('aktiviti_id'))),
                            ],

                            9 => [
                                Select::make('jawatan_id')
                                    ->label('Pilih Jawatan')
                                    ->options(fn (): array => $this->l9JawatanOptions())
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set) => $set('gred_combination', null))
                                    ->required(),
                                Select::make('gred_combination')
                                    ->label('Pilih Gred')
                                    ->options(fn (Get $get): array => $this->l9GradeOptionsForJawatan($get('jawatan_id')))
                                    ->searchable()
                                    ->required(),
                            ],

                            default => [],
                        };

                    })

                    ->action(function ($record, array $data) {
                        return match ($record['id']) {

                            1 => redirect()->route('export.dataKeseluruhan'),

                            2 => redirect()->route('export.dataKontrak'),

                            3 => redirect()->route('export.l3'),

                            4 => redirect()->route('export.l4', [
                                'kumpulan_id' => $data['kumpulan_id'],
                            ]),

                            5 => redirect()->route('export.jikByJawatan', [
                                'jawatan_id' => $data['jawatan_id'],
                            ]),

                            6 => redirect()->route('export.l6', [
                                'jawatan_id' => $data['jawatan_id'],
                                'gred_combination' => $data['gred_combination'],
                            ]),

                            7 => redirect()->route('export.l7', [
                                'jawatan_id' => $data['jawatan_id'],
                                'gred_ids' => $data['gred_ids'],
                            ]),

                            8 => redirect()->route('export.l8', [
                                'program_id' => $data['program_id'],
                                'aktiviti_id' => $data['aktiviti_id'],
                                'ptj_id' => $data['ptj_id'] ?? null,
                            ]),

                            9 => redirect()->route('export.l9', [
                                'jawatan_id' => $data['jawatan_id'],
                                'gred_combination' => $data['gred_combination'],
                            ]),

                        };

                    }),

            ]);
    }

    /**
     * @return array<int, string>
     */
    protected function gredCombinationOptionsForJawatan(mixed $jawatanId): array
    {
        if (blank($jawatanId)) {
            return [];
        }

        $waranQuery = WaranJawatan::query()
            ->whereJsonContains('jawatan_ids', (int) $jawatanId)
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', 'removed'));

        $user = auth()->user();
        if ($user && $user->isPtjScoped()) {
            $waranQuery->where('ptj_id', $user->ptj_id);
        }

        $warans = $waranQuery->get(['gred_ids', 'jawatan_gred_id']);

        $combinations = [];

        foreach ($warans as $waran) {
            $gredIds = array_values(array_unique(array_map('intval', $waran->gred_ids ?? [])));
            sort($gredIds);

            if ($gredIds !== []) {
                $combinations[implode(',', $gredIds)] = $gredIds;
            }
        }

        if ($combinations === []) {
            return [];
        }

        $greds = Gred::query()
            ->whereIn('id', collect($combinations)->flatten()->unique()->all())
            ->get()
            ->keyBy('id');

        $options = [];

        foreach ($combinations as $key => $gredIds) {
            $gredCodes = collect($gredIds)
                ->map(fn (int $gredId) => $greds->get($gredId))
                ->filter()
                ->sortBy(fn (Gred $gred) => (int) substr($gred->kod_gred, 1))
                ->pluck('kod_gred');

            if ($gredCodes->isEmpty()) {
                continue;
            }

            $options[$key] = $gredCodes->implode('/');
        }

        return collect($options)
            ->sortByDesc(fn (string $label) => collect(explode('/', $label))
                ->map(fn (string $code) => (int) substr($code, 1))
                ->max())
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function l7JawatanOptions(): array
    {
        $waranQuery = WaranJawatan::query()
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', 'removed'));

        $user = auth()->user();
        if ($user && $user->isUser() && filled($user->ptj_id)) {
            $waranQuery->where(function ($query) use ($user): void {
                $query->where('ptj_id', $user->ptj_id)
                    ->orWhereHas('pegawai', fn ($pegawaiQuery) => $pegawaiQuery
                        ->where('ptj_id', $user->ptj_id));
            });
        }

        $jawatanIds = $waranQuery
            ->get(['jawatan_ids'])
            ->flatMap(fn (WaranJawatan $waran): array => array_map('intval', $waran->jawatan_ids ?? []))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($jawatanIds->isEmpty()) {
            return [];
        }

        return Jawatan::query()
            ->whereIn('id', $jawatanIds)
            ->orderBy('desc_jawatan')
            ->pluck('desc_jawatan', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function l7GredOptions(mixed $jawatanId): array
    {
        if (blank($jawatanId)) {
            return [];
        }

        $waranQuery = WaranJawatan::query()
            ->whereJsonContains('jawatan_ids', (int) $jawatanId)
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', 'removed'));

        $gredIds = $waranQuery
            ->get(['gred_ids'])
            ->flatMap(fn (WaranJawatan $waran): array => array_map('intval', $waran->gred_ids ?? []))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($gredIds->isEmpty()) {
            return [];
        }

        return Gred::query()
            ->whereIn('id', $gredIds)
            ->get()
            ->sortBy(fn (Gred $gred): int => (int) substr($gred->kod_gred, 1))
            ->mapWithKeys(fn (Gred $gred): array => [$gred->id => $gred->kod_gred])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function l9JawatanOptions(): array
    {
        $jawatanIds = $this->l9WaranQuery()
            ->with(['jawatanGred', 'pegawai.jawatan_gred'])
            ->get()
            ->flatMap(function (WaranJawatan $waran): array {
                $jawatanIds = array_map('intval', $waran->jawatan_ids ?? []);
                $jawatanIds[] = (int) ($waran->jawatanGred?->jawatan_id ?? 0);
                $jawatanIds[] = (int) ($waran->pegawai?->jawatan_gred?->jawatan_id ?? 0);

                return $jawatanIds;
            })
            ->filter(fn (int $jawatanId): bool => $jawatanId > 0)
            ->unique()
            ->values();

        if ($jawatanIds->isEmpty()) {
            return [];
        }

        return Jawatan::query()
            ->whereIn('id', $jawatanIds)
            ->orderBy('desc_jawatan')
            ->pluck('desc_jawatan', 'id')
            ->all();
    }

    protected function l9WaranQuery(?int $jawatanId = null): Builder
    {
        $waranQuery = WaranJawatan::query()
            ->listed()
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', 'removed'));

        if ($jawatanId !== null) {
            $waranQuery->where(function ($query) use ($jawatanId): void {
                $query->whereJsonContains('jawatan_ids', $jawatanId)
                    ->orWhereHas('jawatanGred', fn ($jawatanGredQuery) =>
                        $jawatanGredQuery->where('jawatan_id', $jawatanId))
                    ->orWhereHas('pegawai.jawatan_gred', fn ($jawatanGredQuery) =>
                        $jawatanGredQuery->where('jawatan_id', $jawatanId));
            });
        }

        $user = auth()->user();
        if ($user && $user->isPtjScoped()) {
            $waranQuery->where('ptj_id', (int) $user->ptj_id);
        }

        return $waranQuery;
    }

    /**
     * @return array<int, string>
     */
    protected function l9GradeOptionsForJawatan(mixed $jawatanId): array
    {
        if (blank($jawatanId)) {
            return [];
        }

        $gredIds = $this->l9WaranQuery((int) $jawatanId)
            ->with('pegawai.jawatan_gred.gred')
            ->get()
            ->map(fn (WaranJawatan $waran): int => (int) (
                $waran->pegawai?->jawatan_gred?->gred_id ?? 0
            ))
            ->filter(fn (int $gredId): bool => $gredId > 0)
            ->unique()
            ->values();

        if ($gredIds->isEmpty()) {
            return [];
        }

        return Gred::query()
            ->whereIn('id', $gredIds)
            ->get()
            ->sortBy(fn (Gred $gred): int => (int) substr($gred->kod_gred, 1))
            ->mapWithKeys(fn (Gred $gred): array => [(string) $gred->id => $gred->kod_gred])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function l8PtjOptions(mixed $aktivitiId): array
    {
        if (blank($aktivitiId)) {
            return [];
        }

        $ptjIds = $this->l8WaranQuery()
            ->where('aktiviti_id', (int) $aktivitiId)
            ->whereNotNull('ptj_id')
            ->distinct()
            ->pluck('ptj_id');

        if ($ptjIds->isEmpty()) {
            return [];
        }

        return Ptj::query()
            ->whereIn('id', $ptjIds)
            ->orderBy('nama_ptj')
            ->pluck('nama_ptj', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function l8ProgramOptions(): array
    {
        $activityIds = $this->l8ActiveActivityIds();

        if ($activityIds === []) {
            return [];
        }

        return Program::query()
            ->whereHas('aktiviti', fn ($query) => $query->whereIn('id', $activityIds))
            ->orderBy('nama_program')
            ->get()
            ->mapWithKeys(fn (Program $program): array => [
                $program->id => $program->display_name,
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function l8ActivityOptions(mixed $programId): array
    {
        if (blank($programId)) {
            return [];
        }

        return Aktiviti::query()
            ->with('program')
            ->where('program_id', (int) $programId)
            ->whereIn('id', $this->l8ActiveActivityIds())
            ->get()
            ->sortBy(
                fn (Aktiviti $aktiviti): string => strtolower(implode(' ', [
                    $aktiviti->program?->nama_program ?? '',
                    $aktiviti->no_aktivit ?? '',
                    $aktiviti->nama_aktiviti ?? '',
                ])),
                SORT_NATURAL | SORT_FLAG_CASE,
            )
            ->mapWithKeys(function (Aktiviti $aktiviti): array {
                $label = trim(implode(' - ', array_filter([
                    $aktiviti->no_aktivit,
                    $aktiviti->nama_aktiviti,
                ])));

                return [$aktiviti->id => ($label ?: "Aktiviti {$aktiviti->id}")];
            })
            ->all();
    }

    /**
     * @return list<int>
     */
    protected function l8ActiveActivityIds(): array
    {
        return $this->l8WaranQuery()
            ->distinct()
            ->pluck('aktiviti_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    protected function l8WaranQuery(): Builder
    {
        $waranQuery = WaranJawatan::query()
            ->listed()
            ->whereNotNull('aktiviti_id')
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', 'removed'));

        $user = auth()->user();
        if ($user && $user->isPtjScoped()) {
            $waranQuery->where('ptj_id', (int) $user->ptj_id);
        }

        return $waranQuery;
    }

    public function getBreadcrumbs(): array
    {
        // The back button (see getHeading()) replaces the need for a
        // breadcrumb trail on this page.
        return [];
    }

    public function getHeading(): string|Htmlable
    {
        return new HtmlString(
            '<a href="'.e(Dashboard::getUrl()).'" class="mystaff-back-btn" aria-label="Kembali ke Dashboard">'.
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>'.
            '</a>'.
            '<span>'.e($this->getTitle()).'</span>'
        );
    }
}
