<?php

namespace App;

enum JenisPergerakan: int
{
    case PERTUKARAN_DALAMAN = 1;
    case PERTUKARAN_LUARAN = 2;
    case PENAMATAN_PERKHIDMATAN = 3;
    case RALAT = 4;

    public function label(): string
    {
        return match ($this) {
            self::PERTUKARAN_DALAMAN => 'Pertukaran Dalaman',
            self::PERTUKARAN_LUARAN => 'Pertukaran Luaran',
            self::PENAMATAN_PERKHIDMATAN => 'Penamatan Perkhidmatan / Letak Jawatan',
            self::RALAT => 'Ralat',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
