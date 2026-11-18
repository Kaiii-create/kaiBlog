<template>
  <div v-if="!configReady" class="site-boot">
    <div class="boot-card">
      <div class="boot-mark" :class="{ 'has-logo': !!siteLogo }">
        <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="boot-logo" />
        <span v-else>K</span>
      </div>
      <div class="boot-copy">
        <strong>正在加载站点配置</strong>
        <span>请稍候，马上进入 KaiBlog</span>
      </div>
      <div class="boot-progress">
        <span></span>
      </div>
    </div>
  </div>

  <div v-else-if="isSiteClosed" class="site-maintenance">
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
      <span class="ambient-orb orb-a"></span>
      <span class="ambient-orb orb-b"></span>
      <span class="ambient-orb orb-c"></span>
      <span class="ambient-ring"></span>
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
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useAppStore } from './stores/app'
import { useUserStore } from './stores/user'
import { resolveAssetUrl, userApi, webApi } from './api'

const route = useRoute()
const appStore = useAppStore()
const userStore = useUserStore()
const configReady = ref(!!appStore.siteConfig)

const isSiteClosed = computed(() => appStore.siteConfig && appStore.site.status === false)
const siteName = computed(() => appStore.site.name || 'KaiBlog')
const siteLogo = computed(() => appStore.site.logo ? resolveAssetUrl(appStore.site.logo) : '')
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
  const selectors = [
    'link[rel="icon"]',
    'link[rel="shortcut icon"]',
    'link[rel="apple-touch-icon"]',
  ]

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

onMounted(async () => {
  if (configReady.value) {
    applyFavicon(siteFavicon.value)
    refreshPageSeo()
  }

  const configTask = appStore.fetchConfig()
  if (!configReady.value) {
    await configTask
    configReady.value = true
  } else {
    configTask.catch(() => null)
  }

  applyFavicon(siteFavicon.value)

  if (userStore.isLoggedIn && !userStore.userInfo?.id) {
    try {
      const res = await userApi.getUserInfo()
      if (res.code === 0 && res.data) {
        userStore.setUserInfo(res.data)
      }
    } catch (_) {
      userStore.logout()
    }
  }

  refreshPageSeo()
})

onBeforeUnmount(() => {
})

watch(
  () => [route.fullPath, appStore.siteConfig],
  () => {
    refreshPageSeo()
  }
)

watch(siteFavicon, (value) => {
  applyFavicon(value)
}, { immediate: true })
</script>

<style scoped lang="scss">
.site-boot {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background:
    radial-gradient(circle at top, rgba(47, 107, 255, 0.12), transparent 30%),
    var(--color-bg);
}

.site-ambient {
  position: fixed;
  inset: 0;
  pointer-events: none;
  overflow: hidden;
  z-index: 0;
}

.site-ambient::after {
  content: '';
  position: absolute;
  inset: 0;
  background:
    radial-gradient(
      220px circle at var(--pointer-x, 50vw) var(--pointer-y, 30vh),
      rgba(48, 160, 255, 0.07) 0%,
      rgba(48, 160, 255, 0.035) 28%,
      rgba(48, 160, 255, 0) 72%
    );
  opacity: 0.92;
  transition: opacity 0.2s ease;
}

.ambient-orb,
.ambient-ring {
  position: absolute;
  border-radius: 50%;
  will-change: transform, opacity;
}

.ambient-orb {
  filter: blur(80px);
  opacity: 0.18;
}

.orb-a {
  width: 360px;
  height: 360px;
  top: 10vh;
  left: -120px;
  background: rgba(47, 107, 255, 0.18);
  animation: ambient-float-a 16s ease-in-out infinite;
}

.orb-b {
  width: 320px;
  height: 320px;
  right: -100px;
  top: 28vh;
  background: rgba(76, 201, 240, 0.15);
  animation: ambient-float-b 18s ease-in-out infinite;
}

.orb-c {
  width: 280px;
  height: 280px;
  left: 42%;
  bottom: -120px;
  background: rgba(59, 130, 246, 0.14);
  animation: ambient-float-c 20s ease-in-out infinite;
}

