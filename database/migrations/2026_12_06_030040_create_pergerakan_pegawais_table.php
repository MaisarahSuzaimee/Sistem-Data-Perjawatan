<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pergerakan_pegawais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawais');
            $table->foreignId('pertukaran_luaran_id')->nullable()->constrained('pertukaran_luarans');
            $table->foreignId('pencen_id')->nullable()->constrained('pencens');
            $table->foreignId('letak_jawatan_id')->nullable()->constrained('letak_jawatans');
            $table->foreignId('ptj_lama_id')->constrained('ptjs');
            $table->foreignId('ptj_baru_id')->nullable()->constrained('ptjs');
            $table->foreignId('waran_jawatan_id')->nullable()->constrained('waran_jawatans');
            $table->integer('jenis_pergerakan')
                ->comment('1 = Pertukaran Dalaman, 2 = Pertukaran Luaran, 3 = Penamatan Perkhidmatan / Letak Jawatan');
            $table->date('tarikh_putus_sandang');
            $table->text('catatan')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pergerakan_pegawais');
    }
};
