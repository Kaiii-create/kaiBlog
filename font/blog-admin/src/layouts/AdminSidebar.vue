<template>
  <aside
    v-if="layoutMode !== 'classic'"
    class="admin-sidebar"
    :class="[`mode-${layoutMode}`, { 'is-collapsed': themeStore.sidebarCollapsed }]"
  >
    <div class="sidebar-shell">
      <div class="sidebar-header">
        <router-link to="/dashboard" class="sidebar-logo">
          <div class="logo-icon" :class="{ 'has-logo': !!siteLogo }">
            <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="logo-image" />
            <span v-else>{{ siteInitial }}</span>
          </div>
          <div v-show="!themeStore.sidebarCollapsed" class="logo-copy">
            <strong class="logo-text">{{ siteName }}</strong>
            <span class="logo-subtitle">{{ siteDescription }}</span>
          </div>
        </router-link>

        <a
          v-if="!themeStore.sidebarCollapsed"
          href="/"
          class="home-link"
          target="_blank"
          rel="noopener"
          title="查看前台站点"
        >
          <el-icon :size="15"><HomeFilled /></el-icon>
        </a>
      </div>

      <el-scrollbar class="sidebar-scroll">
        <el-menu
          v-if="layoutMode === 'default'"
          :default-active="activeMenuPath"
          :default-openeds="defaultOpeneds"
          :collapse="themeStore.sidebarCollapsed"
          :collapse-transition="false"
          router
          unique-opened
          class="sidebar-menu"
        >
          <template v-for="menu in dynamicMenus" :key="menu.id">
            <el-sub-menu v-if="menu.children?.length" :index="menu.slug || String(menu.id)">
              <template #title>
                <el-icon><component :is="getIcon(menu.icon)" /></el-icon>
                <span>{{ menu.name }}</span>
              </template>

              <el-menu-item
                v-for="child in menu.children"
                :key="child.id"
                :index="child.route_path"
              >
                <span class="menu-dot" />
                <span>{{ child.name }}</span>
              </el-menu-item>
            </el-sub-menu>

            <el-menu-item v-else :index="menu.route_path">
              <el-icon><component :is="getIcon(menu.icon)" /></el-icon>
              <template #title>{{ menu.name }}</template>
            </el-menu-item>
          </template>
        </el-menu>

        <div v-else-if="layoutMode === 'compact'" class="sub-sidebar">
          <div class="sub-sidebar__title">{{ activeTopMenu?.name || '导航菜单' }}</div>
          <el-menu
            :default-active="activeMenuPath"
            router
            class="sidebar-menu secondary-menu"
          >
            <el-menu-item
              v-for="item in secondaryMenus"
              :key="item.id"
              :index="item.route_path"
            >
              <el-icon><component :is="getIcon(item.icon)" /></el-icon>
              <span>{{ item.name }}</span>
            </el-menu-item>
          </el-menu>
        </div>

        <div v-else class="split-sidebar">
          <div class="split-primary">
            <button
              v-for="menu in dynamicMenus"
              :key="menu.id"
              type="button"
              class="split-primary__item"
              :class="{ active: activeTopMenu?.id === menu.id }"
              @click="openPrimaryMenu(menu)"
            >
              <el-icon :size="17"><component :is="getIcon(menu.icon)" /></el-icon>
              <span>{{ menu.name }}</span>
            </button>
          </div>

          <div class="split-secondary">
            <div class="sub-sidebar__title">{{ activeTopMenu?.name || '导航菜单' }}</div>
            <el-menu
              :default-active="activeMenuPath"
              router
              class="sidebar-menu secondary-menu"
            >
              <el-menu-item
                v-for="item in secondaryMenus"
                :key="item.id"
                :index="item.route_path"
              >
                <el-icon><component :is="getIcon(item.icon)" /></el-icon>
                <span>{{ item.name }}</span>
              </el-menu-item>
            </el-menu>
          </div>
        </div>
      </el-scrollbar>
    </div>
  </aside>

  <!-- 移动端 / 窄屏抽屉导航 -->
  <el-drawer
    v-model="themeStore.mobileDrawerOpen"
    direction="ltr"
    size="260px"
    :with-header="false"
    class="mobile-nav-drawer"
    append-to-body
  >
    <div class="sidebar-shell mobile-shell">
      <div class="sidebar-header">
        <router-link to="/dashboard" class="sidebar-logo" @click="themeStore.closeMobileDrawer()">
          <div class="logo-icon" :class="{ 'has-logo': !!siteLogo }">
            <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="logo-image" />
            <span v-else>{{ siteInitial }}</span>
          </div>
          <div class="logo-copy">
            <strong class="logo-text">{{ siteName }}</strong>
            <span class="logo-subtitle">{{ siteDescription }}</span>
          </div>
        </router-link>
      </div>

      <el-scrollbar class="sidebar-scroll">
        <el-menu
          :default-active="activeMenuPath"
          :default-openeds="defaultOpeneds"
          router
          unique-opened
          class="sidebar-menu"
          @select="themeStore.closeMobileDrawer()"
        >
          <template v-for="menu in dynamicMenus" :key="menu.id">
            <el-sub-menu v-if="menu.children?.length" :index="menu.slug || String(menu.id)">
              <template #title>
                <el-icon><component :is="getIcon(menu.icon)" /></el-icon>
                <span>{{ menu.name }}</span>
              </template>
              <el-menu-item
                v-for="child in menu.children"
                :key="child.id"
                :index="child.route_path"
              >
                <span class="menu-dot" />
                <span>{{ child.name }}</span>
              </el-menu-item>
            </el-sub-menu>
            <el-menu-item v-else :index="menu.route_path">
              <el-icon><component :is="getIcon(menu.icon)" /></el-icon>
              <span>{{ menu.name }}</span>
            </el-menu-item>
          </template>
        </el-menu>
      </el-scrollbar>
    </div>
  </el-drawer>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import * as ElIcons from '@element-plus/icons-vue'
