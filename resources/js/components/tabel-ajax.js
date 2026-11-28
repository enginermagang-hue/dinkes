/**
 * Interaksi tabel tanpa reload halaman: memuat ulang baris + pagination
 * lewat AJAX (cari dan pindah halaman) serta membuka modal ubah tunggal.
 *
 * Render awal tetap server-side; HTML hasil AJAX menggantikan isi wadah yang
 * sama sehingga template baris tidak diduplikasi di JavaScript.
 */
export default function tabelAjax(urlIndex) {
  return {
    cari: '',
    memuat: false,
    saringAktif: 0,
    formUbah: { url: '', data: {} },

    init() {
      this.cari = new URLSearchParams(window.location.search).get('cari') ?? ''
      this.saringAktif = Object.keys(this.saringan()).length

      window.addEventListener('data-berubah', () => this.muat())
    },

    /**
     * Isi dan buka modal ubah tunggal dengan data dari baris terpilih.
     */
    bukaUbah(url, data) {
      this.formUbah = { url, data: { ...data } }

      this.$dispatch('buka-modal', 'ubah-data')

      this.$nextTick(() => {
        window.SelectPicker?.refresh()
        window.DatePicker?.refresh()
      })
    },

    /**
     * Nilai saringan dari elemen [data-saring] dalam komponen.
     * Select kosong dianggap "Semua" dan tidak dikirim.
     */
    saringan() {
      const params = {}
      const root = this.$root ?? document
      root.querySelectorAll('[data-saring]').forEach((el) => {
        if (el.name && el.value !== '') {
          params[el.name] = el.value
        }
      })
      return params
    },

    async muat(params = null) {
      this.memuat = true

      try {
        const query = params ?? {}

        if (params === null) {
          if (this.cari !== '') {
            query.cari = this.cari
          }
          Object.assign(query, this.saringan())
        }

        const { data } = await window.axios.get(urlIndex, {
          params: query,
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })

        if (this.$refs.baris && typeof data.tabel === 'string') {
          this.$refs.baris.innerHTML = data.tabel
        }

        if (this.$refs.paginasi && typeof data.paginasi === 'string') {
          this.$refs.paginasi.innerHTML = data.paginasi
        }

        const url = new URL(window.location.href)
        url.searchParams.delete('page')

        if (query.cari) {
          url.searchParams.set('cari', query.cari)
        } else {
          url.searchParams.delete('cari')
        }

        if (params && params.page) {
          url.searchParams.set('page', params.page)
        }

        Object.keys(query).forEach((kunci) => {
          if (kunci === 'cari' || kunci === 'page') return
          if (query[kunci] !== '' && query[kunci] !== null && query[kunci] !== undefined) {
            url.searchParams.set(kunci, query[kunci])
          } else {
            url.searchParams.delete(kunci)
          }
        })

        // Hapus kunci saringan yang sudah dikosongkan dari URL.
        const root = this.$root ?? document
        root.querySelectorAll('[data-saring]').forEach((el) => {
          if (el.name && !(el.name in query)) {
            url.searchParams.delete(el.name)
          }
        })

        window.history.replaceState({}, '', url)
      } catch (galat) {
        window.dispatchEvent(
          new CustomEvent('notify', { detail: { pesan: 'Gagal memuat data. Coba lagi.', jenis: 'error' } })
        )
      } finally {
        this.saringAktif = Object.keys(this.saringan()).length
        this.memuat = false
      }
    },

    /**
     * Tangkap klik tautan pagination di dalam tabel (listener capture),
     * lalu muat halaman tujuan tanpa navigasi penuh.
     */
    tanganiKlik(event) {
      const tautan = event.target.closest('a[href]')

      if (!tautan) {
        return
      }

      const url = new URL(tautan.href, window.location.origin)

      if (url.pathname !== window.location.pathname) {
        return
      }

      event.preventDefault()

      const params = {}
      url.searchParams.forEach((nilai, kunci) => {
        params[kunci] = nilai
      })

      if (typeof params.cari === 'string') {
        this.cari = params.cari
      }

      this.muat(params)
    },
  }
}
