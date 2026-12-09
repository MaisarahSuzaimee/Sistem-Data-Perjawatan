<?php

namespace App\Models;

use App\JenisPergerakan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PergerakanPegawai extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'pegawai_id',
        'pertukaran_luaran_id',
        'pencen_id',
        'letak_jawatan_id',
        'ptj_lama_id',
        'ptj_baru_id',
        'waran_jawatan_id',
        'jenis_pergerakan',
        'tarikh_putus_sandang',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jenis_pergerakan' => JenisPergerakan::class,
            'tarikh_putus_sandang' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function pertukaranLuaran(): BelongsTo
    {
        return $this->belongsTo(PertukaranLuaran::class);
    }

    public function pencen(): BelongsTo
    {
        return $this->belongsTo(Pencen::class);
    }

    public function letakJawatan(): BelongsTo
    {
        return $this->belongsTo(LetakJawatan::class);
    }

    public function ptjLama(): BelongsTo
    {
        return $this->belongsTo(Ptj::class, 'ptj_lama_id');
    }

    public function ptjBaru(): BelongsTo
    {
        return $this->belongsTo(Ptj::class, 'ptj_baru_id');
    }

    public function waranJawatan(): BelongsTo
    {
        return $this->belongsTo(WaranJawatan::class);
    }
}
