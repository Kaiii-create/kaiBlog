<template>
  <header class="admin-header">
    <div class="header-left">
      <button
        type="button"
        class="tool-btn"
        @click="themeStore.toggleSidebar()"
        :title="themeStore.sidebarCollapsed ? '展开侧栏' : '折叠侧栏'"
      >
        <el-icon :size="16">
          <Expand v-if="themeStore.sidebarCollapsed" />
          <Fold v-else />
        </el-icon>
      </button>

      <div v-if="themeStore.layoutMode === 'default'" class="tab-track">
        <button
          v-if="tabsStore.tabList.length > 4"
          type="button"
          class="tool-btn nav-btn"
          @click="scrollTabs('left')"
          title="向左滚动标签"
        >
          <el-icon :size="13"><ArrowLeft /></el-icon>
        </button>

        <div ref="tabListRef" class="tab-list">
          <div
            v-for="tab in tabsStore.tabList"
            :key="tab.path"
            class="tab-chip"
            :class="{ active: isTabActive(tab.path) }"
            :data-path="tab.path"
            @click="goToTab(tab.path)"
            @auxclick.middle.prevent="tab.closable && closeTab(tab.path)"
            @contextmenu.prevent="openContextMenu($event, tab)"
          >
            <span class="tab-chip__dot" v-if="isTabActive(tab.path)" />
            <span class="tab-chip__text">{{ tab.title }}</span>
            <button
              v-if="tab.closable"
              type="button"
              class="tab-chip__close"
              title="关闭标签"
              @click.stop="closeTab(tab.path)"
            >
              <el-icon :size="11"><Close /></el-icon>
            </button>
          </div>
        </div>

        <button
          v-if="tabsStore.tabList.length > 4"
          type="button"
          class="tool-btn nav-btn"
          @click="scrollTabs('right')"
          title="向右滚动标签"
        >
          <el-icon :size="13"><ArrowRight /></el-icon>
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
      <button type="button" class="search-trigger" @click="openSearch" title="快速跳转 (Ctrl + K)">
        <el-icon :size="14"><Search /></el-icon>
        <span class="search-trigger__label">快速搜索</span>
        <kbd class="search-trigger__kbd">Ctrl K</kbd>
      </button>

      <button
        type="button"
        class="tool-btn"
        @click="themeStore.toggleTheme()"
        :title="themeStore.isDark ? '切换浅色模式' : '切换暗黑模式'"
      >
        <el-icon :size="15">
          <Sunny v-if="themeStore.isDark" />
          <Moon v-else />
        </el-icon>
      </button>

      <button type="button" class="tool-btn hide-sm" @click="toggleFullscreen" :title="isFullscreen ? '退出全屏' : '全屏'">
        <el-icon :size="15"><FullScreen v-if="!isFullscreen" /><Close v-else /></el-icon>
      </button>

      <el-popover placement="bottom-end" :width="340" trigger="click" @before-enter="openMessagePanel">
        <template #reference>
          <el-badge :value="unreadCount" :hidden="unreadCount === 0" class="notif-badge">
            <button type="button" class="tool-btn" title="消息通知">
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
            <el-button text type="primary" size="small" @click="markAllMessagesRead" :disabled="!unreadCount">
              全部已读
            </el-button>
          </div>

          <div v-if="messages.length" class="message-list">
            <button
              v-for="msg in messages"
              :key="msg.id"
              type="button"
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

          <el-empty v-else description="暂无消息" :image-size="52" />

          <div class="message-panel__foot">
            <el-button text type="primary" size="small" @click="router.push('/messages')">进入消息中心</el-button>
          </div>
        </div>
      </el-popover>

      <button type="button" class="tool-btn" @click="settingsVisible = true" title="外观与布局设置">
        <el-icon :size="15"><Setting /></el-icon>
      </button>

      <el-dropdown trigger="click">
        <span class="user-card">
          <el-avatar :size="30" icon="UserFilled" class="user-avatar" />
          <span class="user-copy">
            <strong class="user-name">{{ adminStore.nickname || '管理员' }}</strong>
            <span class="user-role">{{ adminStore.isSuperAdmin ? '超级管理员' : '平台账号' }}</span>
          </span>
          <el-icon :size="12" class="user-arrow"><ArrowDown /></el-icon>
        </span>
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item @click="router.push('/settings')">
              <el-icon><Setting /></el-icon>
              系统配置
            </el-dropdown-item>
            <el-dropdown-item divided @click="handleLogout">
              <el-icon><SwitchButton /></el-icon>
              退出登录
            </el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </div>

    <!-- 右键标签菜单 -->
    <teleport to="body">
      <div
        v-if="contextMenu.visible"
        class="tab-context-menu"
        :style="{ left: contextMenu.x + 'px', top: contextMenu.y + 'px' }"
        @click.stop
        @contextmenu.prevent
      >
        <button
          type="button"
          class="ctx-item"
          :disabled="contextMenu.tab?.closable === false"
          @click="ctxCloseCurrent"
        >
          关闭当前
        </button>
        <button type="button" class="ctx-item" @click="ctxCloseOthers">关闭其他</button>
        <button type="button" class="ctx-item" @click="ctxCloseRight">关闭右侧</button>
        <button type="button" class="ctx-item" @click="ctxCloseAll">关闭全部</button>
      </div>
      <div v-if="contextMenu.visible" class="ctx-overlay" @click="closeContextMenu" />
    </teleport>

    <!-- Ctrl+K 命令面板 -->
    <el-dialog
      v-model="searchVisible"
      title="快速跳转与操作"
      width="520px"
      top="12vh"
      append-to-body
      @opened="focusSearchInput"
    >
      <el-input
        ref="searchInputRef"
        v-model="searchKeyword"
        placeholder="输入菜单名称、路径，或快捷操作（如：发布文章、暗黑模式）..."
        size="large"
        clearable
        @keyup.enter="doSearch"
      >
        <template #prefix><el-icon><Search /></el-icon></template>
      </el-input>

      <div class="search-results">
        <div v-if="!searchKeyword" class="search-group-title">常用快捷操作</div>
        <div
          v-for="item in displaySearchItems"
          :key="item.key"
          class="search-item"
          @click="runSearchItem(item)"
        >
          <div class="search-item-icon">
            <el-icon :size="15"><component :is="item.icon" /></el-icon>
          </div>
          <div class="search-item-copy">
            <span>{{ item.title }}</span>
            <small>{{ item.subtitle }}</small>
          </div>
          <span class="search-item-tag">{{ item.kind }}</span>
        </div>
        <el-empty v-if="searchKeyword && !displaySearchItems.length" description="没有匹配的菜单或操作" :image-size="44" />
      </div>
    </el-dialog>

    <!-- 外观与布局设置抽屉 -->
    <el-drawer v-model="settingsVisible" title="工作台外观与布局" size="340px" append-to-body>
      <div class="layout-settings">
        <section class="setting-section">
          <div class="section-title">导航布局</div>
          <div class="layout-grid">
            <button
              v-for="item in layoutOptions"
              :key="item.value"
              type="button"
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
          <div class="section-title">视觉与密度</div>

          <div class="setting-row">
            <span>暗黑模式</span>
            <el-switch v-model="themeStore.themeMode" inline-prompt :active-icon="Moon" :inactive-icon="Sunny" />
          </div>

          <div class="setting-row">
            <span>侧边栏风格</span>
            <el-segmented
              :model-value="themeStore.sidebarTheme"
              :options="[
                { label: '浅色', value: 'light' },
                { label: '深海', value: 'dark' },
              ]"
              size="small"
              @update:model-value="themeStore.updateLayoutSettings({ sidebarTheme: $event })"
            />
          </div>

          <div class="setting-row">
            <span>表格与界面密度</span>
            <el-segmented
              :model-value="themeStore.density"
              :options="[
                { label: '舒适', value: 'comfortable' },
                { label: '紧凑', value: 'compact' },
              ]"
              size="small"
              @update:model-value="themeStore.updateLayoutSettings({ density: $event })"
            />
          </div>

          <div class="setting-row">
            <span>页面切换动效</span>
            <el-select
              :model-value="themeStore.pageTransition"
              size="small"
              style="width: 120px"
              @update:model-value="themeStore.updateLayoutSettings({ pageTransition: $event })"
            >
              <el-option label="渐隐" value="fade" />
              <el-option label="右滑" value="slide-right" />
              <el-option label="缩放" value="zoom-in" />
            </el-select>
          </div>
        </section>

        <section class="setting-section">
          <div class="section-title">侧边栏细节</div>

          <div class="setting-row">
            <span>显示品牌 LOGO 栏</span>
            <el-switch
              :model-value="themeStore.showSidebarHeader"
              @update:model-value="themeStore.updateLayoutSettings({ showSidebarHeader: $event })"
            />
          </div>

          <div class="setting-row">
            <span>侧边栏展开宽度</span>
            <div class="width-control">
              <el-input-number
                :model-value="themeStore.sidebarWidth"
                :min="200"
                :max="280"
                :step="8"
                size="small"
                controls-position="right"
                style="width: 100px"
                @update:model-value="themeStore.updateLayoutSettings({ sidebarWidth: $event })"
              />
              <span class="unit">px</span>
            </div>
          </div>
        </section>

        <div class="settings-footer">
          <el-button class="reset-btn" @click="themeStore.resetLayoutSettings()">恢复默认设置</el-button>
        </div>
      </div>
    </el-drawer>
  </header>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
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
  EditPen,
  Notebook,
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
const searchInputRef = ref(null)
const isFullscreen = ref(false)
const messages = ref([])
const unreadCount = ref(0)
const tabListRef = ref(null)

