import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

const DEFAULT_SETTINGS = {
  layoutMode: 'default',
  pageTransition: 'fade',
  sidebarWidth: 260,
  showSidebarHeader: true,
  sidebarBg: '',
  sidebarText: '',
  sidebarActiveBg: '',
  sidebarActiveText: '',
  sidebarHeaderBg: '',
}

const LIGHT_DEFAULTS = {
  sidebarBg: '#ffffff',
  sidebarText: '#64748b',
  sidebarActiveBg: '#eaf2ff',
  sidebarActiveText: '#2f6bff',
  sidebarHeaderBg: '#ffffff',
}

const DARK_DEFAULTS = {
  sidebarBg: '#0f172a',
  sidebarText: '#9fb0cb',
  sidebarActiveBg: 'rgba(96, 165, 250, 0.16)',
  sidebarActiveText: '#eff6ff',
  sidebarHeaderBg: '#0f172a',
}

export const useThemeStore = defineStore('theme', () => {
  const isDark = ref(false)
  const sidebarCollapsed = ref(false)
  const layoutSettings = ref({ ...DEFAULT_SETTINGS })

  const themeMode = computed({
    get: () => isDark.value,
    set: (value) => {
      isDark.value = value
      document.documentElement.classList.toggle('dark', value)
      localStorage.setItem('admin_theme', value ? 'dark' : 'light')
      normalizePaletteForTheme()
      applyLayoutSettings()
      syncSidebarWidth()
    },
  })

  const layoutMode = computed(() => layoutSettings.value.layoutMode)
  const pageTransition = computed(() => layoutSettings.value.pageTransition)
  const sidebarWidth = computed(() => layoutSettings.value.sidebarWidth)
  const showSidebarHeader = computed(() => layoutSettings.value.showSidebarHeader)

  function init() {
    const savedTheme = localStorage.getItem('admin_theme')
    const savedSettings = JSON.parse(localStorage.getItem('admin_layout_settings') || '{}')

    if (savedTheme === 'dark') {
      isDark.value = true
      document.documentElement.classList.add('dark')
    }

    const normalizedSettings = normalizeSettings(savedSettings)

    layoutSettings.value = {
      ...DEFAULT_SETTINGS,
      ...normalizedSettings,
      sidebarWidth: Number(normalizedSettings.sidebarWidth || DEFAULT_SETTINGS.sidebarWidth),
      showSidebarHeader: normalizedSettings.showSidebarHeader !== false,
    }

    applyLayoutSettings()
    syncSidebarWidth()
  }

  function applyLayoutSettings() {
    const root = document.documentElement
    const settings = layoutSettings.value
    const palette = isDark.value ? DARK_DEFAULTS : LIGHT_DEFAULTS

    root.dataset.layoutMode = settings.layoutMode
    root.style.setProperty('--admin-sidebar-width', `${settings.sidebarWidth}px`)
    root.style.setProperty('--admin-sidebar-header-display', settings.showSidebarHeader ? 'flex' : 'none')
    root.style.setProperty('--sidebar-panel-bg', resolveSidebarColor(settings.sidebarBg, palette.sidebarBg))
    root.style.setProperty('--sidebar-menu-text-custom', resolveSidebarColor(settings.sidebarText, palette.sidebarText))
    root.style.setProperty('--sidebar-active-bg-custom', resolveSidebarColor(settings.sidebarActiveBg, palette.sidebarActiveBg))
    root.style.setProperty('--sidebar-active-text-custom', resolveSidebarColor(settings.sidebarActiveText, palette.sidebarActiveText))
    root.style.setProperty('--sidebar-header-bg-custom', resolveSidebarColor(settings.sidebarHeaderBg, palette.sidebarHeaderBg))

    localStorage.setItem('admin_layout_settings', JSON.stringify(settings))
  }

  function syncSidebarWidth() {
    const root = document.documentElement
    if (layoutSettings.value.layoutMode === 'classic') {
      root.style.setProperty('--sidebar-actual-width', '0px')
      return
    }
    const width = sidebarCollapsed.value
      ? getComputedStyle(root).getPropertyValue('--admin-sidebar-collapsed').trim()
      : getComputedStyle(root).getPropertyValue('--admin-sidebar-width').trim()
    root.style.setProperty('--sidebar-actual-width', width)
  }

  function toggleTheme() {
    themeMode.value = !themeMode.value
  }

  function toggleSidebar() {
    sidebarCollapsed.value = !sidebarCollapsed.value
    syncSidebarWidth()
  }

  function updateLayoutSettings(next = {}) {
    layoutSettings.value = {
      ...layoutSettings.value,
      ...next,
    }
    if (next.sidebarWidth !== undefined) {
      layoutSettings.value.sidebarWidth = Number(next.sidebarWidth)
    }
    if (next.showSidebarHeader !== undefined) {
      layoutSettings.value.showSidebarHeader = !!next.showSidebarHeader
    }
    applyLayoutSettings()
    syncSidebarWidth()
  }

  function resetLayoutSettings() {
    layoutSettings.value = { ...DEFAULT_SETTINGS }
    applyLayoutSettings()
    syncSidebarWidth()
  }

  function normalizeSettings(settings = {}) {
    const normalized = { ...settings }
    Object.entries(LIGHT_DEFAULTS).forEach(([key, value]) => {
      if (normalized[key] === value) normalized[key] = ''
    })

    return normalized
  }

  function normalizePaletteForTheme() {
    const stalePalette = isDark.value ? LIGHT_DEFAULTS : DARK_DEFAULTS
    const nextSettings = { ...layoutSettings.value }

    Object.entries(stalePalette).forEach(([key, value]) => {
      if (nextSettings[key] === value) nextSettings[key] = ''
    })

    layoutSettings.value = nextSettings
  }

  function resolveSidebarColor(value, fallback) {
    return value || fallback
  }

  return {
    isDark,
    themeMode,
    sidebarCollapsed,
    layoutSettings,
    layoutMode,
    pageTransition,
    sidebarWidth,
    showSidebarHeader,
    init,
    toggleTheme,
    toggleSidebar,
    updateLayoutSettings,
    resetLayoutSettings,
  }
})