.ambient-ring {
  width: 84px;
  height: 84px;
  left: 52%;
  top: 34%;
  border: 1px solid rgba(96, 196, 255, 0.24);
  box-shadow: 0 0 0 10px rgba(48, 160, 255, 0.04), 0 0 28px rgba(48, 160, 255, 0.12);
  animation: ambient-ring-pulse 4.8s ease-in-out infinite;
}

.boot-card {
  width: min(420px, 100%);
  padding: 34px 30px 28px;
  border-radius: 28px;
  border: 1px solid var(--color-border);
  background: color-mix(in srgb, var(--color-bg-card) 94%, #fff 6%);
  box-shadow: 0 28px 70px rgba(15, 23, 42, 0.12);
}

.boot-mark {
  width: 60px;
  height: 60px;
  margin: 0 auto 18px;
  border-radius: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 28px;
  font-weight: 800;
  background: linear-gradient(135deg, #4da8ff 0%, #2f6bff 100%);
  box-shadow: 0 18px 40px rgba(47, 107, 255, 0.22);
  overflow: hidden;
}

.boot-mark.has-logo {
  padding: 0;
  background: color-mix(in srgb, var(--color-bg-card) 96%, #fff 4%);
}

.boot-logo {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.maintenance-mark {
  margin-bottom: 16px;
}

.boot-copy {
  text-align: center;
}

.boot-copy strong {
  display: block;
  margin-bottom: 8px;
  font-size: 20px;
  color: var(--color-text);
}

.boot-copy span {
  display: block;
  font-size: 14px;
  color: var(--color-text-secondary);
}

.boot-progress {
  height: 6px;
  margin-top: 24px;
  border-radius: 999px;
  overflow: hidden;
  background: color-mix(in srgb, var(--color-bg-muted) 84%, transparent);
}

.boot-progress span {
  display: block;
  width: 40%;
  height: 100%;
  border-radius: inherit;
  background: linear-gradient(90deg, #4da8ff 0%, #2f6bff 100%);
  animation: boot-progress 1.15s ease-in-out infinite;
}

.site-maintenance {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background:
    radial-gradient(circle at top, rgba(47, 107, 255, 0.12), transparent 30%),
    var(--color-bg);
}

.maintenance-card {
  width: min(520px, 100%);
  padding: 40px 36px;
  text-align: center;
  border-radius: 28px;
  border: 1px solid var(--color-border);
  background: color-mix(in srgb, var(--color-bg-card) 94%, #fff 6%);
  box-shadow: 0 28px 70px rgba(15, 23, 42, 0.12);
}

.maintenance-kicker {
  margin-bottom: 10px;
  text-transform: uppercase;
  letter-spacing: 0.14em;
  color: var(--color-primary-light);
  font-size: 12px;
}

.maintenance-card h1 {
  margin-bottom: 14px;
  font-size: 40px;
  line-height: 1.1;
  color: var(--color-text);
}

.maintenance-copy {
  font-size: 16px;
  line-height: 1.8;
  color: var(--color-text-secondary);
}

@keyframes ambient-float-a {
  0%,
  100% {
    transform: translate3d(0, 0, 0) scale(1);
    opacity: 0.14;
  }
  50% {
    transform: translate3d(28px, -18px, 0) scale(1.06);
    opacity: 0.24;
  }
}

@keyframes ambient-float-b {
  0%,
  100% {
    transform: translate3d(0, 0, 0) scale(1);
    opacity: 0.12;
  }
  50% {
    transform: translate3d(-24px, 16px, 0) scale(1.05);
    opacity: 0.2;
  }
}

@keyframes ambient-float-c {
  0%,
  100% {
    transform: translate3d(0, 0, 0) scale(1);
    opacity: 0.1;
  }
  50% {
    transform: translate3d(14px, -22px, 0) scale(1.08);
    opacity: 0.18;
  }
}

@keyframes ambient-ring-pulse {
  0%,
  100% {
    transform: scale(0.94);
    opacity: 0.34;
  }
  50% {
    transform: scale(1.08);
    opacity: 0.7;
  }
}

@media (prefers-reduced-motion: reduce) {
  .ambient-orb,
  .ambient-ring,
  .site-ambient::after {
    animation: none !important;
  }
}

@keyframes boot-progress {
  0% {
    transform: translateX(-120%);
  }

  100% {
    transform: translateX(280%);
  }
}
</style>
