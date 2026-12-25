<template>
  <div v-if="isSiteClosed" class="site-maintenance">
    <div class="maintenance-card">
      <div class="boot-mark maintenance-mark" :class="{ 'has-logo': !!siteLogo }">
        <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="boot-logo" />
        <span v-else>K</span>
      </div>
      <p class="maintenance-kicker">Site Closed</p>
      <h1>{{ siteName }}</h1>
      <p class="maintenance-copy">博主关闭了当前站点，请稍后再访问。</p>
    </div>
  </div>
  <template v-else>
    <div class="site-ambient" aria-hidden="true">
      <span class="ambient-wash"></span>
      <span class="ambient-orb ambient-orb-1"></span>
      <span class="ambient-orb ambient-orb-2"></span>
      <span class="ambient-grid"></span>
    </div>
    <router-view />
  </template>
  <div
    v-if="appStore.themeTransition.active"
    class="theme-reveal-overlay"
    :class="`is-${appStore.themeTransition.direction}`"
    :style="themeRevealStyle"
    aria-hidden="true"
  >
    <span class="theme-reveal-wash"></span>
    <span class="theme-reveal-core"></span>
    <span class="theme-reveal-ring ring-a"></span>
    <span class="theme-reveal-ring ring-b"></span>
    <span class="theme-reveal-ring ring-c"></span>
  </div>
</template>

<script setup>
import { computed, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useAppStore } from './stores/app'
import { useUserStore } from './stores/user'
import { resolveAssetUrl, userApi, webApi } from './api'

const route = useRoute()
const appStore = useAppStore()
const userStore = useUserStore()

const isSiteClosed = computed(() => appStore.siteConfig && appStore.site.status === false)
const siteName = computed(() => appStore.site.name || 'KaiBlog')
const siteLogo = computed(() => (appStore.site.logo ? resolveAssetUrl(appStore.site.logo) : ''))
const siteFavicon = computed(() => appStore.site.favicon || '')
const themeRevealStyle = computed(() => ({
  '--theme-origin-x': `${appStore.themeTransition.x}px`,
  '--theme-origin-y': `${appStore.themeTransition.y}px`,
  '--theme-overlay-bg': appStore.themeTransition.overlayBg,
  '--theme-overlay-core': appStore.themeTransition.overlayCore,
  '--theme-overlay-glow': appStore.themeTransition.overlayGlow,
  '--theme-overlay-ring': appStore.themeTransition.overlayRing,
}))

function ensureMetaTag(name, attr = 'name') {
  let tag = document.head.querySelector(`meta[${attr}="${name}"]`)
  if (!tag) {
    tag = document.createElement('meta')
    tag.setAttribute(attr, name)
    document.head.appendChild(tag)
  }
  return tag
}

function applySeoMeta(payload = {}) {
  const defaultDescription = appStore.site.description || ''
  const defaultKeywords = appStore.site.keywords || ''

  document.title = payload.title || appStore.resolveSiteTitle(route.meta.title || '')
  ensureMetaTag('description').setAttribute('content', payload.description || defaultDescription)
  ensureMetaTag('keywords').setAttribute('content', payload.keywords || defaultKeywords)
  ensureMetaTag('og:title', 'property').setAttribute('content', payload.og_title || payload.title || document.title)
  ensureMetaTag('og:description', 'property').setAttribute('content', payload.og_description || payload.description || defaultDescription)
  ensureMetaTag('og:image', 'property').setAttribute('content', payload.og_image || appStore.seo.og_image || '')

  const canonicalHref = payload.canonical_url || `${window.location.origin}${route.fullPath}`
  let canonical = document.head.querySelector('link[rel="canonical"]')
  if (!canonical) {
    canonical = document.createElement('link')
    canonical.setAttribute('rel', 'canonical')
    document.head.appendChild(canonical)
  }
  canonical.setAttribute('href', canonicalHref)
}

function applyFavicon(url = '') {
  const rawHref = url ? resolveAssetUrl(url) : '/favicon.svg'
  const href = rawHref ? `${rawHref}${rawHref.includes('?') ? '&' : '?'}v=${Date.now()}` : '/favicon.svg'
  const selectors = ['link[rel="icon"]', 'link[rel="shortcut icon"]', 'link[rel="apple-touch-icon"]']

  selectors.forEach((selector) => {
    let link = document.head.querySelector(selector)
    if (!link) {
      link = document.createElement('link')
      if (selector.includes('apple-touch-icon')) {
        link.setAttribute('rel', 'apple-touch-icon')
      } else if (selector.includes('shortcut icon')) {
        link.setAttribute('rel', 'shortcut icon')
      } else {
        link.setAttribute('rel', 'icon')
      }
      document.head.appendChild(link)
    }
    link.setAttribute('href', href)
  })
}

async function refreshPageSeo() {
  const pageTitle = route.meta.title || ''
  const seoType = route.meta.seoType
  const seoIdKey = route.meta.seoIdKey

  if (seoType === 'home') {
    applySeoMeta({
      title: appStore.seo.home_title || appStore.resolveSiteTitle(pageTitle),
      description: appStore.seo.home_description || appStore.site.description || '',
      keywords: appStore.seo.home_keywords || appStore.site.keywords || '',
      og_image: appStore.seo.og_image || '',
      canonical_url: `${window.location.origin}/`,
    })
    return
  }

  if (!seoType) {
    applySeoMeta({ title: appStore.resolveSiteTitle(pageTitle) })
    return
  }

  try {
    const seoId = seoIdKey ? route.params[seoIdKey] : undefined
    const res = await webApi.getSeo(seoType, seoId)
    if (res.code === 0 && res.data) {
      applySeoMeta({
        ...res.data,
        title: res.data.title || appStore.resolveSiteTitle(pageTitle),
      })
      return
    }
  } catch (_) {
    // Fallback below
  }

  applySeoMeta({ title: appStore.resolveSiteTitle(pageTitle) })
}

