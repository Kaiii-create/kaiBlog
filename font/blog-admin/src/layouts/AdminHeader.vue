<template>
  <header class="admin-header">
    <div class="header-left">
      <button class="tool-btn" @click="themeStore.toggleSidebar()" :title="themeStore.sidebarCollapsed ? '展开侧栏' : '折叠侧栏'">
        <el-icon :size="16">
          <Expand v-if="themeStore.sidebarCollapsed" />
          <Fold v-else />
        </el-icon>
      </button>

      <div v-if="themeStore.layoutMode === 'default'" class="tab-track">
        <button class="tool-btn nav-btn" @click="scrollTabs('left')" title="查看左侧导航">
          <el-icon :size="14"><ArrowLeft /></el-icon>
        </button>

        <div ref="tabListRef" class="tab-list">
          <div
            v-for="tab in tabsStore.tabList"
            :key="tab.path"
            class="tab-chip"
            :class="{ active: route.path === tab.path }"
            :data-path="tab.path"
            @click="goToTab(tab.path)"
          >
            <span class="tab-chip__text">{{ tab.title }}</span>
            <button v-if="tab.closable" class="tab-chip__close" @click.stop="closeTab(tab.path)">
              <el-icon :size="11"><Close /></el-icon>
            </button>
          </div>
        </div>

        <button class="tool-btn nav-btn" @click="scrollTabs('right')" title="查看右侧导航">
          <el-icon :size="14"><ArrowRight /></el-icon>
        </button>
      </div>

      <div v-else class="top-nav">
        <template v-for="menu in dynamicMenus" :key="menu.id">
          <el-dropdown
            v-if="themeStore.layoutMode === 'classic' && menu.children?.length"
            trigger="hover"
            placement="bottom-start"
          >
            <div class="top-nav__item" :class="{ active: isTopMenuActive(menu) }">
              <el-icon><component :is="getIcon(menu.icon)" /></el-icon>
              <span>{{ menu.name }}</span>
              <el-icon class="top-nav__arrow"><ArrowDown /></el-icon>
            </div>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item
                  v-for="child in menu.children"
                  :key="child.id"
                  @click="goToTab(child.route_path)"
                >
                  {{ child.name }}
                </el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>

          <div
            v-else
            class="top-nav__item"
            :class="{ active: isTopMenuActive(menu) }"
            @click="handleTopMenuClick(menu)"
          >
            <el-icon><component :is="getIcon(menu.icon)" /></el-icon>
            <span>{{ menu.name }}</span>
            <el-icon v-if="menu.children?.length" class="top-nav__arrow"><ArrowDown /></el-icon>
          </div>
        </template>
      </div>
    </div>

    <div class="header-right">
      <button class="tool-btn" @click="searchVisible = true" title="搜索菜单">
        <el-icon :size="15"><Search /></el-icon>
      </button>

      <button class="tool-btn" @click="toggleFullscreen" :title="isFullscreen ? '退出全屏' : '全屏'">
        <el-icon :size="15"><FullScreen v-if="!isFullscreen" /><Close v-else /></el-icon>
      </button>

      <el-switch
        v-model="themeStore.themeMode"
        inline-prompt
        :active-icon="Moon"
        :inactive-icon="Sunny"
        class="theme-switch"
      />

      <button class="tool-btn" @click="settingsVisible = true" title="布局设置">
        <el-icon :size="15"><Setting /></el-icon>
      </button>

      <el-popover placement="bottom-end" :width="360" trigger="click" @before-enter="openMessagePanel">
        <template #reference>
          <el-badge :value="unreadCount" :hidden="unreadCount === 0" class="notif-badge">
            <button class="tool-btn" title="消息通知">
              <el-icon :size="15"><Bell /></el-icon>
            </button>
          </el-badge>
        </template>

        <div class="message-panel">
          <div class="message-panel__head">
            <div>
              <strong>消息通知</strong>
              <span>最近 8 条</span>
            </div>
            <el-button text type="primary" @click="markAllMessagesRead" :disabled="!unreadCount">全部已读</el-button>
          </div>

          <div v-if="messages.length" class="message-list">
            <button
              v-for="msg in messages"
              :key="msg.id"
              class="message-item"
              :class="{ unread: !msg.read }"
              @click="handleMessageClick(msg)"
            >
              <div class="message-copy">
                <strong>{{ msg.title }}</strong>
                <p>{{ msg.content }}</p>
                <small>{{ msg.time }}</small>
              </div>
            </button>
          </div>

          <el-empty v-else description="暂无消息" :image-size="56" />

          <div class="message-panel__foot">
            <el-button text type="primary" @click="router.push('/messages')">进入消息中心</el-button>
          </div>
        </div>
      </el-popover>

      <el-dropdown trigger="click">
        <span class="user-card">
          <el-avatar :size="38" icon="UserFilled" class="user-avatar" />
          <span class="user-copy">
            <strong class="user-name">{{ adminStore.nickname || '管理员' }}</strong>
            <span class="user-role">{{ adminStore.isSuperAdmin ? '超级管理员' : '平台账号' }}</span>
          </span>
          <el-icon :size="12" class="user-arrow"><ArrowDown /></el-icon>
        </span>
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item @click="handleLogout">
              <el-icon><SwitchButton /></el-icon>
              退出登录
            </el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </div>

    <el-dialog v-model="searchVisible" title="搜索菜单" width="520px" top="14vh" append-to-body>
      <el-input v-model="searchKeyword" placeholder="输入菜单名称或路径..." size="large" clearable @keyup.enter="doSearch">
        <template #prefix><el-icon><Search /></el-icon></template>
      </el-input>

      <div class="search-results" v-if="searchKeyword">
        <div v-for="item in searchResults" :key="item.path" class="search-item" @click="goToTab(item.path)">
          <div class="search-item-icon">
            <el-icon :size="16"><component :is="item.icon" /></el-icon>
          </div>
          <div class="search-item-copy">
            <span>{{ item.title }}</span>
            <small>{{ item.parentTitle || item.path }}</small>
          </div>
        </div>
        <el-empty v-if="!searchResults.length" description="没有匹配的菜单" :image-size="40" />
      </div>
    </el-dialog>

    <el-drawer v-model="settingsVisible" title="布局配置" size="360px" append-to-body>
      <div class="layout-settings">
        <section class="setting-section">
          <div class="section-title">布局方式</div>
          <div class="layout-grid">
            <button
              v-for="item in layoutOptions"
              :key="item.value"
              class="layout-card"
              :class="{ active: themeStore.layoutMode === item.value }"
              @click="themeStore.updateLayoutSettings({ layoutMode: item.value })"
            >
              <span class="layout-preview" :class="`preview-${item.value}`" />
              <strong>{{ item.label }}</strong>
            </button>
          </div>
        </section>

        <section class="setting-section">
          <div class="section-title">全局</div>

          <div class="setting-row">
            <span>暗黑模式</span>
            <el-switch v-model="themeStore.themeMode" inline-prompt :active-icon="Moon" :inactive-icon="Sunny" />
          </div>

          <div class="setting-row transition-row">
            <span>后台页面切换动画</span>
            <el-select
              :model-value="themeStore.pageTransition"
              style="width: 180px"
              @update:model-value="themeStore.updateLayoutSettings({ pageTransition: $event })"
            >
              <el-option label="渐隐渐显" value="fade" />
              <el-option label="右滑进入" value="slide-right" />
              <el-option label="缩放进入" value="zoom-in" />
            </el-select>
          </div>
        </section>

        <section class="setting-section">
          <div class="section-title">侧边栏</div>

          <div class="setting-row">
            <span>侧边菜单栏背景色</span>
            <el-color-picker
              :model-value="themeStore.layoutSettings.sidebarBg || null"
              clearable
              @change="updateColor('sidebarBg', $event)"
            />
          </div>

          <div class="setting-row">
            <span>侧边菜单文字颜色</span>
            <el-color-picker
              :model-value="themeStore.layoutSettings.sidebarText || null"
              clearable
              @change="updateColor('sidebarText', $event)"
            />
          </div>

          <div class="setting-row">
            <span>侧边菜单激活项背景色</span>
            <el-color-picker
              :model-value="themeStore.layoutSettings.sidebarActiveBg || null"
              clearable
              @change="updateColor('sidebarActiveBg', $event)"
            />
          </div>

          <div class="setting-row">
            <span>侧边菜单激活项文字色</span>
            <el-color-picker
              :model-value="themeStore.layoutSettings.sidebarActiveText || null"
              clearable
              @change="updateColor('sidebarActiveText', $event)"
            />
          </div>

          <div class="setting-row">
            <span>显示侧边菜单顶栏(LOGO栏)</span>
            <el-switch
              :model-value="themeStore.showSidebarHeader"
              @update:model-value="themeStore.updateLayoutSettings({ showSidebarHeader: $event })"
            />
          </div>

          <div class="setting-row">
            <span>侧边菜单顶栏背景色</span>
            <el-color-picker
              :model-value="themeStore.layoutSettings.sidebarHeaderBg || null"
              clearable
              @change="updateColor('sidebarHeaderBg', $event)"
            />
          </div>

          <div class="setting-row width-row">
            <span>侧边菜单宽度(展开时)</span>
            <div class="width-control">
              <el-input-number
                :model-value="themeStore.sidebarWidth"
                :min="220"
                :max="320"
                :step="10"
                controls-position="right"
                @update:model-value="themeStore.updateLayoutSettings({ sidebarWidth: $event })"
              />
              <span class="unit">px</span>
            </div>
          </div>
        </section>

        <div class="settings-footer">
          <el-button class="reset-btn" @click="themeStore.resetLayoutSettings()">恢复默认</el-button>
        </div>
      </div>
    </el-drawer>
  </header>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { useAdminStore } from '../stores/admin'
