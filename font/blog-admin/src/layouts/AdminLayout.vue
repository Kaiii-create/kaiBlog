<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="admin-main">
      <AdminHeader />

      <main class="admin-shell">
        <div class="admin-content">
          <router-view v-slot="{ Component, route: currentRoute }">
            <transition :name="transitionName" mode="out-in">
              <keep-alive :max="12">
                <component :is="Component" :key="currentRoute.path" />
              </keep-alive>
            </transition>
          </router-view>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
import { watch, computed } from 'vue'
import { useRoute } from 'vue-router'
import AdminSidebar from './AdminSidebar.vue'
import AdminHeader from './AdminHeader.vue'
import { useTabsStore } from '../stores/tabs'
import { useThemeStore } from '../stores/theme'

const route = useRoute()
const tabsStore = useTabsStore()
const themeStore = useThemeStore()

watch(
  () => route.path,
  (path) => {
    if (path && path !== '/login' && path !== '/admin/login') {
      tabsStore.addTab(route)
    }
    themeStore.closeMobileDrawer()
  },
  { immediate: true }
)

const transitionName = computed(() => themeStore.pageTransition || 'fade')
</script>

<style scoped lang="scss">
.admin-layout {
  display: flex;
  height: 100vh;
  min-height: 100vh;
  overflow: hidden;
  background: var(--color-bg);
  color: var(--color-text);
  transition: background-color 0.2s ease;
}

.admin-main {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-width: 0;
  min-height: 0;
  height: 100%;
  margin-left: var(--sidebar-actual-width);
  transition: margin-left 0.24s cubic-bezier(0.4, 0, 0.2, 1);
}

.admin-shell {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 0;
  min-width: 0;
  overflow: hidden;
}

.admin-content {
  flex: 1;
  height: 100%;
  min-height: 0;
  padding: var(--layout-gap, 12px) 16px 16px;
  overflow-y: auto;
  overflow-x: hidden;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.14s ease;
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
  transform: translateX(12px);
}

.slide-right-leave-to {
  opacity: 0;
  transform: translateX(-12px);
}

.zoom-in-enter-active,
.zoom-in-leave-active {
  transition: all 0.16s ease;
}

.zoom-in-enter-from,
.zoom-in-leave-to {
  opacity: 0;
  transform: scale(0.985);
}

@media (max-width: 768px) {
  .admin-main {
    margin-left: 0;
  }

  .admin-content {
    padding: 10px;
  }
}
</style>
