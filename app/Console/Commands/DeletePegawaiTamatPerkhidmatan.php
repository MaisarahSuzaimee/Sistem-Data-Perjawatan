<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * @deprecated Use pegawai:purge-pencen-letak-jawatan
 */
class DeletePegawaiTamatPerkhidmatan extends Command
{
    protected $signature = 'pegawai:delete-tamat-perkhidmatan';

    protected $description = 'Alias: deactivate / soft-delete / force-delete pegawai for letak jawatan & pencen lifecycle';

    public function handle(): int
    {
        return $this->call('pegawai:purge-pencen-letak-jawatan');
    }
}
