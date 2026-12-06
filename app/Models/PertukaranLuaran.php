<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PertukaranLuaran extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ptj_id',
        'jawatan_id',
        'gred_id',
        'nama',
        'nokp',
        'kementerian_jabatan',
    ];

    public function ptj()
    {
        return $this->belongsTo(Ptj::class);
    }

    public function jawatan()
    {
        return $this->belongsTo(Jawatan::class);
    }

    public function gred()
    {
        return $this->belongsTo(Gred::class);
    }
}