import { HomeFilled, Menu } from '@element-plus/icons-vue'
import { adminApi, resolveAssetUrl } from '../api'
import { useAdminStore } from '../stores/admin'
import { useThemeStore } from '../stores/theme'

const route = useRoute()
const router = useRouter()
const adminStore = useAdminStore()
const themeStore = useThemeStore()
const siteConfig = ref({})

const dynamicMenus = computed(() => adminStore.menus)
const layoutMode = computed(() => themeStore.layoutMode)
const siteName = computed(() => siteConfig.value.site_name || 'KaiBlog')
const siteDescription = computed(() => siteConfig.value.site_description || '内容管理工作台')
const siteLogo = computed(() => {
  const logo = siteConfig.value.site_logo || ''
  return logo ? resolveAssetUrl(logo) : ''
})
const siteInitial = computed(() => String(siteName.value || 'K').trim().charAt(0).toUpperCase() || 'K')

function normalizeRoutePath(path) {
  if (!path) return '/dashboard'
  if (path.startsWith('/admin/')) return path.slice(6)
  return path
}

const activeMenuPath = computed(() => {
  const currentNorm = normalizeRoutePath(route.path)
  for (const menu of dynamicMenus.value) {
    if (menu.route_path && normalizeRoutePath(menu.route_path) === currentNorm) {
      return menu.route_path
    }
    if (menu.children?.length) {
      const hit = menu.children.find((child) => normalizeRoutePath(child.route_path) === currentNorm)
      if (hit) return hit.route_path
    }
  }
  return route.path
})

const activeTopMenu = computed(() => {
  const currentNorm = normalizeRoutePath(route.path)
  for (const menu of dynamicMenus.value) {
    if (menu.route_path && normalizeRoutePath(menu.route_path) === currentNorm) return menu
    if (menu.children?.some((child) => normalizeRoutePath(child.route_path) === currentNorm)) return menu
  }
  return dynamicMenus.value[0] || null
})

const secondaryMenus = computed(() => {
  if (!activeTopMenu.value) return []
  return activeTopMenu.value.children?.length
    ? activeTopMenu.value.children
    : activeTopMenu.value.route_path
      ? [activeTopMenu.value]
      : []
})

const defaultOpeneds = computed(() => {
  const currentNorm = normalizeRoutePath(route.path)
  return dynamicMenus.value
    .filter((menu) => menu.children?.some((child) => normalizeRoutePath(child.route_path) === currentNorm))
    .map((menu) => menu.slug || String(menu.id))
})

function getIcon(name) {
  if (!name) return Menu
  return ElIcons[name] || Menu
}

function openPrimaryMenu(menu) {
  if (menu.children?.length) {
    router.push(menu.children[0].route_path)
    return
  }
  if (menu.route_path) router.push(menu.route_path)
}

onMounted(async () => {
  try {
    const res = await adminApi.getConfig()
    if (res.code !== 0) return

    const configs = res.data?.configs || {}
    const flattened = Object.values(configs).flat()
    siteConfig.value = flattened.reduce((acc, item) => {
      acc[item.key] = item.value
      return acc
    }, {})
  } catch (_) {}
})
</script>

<style scoped lang="scss">
.admin-sidebar {
  position: fixed;
  left: 0;
  top: 0;
  bottom: 0;
  width: var(--sidebar-actual-width);
  z-index: 100;
  transition: width 0.24s cubic-bezier(0.4, 0, 0.2, 1);
}

.sidebar-shell {
  height: 100%;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  background: var(--sidebar-panel-bg);
  border-right: 1px solid var(--sidebar-border);
  box-shadow: var(--shadow-sidebar);
  transition: background-color 0.2s ease, border-color 0.2s ease;
}

.mobile-shell {
  border-right: none;
  box-shadow: none;
}

