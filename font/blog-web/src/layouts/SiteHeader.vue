<template>
  <header class="site-header">
    <div class="page-container header-inner">
      <router-link to="/" class="brand">
        <span class="brand-badge" :class="{ 'has-logo': !!siteLogo }">
          <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="brand-logo" />
          <span v-else>K</span>
        </span>
        <div class="brand-copy">
          <strong>{{ siteName }}</strong>
          <span>{{ siteTagline }}</span>
        </div>
      </router-link>

      <nav v-if="showHeaderNav" class="desktop-nav">
        <button type="button" class="nav-link" :class="{ active: route.path === '/' }" @click="router.push('/')">
          首页
        </button>

        <template v-for="item in headerNavItems" :key="navKey(item)">
          <div v-if="item.children?.length" class="nav-group">
            <button
              class="nav-link nav-trigger"
              :class="{ active: isNavActive(item) }"
              type="button"
              @click="item.path && navigateTo(item)"
            >
              <span>{{ item.title }}</span>
              <span class="nav-caret">▾</span>
            </button>

            <div class="nav-panel">
              <button v-if="item.path" type="button" class="nav-panel-overview" @click="navigateTo(item)">
                进入 {{ item.title }}
              </button>

              <div class="nav-panel-grid">
                <button
                  v-for="child in item.children"
                  :key="navKey(child, navKey(item))"
                  type="button"
                  class="nav-panel-link"
                  :class="{ active: isNavActive(child) }"
                  @click="navigateTo(child)"
                >
                  <span>{{ child.title }}</span>
                  <small v-if="child.content_type === 'tutorial'">教程</small>
                  <small v-else-if="child.content_type === 'article'">文章</small>
                  <small v-else-if="child.content_type === 'link'">链接</small>
                </button>
              </div>
            </div>
          </div>

          <button v-else class="nav-link" :class="{ active: isNavActive(item) }" type="button" @click="navigateTo(item)">
            {{ item.title }}
          </button>
        </template>

        <button type="button" class="nav-link" :class="{ active: route.path === '/search' }" @click="router.push('/search')">
          搜索
        </button>
      </nav>

      <div class="header-actions">
        <button class="theme-toggle" type="button" @click="appStore.toggleDarkMode($event)">
          <span class="theme-icon">{{ appStore.darkMode ? '☀' : '☾' }}</span>
        </button>

        <template v-if="userStore.isLoggedIn">
          <el-dropdown trigger="click">
            <button class="user-entry" type="button">
              <el-avatar :size="30" :icon="userAvatar ? undefined : UserFilled" :src="userAvatar || undefined" />
              <span>{{ userStore.nickname || '用户' }}</span>
            </button>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item @click="router.push('/member/profile')">个人资料</el-dropdown-item>
                <el-dropdown-item @click="router.push('/member/favorites')">我的收藏</el-dropdown-item>
                <el-dropdown-item @click="router.push('/member/comments')">我的评论</el-dropdown-item>
                <el-dropdown-item divided @click="handleLogout">退出登录</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </template>
        <template v-else>
          <router-link to="/login" class="header-link-btn ghost-btn">登录</router-link>
          <router-link v-if="showRegisterEntry" to="/register" class="header-link-btn primary-btn">注册</router-link>
        </template>

        <button v-if="showHeaderNav" class="menu-toggle" type="button" @click="mobileMenuOpen = !mobileMenuOpen">
          <span></span>
          <span></span>
          <span></span>
        </button>
      </div>
    </div>

    <transition name="mobile-fade">
      <div v-if="mobileMenuOpen" class="mobile-mask" @click="mobileMenuOpen = false"></div>
    </transition>

    <transition name="mobile-slide">
      <aside v-if="mobileMenuOpen" class="mobile-panel">
        <div class="mobile-panel-head">
          <div class="mobile-brand">
            <span class="brand-badge mobile-brand-badge" :class="{ 'has-logo': !!siteLogo }">
              <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="brand-logo" />
              <span v-else>K</span>
            </span>
            <div>
              <strong>{{ siteName }}</strong>
              <p>{{ siteTagline }}</p>
            </div>
          </div>
          <button type="button" class="mobile-close" @click="mobileMenuOpen = false">×</button>
        </div>

        <section class="mobile-section">
          <div class="mobile-section-title">站点导航</div>
          <nav class="mobile-nav">
            <button class="mobile-link" type="button" :class="{ active: route.path === '/' }" @click="navigateAndClose({ path: '/' })">
              首页
            </button>

            <template v-for="item in headerNavItems" :key="navKey(item)">
              <div v-if="item.children?.length" class="mobile-nav-group">
                <button
                  class="mobile-link mobile-link-toggle"
                  type="button"
                  :class="{ active: isNavActive(item) }"
                  @click="toggleMobileNav(item)"
                >
                  <span>{{ item.title }}</span>
                  <span class="mobile-caret" :class="{ open: isMobileNavOpen(item) }">▾</span>
                </button>

                <div v-if="isMobileNavOpen(item)" class="mobile-subnav">
                  <button v-if="item.path" class="mobile-sublink mobile-overview" type="button" @click="navigateAndClose(item)">
                    进入 {{ item.title }}
                  </button>

                  <button
                    v-for="child in item.children"
                    :key="navKey(child, navKey(item))"
                    class="mobile-sublink"
                    type="button"
                    :class="{ active: isNavActive(child) }"
                    @click="navigateAndClose(child)"
                  >
                    <span>{{ child.title }}</span>
                    <small v-if="child.content_type === 'tutorial'">教程</small>
                    <small v-else-if="child.content_type === 'article'">文章</small>
                    <small v-else-if="child.content_type === 'link'">链接</small>
                  </button>
                </div>
              </div>

              <button v-else class="mobile-link" type="button" :class="{ active: isNavActive(item) }" @click="navigateAndClose(item)">
                {{ item.title }}
              </button>
            </template>

            <button class="mobile-link" type="button" :class="{ active: route.path === '/search' }" @click="navigateAndClose({ path: '/search' })">
              搜索
            </button>
          </nav>
        </section>

        <section class="mobile-section mobile-account-section">
          <template v-if="userStore.isLoggedIn">
            <div class="mobile-section-title">个人中心</div>
            <div class="mobile-actions">
              <router-link to="/member/profile" class="mobile-action" @click="closeMobileMenu">个人资料</router-link>
              <router-link to="/member/favorites" class="mobile-action" @click="closeMobileMenu">我的收藏</router-link>
              <router-link to="/member/comments" class="mobile-action" @click="closeMobileMenu">我的评论</router-link>
              <button class="mobile-action danger" type="button" @click="handleLogout">退出登录</button>
            </div>
          </template>
          <template v-else>
            <div class="mobile-section-title">账号操作</div>
            <div class="mobile-actions">
              <router-link to="/login" class="header-link-btn ghost-btn full-width" @click="closeMobileMenu">登录</router-link>
              <router-link v-if="showRegisterEntry" to="/register" class="header-link-btn primary-btn full-width" @click="closeMobileMenu">注册</router-link>
            </div>
          </template>
        </section>
      </aside>
    </transition>
  </header>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { UserFilled } from '@element-plus/icons-vue'
