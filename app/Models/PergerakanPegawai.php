<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PergerakanPegawai extends Model
{
    use SoftDeletes;

    protected $fillable =[
        'pegawai_id',
        'pertukaran_luaran_id',
        'pencen_id',
        'letak_jawatan_id',
        'ptj_lama_id',
        'ptj_baru_id',
        'waran_jawatan_id',
        'jenis_pergerakan_id',
        'tarikh_putus_sandang',
        'catatan',
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function pertukaranLuaran()
    {
        return $this->belongsTo(PertukaranLuaran::class);
    }

    public function pencen()
    {
        return $this->belongsTo(Pencen::class);
    }

    public function letakJawatan()
    {
        return $this->belongsTo(LetakJawatan::class);
    }

    public function ptjLama()
    {
        return $this->belongsTo(Ptj::class, 'ptj_lama_id');
    }

    public function ptjBaru()
    {
        return $this->belongsTo(Ptj::class, 'ptj_baru_id');
    }

    public function waranJawatan()
    {
        return $this->belongsTo(WaranJawatan::class);
    }


}