.sidebar-header {
  height: 56px;
  display: var(--admin-sidebar-header-display, flex);
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 0 14px;
  border-bottom: 1px solid var(--sidebar-border);
  background: var(--sidebar-header-bg-custom, transparent);
  flex-shrink: 0;
}

.is-collapsed .sidebar-header {
  justify-content: center;
  padding: 0 10px;
}

.sidebar-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}

.logo-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--gradient-primary);
  color: #ffffff;
  font-weight: 700;
  font-size: 15px;
  flex-shrink: 0;
  box-shadow: 0 4px 10px rgba(37, 99, 235, 0.24);
}

.logo-icon.has-logo {
  overflow: hidden;
  background: #ffffff;
  padding: 0;
}

.logo-image {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.logo-copy {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.logo-text {
  font-size: 15px;
  font-weight: 700;
  line-height: 1.2;
  color: var(--sidebar-title-color);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.logo-subtitle {
  font-size: 11px;
  line-height: 1.3;
  color: var(--sidebar-subtitle-color);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.home-link {
  width: 30px;
  height: 30px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--sidebar-border);
  border-radius: 8px;
  color: var(--sidebar-menu-text-custom);
  background: transparent;
  transition: all 0.15s ease;
  flex-shrink: 0;

  &:hover {
    color: var(--sidebar-active-text-custom);
    background: var(--sidebar-menu-hover-bg);
    border-color: var(--color-primary-light);
  }
}

.sidebar-scroll {
  flex: 1;
}

.sidebar-menu {
  border-right: none;
  background: transparent;
  padding: 10px 8px 16px;
}

.sidebar-menu :deep(.el-menu) {
  border-right: none;
  background: transparent;
}

.sidebar-menu :deep(.el-sub-menu__title),
.sidebar-menu :deep(.el-menu-item) {
  position: relative;
  height: 40px;
  line-height: 40px;
  border-radius: 8px;
  color: var(--sidebar-menu-text-custom);
  margin-bottom: 3px;
  font-size: 13.5px;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.sidebar-menu :deep(.el-sub-menu__title:hover),
.sidebar-menu :deep(.el-menu-item:hover) {
  background: var(--sidebar-menu-hover-bg);
  color: var(--sidebar-title-color);
}

.sidebar-menu :deep(.el-menu-item.is-active) {
  background: var(--sidebar-active-bg-custom);
  color: var(--sidebar-active-text-custom);
  font-weight: 600;

  &::before {
    content: '';
    position: absolute;
    left: 0;
    top: 9px;
    bottom: 9px;
    width: 3px;
    border-radius: 0 3px 3px 0;
    background: var(--color-primary);
  }
}

.sidebar-menu :deep(.el-sub-menu.is-active > .el-sub-menu__title) {
  color: var(--sidebar-active-text-custom);
  font-weight: 600;
}

.sidebar-menu :deep(.el-sub-menu .el-menu-item) {
  min-width: auto;
  height: 36px;
  line-height: 36px;
  padding-left: 38px !important;
  font-size: 13px;
}

.menu-dot {
  width: 5px;
  height: 5px;
  border-radius: 50%;
  background: currentColor;
  opacity: 0.4;
  margin-right: 10px;
  flex-shrink: 0;
  transition: opacity 0.15s ease, transform 0.15s ease;
}

.sidebar-menu :deep(.el-menu-item.is-active .menu-dot) {
  opacity: 1;
  transform: scale(1.2);
}

.sidebar-menu :deep(.el-menu--collapse) {
  width: 100%;
}

.sidebar-menu :deep(.el-menu--collapse .el-menu-item),
.sidebar-menu :deep(.el-menu--collapse .el-sub-menu__title) {
  justify-content: center;
  padding: 0 !important;
}

.sub-sidebar {
  padding: 12px 8px 16px;
}

.sub-sidebar__title {
  padding: 0 10px 8px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.03em;
  color: var(--sidebar-subtitle-color);
}

.secondary-menu {
  padding: 0;
}

.split-sidebar {
  height: 100%;
  display: grid;
  grid-template-columns: 74px minmax(0, 1fr);
}

.split-primary {
  padding: 10px 6px;
  border-right: 1px solid var(--sidebar-border);
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.split-primary__item {
  border: none;
  background: transparent;
  border-radius: 10px;
  padding: 10px 6px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 5px;
  color: var(--sidebar-menu-text-custom);
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    background: var(--sidebar-menu-hover-bg);
    color: var(--sidebar-title-color);
  }
}

.split-primary__item.active {
  background: var(--sidebar-active-bg-custom);
  color: var(--sidebar-active-text-custom);
  font-weight: 600;
}

.split-primary__item span {
  font-size: 11px;
  line-height: 1.2;
  text-align: center;
}

.split-secondary {
  padding: 12px 8px 16px;
}

@media (max-width: 768px) {
  .admin-sidebar {
    display: none;
  }
}
</style>

<style lang="scss">
.mobile-nav-drawer .el-drawer__body {
  padding: 0 !important;
}
</style>