import { useRoute, useRouter } from 'vue-router'
import { resolveAssetUrl } from '../api'
import { useAppStore } from '../stores/app'
import { useUserStore } from '../stores/user'

const route = useRoute()
const router = useRouter()
const appStore = useAppStore()
const userStore = useUserStore()
const mobileMenuOpen = ref(false)
const mobileExpandedKeys = ref({})

const siteName = computed(() => appStore.site.name || 'KaiBlog')
const siteTagline = computed(() => appStore.site.description || '懂一点技术的咸鱼')
const siteLogo = computed(() => {
  const logo = appStore.site.logo || ''
  return logo ? resolveAssetUrl(logo) : ''
})
const userAvatar = computed(() => {
  const avatar = userStore.userInfo?.avatar || ''
  return avatar ? resolveAssetUrl(avatar) : ''
})
const showHeaderNav = computed(() => true)
const authConfig = computed(() => appStore.auth || {})
const showRegisterEntry = computed(() => authConfig.value.email_enabled !== false)

function filterVisibleNav(items = []) {
  return items
    .filter((item) => item && item.enabled !== false)
    .map((item) => ({
      ...item,
      children: filterVisibleNav(item.children || []),
    }))
    .filter((item) => item.title && (item.path || item.children.length))
}

const headerNavItems = computed(() => filterVisibleNav(appStore.navigation.header_items || []))

function navKey(item, prefix = '') {
  return `${prefix}${item.title || 'nav'}::${item.path || ''}`
}

function isExternalNav(item) {
  return Boolean(item.external) || /^https?:\/\//.test(item.path || '')
}

function normalizeQuery(value) {
  if (typeof value === 'undefined' || value === null || value === '') return ''
  return String(value)
}

function splitTargetPath(path = '') {
  const [pathname = '', search = ''] = path.split('?')
  return {
    pathname,
    searchParams: new URLSearchParams(search),
  }
}

function isPathActive(path = '') {
  if (!path || isExternalNav({ path })) return false

  const { pathname, searchParams } = splitTargetPath(path)
  if (pathname === '/' && route.path !== '/') return false
  if (pathname !== '/' && route.path !== pathname && !route.path.startsWith(`${pathname}/`)) return false

  for (const [key, value] of searchParams.entries()) {
    if (normalizeQuery(route.query[key]) !== value) return false
  }

  return true
}

