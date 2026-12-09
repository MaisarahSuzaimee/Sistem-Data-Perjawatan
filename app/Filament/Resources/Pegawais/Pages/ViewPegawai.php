<?php

namespace App\Filament\Resources\Pegawais\Pages;

use App\Filament\Resources\Pegawais\PegawaiResource;
use App\Models\Pegawai;
use App\Services\BuangPegawaiFromWaranService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class ViewPegawai extends ViewRecord
{
    protected static string $resource = PegawaiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cancelPertukaranLuaran')
                ->label('Batal Pertukaran Luaran')
                ->color('danger')
                ->icon('heroicon-o-x-circle')
                ->requiresConfirmation()
                ->modalHeading('Batal Pertukaran Luaran')
                ->modalDescription('Adakah anda pasti mahu membatalkan pertukaran luaran? Status pegawai akan dikembalikan kepada Aktif.')
                ->modalSubmitActionLabel('Ya, Batal')
                ->visible(fn (): bool => $this->getRecord() instanceof Pegawai
                    && ! $this->getRecord()->trashed()
                    && $this->getRecord()->hasActivePertukaranLuaran())
                ->action(function (): void {
                    /** @var Pegawai $pegawai */
                    $pegawai = $this->getRecord();

                    try {
                        app(BuangPegawaiFromWaranService::class)->cancelPertukaranLuaran($pegawai);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title(collect($exception->errors())->flatten()->first() ?? 'Tidak dibenarkan.')
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Pertukaran luaran telah dibatalkan.')
                        ->send();

                    $this->refreshFormData(['status']);
                }),
            EditAction::make()
                ->visible(fn (): bool => $this->getRecord() instanceof Pegawai
                    && ! $this->getRecord()->isLockedByPertukaranLuaran()),
        ];
    }

    public function getBreadCrumb(): string
    {
        return 'Paparan';
    }

    public function getBreadcrumbs(): array
    {
        // The back button (see getHeading()) replaces the need for a
        // breadcrumb trail on this page.
        return [];
    }

    public function getTitle(): string
    {
        return $this->record->nama;
    }

    public function getHeading(): string|Htmlable
    {
        return new HtmlString(
            '<button type="button" onclick="window.history.back()" class="mystaff-back-btn" aria-label="Kembali">'.
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>'.
            '</button>'.
            '<span>'.e($this->getTitle()).'</span>'
        );
    }
}
