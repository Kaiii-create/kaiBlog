import { computed, nextTick, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { webApi } from '../api'

function safeParseSiteConfig(value) {
  if (!value) return null
  try {
    return JSON.parse(value)
  } catch {
    return null
  }
}

export const useAppStore = defineStore('app', () => {
  const THEME_SWITCH_DURATION = 860
  const THEME_APPLY_DELAY = {
    dark: 480,
    light: 300,
  }

  const savedTheme = localStorage.getItem('blog_theme_v2') || 'light'
  const cachedSiteConfig = localStorage.getItem('blog_site_config')
  const darkMode = ref(savedTheme === 'dark')
  const pageLoading = ref(false)
  const siteConfig = ref(safeParseSiteConfig(cachedSiteConfig))
  const themeTransition = ref({
    active: false,
    mode: 'overlay',
    direction: 'expand',
    x: 0,
    y: 0,
    targetTheme: savedTheme,
    overlayBg: '#0b1124',
    overlayCore: '#f8faff',
    overlayGlow: 'rgba(48, 160, 255, 0.45)',
    overlayRing: 'rgba(96, 196, 255, 0.28)',
  })

  let themeApplyTimer = 0
  let themeCleanupTimer = 0

  const site = computed(() => siteConfig.value?.site || {})
  const home = computed(() => siteConfig.value?.home || {})
  const navigation = computed(() => siteConfig.value?.navigation || {})
  const auth = computed(() => siteConfig.value?.auth || {})
  const contact = computed(() => siteConfig.value?.contact || {})
  const footer = computed(() => siteConfig.value?.footer || {})
  const seo = computed(() => siteConfig.value?.seo || {})

  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme)
    document.documentElement.classList.toggle('dark', theme === 'dark')
    localStorage.setItem('blog_theme_v2', theme)
    localStorage.setItem('blog_theme', theme)
  }

  function initTheme() {
    applyTheme(darkMode.value ? 'dark' : 'light')
  }

  function clearThemeTransitionTimers() {
    if (themeApplyTimer) {
      window.clearTimeout(themeApplyTimer)
      themeApplyTimer = 0
    }
    if (themeCleanupTimer) {
      window.clearTimeout(themeCleanupTimer)
      themeCleanupTimer = 0
    }
  }

  function resolveThemeOrigin(payload) {
    const fallback = {
      x: window.innerWidth / 2,
      y: Math.min(96, window.innerHeight * 0.2),
    }

    if (payload && typeof payload.x === 'number' && typeof payload.y === 'number') {
      return payload
    }

    if (payload?.currentTarget instanceof Element) {
      const rect = payload.currentTarget.getBoundingClientRect()
      return {
        x: rect.left + rect.width / 2,
        y: rect.top + rect.height / 2,
      }
    }

    return fallback
  }

  function buildThemeTransitionPalette(targetTheme) {
    if (targetTheme === 'dark') {
      return {
        direction: 'collapse',
        overlayBg: '#0b1124',
        overlayCore: '#f8faff',
        overlayGlow: 'rgba(53, 109, 255, 0.48)',
        overlayRing: 'rgba(115, 188, 255, 0.26)',
        settleBg: '#0b1124',
      }
    }

    return {
      direction: 'expand',
      overlayBg: '#f8faff',
      overlayCore: '#f8faff',
      overlayGlow: 'rgba(79, 152, 255, 0.42)',
      overlayRing: 'rgba(53, 109, 255, 0.24)',
      settleBg: '#f8faff',
    }
  }

  function setViewTransitionVars(origin, targetTheme) {
    const root = document.documentElement
    const maxX = Math.max(origin.x, window.innerWidth - origin.x)
    const maxY = Math.max(origin.y, window.innerHeight - origin.y)
    const endRadius = Math.hypot(maxX, maxY)

    root.style.setProperty('--theme-origin-x', `${origin.x}px`)
    root.style.setProperty('--theme-origin-y', `${origin.y}px`)
    root.style.setProperty('--theme-end-radius', `${endRadius}px`)
    root.classList.add(targetTheme === 'dark' ? 'theme-transition-collapse' : 'theme-transition-expand')
  }

  function clearViewTransitionVars() {
    const root = document.documentElement
    root.style.removeProperty('--theme-origin-x')
    root.style.removeProperty('--theme-origin-y')
    root.style.removeProperty('--theme-end-radius')
    root.classList.remove('theme-transition-collapse', 'theme-transition-expand')
  }

  async function playNativeThemeTransition(targetTheme, origin) {
    const root = document.documentElement
    root.classList.add('theme-transition-native')
    root.style.setProperty('--theme-transition-settle-bg', targetTheme === 'dark' ? '#0b1124' : '#f8faff')
    setViewTransitionVars(origin, targetTheme)

    const transition = document.startViewTransition(async () => {
      darkMode.value = targetTheme === 'dark'
      await nextTick()
    })

    try {
      await transition.finished
    } finally {
      clearViewTransitionVars()
      root.classList.remove('theme-transition-native')
      root.style.removeProperty('--theme-transition-settle-bg')
    }
  }

  function playThemeTransition(targetTheme, payload) {
    if (typeof window === 'undefined') {
      darkMode.value = targetTheme === 'dark'
      return
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    if (reduceMotion || themeTransition.value.active) {
      darkMode.value = targetTheme === 'dark'
      return
    }

    clearThemeTransitionTimers()

    const root = document.documentElement
    const origin = resolveThemeOrigin(payload)
    const palette = buildThemeTransitionPalette(targetTheme)
    const supportsNativeTransition = typeof document.startViewTransition === 'function'

    if (supportsNativeTransition) {
      playNativeThemeTransition(targetTheme, origin)
      return
    }

    root.classList.add('theme-switching')
    root.style.setProperty('--theme-transition-settle-bg', palette.settleBg)

    themeTransition.value = {
      active: true,
      mode: 'overlay',
      direction: palette.direction,
      x: origin.x,
      y: origin.y,
      targetTheme,
      overlayBg: palette.overlayBg,
      overlayCore: palette.overlayCore,
      overlayGlow: palette.overlayGlow,
      overlayRing: palette.overlayRing,
    }

    themeApplyTimer = window.setTimeout(() => {
      darkMode.value = targetTheme === 'dark'
    }, THEME_APPLY_DELAY[targetTheme])

    themeCleanupTimer = window.setTimeout(() => {
      root.classList.remove('theme-switching')
      root.style.removeProperty('--theme-transition-settle-bg')
      themeTransition.value = {
        ...themeTransition.value,
        active: false,
      }
      clearThemeTransitionTimers()
    }, THEME_SWITCH_DURATION)
  }

  function toggleDarkMode(payload) {
    const targetTheme = darkMode.value ? 'light' : 'dark'
    playThemeTransition(targetTheme, payload)
  }

  async function fetchConfig() {
    try {
      const res = await webApi.getConfig()
      if (res.code === 0 && res.data) {
        siteConfig.value = res.data
        localStorage.setItem('blog_site_config', JSON.stringify(res.data))
      }
      return res
    } catch (error) {
      console.warn('获取站点配置失败:', error?.message || error)
      return null
    }
  }

  function resolveSiteTitle(pageTitle = '') {
    const siteName = site.value?.name || 'Kaiii 博客'
    return pageTitle ? `${pageTitle} - ${siteName}` : siteName
  }

  watch(darkMode, (value) => {
    applyTheme(value ? 'dark' : 'light')
  }, { immediate: true })

  return {
    darkMode,
    pageLoading,
    siteConfig,
    themeTransition,
    site,
    home,
    navigation,
    auth,
    contact,
    footer,
    seo,
    toggleDarkMode,
    initTheme,
    fetchConfig,
    resolveSiteTitle,
  }
})
