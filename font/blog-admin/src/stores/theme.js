import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

const DEFAULT_SETTINGS = {
  layoutMode: 'default',
  pageTransition: 'fade',
  sidebarWidth: 232,
  showSidebarHeader: true,
  density: 'comfortable', // comfortable | compact
  sidebarTheme: 'light',  // light | dark
}

export const useThemeStore = defineStore('theme', () => {
  const isDark = ref(false)
  const sidebarCollapsed = ref(false)
  const mobileDrawerOpen = ref(false)
  const layoutSettings = ref({ ...DEFAULT_SETTINGS })

  const themeMode = computed({
    get: () => isDark.value,
    set: (value) => {
      isDark.value = value
      document.documentElement.classList.toggle('dark', value)
      localStorage.setItem('admin_theme', value ? 'dark' : 'light')
      applyLayoutSettings()
      syncSidebarWidth()
    },
  })

  const layoutMode = computed(() => layoutSettings.value.layoutMode)
  const pageTransition = computed(() => layoutSettings.value.pageTransition)
  const sidebarWidth = computed(() => layoutSettings.value.sidebarWidth)
  const showSidebarHeader = computed(() => layoutSettings.value.showSidebarHeader)
  const density = computed(() => layoutSettings.value.density)
  const sidebarTheme = computed(() => layoutSettings.value.sidebarTheme)

  function init() {
    const savedTheme = localStorage.getItem('admin_theme')
    let savedSettings = {}
    try {
      savedSettings = JSON.parse(localStorage.getItem('admin_layout_settings') || '{}') || {}
    } catch {
      savedSettings = {}
    }

    if (savedTheme === 'dark') {
      isDark.value = true
      document.documentElement.classList.add('dark')
    }

    const parsedWidth = Number(savedSettings.sidebarWidth)
    const safeWidth = Number.isFinite(parsedWidth) && parsedWidth >= 200 && parsedWidth <= 280
      ? parsedWidth
      : DEFAULT_SETTINGS.sidebarWidth

    layoutSettings.value = {
      ...DEFAULT_SETTINGS,
      ...savedSettings,
      sidebarWidth: safeWidth,
      showSidebarHeader: savedSettings.showSidebarHeader !== false,
      density: savedSettings.density === 'compact' ? 'compact' : 'comfortable',
      sidebarTheme: savedSettings.sidebarTheme === 'dark' ? 'dark' : 'light',
    }

    applyLayoutSettings()
    syncSidebarWidth()
  }

  function applyLayoutSettings() {
    const root = document.documentElement
    const settings = layoutSettings.value

    root.dataset.layoutMode = settings.layoutMode
    root.dataset.density = settings.density
    root.dataset.sidebarTheme = settings.sidebarTheme
    root.style.setProperty('--admin-sidebar-width', `${settings.sidebarWidth}px`)
    root.style.setProperty('--admin-sidebar-header-display', settings.showSidebarHeader ? 'flex' : 'none')

    localStorage.setItem('admin_layout_settings', JSON.stringify(settings))
  }

  function syncSidebarWidth() {
    const root = document.documentElement
    if (layoutSettings.value.layoutMode === 'classic') {
      root.style.setProperty('--sidebar-actual-width', '0px')
      return
    }
    const width = sidebarCollapsed.value
      ? (getComputedStyle(root).getPropertyValue('--admin-sidebar-collapsed').trim() || '68px')
      : `${layoutSettings.value.sidebarWidth}px`
    root.style.setProperty('--sidebar-actual-width', width)
  }

  function toggleTheme() {
    themeMode.value = !themeMode.value
  }

  function toggleSidebar() {
    if (window.innerWidth <= 768) {
      mobileDrawerOpen.value = !mobileDrawerOpen.value
      return
    }
    sidebarCollapsed.value = !sidebarCollapsed.value
    syncSidebarWidth()
  }

  function closeMobileDrawer() {
    mobileDrawerOpen.value = false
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

  return {
    isDark,
    themeMode,
    sidebarCollapsed,
    mobileDrawerOpen,
    layoutSettings,
    layoutMode,
    pageTransition,
    sidebarWidth,
    showSidebarHeader,
    density,
    sidebarTheme,
    init,
    toggleTheme,
    toggleSidebar,
    closeMobileDrawer,
    updateLayoutSettings,
    resetLayoutSettings,
  }
})
