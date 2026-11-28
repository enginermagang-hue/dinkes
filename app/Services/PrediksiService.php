<?php

namespace App\Services;

use App\Models\Obat;
use App\Models\PeringatanDini;
use App\Models\PrediksiKebutuhan;
use App\Models\RiwayatKonsumsi;
use App\Models\Stok;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Prediksi kebutuhan versi awal memakai exponential smoothing di PHP
 * (TECH-STACK 7.1–7.3). Berjalan sebagai job terjadwal, bukan pada request
 * pengguna, dan menulis hasil ke tabel agar dashboard tetap cepat.
 */
class PrediksiService
{
    /**
     * Faktor pemulusan exponential smoothing.
     */
    public const ALPHA = 0.3;

    /**
     * Minimal bulan riwayat agar prediksi dianggap sah.
     */
    public const MINIMAL_BULAN = 12;

    /**
     * Ambang confidence di bawah mana hasil ditandai estimasi rendah.
     */
    public const AMBANG_CONFIDENCE = 60.0;

    /**
     * Exponential smoothing sederhana atas deret pemakaian bulanan.
     *
     * @param  array<int, float|int>  $deret
     */
    public function exponentialSmoothing(array $deret, float $alpha = self::ALPHA): float
    {
        if ($deret === []) {
            return 0.0;
        }

        $nilai = (float) $deret[0];

        foreach (array_slice($deret, 1) as $aktual) {
            $nilai = $alpha * (float) $aktual + (1 - $alpha) * $nilai;
        }

        return round($nilai, 2);
    }

    /**
     * MAE dan MAPE atas deret aktual terhadap prediksi satu langkah ke belakang.
     *
     * @param  array<int, float|int>  $aktual
     * @return array{mae: float, mape: float|null}
     */
    public function evaluasi(array $aktual, float $alpha = self::ALPHA): array
    {
        if (count($aktual) < 2) {
            return ['mae' => 0.0, 'mape' => null];
        }

        $nilai = (float) $aktual[0];
        $selisihTotal = 0.0;
        $persenTotal = 0.0;
        $hitungPersen = 0;
        $n = 0;

        foreach (array_slice($aktual, 1) as $benar) {
            $benar = (float) $benar;
            $selisih = abs($benar - $nilai);
            $selisihTotal += $selisih;
            $n++;

            if ($benar > 0) {
                $persenTotal += ($selisih / $benar) * 100;
                $hitungPersen++;
            }

            $nilai = $alpha * $benar + (1 - $alpha) * $nilai;
        }

        return [
            'mae' => round($selisihTotal / max(1, $n), 2),
            'mape' => $hitungPersen === 0 ? null : round($persenTotal / $hitungPersen, 2),
        ];
    }

    /**
     * Confidence berbasis MAPE: makin kecil galat, makin tinggi keyakinan.
     */
    public function confidence(?float $mape): float
    {
        if ($mape === null) {
            return 50.0;
        }

        return round(max(10.0, min(99.0, 100.0 - $mape)), 2);
    }

    /**
     * Reorder point sederhana: pemakaian harian rata-rata dikali lead time
     * ditambah safety stock.
     */
    public function reorderPoint(float $pemakaianBulananRata, int $leadTimeHari, int $safetyStock): int
    {
        $pemakaianHarian = $pemakaianBulananRata / 30;

        return (int) ceil(($pemakaianHarian * $leadTimeHari) + $safetyStock);
    }

    /**
     * Jalankan prediksi untuk satu fasilitas berdasarkan riwayat terkunci.
     *
     * @return array<int, PrediksiKebutuhan>
     */
    public function jalankanUntukFasilitas(int $fasilitasId): array
    {
        $hasil = [];

        $obatIds = RiwayatKonsumsi::query()
            ->where('fasilitas_id', $fasilitasId)
            ->select('obat_id')
            ->distinct()
            ->pluck('obat_id');

        foreach ($obatIds as $obatId) {
            $riwayat = RiwayatKonsumsi::query()
                ->untukItem((int) $obatId, $fasilitasId)
                ->orderBy('periode')
                ->limit(24)
                ->get(['periode', 'jumlah_keluar']);

            if ($riwayat->count() < self::MINIMAL_BULAN) {
                continue;
            }

            $prediksi = $this->hitungUntukRiwayat($riwayat, $fasilitasId, (int) $obatId);

            if ($prediksi !== null) {
                $hasil[] = $prediksi;
            }
        }

        return $hasil;
    }

