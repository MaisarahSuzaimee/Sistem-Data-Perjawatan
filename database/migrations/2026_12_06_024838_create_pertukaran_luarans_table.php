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
        Schema::create('pertukaran_luarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ptj_id')->constrained('ptjs');
            $table->foreignId('jawatan_id')->constrained('jawatans');
            $table->foreignId('gred_id')->constrained('greds');
            $table->string('nama');
            $table->string('nokp');
            $table->text('kementerian_jabatan');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pertukaran_luarans');
    }
};
