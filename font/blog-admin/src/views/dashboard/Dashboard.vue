<template>
  <div class="dashboard-page">
    <el-card shadow="never" class="welcome-card">
      <div class="welcome-main">
        <div>
          <div class="welcome-kicker">控制台</div>
          <h1 class="welcome-title">欢迎回来，{{ adminStore.nickname || '管理员' }}</h1>
          <p class="welcome-subtitle">今天是 {{ currentDate }}，当前时间 {{ currentTime }}</p>
        </div>

        <div class="welcome-meta">
          <div class="meta-item">
            <span class="meta-label">系统状态</span>
            <span class="meta-value status-ok">正常运行</span>
          </div>
          <div class="meta-item">
            <span class="meta-label">管理员数量</span>
            <span class="meta-value">{{ dashboard.admin_count || 0 }}</span>
          </div>
          <div class="meta-item">
            <span class="meta-label">栏目数量</span>
            <span class="meta-value">{{ dashboard.category_count || 0 }}</span>
          </div>
        </div>
      </div>
    </el-card>

    <div class="stat-grid">
      <el-card
        v-for="item in primaryStats"
        :key="item.label"
        shadow="never"
        class="stat-card"
      >
        <div class="stat-head">
          <div class="stat-icon" :style="{ background: item.bgColor, color: item.color }">
            <el-icon :size="20"><component :is="item.icon" /></el-icon>
          </div>
          <span class="stat-label">{{ item.label }}</span>
        </div>
        <div class="stat-value">{{ item.value }}</div>
      </el-card>
    </div>

    <div class="secondary-grid">
      <el-card
        v-for="item in secondaryStats"
        :key="item.label"
        shadow="never"
        class="mini-card"
      >
        <div class="mini-label">{{ item.label }}</div>
        <div class="mini-value">{{ item.value }}</div>
      </el-card>
    </div>

    <div class="content-grid">
      <el-card shadow="never" class="panel-card">
        <template #header>
          <div class="panel-header">
            <span>最近文章</span>
            <el-button text type="primary" @click="$router.push('/admin/articles')">查看全部</el-button>
          </div>
        </template>

        <el-table
          :data="dashboard.recent_articles"
          size="small"
          border
          empty-text="暂无文章数据"
        >
          <el-table-column prop="title" label="标题" min-width="220" show-overflow-tooltip />
          <el-table-column prop="view_count" label="浏览量" width="90" align="center" />
          <el-table-column label="状态" width="90" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.status) === 1 ? 'success' : 'warning'" size="small" effect="plain">
                {{ Number(row.status) === 1 ? '已发布' : '草稿' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="发布时间" width="120" align="center">
            <template #default="{ row }">
              {{ formatDate(row.published_at || row.created_at) }}
            </template>
          </el-table-column>
        </el-table>
      </el-card>

      <el-card shadow="never" class="panel-card">
        <template #header>
          <div class="panel-header">
            <span>最新评论</span>
            <el-button text type="primary" @click="$router.push('/admin/comments')">查看全部</el-button>
          </div>
        </template>

        <div class="comment-list" v-if="dashboard.recent_comments.length">
          <div
            v-for="item in dashboard.recent_comments"
            :key="item.id"
            class="comment-item"
          >
            <div class="comment-avatar">
              {{ (item.user?.nickname || item.user?.username || 'U').slice(0, 1).toUpperCase() }}
            </div>
            <div class="comment-body">
              <div class="comment-user">{{ item.user?.nickname || item.user?.username || '匿名用户' }}</div>
              <div class="comment-content">{{ item.content }}</div>
              <div class="comment-time">{{ formatDateTime(item.created_at) }}</div>
            </div>
          </div>
        </div>
        <el-empty v-else description="暂无评论数据" :image-size="68" />
      </el-card>
    </div>

    <el-card shadow="never" class="quick-card">
      <template #header>
        <div class="panel-header">
          <span>快捷操作</span>
        </div>
      </template>

      <div class="quick-grid">
        <div class="quick-item" @click="$router.push('/admin/articles/create')">
          <el-icon :size="20"><EditPen /></el-icon>
          <span>发布文章</span>
        </div>
        <div class="quick-item" @click="$router.push('/admin/tutorials/create')">
          <el-icon :size="20"><Notebook /></el-icon>
          <span>新建教程</span>
        </div>
        <div class="quick-item" @click="$router.push('/admin/categories')">
          <el-icon :size="20"><FolderOpened /></el-icon>
          <span>管理栏目</span>
        </div>
        <div class="quick-item" @click="$router.push('/admin/settings')">
          <el-icon :size="20"><Setting /></el-icon>
          <span>系统设置</span>
        </div>
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import {
  ChatDotSquare,
  Document,
  EditPen,
  FolderOpened,
  Notebook,
  Setting,
  User,
  View,
} from '@element-plus/icons-vue'
import { adminApi } from '../../api'
import { useAdminStore } from '../../stores/admin'

const adminStore = useAdminStore()

const dashboard = reactive({
  article_count: 0,
  category_count: 0,
  tutorial_count: 0,
  user_count: 0,
  comment_count: 0,
  admin_count: 0,
  view_count_total: 0,
  recent_articles: [],
  recent_comments: [],
})

const currentDate = new Date().toLocaleDateString('zh-CN', {
  year: 'numeric',
  month: 'long',
  day: 'numeric',
  weekday: 'long',
})
const currentTime = ref('')
let timer = null

const primaryStats = computed(() => ([
  {
    label: '文章数量',
    value: dashboard.article_count || 0,
    icon: Document,
    color: '#4f6ef7',
    bgColor: 'rgba(79, 110, 247, 0.12)',
  },
  {
    label: '教程数量',
    value: dashboard.tutorial_count || 0,
    icon: Notebook,
    color: '#06b6d4',
    bgColor: 'rgba(6, 182, 212, 0.12)',
  },
  {
    label: '会员数量',
    value: dashboard.user_count || 0,
    icon: User,
    color: '#10b981',
    bgColor: 'rgba(16, 185, 129, 0.12)',
  },
  {
    label: '评论数量',
    value: dashboard.comment_count || 0,
    icon: ChatDotSquare,
    color: '#f59e0b',
    bgColor: 'rgba(245, 158, 11, 0.12)',
  },
]))

const secondaryStats = computed(() => ([
  { label: '总浏览量', value: formatNumber(dashboard.view_count_total || 0) },
  { label: '管理员数量', value: dashboard.admin_count || 0 },
  { label: '栏目数量', value: dashboard.category_count || 0 },
]))

onMounted(async () => {
  updateClock()
  timer = setInterval(updateClock, 1000)

  try {
    const res = await adminApi.getDashboard()
    Object.assign(dashboard, res.data || {})
  } catch (error) {
    ElMessage.error(error?.message || '获取控制台数据失败')
  }
})

onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})

