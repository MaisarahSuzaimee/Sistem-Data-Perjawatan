<?php

namespace App\Filament\Resources\WaranJawatans\Schemas;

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
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class WaranJawatanForm
{
    protected static function isMaklumatJawatanLocked(): bool
    {
        return ! auth()->user()?->isSuperadmin()
            && ! auth()->user()?->isAdmin();
    }

    /**
     * @return array{class?: string}
     */
    protected static function lockedPlainAttributes(): array
    {
        return static::isMaklumatJawatanLocked()
            ? ['class' => 'fi-locked-plain']
            : [];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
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
                                    ->disabled(function ($record, Get $get): bool {
                                        // Once assigned, pegawai can only be changed via Buang Pegawai.
                                        if (filled($record?->pegawai_id)) {
                                            return true;
                                        }

                                        $user = auth()->user();

                                        // Role 3 cannot edit when is_kup is true
                                        return (int) $user?->role === 3
                                            && ($record?->is_kup || $get('is_kup'));
                                    })
                                    ->dehydrated(fn ($record, Get $get): bool => filled($record?->pegawai_id) || ! (
                                        (int) auth()->user()?->role === 3
                                        && ($record?->is_kup || $get('is_kup'))
                                    ))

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
                                    ->live()
                                    ->disabled(fn () => auth()->user()?->role == 3)
                                    ->dehydrated(fn () => auth()->user()?->role != 3)
                                    ->columnSpanFull(),

                                Hidden::make('tbk'),
                                Hidden::make('tbk_gred_id'),

                                Textarea::make('catatan_jawatan')
                                    ->label('Catatan')
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Maklumat Jawatan')
                            ->schema([
                                TextInput::make('no_waran_display')
                                    ->label('No Waran')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes())
                                    ->afterStateHydrated(function (TextInput $component, $state, $record): void {
                                        $component->state(
                                            $record?->waran?->no_waran
                                                ?: $record?->waranTolak?->no_waran
                                                ?: '-'
                                        );
                                    }),
                                TextInput::make('butiran')
                                    ->required()
                                    ->maxLength(255)
                                    ->readonly(fn (): bool => static::isMaklumatJawatanLocked())
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes()),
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
                                    ->columnSpanFull()
                                    ->disabled(fn (): bool => static::isMaklumatJawatanLocked())
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes()),
                                TextInput::make('paparan_jawatan')
                                    ->label('Paparan Jawatan')
                                    ->maxLength(255)
                                    ->columnSpanFull()
                                    ->readonly(fn (): bool => static::isMaklumatJawatanLocked())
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
                                    ->disabled(fn (): bool => static::isMaklumatJawatanLocked())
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
                                    ->disabled(fn (Get $get): bool => blank($get('jawatan_ids')) || static::isMaklumatJawatanLocked())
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
                                            || static::isMaklumatJawatanLocked()
                                    )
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
                                    // ->required(fn (Get $get): bool => Ptj::usesBahagianHierarchyFor(
                                    //     filled($get('ptj_id')) ? (int) $get('ptj_id') : null
                                    // ))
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
                                    ->disabled(fn (): bool => static::isMaklumatJawatanLocked())
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes())
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('unit_id', null);
                                        $set('subunit_id', null);
                                    }),

                                Select::make('unit_id')
                                    ->label('Unit')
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

                                            return $query->where('bahagian_id', $bahagianId)
                                                ->pluck('nama_unit', 'id')
                                                ->toArray();
                                        }

                                        return $query->where('ptj_id', $ptjId)
                                            ->pluck('nama_unit', 'id')
                                            ->toArray();
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->nullable()
                                    ->columnSpanFull()
                                    ->disabled(fn (): bool => static::isMaklumatJawatanLocked())
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes())
                                    ->afterStateUpdated(fn (Set $set) => $set('subunit_id', null)),

                                Select::make('subunit_id')
                                    ->label('Subunit')
                                    ->options(function (Get $get): array {
                                        $unitId = $get('unit_id');

                                        if (! $unitId) {
                                            return [];
                                        }

                                        return Subunit::query()
                                            ->where('unit_id', $unitId)
                                            ->orderBy('nama_subunit')
                                            ->pluck('nama_subunit', 'id')
                                            ->toArray();
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->nullable()
                                    ->columnSpanFull()
                                    ->disabled(function (Get $get): bool {
                                        if (blank($get('unit_id'))) {
                                            return true;
                                        }

                                        return static::isMaklumatJawatanLocked();
                                    })
                                    ->extraAttributes(fn (): array => static::lockedPlainAttributes()),

                            ]),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
