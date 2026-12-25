<template>
  <div class="dashboard-page">
    <!-- 顶部欢迎与高频操作栏 -->
    <section class="hero-bar">
      <div class="hero-copy">
        <div class="hero-kicker">
          <span class="status-dot" />
          <span>运行正常 · {{ currentDate }} {{ currentTime }}</span>
        </div>
        <h1 class="hero-title">欢迎回来，{{ adminStore.nickname || '管理员' }}</h1>
      </div>

      <div class="hero-actions">
        <el-button type="primary" @click="router.push('/articles/create')">
          <el-icon><EditPen /></el-icon>
          发布文章
        </el-button>
        <el-button @click="router.push('/tutorials/create')">
          <el-icon><Notebook /></el-icon>
          新建教程
        </el-button>
        <el-button @click="router.push('/ai/tasks')">
          <el-icon><MagicStick /></el-icon>
          AI 任务
        </el-button>
        <el-button @click="router.push('/settings')">
          <el-icon><Setting /></el-icon>
          系统配置
        </el-button>
      </div>
    </section>

    <!-- 核心 KPI 指标卡（可点击直达对应管理页） -->
    <section class="kpi-grid">
      <button
        v-for="item in primaryStats"
        :key="item.label"
        type="button"
        class="kpi-card"
        @click="router.push(item.to)"
      >
        <div class="kpi-top">
          <span class="kpi-label">{{ item.label }}</span>
          <span class="kpi-icon" :style="{ background: item.bgColor, color: item.color }">
            <el-icon :size="18"><component :is="item.icon" /></el-icon>
          </span>
        </div>
        <div class="kpi-value">{{ item.value }}</div>
        <div class="kpi-foot">{{ item.hint }}</div>
      </button>
    </section>

    <!-- 数据可视化 + 快捷入口 -->
    <section class="analytics-grid">
      <el-card shadow="never" class="panel-card chart-card">
        <template #header>
          <div class="panel-header">
            <div class="panel-title-wrap">
              <span>热门文章浏览分布</span>
              <small>按最近文章浏览量排行</small>
            </div>
            <el-button text type="primary" size="small" @click="router.push('/articles')">文章管理</el-button>
          </div>
        </template>
        <div v-if="dashboard.recent_articles.length" ref="chartRef" class="chart-box" />
        <el-empty v-else description="暂无文章浏览数据" :image-size="64" />
      </el-card>

      <el-card shadow="never" class="panel-card summary-card">
        <template #header>
          <div class="panel-header">
            <span>站点运行概览</span>
          </div>
        </template>

        <div class="summary-metrics">
          <div class="summary-row" @click="router.push('/articles')">
            <span>累计总浏览量</span>
            <strong>{{ formatNumber(dashboard.view_count_total) }}</strong>
          </div>
          <div class="summary-row" @click="router.push('/categories')">
            <span>内容栏目总数</span>
            <strong>{{ dashboard.category_count || 0 }}</strong>
          </div>
          <div class="summary-row" @click="router.push('/admins')">
            <span>后台管理员数</span>
            <strong>{{ dashboard.admin_count || 0 }}</strong>
          </div>
        </div>

        <div class="quick-links">
          <div class="quick-links__title">常用入口</div>
          <div class="quick-links__grid">
            <button type="button" class="quick-chip" @click="router.push('/categories')">
              <el-icon><FolderOpened /></el-icon>
              <span>栏目管理</span>
            </button>
            <button type="button" class="quick-chip" @click="router.push('/comments')">
              <el-icon><ChatDotSquare /></el-icon>
              <span>评论审核</span>
            </button>
            <button type="button" class="quick-chip" @click="router.push('/uploads')">
              <el-icon><Picture /></el-icon>
              <span>文件素材</span>
            </button>
            <button type="button" class="quick-chip" @click="router.push('/system-logs')">
              <el-icon><Document /></el-icon>
              <span>系统日志</span>
            </button>
          </div>
        </div>
      </el-card>
    </section>

    <!-- 最近文章 + 最新评论 -->
    <section class="content-grid">
      <el-card shadow="never" class="panel-card">
        <template #header>
          <div class="panel-header">
            <span>最近文章</span>
            <el-button text type="primary" size="small" @click="router.push('/articles')">查看全部</el-button>
          </div>
        </template>

        <el-table
          :data="dashboard.recent_articles"
          size="small"
          empty-text="暂无文章数据"
        >
          <el-table-column label="标题" min-width="220" show-overflow-tooltip>
            <template #default="{ row }">
              <button
                type="button"
                class="table-link"
                @click="router.push(`/articles/edit/${row.id}`)"
              >
                {{ row.title }}
              </button>
            </template>
          </el-table-column>
          <el-table-column prop="view_count" label="浏览" width="80" align="center" />
          <el-table-column label="状态" width="84" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.status) === 1 ? 'success' : 'warning'" size="small" effect="light">
                {{ Number(row.status) === 1 ? '已发布' : '草稿' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="发布日期" width="110" align="center">
            <template #default="{ row }">
              <span class="muted-text">{{ formatDate(row.published_at || row.created_at) }}</span>
            </template>
          </el-table-column>
        </el-table>
      </el-card>

      <el-card shadow="never" class="panel-card">
        <template #header>
          <div class="panel-header">
            <span>最新评论</span>
            <el-button text type="primary" size="small" @click="router.push('/comments')">查看全部</el-button>
          </div>
        </template>

        <div v-if="dashboard.recent_comments.length" class="comment-list">
          <div
            v-for="item in dashboard.recent_comments"
            :key="item.id"
            class="comment-item"
          >
            <div class="comment-avatar">
              {{ (item.user?.nickname || item.user?.username || 'U').slice(0, 1).toUpperCase() }}
            </div>
            <div class="comment-body">
              <div class="comment-head">
                <span class="comment-user">{{ item.user?.nickname || item.user?.username || '匿名用户' }}</span>
                <span class="comment-time">{{ formatDateTime(item.created_at) }}</span>
              </div>
              <div class="comment-content">{{ item.content }}</div>
            </div>
          </div>
        </div>
        <el-empty v-else description="暂无评论数据" :image-size="64" />
      </el-card>
    </section>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import * as echarts from 'echarts'
import {
  ChatDotSquare,
  Document,
  EditPen,
  FolderOpened,
  MagicStick,
  Notebook,
  Picture,
  Setting,
  User,
} from '@element-plus/icons-vue'
import { adminApi } from '../../api'
import { useAdminStore } from '../../stores/admin'
import { useThemeStore } from '../../stores/theme'

const router = useRouter()
const adminStore = useAdminStore()
const themeStore = useThemeStore()

const chartRef = ref(null)
let chartInstance = null
let resizeHandler = null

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
  month: 'long',
  day: 'numeric',
  weekday: 'short',
})
const currentTime = ref('')
let timer = null

