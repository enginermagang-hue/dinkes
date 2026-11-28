/**
 * Tumpukan notifikasi ringan. Dapat dipicu dari mana saja dengan:
 * window.dispatchEvent(new CustomEvent('notify', { detail: { pesan, jenis } }))
 */
export default function toastStack() {
  return {
    daftar: [],
    nomor: 0,

    tampilkan(pesan, jenis = 'info') {
      if (!pesan) {
        return
      }

      const id = ++this.nomor
      this.daftar.push({ id, pesan, jenis })

      window.setTimeout(() => this.hapus(id), 4000)
    },

    hapus(id) {
      this.daftar = this.daftar.filter((toast) => toast.id !== id)
    },
  }
}