import { useThemeStore } from '../stores/theme'
import { useTabsStore } from '../stores/tabs'
import * as ElIcons from '@element-plus/icons-vue'
import {
  Search,
  Bell,
  FullScreen,
  Close,
  Moon,
  Sunny,
  SwitchButton,
  ArrowDown,
  Fold,
  Expand,
  Menu,
  ArrowLeft,
  ArrowRight,
  Setting,
} from '@element-plus/icons-vue'
import { adminApi } from '../api'

const route = useRoute()
const router = useRouter()
const adminStore = useAdminStore()
const themeStore = useThemeStore()
const tabsStore = useTabsStore()

const searchVisible = ref(false)
const settingsVisible = ref(false)
const searchKeyword = ref('')
const isFullscreen = ref(false)
const messages = ref([])
const unreadCount = ref(0)
const tabListRef = ref(null)

const layoutOptions = [
  { label: '默认', value: 'default' },
  { label: '经典', value: 'classic' },
  { label: '单栏', value: 'compact' },
  { label: '双栏', value: 'split' },
]

const dynamicMenus = computed(() => adminStore.menus)

const flattenedMenus = computed(() => {
  const list = []
  const walk = (menus, parentTitle = '') => {
    ;(menus || []).forEach((item) => {
      if (item.route_path) {
        list.push({
          path: item.route_path,
          title: item.name,
          parentTitle,
          icon: getIcon(item.icon),
        })
      }
      if (item.children?.length) walk(item.children, item.name)
    })
  }
  walk(dynamicMenus.value)
  return list
})