const contextMenu = reactive({ visible: false, x: 0, y: 0, tab: null })

const layoutOptions = [
  { label: '默认侧栏', value: 'default' },
  { label: '顶部导航', value: 'classic' },
  { label: '单栏精简', value: 'compact' },
  { label: '双栏分栏', value: 'split' },
]

const dynamicMenus = computed(() => adminStore.menus)

function normalizePath(path) {
  if (!path) return '/dashboard'
  if (path.startsWith('/admin/')) return path.slice(6)
  return path
}

function isTabActive(path) {
  return normalizePath(route.path) === normalizePath(path)
}

const quickCommands = computed(() => [
  {
    key: 'cmd:article-create',
    title: '发布新文章',
    subtitle: '/articles/create',
    kind: '快捷操作',
    icon: EditPen,
    action: () => router.push('/articles/create'),
  },
  {
    key: 'cmd:tutorial-create',
    title: '新建教程',
    subtitle: '/tutorials/create',
    kind: '快捷操作',
    icon: Notebook,
    action: () => router.push('/tutorials/create'),
  },
  {
    key: 'cmd:toggle-dark',
    title: themeStore.isDark ? '切换为浅色模式' : '切换为暗黑模式',
    subtitle: '立即切换全局主题外观',
    kind: '主题',
    icon: themeStore.isDark ? Sunny : Moon,
    action: () => themeStore.toggleTheme(),
  },
  {
    key: 'cmd:toggle-density',
    title: themeStore.density === 'compact' ? '切换为舒适密度' : '切换为紧凑密度',
    subtitle: '调整表格行高与卡片间距',
    kind: '布局',
    icon: Setting,
    action: () =>
      themeStore.updateLayoutSettings({
        density: themeStore.density === 'compact' ? 'comfortable' : 'compact',
      }),
  },
])