const primaryStats = computed(() => ([
  {
    label: '文章总数',
    value: formatNumber(dashboard.article_count),
    hint: `总浏览 ${formatNumber(dashboard.view_count_total)} · 点击管理`,
    icon: Document,
    color: '#2563eb',
    bgColor: 'rgba(37, 99, 235, 0.12)',
    to: '/articles',
  },
  {
    label: '教程专栏',
    value: formatNumber(dashboard.tutorial_count),
    hint: `共 ${dashboard.category_count || 0} 个栏目 · 点击管理`,
    icon: Notebook,
    color: '#0ea5e9',
    bgColor: 'rgba(14, 165, 233, 0.12)',
    to: '/tutorials',
  },
  {
    label: '注册会员',
    value: formatNumber(dashboard.user_count),
    hint: '查看用户列表与状态',
    icon: User,
    color: '#10b981',
    bgColor: 'rgba(16, 185, 129, 0.12)',
    to: '/users',
  },
  {
    label: '互动评论',
    value: formatNumber(dashboard.comment_count),
    hint: '进入评论审核与管理',
    icon: ChatDotSquare,
    color: '#f59e0b',
    bgColor: 'rgba(245, 158, 11, 0.12)',
    to: '/comments',
  },
]))

function renderChart() {
  if (!chartRef.value || !dashboard.recent_articles.length) return
  if (!chartInstance) {
    chartInstance = echarts.init(chartRef.value)
  }

  const isDark = themeStore.isDark
  const topArticles = [...dashboard.recent_articles]
    .slice(0, 7)
    .sort((a, b) => Number(b.view_count || 0) - Number(a.view_count || 0))

  const labels = topArticles.map((item) => {
    const title = String(item.title || '未命名')
    return title.length > 10 ? `${title.slice(0, 10)}…` : title
  })
  const values = topArticles.map((item) => Number(item.view_count || 0))

  chartInstance.setOption({
    tooltip: {
      trigger: 'axis',
      axisPointer: { type: 'shadow' },
      backgroundColor: isDark ? '#1e293b' : '#ffffff',
      borderColor: isDark ? '#334155' : '#e2e8f0',
      textStyle: { color: isDark ? '#f1f5f9' : '#0f172a', fontSize: 12 },
    },
    grid: { left: 10, right: 16, top: 18, bottom: 8, containLabel: true },
    xAxis: {
      type: 'category',
      data: labels,
      axisLine: { lineStyle: { color: isDark ? '#334155' : '#e2e8f0' } },
      axisLabel: {
        color: isDark ? '#94a3b8' : '#64748b',
        fontSize: 11,
        interval: 0,
      },
    },
    yAxis: {
      type: 'value',
      splitLine: { lineStyle: { color: isDark ? 'rgba(148,163,184,0.1)' : '#f1f5f9' } },
      axisLabel: { color: isDark ? '#94a3b8' : '#64748b', fontSize: 11 },
    },
    series: [
      {
        name: '浏览量',
        type: 'bar',
        barMaxWidth: 32,
        data: values,
        itemStyle: {
          borderRadius: [6, 6, 0, 0],
          color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
            { offset: 0, color: '#2563eb' },
            { offset: 1, color: '#38bdf8' },
          ]),
        },
      },
    ],
  })
}