const searchResults = computed(() => {
  const keyword = searchKeyword.value.trim().toLowerCase()
  if (!keyword) return []
  return flattenedMenus.value.filter((item) =>
    [item.title, item.parentTitle, item.path].filter(Boolean).some((text) => text.toLowerCase().includes(keyword))
  )
})

let unreadTimer = null
let fullscreenHandler = null
let keydownHandler = null

function getIcon(name) {
  if (!name) return Menu
  return ElIcons[name] || Menu
}

function isTopMenuActive(menu) {
  if (menu.route_path === route.path) return true
  return !!menu.children?.some((child) => child.route_path === route.path)
}

function handleTopMenuClick(menu) {
  if (menu.children?.length) {
    router.push(menu.children[0].route_path)
    return
  }
  if (menu.route_path) router.push(menu.route_path)
}

function updateColor(key, value) {
  themeStore.updateLayoutSettings({ [key]: value || '' })
}

function syncActiveTabIntoView() {
  nextTick(() => {
    const wrap = tabListRef.value
    if (!wrap) return
    const active = wrap.querySelector(`.tab-chip[data-path="${route.path}"]`)
    if (!active) return

    const chipLeft = active.offsetLeft
    const chipRight = chipLeft + active.offsetWidth
    const viewLeft = wrap.scrollLeft
    const viewRight = viewLeft + wrap.clientWidth

    if (chipRight > viewRight) {
      wrap.scrollTo({ left: chipRight - wrap.clientWidth + 12, behavior: 'smooth' })
      return
    }

    if (chipLeft < viewLeft) {
      wrap.scrollTo({ left: Math.max(chipLeft - 12, 0), behavior: 'smooth' })
    }
  })
}