const flattenedMenus = computed(() => {
  const list = []
  const walk = (menus, parentTitle = '') => {
    ;(menus || []).forEach((item) => {
      if (item.route_path) {
        list.push({
          key: `menu:${item.route_path}`,
          path: item.route_path,
          title: item.name,
          subtitle: parentTitle ? `${parentTitle} · ${item.route_path}` : item.route_path,
          kind: '页面',
          icon: getIcon(item.icon),
          action: () => router.push(item.route_path),
        })
      }
      if (item.children?.length) walk(item.children, item.name)
    })
  }
  walk(dynamicMenus.value)
  return list
})

const displaySearchItems = computed(() => {
  const keyword = searchKeyword.value.trim().toLowerCase()
  if (!keyword) return quickCommands.value
  const pool = [...quickCommands.value, ...flattenedMenus.value]
  return pool.filter((item) =>
    [item.title, item.subtitle, item.kind].filter(Boolean).some((text) => text.toLowerCase().includes(keyword))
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
  const curr = normalizePath(route.path)
  if (menu.route_path && normalizePath(menu.route_path) === curr) return true
  return !!menu.children?.some((child) => normalizePath(child.route_path) === curr)
}

function handleTopMenuClick(menu) {
  if (menu.children?.length) {
    router.push(menu.children[0].route_path)
    return
  }
  if (menu.route_path) router.push(menu.route_path)
}

function syncActiveTabIntoView() {
  nextTick(() => {
    const wrap = tabListRef.value
    if (!wrap) return
    const active = wrap.querySelector('.tab-chip.active')
    if (!active) return

    const chipLeft = active.offsetLeft
    const chipRight = chipLeft + active.offsetWidth
    const viewLeft = wrap.scrollLeft
    const viewRight = viewLeft + wrap.clientWidth

    if (chipRight > viewRight) {
      wrap.scrollTo({ left: chipRight - wrap.clientWidth + 12, behavior: 'smooth' })
    } else if (chipLeft < viewLeft) {
      wrap.scrollTo({ left: Math.max(chipLeft - 12, 0), behavior: 'smooth' })
    }
  })
}

function scrollTabs(direction) {
  const wrap = tabListRef.value
  if (!wrap) return
  const distance = Math.max(200, Math.floor(wrap.clientWidth * 0.6))
  const nextLeft = direction === 'left'
    ? Math.max(0, wrap.scrollLeft - distance)
    : wrap.scrollLeft + distance
  wrap.scrollTo({ left: nextLeft, behavior: 'smooth' })
}

function openContextMenu(e, tab) {
  contextMenu.x = Math.min(e.clientX, window.innerWidth - 160)
  contextMenu.y = Math.min(e.clientY, window.innerHeight - 170)
  contextMenu.tab = tab
  contextMenu.visible = true
}

function closeContextMenu() {
  contextMenu.visible = false
  contextMenu.tab = null
}

function ctxCloseCurrent() {
  if (contextMenu.tab?.closable !== false) {
    closeTab(contextMenu.tab.path)
  }
  closeContextMenu()
}

function ctxCloseOthers() {
  if (contextMenu.tab) {
    tabsStore.closeOther(contextMenu.tab.path)
    if (!isTabActive(contextMenu.tab.path)) {
      router.push(contextMenu.tab.path)
    }
  }
  closeContextMenu()
}

function ctxCloseRight() {
  if (contextMenu.tab) {
    const fallback = tabsStore.closeRight(contextMenu.tab.path)
    if (fallback) router.push(fallback)
  }
  closeContextMenu()
}

function ctxCloseAll() {
  const fallback = tabsStore.closeAll()
  if (fallback && !isTabActive(fallback)) {
    router.push(fallback)
  }
  closeContextMenu()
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
  const nextPath = tabsStore.removeTab(path)
  if (nextPath) {
    router.push(nextPath)
  }
}

function openSearch() {
  searchVisible.value = true
}

function focusSearchInput() {
  searchInputRef.value?.focus?.()
}

function doSearch() {
  if (displaySearchItems.value.length) {
    runSearchItem(displaySearchItems.value[0])
  }
}

function runSearchItem(item) {
  searchVisible.value = false
  searchKeyword.value = ''
  item.action?.()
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
  height: var(--admin-header-height, 54px);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 0 16px;
  background: var(--color-bg-header);
  border-bottom: 1px solid var(--shell-border);
  backdrop-filter: blur(12px);
  flex-shrink: 0;
  z-index: 90;
}

.header-left,
.header-right {
  display: flex;
  align-items: center;
  gap: 8px;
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
  gap: 6px;
  height: 36px;
  padding: 0 12px;
  border-radius: 8px;
  color: var(--color-text-secondary);
  font-size: 13.5px;
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    background: var(--el-fill-color-light);
    color: var(--color-text);
  }
}

.top-nav__item.active {
  color: var(--color-primary);
  background: var(--color-primary-bg);
  font-weight: 600;
}

.top-nav__arrow {
  font-size: 12px;
}

.tab-track {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 6px;
  overflow: hidden;
}

.tab-list {
  display: flex;
  align-items: center;
  gap: 6px;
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
  gap: 6px;
  height: 32px;
  padding: 0 10px;
  border: 1px solid transparent;
  border-radius: 8px;
  background: transparent;
  color: var(--color-text-secondary);
  cursor: pointer;
  transition: all 0.14s ease;

  &:hover {
    background: var(--el-fill-color-light);
    color: var(--color-text);
  }
}

.tab-chip.active {
  color: var(--color-primary);
  background: var(--color-primary-bg);
  border-color: var(--el-color-primary-light-7);
  font-weight: 600;
}

.tab-chip__dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--color-primary);
  flex-shrink: 0;
}

