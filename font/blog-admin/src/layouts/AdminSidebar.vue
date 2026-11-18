<template>
  <aside v-if="layoutMode !== 'classic'" class="admin-sidebar" :class="`mode-${layoutMode}`">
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
          title="查看前台"
        >
          <el-icon :size="16"><HomeFilled /></el-icon>
        </a>
      </div>

      <el-scrollbar class="sidebar-scroll">
        <el-menu
          v-if="layoutMode === 'default'"
          :default-active="route.path"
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
            :default-active="route.path"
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
              class="split-primary__item"
              :class="{ active: activeTopMenu?.id === menu.id }"
              @click="openPrimaryMenu(menu)"
            >
              <el-icon><component :is="getIcon(menu.icon)" /></el-icon>
              <span>{{ menu.name }}</span>
            </button>
          </div>

          <div class="split-secondary">
            <div class="sub-sidebar__title">{{ activeTopMenu?.name || '导航菜单' }}</div>
            <el-menu
              :default-active="route.path"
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
const siteDescription = computed(() => siteConfig.value.site_description || '懂一点技术的咸鱼')
const siteLogo = computed(() => {
  const logo = siteConfig.value.site_logo || ''
  return logo ? resolveAssetUrl(logo) : ''
})
const siteInitial = computed(() => String(siteName.value || 'K').trim().charAt(0).toUpperCase() || 'K')

const activeTopMenu = computed(() => {
  for (const menu of dynamicMenus.value) {
    if (menu.route_path === route.path) return menu
    if (menu.children?.some((child) => child.route_path === route.path)) return menu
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

const defaultOpeneds = computed(() =>
  dynamicMenus.value
    .filter((menu) => menu.children?.some((child) => child.route_path === route.path))
    .map((menu) => menu.slug || String(menu.id))
)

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
  top: 14px;
  bottom: 14px;
  width: var(--sidebar-actual-width);
  padding-left: 14px;
  z-index: 100;
  transition: width 0.28s cubic-bezier(0.4, 0, 0.2, 1);
}

.sidebar-shell {
  height: 100%;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  background: var(--sidebar-panel-bg, var(--el-bg-color-overlay));
  border: 1px solid var(--el-border-color-light);
  border-radius: var(--layout-radius, 24px);
  box-shadow: var(--shadow-sidebar);
}

.sidebar-header {
  min-height: 76px;
  display: var(--admin-sidebar-header-display, flex);
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 18px 18px 12px;
  border-bottom: 1px solid var(--el-border-color-lighter);
  background: var(--sidebar-header-bg-custom, transparent);
}

.sidebar-logo {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.logo-icon {
  width: 40px;
  height: 40px;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--el-color-primary);
  color: #fff;
  font-weight: 800;
  font-size: 16px;
  flex-shrink: 0;
}

.logo-icon.has-logo {
  overflow: hidden;
  background: #fff;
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
  font-size: 16px;
  line-height: 1.2;
  color: var(--el-text-color-primary);
}

.logo-subtitle {
  font-size: 11px;
  color: var(--el-text-color-secondary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.home-link {
  width: 34px;
  height: 34px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--el-border-color-light);
  border-radius: 12px;
  color: var(--el-text-color-secondary);
  background: var(--el-fill-color-light);
}

.sidebar-scroll {
  flex: 1;
}

.sidebar-menu {
  border-right: none;
  background: transparent;
  padding: 10px 10px 18px;
}

.sidebar-menu :deep(.el-menu) {
  border-right: none;
  background: transparent;
}

.sidebar-menu :deep(.el-sub-menu__title),
.sidebar-menu :deep(.el-menu-item) {
  height: 44px;
  line-height: 44px;
  border-radius: 12px;
  color: var(--sidebar-menu-text-custom, var(--el-text-color-regular));
  margin-bottom: 6px;
}

.sidebar-menu :deep(.el-sub-menu__title:hover),
.sidebar-menu :deep(.el-menu-item:hover) {
  background: var(--el-fill-color-light);
}

.sidebar-menu :deep(.el-menu-item.is-active) {
  background: var(--sidebar-active-bg-custom, rgba(64, 158, 255, 0.12));
  color: var(--sidebar-active-text-custom, var(--el-color-primary));
  font-weight: 600;
}

.sidebar-menu :deep(.el-sub-menu.is-active > .el-sub-menu__title) {
  color: var(--sidebar-active-text-custom, var(--el-color-primary));
}

.sidebar-menu :deep(.el-sub-menu .el-menu-item) {
  min-width: auto;
  padding-left: 44px !important;
}

.sidebar-menu :deep(.el-menu--collapse) {
  width: 100%;
}

.sub-sidebar {
  padding: 14px 10px 18px;
}

.sub-sidebar__title {
  padding: 0 10px 10px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.secondary-menu {
  padding: 0;
}

.split-sidebar {
  height: 100%;
  display: grid;
  grid-template-columns: 84px minmax(0, 1fr);
}

.split-primary {
  padding: 14px 8px;
  border-right: 1px solid var(--el-border-color-lighter);
  background: color-mix(in srgb, var(--sidebar-panel-bg, #fff) 92%, #edf4ff 8%);
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.split-primary__item {
  border: none;
  background: transparent;
  border-radius: 14px;
  padding: 12px 8px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  color: var(--sidebar-menu-text-custom, var(--el-text-color-regular));
  cursor: pointer;
}

.split-primary__item.active {
  background: var(--sidebar-active-bg-custom, rgba(64, 158, 255, 0.12));
  color: var(--sidebar-active-text-custom, var(--el-color-primary));
}

.split-primary__item span {
  font-size: 12px;
  line-height: 1.2;
  text-align: center;
}

.split-secondary {
  padding: 14px 10px 18px;
}

.mode-split .sidebar-shell {
  border-top-right-radius: 0;
  border-bottom-right-radius: 0;
}

@media (max-width: 768px) {
  .admin-sidebar {
    display: none;
  }
}
</style>
