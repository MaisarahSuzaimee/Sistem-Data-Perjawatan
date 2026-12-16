<?php

use App\JenisPergerakan;
use App\Models\PergerakanPegawai;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('pergerakan_pegawais');

    Schema::create('pergerakan_pegawais', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('pegawai_id')->nullable();
        $table->unsignedBigInteger('ptj_lama_id')->nullable();
        $table->unsignedBigInteger('ptj_baru_id')->nullable();
        $table->unsignedBigInteger('waran_jawatan_id')->nullable();
        $table->unsignedTinyInteger('jenis_pergerakan')->nullable();
        $table->date('tarikh_putus_sandang')->nullable();
        $table->text('catatan')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });
});

it('maps jenis pergerakan values to labels', function () {
    expect(JenisPergerakan::options())->toBe([
        1 => 'Pertukaran Dalaman',
        2 => 'Pertukaran Luaran',
        3 => 'Penamatan Perkhidmatan / Letak Jawatan',
        4 => 'Ralat',
    ]);

    $pergerakan = PergerakanPegawai::create([
        'pegawai_id' => 1,
        'ptj_lama_id' => 1,
        'waran_jawatan_id' => 1,
        'jenis_pergerakan' => JenisPergerakan::PERTUKARAN_LUARAN,
        'tarikh_putus_sandang' => '2026-12-01',
    ]);

    expect($pergerakan->fresh()->jenis_pergerakan)->toBe(JenisPergerakan::PERTUKARAN_LUARAN)
        ->and($pergerakan->fresh()->jenis_pergerakan->label())->toBe('Pertukaran Luaran');
});