function isNavActive(item) {
  if (isPathActive(item.path)) return true
  return (item.children || []).some((child) => isNavActive(child))
}

function navigateTo(item) {
  if (!item?.path) return

  if (isExternalNav(item) || item.target === '_blank') {
    window.open(item.path, item.target || '_blank')
    return
  }

  router.push(item.path)
}

function closeMobileMenu() {
  mobileMenuOpen.value = false
}

function navigateAndClose(item) {
  navigateTo(item)
  closeMobileMenu()
}

function toggleMobileNav(item) {
  const key = navKey(item)
  mobileExpandedKeys.value = {
    ...mobileExpandedKeys.value,
    [key]: !mobileExpandedKeys.value[key],
  }
}

function isMobileNavOpen(item) {
  const key = navKey(item)
  return mobileExpandedKeys.value[key] || isNavActive(item)
}

function handleLogout() {
  userStore.logout()
  closeMobileMenu()
  router.push('/')
}

watch(
  () => route.fullPath,
  () => {
    mobileMenuOpen.value = false
  }
)
</script>

<style scoped lang="scss">
.site-header {
  position: sticky;
  top: 0;
  z-index: 120;
  backdrop-filter: blur(18px);
  -webkit-backdrop-filter: blur(18px);
  background: color-mix(in srgb, var(--color-bg) 82%, transparent);
  border-bottom: 1px solid var(--color-border);
}

.header-inner {
  min-height: 78px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
}

.brand {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  color: inherit;
  flex-shrink: 0;
}

