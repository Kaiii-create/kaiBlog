<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="admin-main">
      <AdminHeader />

      <div class="admin-shell">
        <div
          class="admin-content-card"
          :class="{
            'route-settings-card': isRouteGroup('settings'),
            'route-config-groups-card': route.path.startsWith('/admin/config-groups'),
            'route-system-logs-card': route.path.startsWith('/admin/system-logs'),
            'route-categories-card': route.path.startsWith('/admin/categories'),
            'route-tags-card': route.path.startsWith('/admin/tags'),
            'route-articles-card': route.path.startsWith('/admin/articles'),
            'route-tutorials-card': route.path.startsWith('/admin/tutorials'),
            'route-comments-card': route.path.startsWith('/admin/comments'),
            'route-roles-card': route.path.startsWith('/admin/roles'),
            'route-permissions-card': route.path.startsWith('/admin/permissions'),
            'route-admins-card': route.path.startsWith('/admin/admins'),
            'route-messages-card': route.path.startsWith('/admin/messages'),
            'route-uploads-card': route.path.startsWith('/admin/uploads'),
            'route-users-card': route.path.startsWith('/admin/users'),
            'route-ai-channels-card': route.path.startsWith('/admin/ai/channels'),
            'route-ai-keywords-card': route.path.startsWith('/admin/ai/keywords'),
            'route-ai-templates-card': route.path.startsWith('/admin/ai/templates'),
            'route-ai-tasks-card': route.path.startsWith('/admin/ai/tasks'),
            'route-ai-logs-card': route.path.startsWith('/admin/ai/logs')
          }"
        >
        <div
          class="admin-content"
          :class="{
              'route-settings-content': isRouteGroup('settings'),
              'route-config-groups-content': route.path.startsWith('/admin/config-groups'),
              'route-system-logs-content': route.path.startsWith('/admin/system-logs'),
              'route-categories-content': route.path.startsWith('/admin/categories'),
              'route-tags-content': route.path.startsWith('/admin/tags'),
              'route-articles-content': route.path.startsWith('/admin/articles'),
              'route-tutorials-content': route.path.startsWith('/admin/tutorials'),
              'route-comments-content': route.path.startsWith('/admin/comments'),
              'route-roles-content': route.path.startsWith('/admin/roles'),
              'route-permissions-content': route.path.startsWith('/admin/permissions'),
              'route-admins-content': route.path.startsWith('/admin/admins'),
              'route-messages-content': route.path.startsWith('/admin/messages'),
              'route-uploads-content': route.path.startsWith('/admin/uploads'),
              'route-users-content': route.path.startsWith('/admin/users'),
              'route-ai-channels-content': route.path.startsWith('/admin/ai/channels'),
              'route-ai-keywords-content': route.path.startsWith('/admin/ai/keywords'),
              'route-ai-templates-content': route.path.startsWith('/admin/ai/templates'),
              'route-ai-tasks-content': route.path.startsWith('/admin/ai/tasks'),
              'route-ai-logs-content': route.path.startsWith('/admin/ai/logs')
            }"
          >
            <router-view v-slot="{ Component, route: currentRoute }">
              <transition :name="transitionName" mode="out-in">
                <keep-alive :max="10">
                  <component :is="Component" :key="currentRoute.path" />
                </keep-alive>
              </transition>
            </router-view>
          </div>
        </div>
      </div>
    </div>

    <teleport to="body">
      <div
        v-if="contextMenu.visible"
        class="tab-context-menu"
        :style="{ left: contextMenu.x + 'px', top: contextMenu.y + 'px' }"
        @click.stop
        @contextmenu.prevent
      >
        <div class="ctx-item" @click="closeCurrent">关闭当前</div>
        <div class="ctx-item" @click="closeOthers">关闭其他</div>
        <div class="ctx-item" @click="closeRight">关闭右侧</div>
      </div>
      <div v-if="contextMenu.visible" class="ctx-overlay" @click="closeContextMenu" />
    </teleport>
  </div>
</template>