onMounted(() => {
  applyFavicon(siteFavicon.value)
  refreshPageSeo()

  // 并行拉取站点配置，不阻塞首屏路由渲染
  appStore
    .fetchConfig()
    .then(() => {
      applyFavicon(siteFavicon.value)
      refreshPageSeo()
    })
    .catch(() => null)

  if (userStore.isLoggedIn && !userStore.userInfo?.id) {
    userApi
      .getUserInfo()
      .then((res) => {
        if (res.code === 0 && res.data) {
          userStore.setUserInfo(res.data)
        }
      })
      .catch(() => {
        userStore.logout()
      })
  }
})

watch(
  () => [route.fullPath, appStore.siteConfig],
  () => {
    refreshPageSeo()
  }
)

watch(
  siteFavicon,
  (value) => {
    applyFavicon(value)
  },
  { immediate: true }
)
</script>

<style scoped lang="scss">
.site-ambient {
  position: fixed;
  inset: 0;
  pointer-events: none;
  overflow: hidden;
  z-index: 0;
}

.ambient-wash {
  position: absolute;
  inset: 0;
  background:
    radial-gradient(68% 52% at 14% 0%, rgba(37, 99, 235, 0.13) 0%, transparent 66%),
    radial-gradient(54% 46% at 88% 2%, rgba(14, 165, 233, 0.12) 0%, transparent 62%),
    linear-gradient(180deg, rgba(235, 244, 255, 0.65) 0%, transparent 38%);
}

:global([data-theme="dark"]) .ambient-wash {
  background:
    radial-gradient(64% 48% at 14% 0%, rgba(59, 130, 246, 0.18) 0%, transparent 66%),
    radial-gradient(50% 42% at 88% 4%, rgba(14, 165, 233, 0.14) 0%, transparent 60%);
}

.ambient-orb {
  position: absolute;
  border-radius: 50%;
  filter: blur(72px);
  will-change: transform;
  opacity: 0.45;
}

.ambient-orb-1 {
  width: 460px;
  height: 460px;
  top: -180px;
  left: -100px;
  background: radial-gradient(circle, rgba(59, 130, 246, 0.24) 0%, rgba(14, 165, 233, 0.04) 70%, transparent 100%);
  animation: orb-drift-a 16s ease-in-out infinite;
}

.ambient-orb-2 {
  width: 420px;
  height: 420px;
  top: -120px;
  right: -90px;
  background: radial-gradient(circle, rgba(56, 189, 248, 0.22) 0%, rgba(37, 99, 235, 0.04) 70%, transparent 100%);
  animation: orb-drift-b 18s ease-in-out infinite;
}

.ambient-grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(37, 99, 235, 0.045) 1px, transparent 1px),
    linear-gradient(90deg, rgba(37, 99, 235, 0.045) 1px, transparent 1px);
  background-size: 40px 40px;
  mask-image: radial-gradient(ellipse 80% 52% at 50% 0%, rgba(0, 0, 0, 0.55) 0%, rgba(0, 0, 0, 0.12) 55%, transparent 85%);
  -webkit-mask-image: radial-gradient(ellipse 80% 52% at 50% 0%, rgba(0, 0, 0, 0.55) 0%, rgba(0, 0, 0, 0.12) 55%, transparent 85%);
}

@keyframes orb-drift-a {
  0%,
  100% {
    transform: translate3d(0, 0, 0);
  }
  50% {
    transform: translate3d(32px, 18px, 0);
  }
}

@keyframes orb-drift-b {
  0%,
  100% {
    transform: translate3d(0, 0, 0);
  }
  50% {
    transform: translate3d(-28px, 22px, 0);
  }
}

.site-maintenance {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background:
    radial-gradient(circle at top, rgba(37, 99, 235, 0.12), transparent 34%),
    var(--color-bg);
}

.maintenance-card {
  width: min(520px, 100%);
  padding: 40px 36px;
  text-align: center;
  border-radius: 28px;
  border: 1px solid var(--color-border);
  background: var(--color-bg-card);
  box-shadow: var(--shadow-lg);
}

.boot-mark {
  width: 60px;
  height: 60px;
  margin: 0 auto 16px;
  border-radius: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ffffff;
  font-size: 26px;
  font-weight: 800;
  background: var(--gradient-primary);
  box-shadow: 0 14px 32px rgba(37, 99, 235, 0.24);
  overflow: hidden;
}

.boot-mark.has-logo {
  padding: 0;
  background: #ffffff;
  border: 1px solid var(--color-border);
}

.boot-logo {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.maintenance-kicker {
  margin-bottom: 10px;
  text-transform: uppercase;
  letter-spacing: 0.14em;
  color: var(--color-primary);
  font-size: 12px;
  font-weight: 700;
}

.maintenance-card h1 {
  margin-bottom: 14px;
  font-size: 36px;
  line-height: 1.15;
  color: var(--color-text);
}

.maintenance-copy {
  font-size: 16px;
  line-height: 1.8;
  color: var(--color-text-secondary);
}
</style>
