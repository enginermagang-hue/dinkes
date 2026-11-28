/**
 * Pengiriman form via AJAX dengan status progres lokal.
 *
 * State disimpan di komponen form (bukan induk halaman) supaya spinner dan
 * status disabled selalu reaktif meskipun form berada dalam modal bersarang.
 */
export default function formAjax() {
  return {
    memproses: false,
    pesanError: '',

    async kirim(event) {
      const form = event.target

      if (!(form instanceof HTMLFormElement) || this.memproses) {
        return
      }

      event.preventDefault()
      this.memproses = true
      this.pesanError = ''

      form.querySelectorAll('.field-error').forEach((el) => el.classList.remove('field-error'))

      const data = new FormData(form)
      const aksi = form.getAttribute('action') ?? window.location.href

      try {
        const respons = await window.axios.post(aksi, data, {
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Idempotency-Key':
              typeof crypto !== 'undefined' && crypto.randomUUID ? crypto.randomUUID() : String(Date.now()),
          },
        })

        this.$dispatch('tutup-modal', form.dataset.modal ?? '')
        this.beriTahu(respons.data?.message ?? 'Tersimpan.', 'success')
        window.dispatchEvent(new CustomEvent('data-berubah'))
      } catch (galat) {
        const status = galat.response?.status
        const errors = galat.response?.data?.errors

        if (status === 422 && errors) {
          const pertama = Object.values(errors)[0]
          this.pesanError = Array.isArray(pertama)
            ? (pertama[0] ?? 'Data belum valid.')
            : (pertama ?? 'Data belum valid.')

          Object.keys(errors).forEach((nama) => {
            const input = form.querySelector(`[name="${nama}"]`)
            input?.classList.add('field-error')
          })
        } else {
          this.pesanError = galat.response?.data?.message ?? 'Gagal menyimpan data.'
        }
      } finally {
        this.memproses = false
      }
    },

    beriTahu(pesan, jenis = 'info') {
      window.dispatchEvent(new CustomEvent('notify', { detail: { pesan, jenis } }))
    },
  }
}