function scrollTabs(direction) {
  const wrap = tabListRef.value
  if (!wrap) return
  const distance = Math.max(240, Math.floor(wrap.clientWidth * 0.6))
  const nextLeft = direction === 'left'
    ? Math.max(0, wrap.scrollLeft - distance)
    : wrap.scrollLeft + distance
  wrap.scrollTo({ left: nextLeft, behavior: 'smooth' })
}

async function loadUnreadCount() {
  try {
    const res = await adminApi.getUnreadCount()
    if (res.code === 0) unreadCount.value = Number(res.data?.count ?? res.data ?? 0)
  } catch (e) {}
}

async function openMessagePanel() {
  try {
    const res = await adminApi.getMessages({ page: 1, page_size: 8 })
    if (res.code === 0) {
      messages.value = (res.data?.list || []).map((item) => ({
        id: item.id,
        title: item.title || item.type || '系统消息',
        content: item.content || item.title || '暂无消息内容',
        time: item.created_at,
        read: item.is_read === 1 || item.is_read === true,
      }))
    }
    await loadUnreadCount()
  } catch (e) {
    ElMessage.error('加载消息失败')
  }
}

async function handleMessageClick(msg) {
  if (!msg.read) {
    try {
      const res = await adminApi.markMessageRead(msg.id)
      if (res.code === 0) {
        msg.read = true
        unreadCount.value = Math.max(0, unreadCount.value - 1)
      }
    } catch (e) {}
  }
  router.push('/messages')
}

async function markAllMessagesRead() {
  try {
    const res = await adminApi.markAllRead()
    if (res.code === 0) {
      messages.value = messages.value.map((item) => ({ ...item, read: true }))
      unreadCount.value = 0
      ElMessage.success('消息已全部标记为已读')
    }
  } catch (e) {
    ElMessage.error('操作失败')
  }
}

function closeTab(path) {
  tabsStore.removeTab(path)
  if (route.path === path) {
    const fallback = tabsStore.tabList.at(-1)?.path || '/dashboard'
    router.push(fallback)
  }
}

function doSearch() {
  if (searchResults.value.length) goToTab(searchResults.value[0].path)
}

function goToTab(path) {
  searchVisible.value = false
  searchKeyword.value = ''
  if (path) router.push(path)
}

function toggleFullscreen() {
  if (!document.fullscreenElement) document.documentElement.requestFullscreen()
  else document.exitFullscreen()
}

function handleLogout() {
  adminStore.logout()
  router.push('/login')
}

watch(() => route.path, () => {
  syncActiveTabIntoView()
}, { immediate: true })

watch(() => tabsStore.tabList.length, () => {
  syncActiveTabIntoView()
})

onMounted(() => {
  loadUnreadCount()
  unreadTimer = setInterval(loadUnreadCount, 60000)
  syncActiveTabIntoView()

  fullscreenHandler = () => {
    isFullscreen.value = !!document.fullscreenElement
  }
  keydownHandler = (e) => {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault()
      searchVisible.value = true
    }
  }

  document.addEventListener('fullscreenchange', fullscreenHandler)
  document.addEventListener('keydown', keydownHandler)
})