.brand-badge {
  width: 42px;
  height: 42px;
  border-radius: 14px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-weight: 800;
  background: linear-gradient(135deg, #0f82ff, #30cfd0);
  box-shadow: 0 14px 30px rgba(15, 130, 255, 0.24);
}

.brand-badge.has-logo {
  padding: 0;
  overflow: hidden;
  background: #fff;
}

.brand-logo {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.brand-copy {
  display: flex;
  flex-direction: column;
  gap: 2px;

  strong {
    font-size: 1.02rem;
    line-height: 1.1;
  }

  span {
    font-size: 0.76rem;
    color: var(--color-text-muted);
  }
}

.desktop-nav {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 1;
  justify-content: center;
  padding: 6px;
  border-radius: 999px;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
}

.nav-group {
  position: relative;
}

.nav-link {
  border: 0;
  background: transparent;
  padding: 10px 16px;
  border-radius: 999px;
  color: var(--color-text-secondary);
  font-size: 0.92rem;
  transition: 0.25s ease;
  display: inline-flex;
  align-items: center;
  gap: 8px;

  &.active,
  &:hover {
    color: var(--color-text);
    background: var(--color-bg-elevated);
  }
}

.nav-caret {
  font-size: 0.72rem;
  opacity: 0.72;
}

.nav-panel {
  position: absolute;
  top: calc(100% + 12px);
  left: 0;
  min-width: 240px;
  padding: 14px;
  border-radius: 20px;
  border: 1px solid var(--color-border);
  background: color-mix(in srgb, var(--color-bg-card) 95%, transparent);
  box-shadow: 0 24px 60px rgba(8, 15, 32, 0.18);
  opacity: 0;
  transform: translateY(8px);
  pointer-events: none;
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.nav-group:hover .nav-panel {
  opacity: 1;
  transform: translateY(0);
  pointer-events: auto;
}

.nav-panel-overview,
.nav-panel-link {
  width: 100%;
  border: 0;
  background: transparent;
  text-align: left;
}

.nav-panel-overview {
  padding: 10px 12px 12px;
  border-bottom: 1px solid var(--color-border);
  font-weight: 600;
  color: var(--color-text);
}

.nav-panel-grid {
  display: grid;
  gap: 8px;
  padding-top: 10px;
}

.nav-panel-link {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 12px;
  border-radius: 12px;
  color: var(--color-text-secondary);

  small {
    color: var(--color-text-muted);
  }

  &.active,
  &:hover {
    color: var(--color-text);
    background: color-mix(in srgb, var(--color-bg-elevated) 72%, transparent);
  }
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  position: relative;
  z-index: 2;
  flex-shrink: 0;
}

.theme-toggle,
.user-entry,
.menu-toggle,
.mobile-close,
.mobile-action,
.header-link-btn {
  border: 1px solid var(--color-border);
  background: var(--color-bg-card);
  color: var(--color-text);
}

.header-link-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 40px;
  padding: 0 18px;
  border-radius: 999px;
  text-decoration: none;
  white-space: nowrap;
}

.theme-toggle {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  border-radius: 999px;
  padding: 9px 14px;
}

.theme-icon {
  font-size: 1rem;
}

.user-entry {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 6px 12px 6px 6px;
  border-radius: 999px;
}

.ghost-btn {
  background: transparent;
  border-color: var(--color-border);
  color: var(--color-text);
}

.primary-btn {
  background: linear-gradient(135deg, #0f82ff, #356dff);
  border: none;
  color: #fff;
}

.menu-toggle {
  width: 42px;
  height: 42px;
  border-radius: 12px;
  display: none;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;

  span {
    width: 18px;
    height: 2px;
    background: currentColor;
    border-radius: 999px;
  }
}

.mobile-mask {
  position: fixed;
  inset: 0;
  z-index: 120;
  background: rgba(5, 10, 18, 0.62);
}

.mobile-panel {
  position: fixed;
  right: 0;
  top: 0;
  z-index: 130;
  width: min(340px, 85vw);
  height: 100vh;
  padding: 22px;
  background: color-mix(in srgb, var(--color-bg) 98%, #0d1730 2%);
  border-left: 1px solid var(--color-border);
  box-shadow: -20px 0 60px rgba(0, 0, 0, 0.16);
  overflow-y: auto;
}

.mobile-panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 28px;
}

.mobile-brand {
  display: flex;
  align-items: center;
  gap: 12px;

  p {
    margin-top: 6px;
    color: var(--color-text-muted);
    font-size: 0.86rem;
  }
}

.mobile-brand-badge {
  flex-shrink: 0;
}

.mobile-close {
  width: 38px;
  height: 38px;
  border-radius: 12px;
  font-size: 1.5rem;
  -webkit-tap-highlight-color: transparent;
}

.mobile-nav,
.mobile-actions {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.mobile-section {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.mobile-account-section {
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px solid var(--color-border);
}

.mobile-section-title {
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.14em;
  color: var(--color-text-muted);
  text-transform: uppercase;
}

.mobile-nav-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.mobile-link,
.mobile-action,
.mobile-sublink {
  border-radius: 14px;
  padding: 13px 14px;
  color: var(--color-text);
  border: 1px solid var(--color-border);
  background: color-mix(in srgb, var(--color-bg-elevated) 96%, #fff 4%);
  text-align: left;
  -webkit-tap-highlight-color: transparent;
}

.mobile-link-toggle {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.mobile-caret {
  transition: transform 0.2s ease;

  &.open {
    transform: rotate(180deg);
  }
}

.mobile-subnav {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding-left: 10px;
}

.mobile-overview,
.mobile-sublink.active,
.mobile-link.active {
  background: color-mix(in srgb, var(--color-primary) 14%, var(--color-bg-elevated) 86%);
  border-color: color-mix(in srgb, var(--color-primary) 34%, var(--color-border) 66%);
  color: var(--color-primary);
}

.mobile-sublink {
  display: flex;
  align-items: center;
  justify-content: space-between;

  small {
    color: var(--color-text-muted);
  }
}

.danger {
  color: #e05b65;
}

.full-width {
  width: 100%;
}

.mobile-fade-enter-active,
.mobile-fade-leave-active,
.mobile-slide-enter-active,
.mobile-slide-leave-active {
  transition: 0.24s ease;
}

.mobile-fade-enter-from,
.mobile-fade-leave-to {
  opacity: 0;
}

.mobile-slide-enter-from,
.mobile-slide-leave-to {
  transform: translateX(24px);
  opacity: 0;
}

@media (max-width: 980px) {
  .desktop-nav,
  .header-actions :deep(.el-dropdown),
  .header-actions .ghost-btn,
  .header-actions .primary-btn {
    display: none;
  }

  .menu-toggle {
    display: inline-flex;
  }
}

@media (hover: none) {
  .mobile-close,
  .mobile-link,
  .mobile-action,
  .mobile-sublink {
    transition: none;
  }

  .mobile-close:hover,
  .mobile-link:hover,
  .mobile-action:hover,
  .mobile-sublink:hover {
    background: color-mix(in srgb, var(--color-bg-elevated) 96%, #fff 4%);
    color: var(--color-text);
    border-color: var(--color-border);
    box-shadow: none;
    transform: none;
  }

  .mobile-link.active:hover,
  .mobile-sublink.active:hover,
  .mobile-overview:hover {
    background: color-mix(in srgb, var(--color-primary) 14%, var(--color-bg-elevated) 86%);
    border-color: color-mix(in srgb, var(--color-primary) 34%, var(--color-border) 66%);
    color: var(--color-primary);
  }
}
</style>