    /**
     * @param  Collection<int, RiwayatKonsumsi>  $riwayat
     */
    public function hitungUntukRiwayat(Collection $riwayat, int $fasilitasId, int $obatId): ?PrediksiKebutuhan
    {
        $deret = $riwayat->pluck('jumlah_keluar')->map(fn ($v): float => (float) $v)->all();

        if (count($deret) < self::MINIMAL_BULAN) {
            return null;
        }

        $prediksiJumlah = (int) ceil($this->exponentialSmoothing($deret));
        $evaluasi = $this->evaluasi($deret);
        $confidence = $this->confidence($evaluasi['mape']);

        $periodeBerikut = Carbon::parse($riwayat->last()->periode)->addMonthNoOverflow()->startOfMonth();

        return DB::transaction(function () use ($obatId, $fasilitasId, $periodeBerikut, $prediksiJumlah, $confidence, $evaluasi): PrediksiKebutuhan {
            $prediksi = PrediksiKebutuhan::query()->updateOrCreate(
                [
                    'obat_id' => $obatId,
                    'fasilitas_id' => $fasilitasId,
                    'periode_prediksi' => $periodeBerikut->toDateString(),
                ],
                [
                    'prediksi_jumlah' => $prediksiJumlah,
                    'confidence' => $confidence,
                    'metode' => 'exponential_smoothing',
                    'faktor_pendorong' => $evaluasi['mape'] === null ? null : 'MAPE '.$evaluasi['mape'].'%',
                    'dihitung_at' => now(),
                ]
            );

            $this->perbaruiPeringatanDini($prediksi);

            return $prediksi;
        });
    }

    /**
     * Tulis peringatan dini bila proyeksi pemakaian melampaui saldo stok.
     */
    protected function perbaruiPeringatanDini(PrediksiKebutuhan $prediksi): void
    {
        $saldo = (int) Stok::query()
            ->where('obat_id', $prediksi->obat_id)
            ->whereHas('lokasiPenyimpanan', fn ($q) => $q->where('fasilitas_id', $prediksi->fasilitas_id))
            ->sum('jumlah');

        $obat = Obat::query()->find($prediksi->obat_id);
        $leadTime = $obat?->lead_time_hari ?? 7;
        $pemakaianHarian = $prediksi->prediksi_jumlah / 30;

        $hariHabis = $pemakaianHarian > 0
            ? (int) floor($saldo / $pemakaianHarian)
            : null;

        $risiko = match (true) {
            $hariHabis === null => 0.1,
            $hariHabis <= $leadTime => 0.95,
            $hariHabis <= $leadTime * 2 => 0.7,
            $hariHabis <= 30 => 0.4,
            default => 0.15,
        };

        $tingkat = match (true) {
            $risiko >= 0.9 => PeringatanDini::TINGKAT_KRITIS,
            $risiko >= 0.6 => PeringatanDini::TINGKAT_WASPADA,
            default => PeringatanDini::TINGKAT_INFO,
        };

        PeringatanDini::query()->updateOrCreate(
            [
                'obat_id' => $prediksi->obat_id,
                'fasilitas_id' => $prediksi->fasilitas_id,
                'tanggal_deteksi' => now()->toDateString(),
            ],
            [
                'tingkat' => $tingkat,
                'risk_score' => $risiko,
                'estimasi_hari_habis' => $hariHabis,
                'rekomendasi' => $this->rekomendasi($tingkat),
                'ditindaklanjuti' => false,
            ]
        );
    }

    protected function rekomendasi(string $tingkat): string
    {
        return match ($tingkat) {
            PeringatanDini::TINGKAT_KRITIS => 'Ajukan permintaan segera; stok diperkirakan habis sebelum barang datang.',
            PeringatanDini::TINGKAT_WASPADA => 'Siapkan permintaan untuk periode berikutnya.',
            default => 'Pantau pemakaian; stok masih mencukupi.',
        };
    }
}
