<?php

namespace App\Filament\Resources\Warans\RelationManagers;

use App\Filament\Resources\WaranJawatans\Schemas\WaranJawatanInfolist;
use App\Filament\Resources\Warans\Pages\ViewWaran;
use App\Filament\Resources\Warans\WaranResource;
use App\Filament\Support\BlockedForeignKeyDelete;
use App\Filament\Support\BlockedPegawaiDelete;
use App\Models\Aktiviti;
use App\Models\Bahagian;
use App\Models\Gred;
use App\Models\Jawatan;
use App\Models\Jawatan_Gred;
use App\Models\Pegawai;
use App\Models\Program;
use App\Models\Ptj;
use App\Models\Subunit;
use App\Models\Unit;
use App\Models\User;
use App\Models\WaranJawatan;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\View\Components\BadgeComponent;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;

class WaranJawatansRelationManager extends RelationManager
{
    protected static string $relationship = 'waranJawatan';

    protected static ?string $title = 'Penempatan';

    public ?int $aktivitiFilter = null;

    public ?string $butiranFilter = null;

    /**
     * penempatan = Tambah Jawatan tab; ditolak = Tolak/Buang tab.
     */
    public string $panelMode = 'penempatan';

    public string $viewMode = 'penempatan';

    protected static function isMaklumatWaranLocked(): bool
    {
        return ! auth()->user()?->isSuperadmin()
            && ! auth()->user()?->isAdmin();
    }

    /**
     * @return array{class?: string}
     */
    protected static function lockedPlainAttributes(): array
    {
        return static::isMaklumatWaranLocked()
            ? ['class' => 'fi-locked-plain']
            : [];
    }

    public function isPenempatanPanel(): bool
    {
        return $this->panelMode === 'penempatan';
    }

    public function isDitolakPanel(): bool
    {
        return $this->panelMode === 'ditolak';
    }

    protected function syncTradeOffsAfterSave(WaranJawatan $record): void
    {
        if (blank($record->menggantikan_waran_id)) {
            $record->syncValidTradeOffJawatans([]);

            return;
        }

        $record->syncValidTradeOffJawatans(
            $record->tradeOffJawatans()->pluck('waran_jawatans.id')->all()
        );
    }

    /**
     * @param  array<int|string, string>  $options
     * @return array<int|string, string>
     */
    protected function withCurrentUnitOption(array $options, mixed $unitId): array
    {
        if (blank($unitId) || isset($options[$unitId]) || isset($options[(int) $unitId])) {
            return $options;
        }

        $unit = Unit::withTrashed()->find($unitId);

        if ($unit && filled($unit->nama_unit)) {
            $options[$unit->id] = $unit->nama_unit;
        }

        return $options;
    }

    /**
     * @param  array<int|string, string>  $options
     * @return array<int|string, string>
     */
    protected function withCurrentSubunitOption(array $options, mixed $subunitId): array
    {
        if (blank($subunitId) || isset($options[$subunitId]) || isset($options[(int) $subunitId])) {
            return $options;
        }

        $subunit = Subunit::withoutGlobalScopes()->find($subunitId);

        if ($subunit && filled($subunit->nama_subunit)) {
            $options[$subunit->id] = $subunit->nama_subunit;
        }

        return $options;
    }

    protected function syncUnitFromSubunit(mixed $subunitId, Get $get, Set $set): void
    {
        if (blank($subunitId)) {
            return;
        }

        $subunit = Subunit::withoutGlobalScopes()->find($subunitId);

        if (! $subunit) {
            $set('subunit_id', null);

            return;
        }

        if (blank($get('unit_id')) && filled($subunit->unit_id)) {
            $set('unit_id', $subunit->unit_id);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizePlacementFormData(array $data): array
    {
        if (blank($data['subunit_id'] ?? null)) {
            return $data;
        }

        $subunit = Subunit::withoutGlobalScopes()->find($data['subunit_id']);

        if (! $subunit) {
            $data['subunit_id'] = null;

            return $data;
        }

        if (blank($data['unit_id'] ?? null) && filled($subunit->unit_id)) {
            $data['unit_id'] = $subunit->unit_id;
        }

        return $data;
    }

    /**
     * Form modal submit uses wire:submit and skips requiresConfirmation.
     * Hide the default submit and confirm via a footer action, then call the mounted EditAction.
     */
    protected function configureEditSaveConfirmation(EditAction $action): EditAction
    {
        return $action
            ->modalCancelActionLabel('Batal')
            ->modalSubmitAction(false)
            ->extraModalFooterActions(fn (): array => [
                Action::make('confirmSave')
                    ->label('Simpan')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Pengesahan')
                    ->modalDescription('Selepas simpan, nama penyandang (pegawai) tidak boleh dikemaskini di sini. Sebarang perubahan pegawai perlu dibuat melalui fungsi Buang Pegawai. Teruskan simpan?')
                    ->modalSubmitActionLabel('Ya, Simpan')
                    ->modalCancelActionLabel('Batal')
                    ->action(function (): void {
                        $this->unmountAction(canCancelParentActions: false);
                        $this->callMountedAction();
                    }),
            ]);
    }

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Semua'),
        ];

        foreach (Program::query()->orderBy('nama_program')->get() as $program) {
            $tabs[(string) $program->id] = Tab::make($program->nama_program)
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $query->whereHas(
                        'aktiviti',
                        fn (Builder $aktiviti): Builder => $aktiviti->where('program_id', $program->id)
                    )
                );
        }

