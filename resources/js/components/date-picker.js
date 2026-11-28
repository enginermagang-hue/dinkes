import flatpickr from 'flatpickr'
import { Indonesian } from 'flatpickr/dist/l10n/id.js'

/**
 * Layanan tanggal berbasis Flatpickr.
 * Nilai input tetap ISO (Y-m-d); tampilan memakai dd-mm-yyyy.
 * Inisialisasi otomatis untuk input[type="date"] dan input[data-date].
 * Diadaptasi dari docs/mockup/assets/date-picker.js untuk bundel Vite.
 */
const ISO_FORMAT = 'Y-m-d'
const DISPLAY_FORMAT = 'd-m-Y'
const DISPLAY_PLACEHOLDER = 'dd-mm-yyyy'
const COPIED_ATTRIBUTES = ['aria-label', 'aria-describedby', 'aria-invalid', 'title']

let presetBound = false
let escapeBound = false
const instances = []

const parseISO = (value) => {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value || '').trim())
  if (!match) return null
  return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
}

const presetDates = (preset, base) => {
  if (preset === 'today') return [base, base]
  if (preset === '7d') {
    return [new Date(base.getFullYear(), base.getMonth(), base.getDate() - 6), base]
  }
  if (preset === 'month') {
    return [
      new Date(base.getFullYear(), base.getMonth(), 1),
      new Date(base.getFullYear(), base.getMonth() + 1, 0),
    ]
  }
  return null
}

const presetGroup = (input) => {
  const field = input.closest('[data-date-field]')
  return field ? field.querySelector('[data-date-presets]') : null
}

function setup(input) {
  if (input.dataset.dateReady) return
  input.dataset.dateReady = '1'

  const range = input.hasAttribute('data-date-range')
  const group = presetGroup(input)
  const clearPresets = () => {
    if (!group) return
    group.querySelectorAll('[data-date-preset]').forEach((chip) => {
      chip.classList.remove('chip-active')
    })
  }

  const config = {
    locale: Indonesian,
    dateFormat: ISO_FORMAT,
    altInput: true,
    altFormat: DISPLAY_FORMAT,
    altInputClass: `${input.className} flatpickr-alt`,
    allowInput: true,
    disableMobile: true,
    mode: range ? 'range' : 'single',
    onChange: clearPresets,
  }

  if (input.min) config.minDate = input.min
  if (input.max) config.maxDate = input.max

  const picker = flatpickr(input, config)
  const alt = picker.altInput
  if (!alt) return

  instances.push({ input, picker })

  // Pindahkan id ke input tampilan agar label tetap fokus ke kolom yang terlihat.
  if (input.id) {
    alt.id = input.id
    input.removeAttribute('id')
  }

  COPIED_ATTRIBUTES.forEach((name) => {
    if (input.hasAttribute(name)) alt.setAttribute(name, input.getAttribute(name))
  })

  alt.placeholder = input.placeholder || DISPLAY_PLACEHOLDER
  alt.autocomplete = 'off'
}

function rootOf(scope) {
  return scope && typeof scope.querySelectorAll === 'function' ? scope : document
}

function init(scope) {
  rootOf(scope)
    .querySelectorAll('input[type="date"]:not([data-date-ready]), input[data-date]:not([data-date-ready])')
    .forEach(setup)
  bindPresets()
  bindEscape()
}

/**
 * Selaraskan tampilan picker dengan nilai input saat ini.
 * Dipakai setelah nilai diisi programatik (mis. x-model modal ubah).
 */
function refresh(scope) {
  const root = rootOf(scope)
  instances.forEach(({ input, picker }) => {
    if (!root.contains(input)) return
    const current = String(input.value || '').trim()
    const selected = picker.selectedDates[0]
    const selectedISO = selected
      ? `${selected.getFullYear()}-${String(selected.getMonth() + 1).padStart(2, '0')}-${String(selected.getDate()).padStart(2, '0')}`
      : ''
    if (current !== selectedISO) {
      picker.setDate(current === '' ? null : parseISO(current), false)
    }
  })
}

function bindEscape() {
  if (escapeBound) return
  escapeBound = true

  document.addEventListener(
    'keydown',
    (event) => {
      if (event.key !== 'Escape') return
      const open = instances.filter(({ picker }) => picker.isOpen)
      if (!open.length) return
      open.forEach(({ picker }) => picker.close())
    },
    true,
  )
}

function bindPresets() {
  if (presetBound) return
  presetBound = true

  document.addEventListener('click', (event) => {
    const target = event.target
    if (!(target instanceof Element)) return
    const chip = target.closest('[data-date-preset]')
    if (!chip) return

    const field = chip.closest('[data-date-field]')
    const input = field ? field.querySelector('input[data-date]') : null
    const found = input ? instances.find((entry) => entry.input === input) : null
    const picker = found ? found.picker : null
    if (!picker) return

    const base = parseISO(input.dataset.dateBase) || new Date()
    const dates = presetDates(chip.dataset.datePreset, base)
    if (!dates) return

    picker.setDate(picker.config.mode === 'range' ? dates : dates[0], true)
    picker.close()

    if (field) {
      field.querySelectorAll('[data-date-preset]').forEach((item) => {
        item.classList.toggle('chip-active', item === chip)
      })
    }
  })
}

export default function initDatePicker(scope) {
  init(scope)
}

export { refresh as refreshDatePicker }