<script setup>
import { reactive, watch, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AdminSidebar from './AdminSidebar.vue'
import AdminHeader from './AdminHeader.vue'
import { useTabsStore } from '../stores/tabs'
import { useThemeStore } from '../stores/theme'

const route = useRoute()
const router = useRouter()
const tabsStore = useTabsStore()
const themeStore = useThemeStore()

const contextMenu = reactive({ visible: false, x: 0, y: 0, tab: null })

function isRouteGroup(name) {
  const plain = `/${name}`
  const admin = `/admin/${name}`
  return route.path === plain
    || route.path.startsWith(`${plain}/`)
    || route.path === admin
    || route.path.startsWith(`${admin}/`)
}

watch(() => route.path, (path) => {
  if (path.startsWith('/admin/')) tabsStore.addTab(route)
}, { immediate: true })

const transitionName = computed(() => themeStore.pageTransition)

function openContextMenu(e, tab) {
  contextMenu.x = e.clientX
  contextMenu.y = e.clientY
  contextMenu.tab = tab
  contextMenu.visible = true
}

function closeContextMenu() {
  contextMenu.visible = false
  contextMenu.tab = null
}

function closeCurrent() {
  if (contextMenu.tab?.closable !== false) tabsStore.removeTab(contextMenu.tab.path)
  closeContextMenu()
}

function closeOthers() {
  tabsStore.closeOther(contextMenu.tab.path)
  closeContextMenu()
}

function closeRight() {
  const tabs = tabsStore.tabList
  const idx = tabs.findIndex((t) => t.path === contextMenu.tab.path)
  if (idx >= 0) {
    const toRemove = tabs.slice(idx + 1).filter((t) => t.closable)
    toRemove.forEach((t) => tabsStore.removeTab(t.path))
    if (!tabsStore.tabList.find((t) => t.path === tabsStore.activePath)) {
      tabsStore.setActive(contextMenu.tab.path)
      router.push(contextMenu.tab.path)
    }
  }
  closeContextMenu()
}
</script>

<style scoped lang="scss">
.admin-layout {
  display: flex;
  height: 100vh;
  min-height: 100vh;
  overflow: hidden;
  background:
    radial-gradient(circle at top right, rgba(104, 163, 255, 0.16), transparent 28%),
    linear-gradient(180deg, #f7fbff 0%, #eef4fb 100%);
  transition: background 0.25s;
}

.admin-main {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-width: 0;
  min-height: 0;
  height: 100%;
  margin-left: var(--sidebar-actual-width);
  padding: var(--layout-gap, 14px) 18px 18px 18px;
  transition: margin-left 0.28s cubic-bezier(0.4, 0, 0.2, 1);
}

.admin-shell {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 0;
  height: 100%;
  gap: 0;
}

.admin-content-card {
  flex: 1;
  height: 100%;
  background: var(--color-bg-card);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  min-height: 0;
  border-radius: var(--layout-radius, 24px);
  border: 1px solid var(--shell-border);
  box-shadow: var(--shadow-soft);
  backdrop-filter: blur(18px);
}

.admin-content {
  flex: 1;
  height: 100%;
  min-height: 0;
  padding: 20px;
  overflow-y: auto;
}

.admin-content-card.route-settings-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-config-groups-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-system-logs-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-categories-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-tags-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-articles-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-tutorials-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-comments-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-roles-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-permissions-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-admins-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-messages-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-uploads-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-users-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-ai-channels-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-ai-keywords-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-ai-templates-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-ai-tasks-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content-card.route-ai-logs-card {
  background: transparent;
  border: none;
  box-shadow: none;
  backdrop-filter: none;
}

.admin-content.route-settings-content {
  padding: 0;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  height: 100%;
}

.admin-content.route-categories-content {
  padding: 0;
}

.admin-content.route-tags-content {
  padding: 0;
}

.admin-content.route-articles-content {
  padding: 0;
}

.admin-content.route-tutorials-content {
  padding: 0;
}

.admin-content.route-comments-content {
  padding: 0;
}

.admin-content.route-roles-content {
  padding: 0;
}

.admin-content.route-permissions-content {
  padding: 0;
}

.admin-content.route-admins-content {
  padding: 0;
}

.admin-content.route-messages-content {
  padding: 0;
}

.admin-content.route-uploads-content {
  padding: 0;
}

.admin-content.route-users-content {
  padding: 0;
}

.admin-content.route-ai-channels-content {
  padding: 0;
}

.admin-content.route-ai-keywords-content {
  padding: 0;
}

.admin-content.route-ai-templates-content {
  padding: 0;
}

.admin-content.route-ai-tasks-content {
  padding: 0;
}

.admin-content.route-ai-logs-content {
  padding: 0;
}

.tab-context-menu {
  position: fixed;
  z-index: 9999;
  background: rgba(255, 255, 255, 0.96);
  border: 1px solid var(--shell-border);
  border-radius: 14px;
  box-shadow: var(--shadow-dropdown);
  padding: 6px;
  min-width: 144px;
  backdrop-filter: blur(16px);
}

.ctx-item {
  padding: 9px 14px;
  font-size: 13px;
  border-radius: 10px;
  cursor: pointer;
  color: var(--color-text-secondary);
  transition: all 0.12s ease;
}

.ctx-item:hover {
  background: var(--color-primary-bg);
  color: var(--color-primary);
}

.ctx-overlay {
  position: fixed;
  inset: 0;
  z-index: 9998;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.12s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.slide-right-enter-active,
.slide-right-leave-active {
  transition: all 0.18s ease;
}

.slide-right-enter-from {
  opacity: 0;
  transform: translateX(18px);
}

.slide-right-leave-to {
  opacity: 0;
  transform: translateX(-18px);
}

.zoom-in-enter-active,
.zoom-in-leave-active {
  transition: all 0.18s ease;
}

.zoom-in-enter-from,
.zoom-in-leave-to {
  opacity: 0;
  transform: scale(0.98);
}

@media (max-width: 768px) {
  .admin-main {
    margin-left: 0;
    padding: 10px 10px 10px;
  }

  .admin-content-card {
    border-radius: 20px;
  }

  .admin-content {
    padding: 16px;
  }
}
</style>