.tab-chip__text {
  max-width: 120px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 13px;
}

.tab-chip__close {
  width: 16px;
  height: 16px;
  border: none;
  border-radius: 4px;
  background: transparent;
  color: inherit;
  opacity: 0.65;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;

  &:hover {
    opacity: 1;
    background: rgba(148, 163, 184, 0.22);
  }
}

.search-trigger {
  height: 34px;
  padding: 0 10px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
  background: var(--color-bg-soft);
  color: var(--color-text-secondary);
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    border-color: var(--color-primary-light);
    color: var(--color-text);
  }
}

.search-trigger__kbd {
  font-family: inherit;
  font-size: 11px;
  padding: 1px 5px;
  border-radius: 4px;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  color: var(--color-text-muted);
}

.tool-btn {
  width: 34px;
  height: 34px;
  border: 1px solid transparent;
  border-radius: 8px;
  background: transparent;
  color: var(--color-text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    background: var(--el-fill-color-light);
    color: var(--color-text);
    border-color: var(--color-border-light);
  }
}

.nav-btn {
  width: 28px;
  height: 28px;
  flex-shrink: 0;
}

.notif-badge {
  :deep(.el-badge__content) {
    top: 4px;
    right: 4px;
    min-width: 16px;
    height: 16px;
    line-height: 16px;
    font-size: 10px;
    padding: 0 4px;
  }
}