function updateClock() {
  currentTime.value = new Date().toLocaleTimeString('zh-CN', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  })
}

function formatNumber(value) {
  const num = Number(value || 0)
  if (num >= 10000) return `${(num / 10000).toFixed(1)}w`
  return num
}

function formatDate(value) {
  if (!value) return '-'
  return String(value).slice(0, 10)
}

function formatDateTime(value) {
  if (!value) return '-'
  return String(value).slice(0, 16).replace('T', ' ')
}
</script>

<style scoped lang="scss">
.dashboard-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.welcome-card,
.panel-card,
.quick-card,
.stat-card,
.mini-card {
  border-radius: 18px;
}

.welcome-main {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
}

.welcome-kicker {
  font-size: 13px;
  color: var(--el-color-primary);
  font-weight: 600;
  margin-bottom: 8px;
}

.welcome-title {
  margin: 0 0 8px;
  font-size: 28px;
  line-height: 1.2;
  color: var(--el-text-color-primary);
}

.welcome-subtitle {
  margin: 0;
  color: var(--el-text-color-secondary);
  font-size: 14px;
}

.welcome-meta {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.meta-item {
  min-width: 112px;
  padding: 14px 16px;
  border-radius: 14px;
  background: var(--el-fill-color-light);
}

.meta-label {
  display: block;
  font-size: 12px;
  color: var(--el-text-color-secondary);
  margin-bottom: 6px;
}

.meta-value {
  font-size: 18px;
  font-weight: 700;
  color: var(--el-text-color-primary);
}

.status-ok {
  color: var(--el-color-success);
}

.stat-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.stat-card :deep(.el-card__body),
.mini-card :deep(.el-card__body) {
  padding: 20px;
}

.stat-head {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 16px;
}

.stat-icon {
  width: 42px;
  height: 42px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
}

.stat-label {
  color: var(--el-text-color-secondary);
  font-size: 14px;
}

.stat-value {
  font-size: 30px;
  line-height: 1;
  font-weight: 700;
  color: var(--el-text-color-primary);
}

.secondary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.mini-label {
  color: var(--el-text-color-secondary);
  font-size: 13px;
  margin-bottom: 8px;
}

.mini-value {
  font-size: 24px;
  font-weight: 700;
  color: var(--el-text-color-primary);
}

.content-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
  gap: 16px;
}

.panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  font-weight: 600;
}

.comment-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.comment-item {
  display: flex;
  gap: 12px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--el-border-color-lighter);
}

.comment-item:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

.comment-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--el-color-primary-light-8);
  color: var(--el-color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  flex-shrink: 0;
}

.comment-body {
  min-width: 0;
  flex: 1;
}

.comment-user {
  font-weight: 600;
  color: var(--el-text-color-primary);
  margin-bottom: 4px;
}

.comment-content {
  color: var(--el-text-color-regular);
  font-size: 14px;
  line-height: 1.6;
  margin-bottom: 4px;
  word-break: break-all;
}

.comment-time {
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

.quick-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.quick-item {
  padding: 18px 14px;
  border-radius: 14px;
  border: 1px solid var(--el-border-color);
  background: var(--el-fill-color-blank);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  transition: 0.18s ease;
  color: var(--el-color-primary);
}

.quick-item:hover {
  border-color: var(--el-color-primary-light-5);
  background: var(--el-color-primary-light-9);
}

.quick-item span {
  color: var(--el-text-color-primary);
  font-size: 13px;
  font-weight: 500;
}

@media (max-width: 1280px) {
  .stat-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .secondary-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .content-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 900px) {
  .welcome-main {
    flex-direction: column;
  }

  .welcome-meta {
    justify-content: flex-start;
  }

  .secondary-grid,
  .quick-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .stat-grid,
  .secondary-grid,
  .quick-grid {
    grid-template-columns: 1fr;
  }

  .welcome-title {
    font-size: 24px;
  }
}
</style>
