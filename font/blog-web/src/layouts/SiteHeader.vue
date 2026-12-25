<template>
  <header class="site-header">
    <div class="page-container header-inner">
      <router-link to="/" class="brand">
        <span class="brand-badge" :class="{ 'has-logo': !!siteLogo }">
          <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="brand-logo" />
          <span v-else>{{ brandInitial }}</span>
        </span>
        <div class="brand-copy">
          <strong>{{ siteName }}</strong>
          <span>{{ siteTagline }}</span>
        </div>
      </router-link>

      <nav v-if="showHeaderNav" class="desktop-nav" aria-label="主导航">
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
              <ChevronDown class="nav-caret" :size="14" aria-hidden="true" />
            </button>

            <div class="nav-panel">
              <button v-if="item.path" type="button" class="nav-panel-overview" @click="navigateTo(item)">
                <span>进入 {{ item.title }}</span>
                <ArrowUpRight :size="14" aria-hidden="true" />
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
      </nav>

      <div class="header-actions">
        <button
          class="icon-action"
          :class="{ active: route.path === '/search' }"
          type="button"
          aria-label="搜索文章"
          title="搜索"
          @click="router.push('/search')"
        >
          <Search :size="17" aria-hidden="true" />
        </button>

        <button
          class="icon-action theme-toggle"
          type="button"
          :aria-label="appStore.darkMode ? '切换至日间蓝白主题' : '切换至深色主题'"
          :title="appStore.darkMode ? '切换日间模式' : '切换深色模式'"
          @click="appStore.toggleDarkMode($event)"
        >
          <Sun v-if="appStore.darkMode" :size="17" aria-hidden="true" />
          <Moon v-else :size="17" aria-hidden="true" />
        </button>

        <template v-if="userStore.isLoggedIn">
          <el-dropdown trigger="click">
            <button class="user-entry" type="button">
              <el-avatar :size="28" :icon="userAvatar ? undefined : UserFilled" :src="userAvatar || undefined" />
              <span>{{ userStore.nickname || '用户' }}</span>
              <ChevronDown :size="14" class="user-caret" aria-hidden="true" />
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

        <button
          v-if="showHeaderNav"
          class="icon-action menu-toggle"
          type="button"
          aria-label="打开导航菜单"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <Menu :size="19" aria-hidden="true" />
        </button>
      </div>
    </div>

    <transition name="mobile-fade">
      <div v-if="mobileMenuOpen" class="mobile-mask" @click="mobileMenuOpen = false"></div>
    </transition>

    <transition name="mobile-slide">
      <aside v-if="mobileMenuOpen" class="mobile-panel" aria-label="移动端导航">
        <div class="mobile-panel-head">
          <div class="mobile-brand">
            <span class="brand-badge mobile-brand-badge" :class="{ 'has-logo': !!siteLogo }">
              <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="brand-logo" />
              <span v-else>{{ brandInitial }}</span>
            </span>
            <div>
              <strong>{{ siteName }}</strong>
              <p>{{ siteTagline }}</p>
            </div>
          </div>
          <button type="button" class="icon-action mobile-close" aria-label="关闭导航菜单" @click="mobileMenuOpen = false">
            <X :size="18" aria-hidden="true" />
          </button>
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
                  <ChevronDown class="mobile-caret" :class="{ open: isMobileNavOpen(item) }" :size="15" aria-hidden="true" />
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
import { ArrowUpRight, ChevronDown, Menu, Moon, Search, Sun, X } from 'lucide-vue-next'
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
const brandInitial = computed(() => (siteName.value || 'K').slice(0, 1).toUpperCase())
const siteTagline = computed(() => appStore.site.description || '分享技术，记录成长')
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
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  background: var(--header-bg);
  border-bottom: 1px solid var(--color-border);
}

.header-inner {
  min-height: 70px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
}

.brand {
  display: inline-flex;
  align-items: center;
  gap: 11px;
  color: var(--color-text);
  flex-shrink: 0;
}

.brand-badge {
  width: 38px;
  height: 38px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #ffffff;
  font-size: 1rem;
  font-weight: 800;
  background: var(--gradient-primary);
  box-shadow: 0 8px 20px rgba(37, 99, 235, 0.22);
}

.brand-badge.has-logo {
  padding: 0;
  overflow: hidden;
  background: #ffffff;
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-sm);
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
    font-size: 0.98rem;
    font-weight: 700;
    line-height: 1.15;
    letter-spacing: -0.01em;
    color: var(--color-text);
  }

  span {
    font-size: 0.74rem;
    color: var(--color-text-muted);
    max-width: 180px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}

.desktop-nav {
  display: flex;
  align-items: center;
  gap: 4px;
  flex: 1;
  justify-content: center;
}

.nav-group {
  position: relative;
}

.nav-link {
  border: 1px solid transparent;
  background: transparent;
  padding: 8px 15px;
  border-radius: 10px;
  color: var(--color-text-secondary);
  font-size: 0.9rem;
  font-weight: 500;
  transition: color 0.2s ease, background-color 0.2s ease, border-color 0.2s ease;
  display: inline-flex;
  align-items: center;
  gap: 5px;

  &:hover {
    color: var(--color-primary);
    background: var(--color-bg-elevated);
  }

  &.active {
    color: var(--color-primary);
    font-weight: 600;
    background: var(--color-bg-elevated);
    border-color: color-mix(in srgb, var(--color-primary) 18%, transparent);
  }
}