.user-card {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 4px 10px 4px 6px;
  border: 1px solid var(--color-border-light);
  border-radius: 10px;
  background: var(--color-bg-soft);
  cursor: pointer;
  transition: border-color 0.15s ease;

  &:hover {
    border-color: var(--color-primary-light);
  }
}

.user-avatar {
  background: var(--gradient-primary) !important;
}

.user-copy {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.user-name {
  font-size: 13px;
  font-weight: 600;
  line-height: 1.2;
  color: var(--color-text);
}

.user-role {
  font-size: 11px;
  line-height: 1.2;
  color: var(--color-text-muted);
  margin-top: 1px;
}

.user-arrow {
  color: var(--color-text-muted);
}

.search-results {
  margin-top: 12px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  max-height: 360px;
  overflow: auto;
}

.search-group-title {
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-muted);
  padding: 4px 6px 6px;
}

.search-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 10px;
  cursor: pointer;
  color: var(--color-text);
  border: 1px solid transparent;
  transition: all 0.12s ease;

  &:hover {
    background: var(--color-primary-bg);
    border-color: var(--el-color-primary-light-7);
    color: var(--color-primary);
  }
}

.search-item-icon {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  background: var(--color-bg-soft);
  flex-shrink: 0;
}

.search-item-copy {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 2px;

  span {
    font-size: 13.5px;
    font-weight: 600;
  }

  small {
    font-size: 12px;
    color: var(--color-text-muted);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}

.search-item-tag {
  font-size: 11px;
  padding: 2px 7px;
  border-radius: 6px;
  background: var(--color-bg-soft);
  color: var(--color-text-secondary);
  flex-shrink: 0;
}

.message-panel {
  padding: 2px;
}

.message-panel__head,
.message-panel__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.message-panel__head {
  padding: 2px 6px 10px;
  border-bottom: 1px solid var(--color-border-light);
  margin-bottom: 6px;

  strong {
    display: block;
    font-size: 14px;
    color: var(--color-text);
  }

  span {
    display: block;
    margin-top: 2px;
    font-size: 12px;
    color: var(--color-text-muted);
  }
}

.message-list {
  display: flex;
  flex-direction: column;
  gap: 6px;
  max-height: 320px;
  overflow: auto;
}

.message-item {
  width: 100%;
  display: flex;
  align-items: flex-start;
  padding: 10px;
  border: 1px solid transparent;
  border-radius: 10px;
  background: transparent;
  cursor: pointer;
  text-align: left;
  transition: background-color 0.14s ease;

  &:hover,
  &.unread {
    background: var(--color-primary-bg);
    border-color: var(--el-color-primary-light-8);
  }
}

.message-copy {
  flex: 1;
  min-width: 0;

  strong {
    display: block;
    font-size: 13px;
    color: var(--color-text);
    margin-bottom: 3px;
  }

  p {
    font-size: 12.5px;
    line-height: 1.5;
    color: var(--color-text-secondary);
    margin-bottom: 3px;
  }

  small {
    font-size: 11px;
    color: var(--color-text-muted);
  }
}

.message-panel__foot {
  padding: 8px 4px 2px;
  border-top: 1px solid var(--color-border-light);
  margin-top: 6px;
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
  gap: 12px;
}

.section-title {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--color-text-muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  padding-bottom: 6px;
  border-bottom: 1px solid var(--color-border-light);
}

.layout-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.layout-card {
  height: 88px;
  border: 1px solid var(--color-border);
  border-radius: 10px;
  background: var(--color-bg-soft);
  cursor: pointer;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: all 0.15s ease;

  &:hover {
    border-color: var(--color-primary-light);
  }

  &.active {
    border-color: var(--color-primary);
    background: var(--color-primary-bg);
  }

  strong {
    font-size: 12.5px;
    color: var(--color-text);
    font-weight: 600;
  }
}

.layout-preview {
  width: 72px;
  height: 38px;
  border-radius: 5px;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  position: relative;
  overflow: hidden;
}

.layout-preview::before,
.layout-preview::after {
  content: '';
  position: absolute;
  background: var(--color-primary-light);
  opacity: 0.45;
}

.preview-default::before {
  left: 0;
  top: 0;
  width: 18px;
  height: 100%;
}

.preview-classic::before {
  left: 0;
  top: 0;
  width: 100%;
  height: 11px;
}

.preview-compact::before {
  left: 0;
  top: 0;
  width: 12px;
  height: 100%;
}

.preview-split::before {
  left: 0;
  top: 0;
  width: 10px;
  height: 100%;
}

.preview-split::after {
  left: 12px;
  top: 0;
  width: 14px;
  height: 100%;
  opacity: 0.25;
}

.setting-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  font-size: 13.5px;
  color: var(--color-text);
}