onBeforeUnmount(() => {
  if (unreadTimer) clearInterval(unreadTimer)
  if (fullscreenHandler) document.removeEventListener('fullscreenchange', fullscreenHandler)
  if (keydownHandler) document.removeEventListener('keydown', keydownHandler)
})
</script>

<style scoped lang="scss">
.admin-header {
  min-height: 68px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  padding: 10px 14px;
  margin-bottom: 8px;
  background: var(--el-bg-color-overlay);
  border: 1px solid var(--el-border-color-light);
  border-radius: var(--layout-radius, 18px);
  box-shadow: var(--shadow-soft);
}

.header-left,
.header-right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.header-left {
  min-width: 0;
  flex: 1;
}

.top-nav {
  display: flex;
  align-items: center;
  gap: 2px;
  min-width: 0;
  overflow-x: auto;
  scrollbar-width: none;
}

.top-nav::-webkit-scrollbar {
  height: 0;
}

.top-nav__item {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 42px;
  padding: 0 16px;
  border-bottom: 2px solid transparent;
  color: var(--el-text-color-regular);
  cursor: pointer;
}

.top-nav__item.active {
  color: var(--el-color-primary);
  border-bottom-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
}

.top-nav__arrow {
  font-size: 12px;
}

.tab-track {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 10px;
  overflow: hidden;
}

.tab-list {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
  flex: 1;
  overflow-x: auto;
  padding: 2px 0;
  scrollbar-width: none;
}

.tab-list::-webkit-scrollbar {
  height: 0;
}

.tab-chip {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 38px;
  padding: 0 12px 0 14px;
  border: 1px solid var(--el-border-color-light);
  border-radius: 12px;
  background: var(--el-fill-color-blank);
  color: var(--el-text-color-regular);
  cursor: pointer;
}

.tab-chip.active {
  color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
  border-color: var(--el-color-primary-light-7);
}

.tab-chip__text {
  max-width: 128px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 14px;
}