watch(() => themeStore.isDark, () => {
  nextTick(renderChart)
})

onMounted(async () => {
  updateClock()
  timer = setInterval(updateClock, 1000)

  resizeHandler = () => chartInstance?.resize()
  window.addEventListener('resize', resizeHandler)

  try {
    const res = await adminApi.getDashboard()
    Object.assign(dashboard, res.data || {})
    await nextTick()
    renderChart()
  } catch (error) {
    ElMessage.error(error?.message || '获取控制台数据失败')
  }
})

onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
  if (resizeHandler) window.removeEventListener('resize', resizeHandler)
  chartInstance?.dispose()
  chartInstance = null
})

function updateClock() {
  currentTime.value = new Date().toLocaleTimeString('zh-CN', {
    hour: '2-digit',
    minute: '2-digit',
  })
}

function formatNumber(value) {
  const num = Number(value || 0)
  if (num >= 10000) return `${(num / 10000).toFixed(1)}w`
  return num.toLocaleString('zh-CN')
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
  gap: var(--layout-gap, 12px);
}

.hero-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px 16px;
  padding: 16px 20px;
  background: var(--color-bg-card);
  border: 1px solid var(--shell-border);
  border-radius: var(--layout-radius);
  box-shadow: var(--shadow-card);
}

.hero-kicker {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: var(--color-text-secondary);
  margin-bottom: 4px;
  white-space: nowrap;
}

.status-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--color-success);
  box-shadow: 0 0 0 3px var(--color-success-bg);
}

