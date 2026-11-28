/**
 * Interaksi halaman stok: memuat kartu stok tanpa muat ulang halaman dan
 * menyiapkan modal mutasi dari baris tabel yang dipilih.
 *
 * Markup kartu tetap dirender server (partial Blade) agar tidak ada
 * duplikasi template tabel di JavaScript.
 */
export default function stokHalaman() {
  const kosong = () => ({
    lokasi: '',
    obat: '',
    nama: '',
    satuan: '',
    saldo: 0,
    jenis: 'masuk',
    jumlah: 1,
    saldo_baru: 0,
    keterangan: '',
  })

  return {
    formMutasi: kosong(),
    kartuUrl: '',
    memuatKartu: false,

    init() {
      this.kartuUrl = this.$root.dataset.kartuUrl ?? ''
    },

    /**
     * Isi modal mutasi dengan data baris, lalu buka dialog.
     */
    siapkanMutasi(data) {
      this.formMutasi = {
        ...kosong(),
        lokasi: data.lokasi ?? '',
        obat: data.obat ?? '',
        nama: data.nama ?? '',
        satuan: data.satuan ?? '',
        saldo: Number(data.saldo ?? 0),
        saldo_baru: Number(data.saldo ?? 0),
      }

      this.$nextTick(() => {
        window.SelectPicker?.refresh()
      })

      this.$dispatch('buka-modal', 'mutasi-stok')
    },

    /**
     * Ganti isi panel kartu stok dengan hasil render server.
     */
    async muatKartu(url) {
      if (!url || this.memuatKartu) {
        return
      }

      this.memuatKartu = true

      try {
        const { data } = await window.axios.get(url, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })

        if (this.$refs.kartu && typeof data.html === 'string') {
          this.$refs.kartu.innerHTML = data.html
        }

        this.kartuUrl = url
      } catch {
        this.$dispatch('notify', {
          pesan: 'Gagal memuat kartu stok. Coba lagi.',
          jenis: 'error',
        })
      } finally {
        this.memuatKartu = false
      }
    },

    muatUlangKartu() {
      if (this.kartuUrl !== '') {
        this.muatKartu(this.kartuUrl)
      }
    },
  }
}