.tab-chip__close {
  width: 16px;
  height: 16px;
  border: none;
  background: transparent;
  color: inherit;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.tool-btn {
  width: 38px;
  height: 38px;
  border: 1px solid var(--el-border-color-light);
  border-radius: 12px;
  background: var(--el-fill-color-blank);
  color: var(--el-text-color-regular);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.nav-btn {
  flex-shrink: 0;
}

.theme-switch {
  --el-switch-on-color: var(--el-color-primary);
  --el-switch-off-color: var(--el-border-color);
}

.notif-badge {
  :deep(.el-badge__content) {
    top: 5px;
    right: 5px;
    min-width: 18px;
    height: 18px;
    line-height: 18px;
    font-size: 11px;
  }
}

.user-card {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 180px;
  padding: 7px 12px 7px 8px;
  border: 1px solid var(--el-border-color-light);
  border-radius: 14px;
  background: var(--el-fill-color-blank);
  cursor: pointer;
}

.user-avatar {
  background: var(--el-color-primary) !important;
}

.user-copy {
  display: flex;
  flex-direction: column;
  min-width: 0;
  flex: 1;
}

.user-name {
  font-size: 15px;
  line-height: 1.2;
  color: var(--el-text-color-primary);
}

.user-role {
  font-size: 12px;
  line-height: 1.2;
  color: var(--el-text-color-secondary);
  margin-top: 2px;
}

.user-arrow {
  color: var(--el-text-color-secondary);
}

.search-results {
  margin-top: 14px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 360px;
  overflow: auto;
}

.search-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border-radius: 14px;
  cursor: pointer;
  color: var(--el-text-color-regular);
  border: 1px solid transparent;
}

.search-item:hover {
  background: var(--el-color-primary-light-9);
  border-color: var(--el-color-primary-light-7);
  color: var(--el-color-primary);
}

.search-item-icon {
  width: 34px;
  height: 34px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
  background: var(--el-fill-color-light);
}

.search-item-copy {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.search-item-copy span {
  font-size: 14px;
  font-weight: 600;
}

.search-item-copy small {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.message-panel {
  padding: 4px 2px 0;
}

.message-panel__head,
.message-panel__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.message-panel__head {
  padding: 4px 8px 12px;
  border-bottom: 1px solid var(--el-border-color-lighter);
  margin-bottom: 8px;
}

.message-panel__head strong {
  display: block;
  font-size: 15px;
  color: var(--el-text-color-primary);
}

.message-panel__head span {
  display: block;
  margin-top: 2px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.message-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 360px;
  overflow: auto;
  padding: 4px 4px 0;
}

.message-item {
  width: 100%;
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px;
  border: 1px solid transparent;
  border-radius: 14px;
  background: var(--el-fill-color-blank);
  cursor: pointer;
  text-align: left;
}

.message-item:hover,
.message-item.unread {
  background: var(--el-color-primary-light-9);
  border-color: var(--el-color-primary-light-8);
}

.message-copy {
  flex: 1;
  min-width: 0;
}

.message-copy strong {
  display: block;
  font-size: 14px;
  line-height: 1.4;
  color: var(--el-text-color-primary);
  margin-bottom: 4px;
}

.message-copy p {
  font-size: 13px;
  line-height: 1.55;
  color: var(--el-text-color-regular);
  margin-bottom: 4px;
}

.message-copy small {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.message-panel__foot {
  padding: 10px 8px 4px;
  border-top: 1px solid var(--el-border-color-lighter);
  margin-top: 8px;
  justify-content: center;
}

.layout-settings {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.setting-section {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.section-title {
  position: relative;
  text-align: center;
  font-size: 16px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.section-title::before,
.section-title::after {
  content: '';
  position: absolute;
  top: 50%;
  width: 30%;
  height: 1px;
  background: var(--el-border-color-light);
}

.section-title::before {
  left: 0;
}

.section-title::after {
  right: 0;
}

.layout-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.layout-card {
  height: 102px;
  border: 1px solid var(--el-border-color-light);
  border-radius: 8px;
  background: var(--el-fill-color-blank);
  cursor: pointer;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.layout-card.active {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
}

.layout-card strong {
  font-size: 14px;
  color: var(--el-color-primary);
  font-weight: 500;
}

.layout-preview {
  width: 84px;
  height: 44px;
  border-radius: 4px;
  background: linear-gradient(180deg, #eef3fb 14%, #dde7f6 14%, #dde7f6 28%, #f6f8fc 28%);
  position: relative;
  overflow: hidden;
}

.layout-preview::before,
.layout-preview::after {
  content: '';
  position: absolute;
  background: #d4dceb;
}

.preview-default::before {
  left: 8px;
  top: 6px;
  width: 18px;
  height: 32px;
}

.preview-classic::before {
  left: 0;
  top: 0;
  width: 100%;
  height: 12px;
}

.preview-compact::before {
  left: 10px;
  top: 8px;
  width: 64px;
  height: 24px;
}

.preview-split::before {
  left: 8px;
  top: 6px;
  width: 18px;
  height: 32px;
}

.preview-split::after {
  right: 8px;
  top: 6px;
  width: 18px;
  height: 32px;
}

.setting-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  font-size: 14px;
  color: var(--el-text-color-regular);
}

.transition-row {
  align-items: flex-start;
}

.width-row {
  align-items: center;
}

.width-control {
  display: flex;
  align-items: center;
  gap: 8px;
}

.unit {
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.settings-footer {
  padding-top: 4px;
}

.reset-btn {
  width: 100%;
}

@media (max-width: 992px) {
  .admin-header {
    padding: 10px 12px;
  }

  .user-card {
    min-width: auto;
  }

  .user-role {
    display: none;
  }
}

@media (max-width: 768px) {
  .admin-header {
    flex-direction: column;
    align-items: stretch;
  }

  .header-right {
    justify-content: flex-end;
  }

  .tab-chip__text {
    max-width: 96px;
  }

  .user-name {
    display: none;
  }
}
</style>