.nav-caret {
  opacity: 0.7;
  transition: transform 0.2s ease;
}

.nav-group:hover .nav-caret {
  transform: rotate(180deg);
}

.nav-panel {
  position: absolute;
  top: calc(100% + 10px);
  left: 0;
  min-width: 236px;
  padding: 10px;
  border-radius: 16px;
  border: 1px solid var(--color-border);
  background: var(--color-bg-card);
  box-shadow: var(--shadow-lg);
  opacity: 0;
  transform: translateY(6px);
  pointer-events: none;
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.nav-group:hover .nav-panel,
.nav-group:focus-within .nav-panel {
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
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 9px 12px;
  margin-bottom: 6px;
  border-radius: 10px;
  background: var(--color-bg-elevated);
  font-size: 0.86rem;
  font-weight: 600;
  color: var(--color-primary);
}

.nav-panel-grid {
  display: grid;
  gap: 4px;
}

.nav-panel-link {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 9px 12px;
  border-radius: 10px;
  color: var(--color-text-secondary);
  font-size: 0.88rem;
  transition: background-color 0.18s ease, color 0.18s ease;

  small {
    padding: 2px 7px;
    border-radius: 999px;
    background: var(--color-bg-elevated);
    color: var(--color-primary);
    font-size: 0.72rem;
  }

  &.active,
  &:hover {
    color: var(--color-primary);
    background: var(--color-bg-elevated);
  }
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  position: relative;
  z-index: 2;
  flex-shrink: 0;
}

.icon-action {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  border: 1px solid var(--color-border);
  background: var(--color-bg-card);
  color: var(--color-text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: color 0.2s ease, border-color 0.2s ease, background-color 0.2s ease;

  &:hover,
  &.active {
    color: var(--color-primary);
    border-color: var(--color-border-hover);
    background: var(--color-bg-elevated);
  }
}

.header-link-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 38px;
  padding: 0 16px;
  border-radius: 10px;
  font-size: 0.88rem;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
  transition: all 0.2s ease;
}

.ghost-btn {
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  color: var(--color-text);

  &:hover {
    border-color: var(--color-border-hover);
    color: var(--color-primary);
    background: var(--color-bg-elevated);
  }
}

.primary-btn {
  background: var(--gradient-button);
  border: 1px solid transparent;
  color: #ffffff;
  box-shadow: 0 6px 16px rgba(37, 99, 235, 0.22);

  &:hover {
    color: #ffffff;
    transform: translateY(-1px);
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
  }
}

.user-entry {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 4px 12px 4px 5px;
  border-radius: 999px;
  border: 1px solid var(--color-border);
  background: var(--color-bg-card);
  color: var(--color-text);
  font-size: 0.88rem;
  font-weight: 500;
  transition: border-color 0.2s ease, background-color 0.2s ease;

  &:hover {
    border-color: var(--color-border-hover);
    background: var(--color-bg-elevated);
  }
}

.user-caret {
  color: var(--color-text-muted);
}

.menu-toggle {
  display: none;
}

.mobile-mask {
  position: fixed;
  inset: 0;
  z-index: 120;
  background: rgba(15, 23, 42, 0.42);
  backdrop-filter: blur(4px);
}

.mobile-panel {
  position: fixed;
  right: 0;
  top: 0;
  z-index: 130;
  width: min(336px, 86vw);
  height: 100vh;
  padding: 20px;
  background: var(--color-bg-card);
  border-left: 1px solid var(--color-border);
  box-shadow: -18px 0 48px rgba(15, 23, 42, 0.14);
  overflow-y: auto;
}

.mobile-panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 24px;
  padding-bottom: 18px;
  border-bottom: 1px solid var(--color-border);
}

.mobile-brand {
  display: flex;
  align-items: center;
  gap: 11px;

  strong {
    display: block;
    color: var(--color-text);
  }

  p {
    margin-top: 4px;
    color: var(--color-text-muted);
    font-size: 0.82rem;
  }
}

.mobile-brand-badge {
  flex-shrink: 0;
}

.mobile-nav,
.mobile-actions {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.mobile-section {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.mobile-account-section {
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px solid var(--color-border);
}

.mobile-section-title {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: var(--color-text-muted);
  text-transform: uppercase;
}

.mobile-nav-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.mobile-link,
.mobile-action,
.mobile-sublink {
  border-radius: 12px;
  padding: 12px 14px;
  color: var(--color-text);
  border: 1px solid var(--color-border);
  background: var(--color-bg);
  text-align: left;
  font-size: 0.92rem;
  font-weight: 500;
  text-decoration: none;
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
  gap: 6px;
  padding-left: 12px;
}

.mobile-overview,
.mobile-sublink.active,
.mobile-link.active {
  background: var(--color-bg-elevated);
  border-color: var(--color-border-hover);
  color: var(--color-primary);
  font-weight: 600;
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
  color: var(--color-danger);
}

.full-width {
  width: 100%;
}

.mobile-fade-enter-active,
.mobile-fade-leave-active,
.mobile-slide-enter-active,
.mobile-slide-leave-active {
  transition: 0.22s ease;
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
</style>
