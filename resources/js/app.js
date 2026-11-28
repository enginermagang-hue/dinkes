import './bootstrap'
import Alpine from 'alpinejs'
import appShell from './components/app-shell'
import toastStack from './components/toast-stack'
import tabelAjax from './components/tabel-ajax'
import formAjax from './components/form-ajax'
import stokHalaman from './components/stok-halaman'
import initTomSelect, { refreshTomSelect } from './components/tom-select-field'
import initDatePicker, { refreshDatePicker } from './components/date-picker'

window.Alpine = Alpine
window.SelectPicker = { init: initTomSelect, refresh: refreshTomSelect }
window.DatePicker = { init: initDatePicker, refresh: refreshDatePicker }

Alpine.data('appShell', appShell)
Alpine.data('toastStack', toastStack)
Alpine.data('tabelAjax', tabelAjax)
Alpine.data('formAjax', formAjax)
Alpine.data('stokHalaman', stokHalaman)

document.addEventListener('DOMContentLoaded', () => {
  initTomSelect()
  initDatePicker()
})

Alpine.start()
