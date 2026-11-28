import TomSelect from 'tom-select'

/**
 * Layanan select berbasis Tom Select.
 * Semua select otomatis diubah, kecuali yang memakai data-select-skip atau
 * berada di dalam kalender Flatpickr. Diadaptasi dari
 * docs/mockup/assets/select-picker.js untuk bundel Vite.
 */
const SEARCH_THRESHOLD = 10

const instances = []
let escapeBound = false

const shouldSearch = (select) => {
  const setting = select.getAttribute('data-select-search')
  if (select.hasAttribute('data-tom-select')) return true
  if (setting === 'false') return false
  if (setting === 'true') return true
  return select.options.length > SEARCH_THRESHOLD
}

function setup(select) {
  if (select.dataset.selectReady || select.tomselect) return
  if (select.hasAttribute('data-select-skip')) return
  if (select.closest('.flatpickr-calendar')) return
  select.dataset.selectReady = '1'

  const settings = {
    create: false,
    allowEmptyOption: true,
    maxOptions: 200,
    dropdownParent: 'body',
    plugins: select.multiple ? ['remove_button'] : [],
  }

  if (!shouldSearch(select)) settings.controlInput = false

  const instance = new TomSelect(select, settings)
  instances.push(instance)

  // TomSelect selalu membuka ke bawah; flip ke atas bila ruang bawah kurang.
  const position = instance.positionDropdown.bind(instance)
  instance.positionDropdown = () => {
    position()
    const dropdown = instance.dropdown
    if (!dropdown || dropdown.style.display === 'none') return
    const rect = instance.control.getBoundingClientRect()
    const spaceBelow = window.innerHeight - rect.bottom
    const spaceAbove = rect.top
    if (dropdown.offsetHeight > spaceBelow && spaceAbove > spaceBelow) {
      dropdown.style.top = `${rect.top + window.scrollY - dropdown.offsetHeight - 4}px`
    }
  }

  // TomSelect menyalin seluruh class select ke wrapper; .field akan
  // menggandakan border/padding, jadi hanya class layout yang dipertahankan.
  instance.wrapper.classList.remove('field')
}

function rootOf(scope) {
  return scope && typeof scope.querySelectorAll === 'function' ? scope : document
}

function init(scope) {
  rootOf(scope).querySelectorAll('select:not([data-select-skip])').forEach(setup)
  bindEscape()
}

/**
 * Selaraskan tampilan Tom Select dengan nilai select saat ini.
 * Dipakai setelah nilai diisi programatik (mis. x-model modal ubah).
 */
function refresh(scope) {
  const root = rootOf(scope)
  instances.forEach((instance) => {
    if (!root.contains(instance.input)) return
    instance.sync()
  })
}

function bindEscape() {
  if (escapeBound) return
  escapeBound = true

  document.addEventListener(
    'keydown',
    (event) => {
      if (event.key !== 'Escape') return
      const open = instances.filter((instance) => instance.isOpen)
      if (!open.length) return
      open.forEach((instance) => instance.close())
    },
    true,
  )
}

export default function initTomSelect(scope) {
  init(scope)
}

export { refresh as refreshTomSelect }