.width-control {
  display: flex;
  align-items: center;
  gap: 6px;
}

.unit {
  color: var(--color-text-muted);
  font-size: 12px;
}

.settings-footer {
  padding-top: 6px;
}

.reset-btn {
  width: 100%;
}

@media (max-width: 992px) {
  .search-trigger__label,
  .search-trigger__kbd,
  .user-role {
    display: none;
  }

  .search-trigger {
    width: 34px;
    padding: 0;
    justify-content: center;
  }
}

@media (max-width: 768px) {
  .admin-header {
    padding: 0 10px;
  }

  .hide-sm,
  .user-copy,
  .user-arrow {
    display: none;
  }

  .user-card {
    padding: 2px;
    border-radius: 999px;
  }

  .tab-chip__text {
    max-width: 84px;
  }
}
</style>

<style lang="scss">
.tab-context-menu {
  position: fixed;
  z-index: 9999;
  background: var(--color-bg-card);
  border: 1px solid var(--shell-border);
  border-radius: 10px;
  box-shadow: var(--shadow-dropdown);
  padding: 5px;
  min-width: 132px;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.tab-context-menu .ctx-item {
  width: 100%;
  border: none;
  background: transparent;
  text-align: left;
  padding: 7px 12px;
  font-size: 13px;
  border-radius: 6px;
  cursor: pointer;
  color: var(--color-text);
  transition: background-color 0.12s ease, color 0.12s ease;

  &:hover:not(:disabled) {
    background: var(--color-primary-bg);
    color: var(--color-primary);
  }

  &:disabled {
    opacity: 0.4;
    cursor: not-allowed;
  }
}

.ctx-overlay {
  position: fixed;
  inset: 0;
  z-index: 9998;
}
</style>