        return $tabs;
    }

    protected function applyActiveProgramTab(Builder $query): Builder
    {
        // modifyQueryUsing replaces the relationship query, so re-apply the
        // active program tab filter onto the rebuilt WaranJawatan query.
        if (blank($this->activeTab) || $this->activeTab === 'all' || ! is_numeric($this->activeTab)) {
            return $query;
        }

        $programId = (int) $this->activeTab;

        return $query->whereHas(
            'aktiviti',
            fn (Builder $aktiviti): Builder => $aktiviti->where('program_id', $programId)
        );
    }

    protected static function orderPenempatanByProgram(Builder $query): Builder
    {
        return $query
            ->orderBy(
                Program::query()
                    ->select('nama_program')
                    ->join('aktivitis', 'aktivitis.program_id', '=', 'programs.id')
                    ->whereColumn('aktivitis.id', 'waran_jawatans.aktiviti_id')
                    ->limit(1)
            )
            ->orderBy(
                Aktiviti::query()
                    ->select('no_aktivit')
                    ->whereColumn('aktivitis.id', 'waran_jawatans.aktiviti_id')
                    ->limit(1)
            )
            ->orderBy('waran_jawatans.id');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Maklumat Waran')
                            ->schema([
                                Select::make('aktiviti_id')
                                    ->label('Aktiviti')
                                    ->required()
                                    ->options(function () {

                                        return Program::with('aktiviti')
                                            ->orderBy('nama_program')
                                            ->get()
                                            ->mapWithKeys(function ($program) {

                                                return [
                                                    $program->nama_program => $program->aktiviti
                                                        ->mapWithKeys(function ($aktiviti) {
                                                            return [
                                                                $aktiviti->id => $aktiviti->no_aktivit.' - '.$aktiviti->nama_aktiviti,
                                                            ];
                                                        })
                                                        ->toArray(),
                                                ];
                                            })
                                            ->toArray();
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('ptj_id', null);
                                        $set('bahagian_id', null);
                                        $set('unit_id', null);
                                        $set('subunit_id', null);
                                    })
                                    ->columns(1)
                                    ->disabled(fn (): bool => static::isMaklumatWaranLocked())
                                    ->dehydrated()
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes()),

                                TextInput::make('butiran')
                                    ->required()
                                    ->maxLength(255)
                                    ->readonly(fn (): bool => static::isMaklumatWaranLocked())
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes()),

                                TextInput::make('paparan_jawatan')
                                    ->label('Paparan jawatan')
                                    ->placeholder('cth: Timbalan Pengarah, Pakar Pergigian, Pegawai Pergigian, Gred UG14/Pakar UG15')
                                    ->helperText('Nama penuh jawatan mengikut waran.')
                                    ->columnSpanFull()
                                    ->readonly(fn (): bool => static::isMaklumatWaranLocked())
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes()),

                                Select::make('jawatan_ids')
                                    ->label('Jawatan')
                                    ->multiple()
                                    ->options(
                                        Jawatan::orderBy('desc_jawatan')
                                            ->pluck('desc_jawatan', 'id')
                                            ->toArray()
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->disabled(fn (): bool => static::isMaklumatWaranLocked())
                                    ->dehydrated()
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes()),
                                Select::make('gred_ids')
                                    ->label('Gred')
                                    ->multiple()
                                    ->options(function (Get $get) {

                                        $jawatanIds = $get('jawatan_ids');

                                        if (blank($jawatanIds)) {
                                            return [];
                                        }

                                        return Jawatan_Gred::query()
                                            ->whereIn('jawatan_id', $jawatanIds)
                                            ->join('greds', 'jawatan__greds.gred_id', '=', 'greds.id')
                                            ->orderBy('greds.kod_gred')
                                            ->pluck('greds.kod_gred', 'greds.id')
                                            ->toArray();
                                    })
                                    ->disabled(fn (Get $get): bool => blank($get('jawatan_ids')) || static::isMaklumatWaranLocked())
                                    ->dehydrated()
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes())
                                    ->searchable()
                                    ->preload()
                                    ->multiple()
                                    ->live(),

                                Select::make('ptj_id')
                                    ->label('PTJ')
                                    ->options(fn (Get $get): array => Aktiviti::ptjSelectOptionsFor(
                                        $get('aktiviti_id'),
                                        $get('ptj_id'),
                                    ))
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->required()
                                    ->columnSpanFull()
                                    ->helperText(fn (Get $get): ?string => blank($get('aktiviti_id'))
                                        ? 'Sila pilih aktiviti dahulu'
                                        : null)
                                    ->disabled(
                                        fn (Get $get): bool => blank($get('aktiviti_id'))
                                            || static::isMaklumatWaranLocked()
                                    )
                                    ->dehydrated()
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes())
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('bahagian_id', null);
                                        $set('unit_id', null);
                                        $set('subunit_id', null);
                                    }),

                                Select::make('bahagian_id')
                                    ->label('Bahagian')
                                    ->options(function (Get $get): array {
                                        $ptjId = $get('ptj_id');

                                        if (! $ptjId || ! Ptj::usesBahagianHierarchyFor((int) $ptjId)) {
                                            return [];
                                        }

                                        return Bahagian::query()
                                            ->where('ptj_id', $ptjId)
                                            ->orderBy('nama_bahagian')
                                            ->pluck('nama_bahagian', 'id')
                                            ->toArray();
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->required(fn (Get $get): bool => Ptj::usesBahagianHierarchyFor(
                                        filled($get('ptj_id')) ? (int) $get('ptj_id') : null
                                    ))
                                    ->visible(fn (Get $get): bool => Ptj::usesBahagianHierarchyFor(
                                        filled($get('ptj_id')) ? (int) $get('ptj_id') : null
                                    ))
                                    ->dehydrated()
                                    ->dehydrateStateUsing(function ($state, Get $get) {
                                        return Ptj::usesBahagianHierarchyFor(
                                            filled($get('ptj_id')) ? (int) $get('ptj_id') : null
                                        ) ? $state : null;
                                    })
                                    ->columnSpanFull()
                                    ->disabled(fn (): bool => static::isMaklumatWaranLocked())
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes())
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('unit_id', null);
                                        $set('subunit_id', null);
                                    }),

                                Select::make('unit_id')
                                    ->label('Jabatan / KK / KP')
                                    ->options(function (Get $get): array {
                                        $ptjId = $get('ptj_id');

                                        if (! $ptjId) {
                                            return [];
                                        }

                                        $query = Unit::query()->orderBy('nama_unit');

                                        if (Ptj::usesBahagianHierarchyFor((int) $ptjId)) {
                                            $bahagianId = $get('bahagian_id');

                                            if (! $bahagianId) {
                                                return [];
                                            }

                                            $options = $query->where('bahagian_id', $bahagianId)
                                                ->pluck('nama_unit', 'id')
                                                ->all();
                                        } else {
                                            $options = $query->where('ptj_id', $ptjId)
                                                ->pluck('nama_unit', 'id')
                                                ->all();
                                        }

                                        return $this->withCurrentUnitOption($options, $get('unit_id'));
                                    })
                                    ->getOptionLabelUsing(fn ($value): ?string => Unit::withTrashed()->find($value)?->nama_unit)
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->nullable()
                                    ->columnSpanFull()
                                    ->disabled(fn (): bool => static::isMaklumatWaranLocked())
                                    ->dehydrated()
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes())
                                    ->afterStateUpdated(fn (Set $set) => $set('subunit_id', null)),

                                Select::make('subunit_id')
                                    ->label('KD / KKIA / Wad / Klinik')
                                    ->options(function (Get $get): array {
                                        $unitId = $get('unit_id');
                                        $options = [];

                                        if (filled($unitId)) {
                                            $options = Subunit::query()
                                                ->where('unit_id', $unitId)
                                                ->orderBy('nama_subunit')
                                                ->pluck('nama_subunit', 'id')
                                                ->all();
                                        }

                                        return $this->withCurrentSubunitOption($options, $get('subunit_id'));
                                    })
                                    ->getOptionLabelUsing(fn ($value): ?string => Subunit::withoutGlobalScopes()->find($value)?->nama_subunit)
                                    ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                                        $this->syncUnitFromSubunit($state, $get, $set);
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->nullable()
                                    ->columnSpanFull()
                                    ->disabled(function (Get $get): bool {
                                        if (blank($get('unit_id'))) {
                                            return true;
                                        }

                                        return static::isMaklumatWaranLocked();
                                    })
                                    ->dehydrated()
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes()),

                                Select::make('status')
                                    ->required()
                                    ->label('Status')
                                    ->default('active')
                                    ->disabled(fn (): bool => static::isMaklumatWaranLocked())
                                    ->dehydrated()
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes())
                                    ->options([
                                        'active' => 'Aktif',
                                        'pindaan nama' => 'Pindaan Nama',
                                        'batal nama' => 'Batal Nama',
                                        // 'removed' => 'Buang Jawatan',
                                    ])
                                    ->searchable()
                                    ->preload(),

                            ]),

                        Tab::make('Nama Penyandang')
                            ->schema([
                                Placeholder::make('pegawai_locked_notice')
                                    ->hiddenLabel()
                                    ->content(new HtmlString(
                                        '<div class="flex gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">'
                                        .'<svg class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">'
                                        .'<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />'
                                        .'</svg>'
                                        .'<div>'
                                        .'<p class="font-medium">Pegawai tidak boleh dikemaskini di sini</p>'
                                        .'<p class="mt-1 text-amber-800/90 dark:text-amber-200/90">Sebarang perubahan nama penyandang perlu dibuat melalui fungsi <strong>Buang Pegawai</strong>.</p>'
                                        .'</div>'
                                        .'</div>'
                                    ))
                                    ->visible(fn ($record): bool => filled($record?->pegawai_id))
                                    ->columnSpanFull(),

                                Select::make('pegawai_id')
                                    ->live()
                                    ->label('Pegawai')
                                    ->options(fn (Get $get, $record): array => Pegawai::penyandangOptions(
                                        $get('jawatan_ids') ?? [],
                                        $get('gred_ids') ?? [],
                                        $record?->id,
                                        $record?->pegawai_id,
                                        (bool) $get('is_kup'),
                                    ))
                                    ->disabled(function ($record): bool {
                                        $user = auth()->user();

                                        // Admin & Superadmin can always edit
                                        if (in_array($user?->role, [1, 2], true)) {
                                            return false;
                                        }

                                        // Once assigned, pegawai can only be changed via Buang Pegawai.
                                        return filled($record?->pegawai_id);
                                    })
                                    ->extraAttributes(fn ($record): array => filled($record?->pegawai_id)
                                        ? ['class' => 'fi-locked-plain']
                                        : [])
                                    ->afterStateUpdated(function ($state, Get $get, Set $set) {

                                        if (blank($state) || blank($get('gred_ids'))) {
                                            $set('tbk', null);
                                            $set('tbk_gred_id', null);

                                            return;
                                        }

                                        $pegawai = Pegawai::withoutGlobalScopes()->with('jawatan_gred')->find($state);

                                        if (! $pegawai) {
                                            return;
                                        }

                                        $selectedGreds = Gred::query()->whereIn('id', $get('gred_ids'))->orderBy('kod_gred')->pluck('id')->values();
                                        $lowestGredId = $selectedGreds->first();
                                        $tbk = $selectedGreds->search($pegawai->jawatan_gred->gred_id);

                                        if ($tbk === false) {
                                            $set('tbk', null);
                                            $set('tbk_gred_id', null);

                                            return;
                                        }

                                        $set('tbk', $tbk);
                                        $set('tbk_gred_id', $lowestGredId);

                                    })->columnSpanFull()->searchable(),

                                Checkbox::make('is_kup')
                                    ->label('Khas Untuk Penyandang (KUP)')
                                    ->live(),

                                Textarea::make('catatan_jawatan')
                                    ->label('Catatan')
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Trade Off')
                            ->visible(fn (): bool => $this->isPenempatanPanel())
                            ->schema([
                                Select::make('menggantikan_waran_id')
                                    ->label('No Waran')
                                    ->relationship(
                                        name: 'menggantikanWaran',
                                        titleAttribute: 'no_waran',
                                        modifyQueryUsing: function (Builder $query): Builder {
                                            $ownerId = $this->getOwnerRecord()?->getKey();

                                            return $query
                                                ->when(
                                                    filled($ownerId),
                                                    fn (Builder $q): Builder => $q->whereKeyNot($ownerId),
                                                )
                                                ->whereNotNull('no_waran')
                                                ->orderBy('no_waran');
                                        },
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->nullable()
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set): mixed => $set('tradeOffJawatans', []))
                                    ->helperText('Pilih waran sumber trade off.')
                                    ->columnSpanFull()
                                    ->disabled(fn (): bool => static::isMaklumatWaranLocked())
                                    ->dehydrated()
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes()),

                                Text::make('Pilih No Waran untuk paparkan penempatan.')
                                    ->color('gray')
                                    ->visible(fn (Get $get): bool => blank($get('menggantikan_waran_id'))),

                                Select::make('tradeOffJawatans')
                                    ->label('Penempatan Trade Off')
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->visible(fn (Get $get): bool => filled($get('menggantikan_waran_id')))
                                    ->dehydrated()
                                    ->relationship(
                                        name: 'tradeOffJawatans',
                                        titleAttribute: 'butiran',
                                        modifyQueryUsing: function (Builder $query, Get $get, ?WaranJawatan $record): Builder {
                                            $waranId = $get('menggantikan_waran_id');

                                            return $query
                                                ->withTrashed()
                                                ->with(['ptj'])
                                                ->when(
                                                    filled($waranId),
                                                    fn (Builder $q): Builder => $q->where('waran_id', $waranId),
                                                    fn (Builder $q): Builder => $q->whereRaw('0 = 1'),
                                                )
                                                ->where('status', 'removed')
                                                ->whereNotNull('deleted_at')
                                                ->when(
                                                    filled($record?->getKey()),
                                                    fn (Builder $q): Builder => $q->whereKeyNot($record->getKey()),
                                                )
                                                ->orderBy('butiran');
                                        },
                                    )
                                    ->getOptionLabelFromRecordUsing(
                                        fn (WaranJawatan $record): string => $record->tradeOffLabel()
                                    )
                                    ->helperText(function (Get $get, ?WaranJawatan $record): ?string {
                                        $waranId = $get('menggantikan_waran_id');

                                        if (blank($waranId)) {
                                            return null;
                                        }

                                        $availableCount = WaranJawatan::query()
                                            ->withTrashed()
                                            ->where('waran_id', $waranId)
                                            ->where('status', 'removed')
                                            ->whereNotNull('deleted_at')
                                            ->when(
                                                filled($record?->getKey()),
                                                fn (Builder $q): Builder => $q->whereKeyNot($record->getKey()),
                                            )
                                            ->count();

                                        if ($availableCount === 0) {
                                            return 'Tiada penempatan dibuang di bawah waran ini.';
                                        }

                                        $selectedCount = count($get('tradeOffJawatans') ?? []);

                                        return $selectedCount > 0
                                            ? "{$selectedCount} penempatan dipilih."
                                            : null;
                                    })
                                    ->columnSpanFull()
                                    ->disabled(fn (): bool => static::isMaklumatWaranLocked())
                                    ->dehydrated()
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes()),
                            ]),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultPaginationPageOption(5)
            ->recordTitleAttribute('ptj')

            ->modifyQueryUsing(function (Builder $query) {

                $waran = $this->getOwnerRecord();
                $user = auth()->user();

                $query = WaranJawatan::query()
                    ->withoutGlobalScopes()
                    ->with([
                        'aktiviti.program',
                        'bahagian',
                        'menggantikanWaran',
                        'pegawai.jawatan_gred.jawatan',
                        'pegawai.jawatan_gred.gred',
                        'pegawai.ptj',
                        'ptj',
                        'subunit',
                        'tbk',
                        'tradeOffJawatans.ptj',
                        'unit',
                        'waran',
                    ]);
                if ($user?->role == 3) {
                    $query->where('ptj_id', $user->ptj_id);
                }

                if ($this->isDitolakPanel()) {
                    if ($this->viewMode === 'dibuang') {
                        $query = $query
                            ->withTrashed()
                            ->where('waran_tolak_id', $waran->id)
                            ->whereNotNull('deleted_at')
                            ->where('status', 'removed');
                    } else {
                        $query = $query
                            ->whereNull('deleted_at')
                            ->where('status', '!=', 'deleted')
                            ->where('status', '!=', 'removed');
                    }

                    $query = $this->applyActiveProgramTab($query);

                    if (blank($this->getTableSortColumn())) {
                        static::orderPenempatanByProgram($query);
                    }

                    return $query;
                }

                $sortColumn = $this->getTableSortColumn();

                $query = $query
                    ->withTrashed()
                    ->where(function (Builder $q) use ($waran): void {
                        $q->where(function (Builder $penempatan) use ($waran): void {
                            $penempatan
                                ->where('waran_id', $waran->id)
                                ->whereNull('deleted_at')
                                ->where('status', '!=', 'deleted');
                        })->orWhere(function (Builder $dibuang) use ($waran): void {
                            $dibuang
                                ->where('waran_tolak_id', $waran->id)
                                ->whereNotNull('deleted_at')
                                ->where('status', 'removed');
                        });
                    });

                $query = $this->applyActiveProgramTab($query);

                if ($sortColumn !== 'status') {
                    $query->orderByRaw("status = 'removed' ASC");
                }

                if (blank($sortColumn)) {
                    static::orderPenempatanByProgram($query);
                }

                return $query;
            })

            ->columns([

                TextColumn::make('no')
                    ->label('Bil')
                    ->rowIndex()
                    ->color(
                        fn ($record) => $record->status === 'removed' ? 'gray' : 'default'
                    ),
                TextColumn::make('butiran')
                    ->label('Butiran')
                    ->searchable()
                    ->sortable()
                    ->color(
                        fn ($record) => $record->status === 'removed' ? 'gray' : 'default'
                    ),
                TextColumn::make('aktiviti')
                    ->label('Aktiviti')
                    ->formatStateUsing(function ($record) {
                        return $record->aktiviti
                            ? $record->aktiviti->no_aktivit.' - '.$record->aktiviti->nama_aktiviti
                            : '-';
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('aktiviti', function (Builder $aktiviti) use ($search): void {
                            $aktiviti->where('no_aktivit', 'like', "%{$search}%")
                                ->orWhere('nama_aktiviti', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy(
                            Aktiviti::select('no_aktivit')
                                ->whereColumn('aktivitis.id', 'waran_jawatans.aktiviti_id'),
                            $direction
                        );
                    })
                    ->color(
                        fn ($record) => $record->status === 'removed' ? 'gray' : 'default'
                    )
                    ->wrap(),
                TextColumn::make('jawatan_gred_display')
                    ->label('Jawatan / Gred / Pegawai')
                    ->state(function ($record) {
                        $jawatanGred = e($record->jawatan_gred_display);
                        $badge = Blade::render(
                            '<div class="mt-3"><x-filament::badge :color="$color" size="lg">{{ $label }}</x-filament::badge></div>',
                            [
                                'color' => $record->pegawai ? 'success' : 'danger',
                                'label' => $record->pegawai?->nama ?? 'Tiada penyandang',
                            ],
                        );

                        return $jawatanGred.$badge;
                    })
                    ->html()
                    ->wrap()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $jawatanIds = Jawatan::query()
                            ->where('desc_jawatan', 'like', "%{$search}%")
                            ->pluck('id');
                        $gredIds = Gred::query()
                            ->where('kod_gred', 'like', "%{$search}%")
                            ->pluck('id');

                        return $query->where(function (Builder $q) use ($search, $jawatanIds, $gredIds): void {
                            $q->where('paparan_jawatan', 'like', "%{$search}%");

                            foreach ($jawatanIds as $jawatanId) {
                                $q->orWhereJsonContains('jawatan_ids', (int) $jawatanId);
                            }

                            foreach ($gredIds as $gredId) {
                                $q->orWhereJsonContains('gred_ids', (int) $gredId);
                            }

                            $q->orWhereHas('pegawai', function (Builder $pegawai) use ($search): void {
                                $pegawai->where('nama', 'like', "%{$search}%");
                            });
                        });
                    })
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $direction = $direction === 'desc' ? 'desc' : 'asc';
                        $driver = $query->getConnection()->getDriverName();
                        $firstJawatanId = $driver === 'sqlite'
                            ? "CAST(json_extract(waran_jawatans.jawatan_ids, '$[0]') AS INTEGER)"
                            : "CAST(JSON_UNQUOTE(JSON_EXTRACT(waran_jawatans.jawatan_ids, '$[0]')) AS UNSIGNED)";
                        $firstGredId = $driver === 'sqlite'
                            ? "CAST(json_extract(waran_jawatans.gred_ids, '$[0]') AS INTEGER)"
                            : "CAST(JSON_UNQUOTE(JSON_EXTRACT(waran_jawatans.gred_ids, '$[0]')) AS UNSIGNED)";

                        return $query
                            ->orderBy(
                                Jawatan::query()
                                    ->select('desc_jawatan')
                                    ->whereRaw("jawatans.id = {$firstJawatanId}")
                                    ->limit(1),
                                $direction,
                            )
                            ->orderBy(
                                Gred::query()
                                    ->select('kod_gred')
                                    ->whereRaw("greds.id = {$firstGredId}")
                                    ->limit(1),
                                $direction,
                            );
                    })
                    ->color(
                        fn ($record) => $record->status === 'removed' ? 'gray' : 'default'
                    ),

                TextColumn::make('ptj.nama_ptj')
                    ->label('PTJ')
                    ->state(function (WaranJawatan $record): string {
                        $segments = $record->penempatanSegments();

                        if ($segments === []) {
                            return '-';
                        }

                        $isRemoved = $record->status === 'removed';

                        $colors = [
                            1 => 'orange',
                            2 => 'purple',
                            3 => 'danger',
                        ];

                        $lines = collect($segments)
                            ->map(function (string $segment, int $index) use ($colors, $isRemoved): string {
                                if ($index === 0) {
                                    return '<div style="'.($isRemoved ? 'color: #9ca3af;' : '').'">'.e($segment).'</div>';
                                }

                                $colorClasses = FilamentColor::getComponentClasses(
                                    BadgeComponent::class,
                                    $isRemoved ? 'gray' : ($colors[$index] ?? 'gray'),
                                );

                                return '<span class="'.implode(' ', ['fi-badge', 'fi-wrapped', ...$colorClasses]).'" style="max-width: 100%; text-align: left;">'.e($segment).'</span>';
                            })
                            ->implode('');

                        return '<div style="display: flex; flex-direction: column; align-items: flex-start; gap: 0.25rem;">'.$lines.'</div>';
                    })
                    ->html()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->whereHas('ptj', fn (Builder $ptj): Builder => $ptj->where('nama_ptj', 'like', "%{$search}%"))
                                ->orWhereHas('bahagian', fn (Builder $bahagian): Builder => $bahagian->where('nama_bahagian', 'like', "%{$search}%"))
                                ->orWhereHas('unit', fn (Builder $unit): Builder => $unit->where('nama_unit', 'like', "%{$search}%"))
                                ->orWhereHas('subunit', fn (Builder $subunit): Builder => $subunit->where('nama_subunit', 'like', "%{$search}%"));
                        });
                    })
                    ->sortable()
                    ->wrap(),
                TextColumn::make('waran.no_waran')
                    ->label('Waran Asal')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->visible(fn (): bool => $this->isDitolakPanel())
                    ->color(
                        fn ($record) => $record->status === 'removed' ? 'gray' : 'default'
                    )
                    ->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->size('lg')
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $direction = $direction === 'desc' ? 'desc' : 'asc';

                        return $query->orderByRaw(
                            "CASE waran_jawatans.status
                                WHEN 'removed' THEN 'Dibuang'
                                WHEN 'pindaan nama' THEN 'Pindaan Nama'
                                WHEN 'batal nama' THEN 'Batal Nama'
                                ELSE 'Aktif'
                            END {$direction}"
                        );
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'removed' => 'Dibuang',
                        'pindaan nama' => 'Pindaan Nama',
                        'batal nama' => 'Batal Nama',
                        default => 'Aktif',
                    })
                    ->color(
                        fn ($state) => match ($state) {
                            'removed' => 'danger',
                            'pindaan nama' => 'info',
                            'batal nama' => 'warning',
                            default => 'success',
                        }
                    ),
            ])

            ->filters([

                // TrashedFilter::make(),

                SelectFilter::make('aktiviti_id')
                    ->label('Aktiviti')
                    ->options(function (): array {
                        $aktivitiIds = null;

                        if ($this->isPenempatanPanel()) {
                            $query = WaranJawatan::query()
                                ->withoutGlobalScopes()
                                ->where('waran_id', $this->getOwnerRecord()->getKey())
                                ->whereNotNull('aktiviti_id');

                            $user = auth()->user();

                            if ((int) $user?->role === 3 && filled($user->ptj_id)) {
                                $query->where('ptj_id', $user->ptj_id);
                            }

                            $aktivitiIds = $query->distinct()->pluck('aktiviti_id');
                        }

                        return Program::query()
                            ->with(['aktiviti' => function ($aktiviti) use ($aktivitiIds): void {
                                if ($aktivitiIds !== null) {
                                    $aktiviti->whereIn('id', $aktivitiIds);
                                }
                            }])
                            ->orderBy('nama_program')
                            ->get()
                            ->mapWithKeys(function ($program): array {
                                $options = $program->aktiviti
                                    ->mapWithKeys(fn ($aktiviti): array => [
                                        $aktiviti->id => $aktiviti->no_aktivit.' - '.$aktiviti->nama_aktiviti,
                                    ])
                                    ->all();

                                return $options === [] ? [] : [$program->nama_program => $options];
                            })
                            ->all();
                    })
                    ->searchable()
                    ->preload()
                    ->visible(fn () => $this->isPenempatanPanel()
                        || ($this->isDitolakPanel() && $this->viewMode === 'catalog')),

                SelectFilter::make('ptj_id')
                    ->label('PTJ')
                    ->relationship('ptj', 'nama_ptj')
                    ->searchable()
                    ->preload()
                    ->visible(fn () => $this->isPenempatanPanel()
                        || ($this->isDitolakPanel() && $this->viewMode === 'catalog')),

                SelectFilter::make('butiran')
                    ->label('Butiran')
                    ->options(function (): array {
                        $query = WaranJawatan::query()
                            ->whereNotNull('butiran')
                            ->where('butiran', '!=', '');

                        if ($this->isPenempatanPanel()) {
                            $query->where('waran_id', $this->getOwnerRecord()->getKey());
                        }

                        return $query
                            ->orderBy('butiran')
                            ->distinct()
                            ->pluck('butiran', 'butiran')
                            ->all();
                    })
                    ->searchable()
                    ->preload()
                    ->visible(fn () => $this->isPenempatanPanel()
                        || ($this->isDitolakPanel() && $this->viewMode === 'catalog')),

                SelectFilter::make('jawatan')
                    ->label('Jawatan')
                    ->options(function (): array {
                        $query = WaranJawatan::query()
                            ->withoutGlobalScopes()
                            ->whereNotNull('jawatan_ids');

                        if ($this->isPenempatanPanel()) {
                            $query->where('waran_id', $this->getOwnerRecord()->getKey());
                        }

                        $user = auth()->user();

                        if ((int) $user?->role === 3 && filled($user->ptj_id)) {
                            $query->where('ptj_id', $user->ptj_id);
                        }

                        $jawatanIds = $query
                            ->pluck('jawatan_ids')
                            ->flatten()
                            ->filter()
                            ->map(fn ($id): int => (int) $id)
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
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        $jawatanId = $data['value'] ?? null;

                        if (blank($jawatanId)) {
                            return $query;
                        }

                        return $query->where(function (Builder $scoped) use ($jawatanId): void {
                            $scoped->whereJsonContains('jawatan_ids', (int) $jawatanId)
                                ->orWhereJsonContains('jawatan_ids', (string) $jawatanId);
                        });
                    })
                    ->searchable()
                    ->preload()
                    ->visible(fn () => $this->isPenempatanPanel()
                        || ($this->isDitolakPanel() && $this->viewMode === 'catalog')),

            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->filtersApplyAction(fn (Action $action) => $action->label('Cari'))

            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Jawatan')
                    ->modalHeading('Tambah Penempatan / Jawatan')
                    ->modalSubmitActionLabel('Tambah')
                    ->modalCancelActionLabel('Batal')
                    ->createAnother(false)
                    ->visible(
                        fn () => $this->isPenempatanPanel()
                            && $this->getPageClass() !== ViewWaran::class
                            && (auth()->user()?->isSuperadmin() || auth()->user()?->isAdmin())
                    )
                    ->after(function ($record) {
                        $this->syncTradeOffsAfterSave($record);

                        Log::info('Penempatan Waran Added', [
                            'waran_jawatan_id' => $record->id,
                            'user_id' => auth()->id(),
                        ]);
                        $waranJawatan = $record;

                        $noWaran = $this->getOwnerRecord()->no_waran;

                        $recipients = User::where('role', 3)
                            ->where('ptj_id', $waranJawatan->ptj_id)
                            ->get();

                        Notification::make()
                            ->title('Waran Diterima')
                            ->body("Waran {$noWaran} telah diterima")
                            ->success()
                            ->actions([
                                Action::make('view')
                                    ->label('Lihat Waran')
                                    ->url(
                                        WaranResource::getUrl('edit', [
                                            'record' => $waranJawatan->waran_id,
                                        ])
                                    )
                                    ->markAsRead(),
                            ])
                            ->sendToDatabase($recipients);
                    }),

                Action::make('viewModeTabs')
                    ->label('')
                    ->view('filament.custom.warans.view-mode-tabs', [
                        'isViewPage' => $this->getPageClass() === ViewWaran::class,
                    ])
                    ->visible(fn (): bool => $this->isDitolakPanel()),

            ])

            ->recordActions([
                $this->configureEditSaveConfirmation(
                    EditAction::make()
                        ->label('Kemaskini')
                        ->modalHeading(fn (WaranJawatan $record): string => 'Kemaskini Butiran '.($record->butiran ?? ''))
                        ->visible(fn (WaranJawatan $record): bool => $this->isPenempatanPanel()
                            && $record->status !== 'removed'
                            && ! $record->trashed())
                        ->mutateRecordDataUsing(fn (array $data): array => $this->normalizePlacementFormData($data))
                        ->after(function (WaranJawatan $record): void {
                            $this->syncTradeOffsAfterSave($record);
                        })
                ),
                DissociateAction::make()
                    ->visible(fn (WaranJawatan $record): bool => $this->isPenempatanPanel()
                        && $record->status !== 'removed'
                        && ! $record->trashed()),
                DeleteAction::make()
                    ->visible(fn (WaranJawatan $record): bool => $this->isPenempatanPanel()
                        && $record->status !== 'removed'
                        && ! $record->trashed())
                    ->before(function (DeleteAction $action, WaranJawatan $record): void {
                        BlockedPegawaiDelete::haltIfAssigned($action, $record->hasAssignedPegawai());
                    }),
                ForceDeleteAction::make()
                    ->visible(fn (): bool => false),
                RestoreAction::make()
                    ->visible(fn (): bool => false),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                    DeleteBulkAction::make()
                        ->before(function (Collection $records): void {
                            if ($records->contains(fn (WaranJawatan $record): bool => $record->hasAssignedPegawai())) {
                                BlockedPegawaiDelete::notify();
                            }
                        }),
                    ForceDeleteBulkAction::make()
                        ->before(function (Collection $records): void {
                            if ($records->contains(fn (WaranJawatan $record): bool => $record->hasAssignedPegawai())) {
                                BlockedPegawaiDelete::notify();
                            }
                        }),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->actions([
                ActionGroup::make([

                    ViewAction::make('view')
                        ->label('Paparan')
                        ->color('info')
                        ->modalHeading(function (WaranJawatan $record): string {
                            return $record->waran?->no_waran.' - '.($record->ptj?->nama_ptj ?? 'Tiada PTJ');
                        })
                        ->modalCloseButton(false)
                        ->extraModalWindowAttributes(fn (WaranJawatan $record): array => [
                            'class' => WaranJawatanInfolist::programWindowClass($record),
                        ])
                        ->schema(fn (Schema $schema): Schema => WaranJawatanInfolist::configure($schema, jawatanTabFirst: true))
                        ->extraModalFooterActions([

                            $this->configureEditSaveConfirmation(
                                EditAction::make()
                                    ->label('Kemaskini')
                                    ->modalHeading(fn (WaranJawatan $record): string => 'Kemaskini Butiran '.($record->butiran ?? ''))
                                    ->visible(fn (WaranJawatan $record): bool => $this->isPenempatanPanel()
                                        && $record->status !== 'removed'
                                        && ! $record->trashed())
                                    ->mutateRecordDataUsing(fn (array $data): array => $this->normalizePlacementFormData($data))
                                    ->after(function (WaranJawatan $record): void {
                                        $this->syncTradeOffsAfterSave($record);
                                    })
                            ),

                            Action::make('duplicate')
                                ->label('Salin')
                                ->icon('heroicon-o-document-duplicate')
                                ->color('warning')
                                ->visible(fn (WaranJawatan $record): bool => ! auth()->user()?->isUser()
                                    && $this->getPageClass() !== ViewWaran::class
                                    && $this->isPenempatanPanel()
                                    && $record->status !== 'removed'
                                    && ! $record->trashed()
                                    && ! $record->hasAssignedPegawai())
                                ->requiresConfirmation()
                                ->modalHeading('Salin Jawatan')
                                ->modalDescription('Adakah anda pasti mahu salin rekod jawatan ini? Rekod baharu akan ditambah tanpa penyandang.')
                                ->modalSubmitActionLabel('Ya, Salin')
                                ->modalCancelActionLabel('Batal')
                                ->action(function (WaranJawatan $record): void {
                                    if ($record->hasAssignedPegawai()) {
                                        BlockedPegawaiDelete::notify();

                                        return;
                                    }

                                    $duplicate = $record->replicate([
                                        'pegawai_id',
                                        'waran_tolak_id',
                                    ]);
                                    $duplicate->save();

                                    Log::info('Penempatan Waran Disalin', [
                                        'source_waran_jawatan_id' => $record->id,
                                        'duplicate_waran_jawatan_id' => $duplicate->id,
                                        'user_id' => auth()->id(),
                                    ]);

                                    Notification::make()
                                        ->title('Berjaya disalin')
                                        ->body('Jawatan baharu telah ditambah.')
                                        ->success()
                                        ->send();
                                })
                                ->cancelParentActions(),

                            Action::make('status')
                                ->label('Buang Jawatan')
                                ->icon('heroicon-o-trash')
                                ->visible(fn ($record) => $this->isDitolakPanel()
                                    && $this->getPageClass() !== ViewWaran::class
                                    && $this->viewMode === 'catalog'
                                    && $record->status !== 'removed')
                                ->color('danger')
                                ->action(function ($record) {
                                    if ($record->hasAssignedPegawai()) {
                                        BlockedPegawaiDelete::notify();

                                        return;
                                    }

                                    $waran = $this->getOwnerRecord();

                                    $record->update([
                                        'waran_tolak_id' => $waran->id,
                                        'status' => 'removed',
                                    ]);

                                    if (! BlockedForeignKeyDelete::delete($record)) {
                                        return;
                                    }

                                    Notification::make()
                                        ->title('Berjaya dibuang')
                                        ->body('Jawatan telah berjaya dibuang.')
                                        ->success()
                                        ->send();
                                })
                                ->requiresConfirmation()
                                ->modalHeading('Buang Jawatan')
                                ->modalDescription('Adakah anda pasti mahu membuang rekod ini?')
                                ->modalSubmitActionLabel('Ya, Buang Jawatan')
                                ->modalCancelActionLabel('Batal'),

                            Action::make('restore')
                                ->label('Aktifkan Jawatan')
                                ->icon('heroicon-o-trash')
                                ->visible(fn ($record) => $this->isDitolakPanel()
                                    && $this->getPageClass() !== ViewWaran::class
                                    && $this->viewMode === 'dibuang'
                                    && $record->status == 'removed')
                                ->color('success')
                                ->action(function ($record) {
                                    $record->update([
                                        'waran_tolak_id' => null,
                                        'status' => 'active',
                                    ]);

                                    $record->restore();

                                    Notification::make()
                                        ->title('Berjaya diaktifkan')
                                        ->body('Jawatan telah berjaya diaktifkan semula.')
                                        ->success()
                                        ->send();
                                })

                                ->requiresConfirmation()
                                ->modalHeading('Aktifkan Jawatan')
                                ->modalDescription('Adakah anda pasti mahu aktifkan semula rekod ini?')
                                ->modalSubmitActionLabel('Ya, Aktifkan Jawatan')
                                ->modalCancelActionLabel('Batal')
                                ->successRedirectUrl(null),
                        ]),

                    $this->configureEditSaveConfirmation(
                        EditAction::make()
                            ->label('Kemaskini')
                            ->visible(fn (WaranJawatan $record): bool => $this->isPenempatanPanel()
                                && $record->status !== 'removed'
                                && ! $record->trashed())
                            ->modalHeading(fn (WaranJawatan $record): string => 'Kemaskini Butiran '.($record->butiran ?? ''))
                    ),
                    Action::make('delete')
                        ->label('Padam')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading(fn ($record) => 'Padam')
                        ->modalDescription('Adakah anda pasti mahu memadam rekod ini? Tindakan ini tidak boleh dibatalkan.')
                        ->modalSubmitActionLabel('Ya, Padam')
                        ->modalCancelActionLabel('Batal')
                        ->visible(
                            fn (WaranJawatan $record): bool => $this->canPadamWaranJawatan($record)
                        )
                        ->action(function (WaranJawatan $record): void {
                            if (! $this->canPadamWaranJawatan($record)) {
                                return;
                            }

                            if ($record->hasAssignedPegawai()) {
                                BlockedPegawaiDelete::notify();

                                return;
                            }

                            if (! BlockedForeignKeyDelete::delete($record, force: true)) {
                                return;
                            }
                        })
                        ->after(function ($record) {
                            if ($record->exists) {
                                return;
                            }

                            Log::info('Penempatan deleted', [
                                'waran_jawatan_id' => $record->id,
                                'user_id' => auth()->id(),
                            ]);

                            $creator = auth()->user();

                            $noWaran = $this->getOwnerRecord()->no_waran;

                            $recipients = User::whereIN('role', [1, 2])->get();

                            Notification::make()
                                ->title('Penempatan Deleted')
                                ->body("Penempatan for Waran {$noWaran} deleted by {$creator->name}")
                                ->danger()
                                ->sendToDatabase($recipients);

                        }),
                    Action::make('status')
                        ->label('Kemaskini Status')
                        ->icon('heroicon-o-arrow-path-rounded-square')
                        ->color('success')
                        ->visible(
                            fn (WaranJawatan $record): bool => $this->isPenempatanPanel()
                                && $this->getPageClass() !== ViewWaran::class
                                && $record->status !== 'removed'
                                && ! $record->trashed()
                        )
                        ->form([
                            Select::make('status')
                                ->label('Status')
                                ->required()
                                ->searchable()
                                ->options([
                                    'active' => 'Aktif',
                                    'pindaan nama' => 'Pindaan Nama',
                                    'batal nama' => 'Batal Nama',
                                ])
                                ->default(fn ($record) => $record->status),
                        ])
                        ->action(function (array $data, $record) {
                            $record->update([
                                'status' => $data['status'],
                            ]);
                        })
                        ->requiresConfirmation()
                        ->modalHeading('Kemaskini Status')
                        ->modalSubmitActionLabel('Simpan')
                        ->modalCancelActionLabel('Batal')
                        ->after(function ($record) {

                            Log::info('Status Changed', [
                                'penempatan_id',
                                $record->id,
                                'user_id' => auth()->id(),

                            ]);

                            $creator = auth()->user();

                            $no_Waran = $this->getOwnerRecord();

                            $recipients = User::whereIn('role', [1, 2])->get();

                            Notification::make()
                                ->title('Status Penempatan Telah Dikemaskini')
                                ->body("Status penempatan di {$record->ptj?->nama_ptj} bagi waran {$no_Waran->no_waran} telah dikemaskini oleh {$creator->name}")
                                ->success()
                                ->actions([
                                    Action::make('view')
                                        ->label('Lihat Penempatan')
                                        ->url(
                                            WaranResource::getUrl('view', [
                                                'record' => $no_Waran,
                                            ])
                                        )
                                        ->markAsRead(),
                                ])
                                ->sendToDatabase($recipients);
                        }),
                ])
                    ->tooltip('Tindakan'),

            ]);

    }

    protected function canPadamWaranJawatan(WaranJawatan $record): bool
    {
        $user = auth()->user();

        return $this->isPenempatanPanel()
            && $this->getPageClass() !== ViewWaran::class
            && in_array($record->status, ['active', 'pindaan nama', 'batal nama'], true)
            && ($user?->isSuperadmin() || $user?->isAdmin());
    }
}