.hero-title {
  margin: 0;
  font-size: 20px;
  font-weight: 700;
  line-height: 1.3;
  color: var(--color-text);
}

.hero-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: var(--layout-gap, 12px);
}

.kpi-card {
  text-align: left;
  padding: 16px 18px;
  background: var(--color-bg-card);
  border: 1px solid var(--shell-border);
  border-radius: var(--layout-radius);
  box-shadow: var(--shadow-card);
  cursor: pointer;
  transition: border-color 0.16s ease, transform 0.16s ease, box-shadow 0.16s ease;

  &:hover {
    border-color: var(--color-primary-light);
    transform: translateY(-1px);
  }
}

.kpi-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 10px;
}

.kpi-label {
  font-size: 13px;
  font-weight: 500;
  color: var(--color-text-secondary);
}

.kpi-icon {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.kpi-value {
  font-size: 26px;
  font-weight: 700;
  line-height: 1.15;
  color: var(--color-text);
  font-variant-numeric: tabular-nums;
  margin-bottom: 6px;
}

.kpi-foot {
  font-size: 12px;
  color: var(--color-text-muted);
}

.analytics-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr);
  gap: var(--layout-gap, 12px);
}

.chart-box {
  width: 100%;
  height: 230px;
}

.panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  font-size: 14px;
  font-weight: 600;
  color: var(--color-text);
}

.panel-title-wrap {
  display: flex;
  align-items: baseline;
  gap: 8px;

  small {
    font-size: 12px;
    font-weight: 400;
    color: var(--color-text-muted);
  }
}

.summary-metrics {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 16px;
}

.summary-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 12px;
  border-radius: 9px;
  background: var(--color-bg-soft);
  border: 1px solid var(--color-border-light);
  cursor: pointer;
  transition: border-color 0.15s ease;

  &:hover {
    border-color: var(--color-primary-light);
  }

  span {
    font-size: 13px;
    color: var(--color-text-secondary);
  }

  strong {
    font-size: 16px;
    font-weight: 700;
    color: var(--color-text);
    font-variant-numeric: tabular-nums;
  }
}

.quick-links__title {
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-muted);
  margin-bottom: 8px;
}

.quick-links__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
}

.quick-chip {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 9px 12px;
  border-radius: 9px;
  border: 1px solid var(--color-border);
  background: var(--color-bg-card);
  color: var(--color-text);
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    border-color: var(--color-primary-light);
    background: var(--color-primary-bg);
    color: var(--color-primary);
  }
}

.content-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
  gap: var(--layout-gap, 12px);
}

.table-link {
  border: none;
  background: transparent;
  padding: 0;
  color: var(--color-text);
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  text-align: left;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;

  &:hover {
    color: var(--color-primary);
  }
}

.muted-text {
  font-size: 12px;
  color: var(--color-text-muted);
  font-variant-numeric: tabular-nums;
}

.comment-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.comment-item {
  display: flex;
  gap: 10px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--color-border-light);

  &:last-child {
    border-bottom: none;
    padding-bottom: 0;
  }
}

.comment-avatar {
  width: 32px;
  height: 32px;
  border-radius: 9px;
  background: var(--color-primary-bg);
  color: var(--color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  font-weight: 700;
  flex-shrink: 0;
}

.comment-body {
  min-width: 0;
  flex: 1;
}

.comment-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 3px;
}

.comment-user {
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text);
}

.comment-time {
  font-size: 11.5px;
  color: var(--color-text-muted);
  flex-shrink: 0;
}

.comment-content {
  color: var(--color-text-secondary);
  font-size: 13px;
  line-height: 1.5;
  word-break: break-word;
}

@media (max-width: 1200px) {
  .kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .analytics-grid,
  .content-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .hero-bar {
    flex-direction: column;
    align-items: flex-start;
  }

  .kpi-grid {
    grid-template-columns: 1fr;
  }
}
</style>
