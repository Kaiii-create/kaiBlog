import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

function normalizePath(path) {
  if (!path) return '/dashboard'
  if (path === '/admin' || path === '/admin/') return '/dashboard'
  if (path.startsWith('/admin/')) return path.slice(6)
  return path
}

export const useTabsStore = defineStore('tabs', () => {
  const tabs = ref([
    { path: '/dashboard', title: '控制台', closable: false },
  ])
  const activePath = ref('/dashboard')

  const tabList = computed(() => tabs.value)

  function addTab(route) {
    if (!route?.path) return
    const path = normalizePath(route.path)
    if (path === '/login') return

    const title = route.meta?.title || route.name || path
    const exists = tabs.value.find((t) => normalizePath(t.path) === path)
    if (!exists) {
      tabs.value.push({ path: route.path, title, closable: path !== '/dashboard' })
    } else if (exists.title !== title && route.meta?.title) {
      exists.title = title
    }
    activePath.value = exists ? exists.path : route.path
  }

  function removeTab(path) {
    const targetNorm = normalizePath(path)
    const idx = tabs.value.findIndex((t) => normalizePath(t.path) === targetNorm)
    if (idx === -1 || tabs.value[idx].closable === false) return null
    const removed = tabs.value[idx]
    tabs.value.splice(idx, 1)

    if (normalizePath(activePath.value) === normalizePath(removed.path)) {
      const nextTab = tabs.value[Math.min(idx, tabs.value.length - 1)] || tabs.value[0]
      activePath.value = nextTab?.path || '/dashboard'
      return activePath.value
    }
    return null
  }

  function closeOther(path) {
    const targetNorm = normalizePath(path)
    tabs.value = tabs.value.filter((t) => normalizePath(t.path) === targetNorm || !t.closable)
    activePath.value = path
  }

  function closeRight(path) {
    const targetNorm = normalizePath(path)
    const idx = tabs.value.findIndex((t) => normalizePath(t.path) === targetNorm)
    if (idx === -1) return null
    tabs.value = tabs.value.filter((t, index) => index <= idx || !t.closable)
    const stillExists = tabs.value.some((t) => normalizePath(t.path) === normalizePath(activePath.value))
    if (!stillExists) {
      activePath.value = tabs.value[idx]?.path || '/dashboard'
      return activePath.value
    }
    return null
  }

  function closeAll() {
    tabs.value = tabs.value.filter((t) => !t.closable)
    activePath.value = tabs.value[0]?.path || '/dashboard'
    return activePath.value
  }

  function setActive(path) {
    activePath.value = path
  }

  return {
    tabs,
    activePath,
    tabList,
    addTab,
    removeTab,
    closeOther,
    closeRight,
    closeAll,
    setActive,
  }
})
