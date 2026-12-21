<?php

namespace App\Filament\Resources\WaranJawatans\Tables;

use App\Filament\Resources\LetakJawatans\LetakJawatanResource;
use App\Filament\Resources\Pencens\PencenResource;
use App\Filament\Resources\WaranJawatans\Schemas\WaranJawatanInfolist;
use App\Filament\Resources\WaranJawatans\WaranJawatanResource;
use App\Filament\Support\BlockedPegawaiDelete;
use App\JenisPergerakan;
use App\Models\Pegawai;
use App\Models\Ptj;
use App\Models\Waran;
use App\Models\WaranJawatan;
use App\Services\BuangPegawaiFromWaranService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class WaranJawatansTable
{
    public static function notifyBlockedPegawai(Collection $records): void
    {
        if ($records->contains(fn ($record): bool => $record->hasAssignedPegawai())) {
            BlockedPegawaiDelete::notify();
        }
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultPaginationPageOption(5)
            ->recordUrl(null)
            ->defaultSort(function (Builder $query): Builder {
                if (filled($query->getQuery()->orders)) {
                    return $query;
                }

                return $query->orderByDesc('waran_jawatans.updated_at');
            })
            ->columns([
                TextColumn::make('no')
                    ->label('Bil')
                    ->rowindex()
                    ->width(1),

                TextColumn::make('pegawai_id')
                    ->label('Pegawai')
                    ->getStateUsing(function ($record): string {
                        $statusLabel = match ($record->status) {
                            'removed' => 'Dibuang',
                            'pindaan nama' => 'Pindaan Nama',
                            'batal nama' => 'Batal Nama',
                            default => 'Aktif',
                        };

                        $statusStyle = match ($record->status) {
                            'removed' => 'background-color:#fee2e2;color:#b91c1c;',
                            'pindaan nama' => 'background-color:#dbeafe;color:#1d4ed8;',
                            'batal nama' => 'background-color:#fef3c7;color:#b45309;',
                            default => 'background-color:#dcfce7;color:#15803d;',
                        };

                        $statusBadge = '<span class="fi-badge inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium" style="'.$statusStyle.'">'
                            .e($statusLabel)
                            .'</span>';

                        if (! $record->pegawai) {
                            return '<span class="italic text-gray-500">Tiada penyandang</span><br>'.$statusBadge;
                        }

                        return '<strong>'.e($record->pegawai->nama).'</strong><br>'
                            .'<span class="text-xs text-gray-500 dark:text-gray-400">'.e($record->pegawai->nokp).'</span><br>'
                            .$statusBadge;
                    })
                    ->html()
                    ->wrap()
                    ->sortable()
                    ->searchable(query: function ($query, string $search): void {
                        $map = [
                            'aktif' => 'active',
                            'dibuang' => 'removed',
                            'pindaan nama' => 'pindaan nama',
                            'batal nama' => 'batal nama',
                        ];

                        $lowerSearch = strtolower($search);

                        $query->where(function ($q) use ($search, $lowerSearch, $map): void {
                            $q->whereHas('pegawai', function ($pegawai) use ($search): void {
                                $pegawai->where('nama', 'like', "%{$search}%")
                                    ->orWhere('nokp', 'like', "%{$search}%");
                            });

                            foreach ($map as $label => $value) {
                                if (str_contains($label, $lowerSearch)) {
                                    $q->orWhere('status', $value);

                                    return;
                                }
                            }
                        });
                    }),

                TextColumn::make('waran.no_waran')
                    ->label('No Waran / Butiran')
                    ->formatStateUsing(
                        fn ($record) => '<strong>'.e($record->waran?->no_waran).'</strong><br>'.e($record->butiran)
                    )
                    ->html()
                    ->wrap()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $direction = $direction === 'desc' ? 'desc' : 'asc';

                        return $query->orderBy(
                            Waran::query()
                                ->select('no_waran')
                                ->whereColumn('warans.id', 'waran_jawatans.waran_id')
                                ->limit(1),
                            $direction,
                        );
                    })
                    ->searchable(query: function ($query, string $search) {
                        $query->where(function ($q) use ($search) {
                            $q->where('butiran', 'like', "%{$search}%")
                                ->orWhereHas('waran', fn ($w) => $w->where('no_waran', 'like', "%{$search}%"));
                        });
                    }),

                TextColumn::make('aktiviti')
                    ->label('PTJ / Aktiviti / Jawatan')
                    ->getStateUsing(function ($record): string {
                        $muted = 'text-xs text-gray-500 dark:text-gray-400';

                        $ptj = e($record->ptj?->nama_ptj ?? '-');

                        $aktiviti = trim(
                            ($record->aktiviti?->no_aktivit ?? '').' - '.($record->aktiviti?->nama_aktiviti ?? ''),
                            ' -'
                        );
                        $aktiviti = $aktiviti !== '' ? e($aktiviti) : '-';

                        if (filled($record->paparan_jawatan)) {
                            $jawatan = e(trim((string) $record->paparan_jawatan));
                        } else {
                            $jawatanParts = [];
                            if (filled($record->jawatan_list)) {
                                $jawatanParts[] = $record->jawatan_list;
                            }
                            if (filled($record->gred_list)) {
                                $jawatanParts[] = 'GRED '.$record->gred_list;
                            }

                            $jawatan = e($jawatanParts !== [] ? implode(' , ', $jawatanParts) : '-');
                        }

                        // if (filled($record->butiran)) {
                        //     $jawatan .= ' ('.e($record->butiran).')';
                        // }

                        $penyandangIndicators = [];

                        if ($record->pegawai?->is_kup) {
                            $penyandangIndicators[] = 'KUP';
                        }

                        if ($record->pegawai?->is_kupj) {
                            $penyandangIndicators[] = 'KUPJ';
                        }

                        if (filled($record->tbk?->tbk)) {
                            $penyandangIndicators[] = 'TBK'.$record->tbk->tbk;
                        }

                        if ($penyandangIndicators !== []) {
                            $jawatan .= ', '.e(implode(', ', $penyandangIndicators));
                        }

                        return '<div class="font-medium">'.$ptj.'</div>'
                            .'<div class="'.$muted.'">'.$aktiviti.'</div>'
                            .'<div class="'.$muted.'">'.$jawatan.'</div>';
                    })
                    ->html()
                    ->wrap()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $direction = $direction === 'desc' ? 'desc' : 'asc';

                        return $query->orderBy(
                            Ptj::query()
                                ->select('nama_ptj')
                                ->whereColumn('ptjs.id', 'waran_jawatans.ptj_id')
                                ->limit(1),
                            $direction,
                        );
                    })
                    ->searchable(query: function ($query, string $search): void {
                        $query->where(function ($q) use ($search): void {
                            $q->whereHas('ptj', fn ($ptj) => $ptj->where('nama_ptj', 'like', "%{$search}%"))
                                ->orWhereHas('aktiviti', function ($aktiviti) use ($search): void {
                                    $aktiviti->where('no_aktivit', 'like', "%{$search}%")
                                        ->orWhere('nama_aktiviti', 'like', "%{$search}%");
                                })
                                ->orWhere('paparan_jawatan', 'like', "%{$search}%")
                                ->orWhere('butiran', 'like', "%{$search}%");
                        });
                    }),

            ])
            ->filters([
                SelectFilter::make('waran_id')
                    ->label('No Waran')
                    ->relationship('waran', 'no_waran')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('butiran')
                    ->label('Butiran')
                    ->options(fn (): array => WaranJawatan::query()
                        ->listed()
                        ->whereNotNull('butiran')
                        ->where('butiran', '!=', '')
                        ->when(
                            auth()->user()?->isUser() && filled(auth()->user()?->ptj_id),
                            fn (Builder $query): Builder => $query->where(function (Builder $scoped): void {
                                $ptjId = auth()->user()->ptj_id;
                                $scoped->where('ptj_id', $ptjId)
                                    ->orWhereHas('pegawai', fn (Builder $pegawai): Builder => $pegawai->where('ptj_id', $ptjId));
                            }),
                        )
                        ->orderBy('butiran')
                        ->distinct()
                        ->pluck('butiran', 'butiran')
                        ->all())
                    ->searchable()
                    ->preload(),

                SelectFilter::make('aktiviti')
                    ->label('Aktiviti')
                    ->relationship(
                        'aktiviti',
                        'nama_aktiviti',
                        modifyQueryUsing: function (Builder $query): Builder {
                            $user = auth()->user();

                            if ($user?->isUser() && filled($user->ptj_id)) {
                                $query->whereIn(
                                    $query->getModel()->getQualifiedKeyName(),
                                    WaranJawatan::query()
                                        ->listed()
                                        ->whereNotNull('aktiviti_id')
                                        ->select('aktiviti_id'),
                                );
                            }

                            return $query;
                        },
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn ($record) => $record->no_aktivit.' - '.$record->nama_aktiviti
                    )
                    ->searchable()
                    ->preload(),

                SelectFilter::make('ptj')
                    ->label('PTJ')
                    ->relationship(
                        'ptj',
                        'nama_ptj',
                        modifyQueryUsing: function (Builder $query): Builder {
                            $user = auth()->user();

                            if ($user?->isUser() && filled($user->ptj_id)) {
                                $query->whereKey($user->ptj_id);
                            }

                            return $query;
                        },
                    )
                    ->searchable()
                    ->preload(),

            ], layout: FiltersLayout::Modal)
            ->filtersApplyAction(fn (Action $action) => $action->label('Cari'))
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->label('Paparan')
                        ->modal()
                        ->color('info')
                        ->modalHeading(function ($record) {
                            if ($record->pegawai_id == null) {
                                return 'Tiada Penyandang';
                            } else {
                                return $record->pegawai?->nama;
                            }
                        })
                        ->extraModalWindowAttributes(fn (WaranJawatan $record): array => [
                            'class' => WaranJawatanInfolist::programWindowClass($record),
                        ])
                        ->extraModalFooterActions([
                            Action::make('edit')
                                ->label('Kemaskini')
                                ->visible(fn (WaranJawatan $record): bool => WaranJawatanResource::canEdit($record))
                                ->url(fn ($record) => WaranJawatanResource::getUrl('edit', [
                                    'record' => $record,
                                ])),
                        ]),
                    EditAction::make()
                        ->visible(fn (WaranJawatan $record): bool => WaranJawatanResource::canEdit($record)),
                    Action::make('removePegawai')
                        ->label('Buang Pegawai')
                        ->icon('heroicon-o-user-minus')
                        ->color('danger')
                        ->visible(fn (WaranJawatan $record): bool => filled($record->pegawai_id) && ! (
                            auth()->user()?->role == 3 && $record->is_kup
                        ))
                        ->modalHeading('Buang Pegawai')
                        ->modalDescription('Pilih jenis pergerakan pegawai sebelum dibuang dari waran jawatan.')
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Batal')
                        ->fillForm(function (WaranJawatan $record): array {
                            $pegawai = Pegawai::withoutGlobalScopes()->find($record->pegawai_id);

                            return [
                                'jenis_pergerakan' => null,
                                'ptj_id' => $pegawai?->ptj_id,
                            ];
                        })
                        ->form(function (WaranJawatan $record): array {
                            $pegawai = Pegawai::withoutGlobalScopes()->find($record->pegawai_id);
                            $hasPenamatan = $pegawai !== null
                                && app(BuangPegawaiFromWaranService::class)->hasPenamatanRecord($pegawai);

                            return [
                                Radio::make('jenis_pergerakan')
                                    ->label('Jenis Pergerakan')
                                    ->options(JenisPergerakan::options())
                                    ->required()
                                    ->live(),
                                Placeholder::make('penamatan_prerequisite')
                                    ->hiddenLabel()
                                    ->content(function (): HtmlString {
                                        $linkClass = 'font-semibold underline underline-offset-2 hover:opacity-80';
                                        $pencenUrl = e(PencenResource::getUrl('index'));
                                        $letakUrl = e(LetakJawatanResource::getUrl('index'));

                                        $message = 'Sila tambah maklumat pegawai di bahagian '
                                            .'<a href="'.$pencenUrl.'" class="'.$linkClass.'">Penamatan Perkhidmatan</a>'
                                            .' atau '
                                            .'<a href="'.$letakUrl.'" class="'.$linkClass.'">Letak Jawatan</a>'
                                            .' terlebih dahulu.';

                                        return new HtmlString(
                                            '<div class="flex gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">'
                                            .'<svg class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">'
                                            .'<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />'
                                            .'</svg>'
                                            .'<div>'
                                            .'<p class="font-medium">Maklumat diperlukan</p>'
                                            .'<p class="mt-1 text-amber-800/90 dark:text-amber-200/90">'.$message.'</p>'
                                            .'</div>'
                                            .'</div>'
                                        );
                                    })
                                    ->visible(fn (Get $get): bool => (int) $get('jenis_pergerakan') === JenisPergerakan::PENAMATAN_PERKHIDMATAN->value
                                        && ! $hasPenamatan),
                                DatePicker::make('tarikh_putus_sandang')
                                    ->label('Tarikh Putus Sandang')
                                    ->required()
                                    ->native(false)
                                    ->visible(fn (Get $get): bool => in_array((int) $get('jenis_pergerakan'), [
                                        JenisPergerakan::PERTUKARAN_DALAMAN->value,
                                        JenisPergerakan::PERTUKARAN_LUARAN->value,
                                    ], true) || (
                                        (int) $get('jenis_pergerakan') === JenisPergerakan::PENAMATAN_PERKHIDMATAN->value
                                        && $hasPenamatan
                                    )),
                                Select::make('ptj_id')
                                    ->label('PTJ Baharu')
                                    ->options(fn (): array => Ptj::query()
                                        ->orderBy('nama_ptj')
                                        ->pluck('nama_ptj', 'id')
                                        ->all())
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->visible(fn (Get $get): bool => (int) $get('jenis_pergerakan') === JenisPergerakan::PERTUKARAN_DALAMAN->value),
                                TextInput::make('kementerian_jabatan')
                                    ->label('Kementerian / Jabatan Baru')
                                    ->required()
                                    ->maxLength(255)
                                    ->visible(fn (Get $get): bool => (int) $get('jenis_pergerakan') === JenisPergerakan::PERTUKARAN_LUARAN->value),
                                Textarea::make('catatan')
                                    ->label('Catatan')
                                    ->rows(3)
                                    ->nullable()
                                    ->visible(fn (Get $get): bool => in_array((int) $get('jenis_pergerakan'), [
                                        JenisPergerakan::PERTUKARAN_DALAMAN->value,
                                        JenisPergerakan::PERTUKARAN_LUARAN->value,
                                    ], true) || (
                                        (int) $get('jenis_pergerakan') === JenisPergerakan::PENAMATAN_PERKHIDMATAN->value
                                        && $hasPenamatan
                                    )),
                            ];
                        })
                        ->extraModalFooterActions([
                            Action::make('confirmBuang')
                                ->label('Buang')
                                ->color('danger')
                                ->requiresConfirmation()
                                ->modalHeading('Pengesahan')
                                ->modalDescription('Adakah anda pasti mahu buang pegawai dari waran jawatan?')
                                ->modalSubmitActionLabel('Ya, Buang')
                                ->modalCancelActionLabel('Batal')
                                ->action(function (WaranJawatan $record, array $mountedActions): void {
                                    $data = $mountedActions[0]->getRawData();

                                    try {
                                        app(BuangPegawaiFromWaranService::class)->handle($record, $data);
                                    } catch (ValidationException $exception) {
                                        Notification::make()
                                            ->danger()
                                            ->title(collect($exception->errors())->flatten()->first() ?? 'Tidak dibenarkan.')
                                            ->send();

                                        return;
                                    }

                                    Notification::make()
                                        ->success()
                                        ->title('Pegawai telah dibuang dari waran jawatan.')
                                        ->send();
                                })
                                ->cancelParentActions(),
                        ]),
                ]),

            ])
            ->selectable(fn (): bool => (bool) auth()->user()?->isSuperAdmin())
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorize(fn (): bool => (bool) auth()->user()?->isSuperAdmin())
                        ->before(fn (Collection $records): mixed => static::notifyBlockedPegawai($records)),
                ])
                    ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin()),
            ]);
    }
}
