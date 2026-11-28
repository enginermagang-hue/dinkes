<?php

namespace App\Console\Commands;

use App\Models\Fasilitas;
use App\Services\PrediksiService;
use Illuminate\Console\Command;

class JalankanPrediksi extends Command
{
    protected $signature = 'prediksi:jalankan {--fasilitas= : ID fasilitas tertentu}';

    protected $description = 'Hitung prediksi kebutuhan dan peringatan dini (terjadwal bulanan)';

    public function handle(PrediksiService $prediksiService): int
    {
        $query = Fasilitas::query()->where('status', Fasilitas::STATUS_AKTIF);

        if ($this->option('fasilitas') !== null) {
            $query->whereKey((int) $this->option('fasilitas'));
        }

        $total = 0;

        foreach ($query->cursor() as $fasilitas) {
            $hasil = $prediksiService->jalankanUntukFasilitas($fasilitas->id);
            $total += count($hasil);

            $this->line("Fasilitas #{$fasilitas->id} {$fasilitas->nama}: ".count($hasil).' prediksi');
        }

        $this->info("Selesai. Total prediksi: {$total}");

        return self::SUCCESS;
    }
}
