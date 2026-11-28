/**
 * Kerangka aplikasi: sidebar mobile dan mode mini di desktop.
 * Class pada body/html mengikuti aturan CSS di resources/css/app.css.
 */
export default function appShell() {
  return {
    navTerbuka: false,
    mini: false,

    init() {
      this.mini = window.localStorage.getItem('sidebar-mini') === '1'
      this.terapkan()
    },

    togelNav() {
      this.navTerbuka = !this.navTerbuka
      this.terapkan()
    },

    tutupNav() {
      this.navTerbuka = false
      this.terapkan()
    },

    togelMini() {
      this.mini = !this.mini
      window.localStorage.setItem('sidebar-mini', this.mini ? '1' : '0')
      this.terapkan()
    },

    terapkan() {
      document.documentElement.classList.toggle('nav-open', this.navTerbuka)
      document.body.classList.toggle('sidebar-mini', this.mini)
    },
  }
}
