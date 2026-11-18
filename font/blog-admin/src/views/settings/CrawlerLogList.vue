<template>
  <div class="crawler-log-page">
    <div class="stats-grid">
      <div class="stats-card">
        <span class="stats-label">总抓取次数</span>
        <strong>{{ stats.total_crawls }}</strong>
      </div>
      <div class="stats-card">
        <span class="stats-label">总抓取页面</span>
        <strong>{{ stats.total_pages }}</strong>
      </div>
      <div class="stats-card">
        <span class="stats-label">今日抓取次数</span>
        <strong>{{ stats.today_crawls }}</strong>
      </div>
      <div class="stats-card">
        <span class="stats-label">今日抓取页面</span>
        <strong>{{ stats.today_pages }}</strong>
      </div>
    </div>

    <el-card shadow="never" class="crawler-log-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="refreshAll">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-select v-model="filters.bot_type" clearable placeholder="全部蜘蛛" class="bot-select">
            <el-option
              v-for="item in botTypes"
              :key="item.bot_type"
              :label="`${item.bot_type} (${item.count})`"
              :value="item.bot_type"
            />
          </el-select>
          <el-input
            v-model.trim="filters.url"
            class="url-input"
            placeholder="输入抓取 URL 关键字"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-date-picker
            v-model="dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="YYYY-MM-DD"
          />
          <el-button type="primary" class="icon-button" @click="handleSearch">
            <el-icon><Search /></el-icon>
          </el-button>
          <el-button @click="handleReset">重置</el-button>
        </div>

        <div class="toolbar-right">
          <el-date-picker
            v-model="cleanupDate"
            type="date"
            placeholder="清理此日期之前"
            value-format="YYYY-MM-DD"
          />
          <el-button type="danger" plain @click="handleCleanup">清理旧日志</el-button>
        </div>
      </div>

      <div class="summary-row">
        <div class="summary-panel">
          <h3>蜘蛛类型分布</h3>
          <div class="summary-tags">
            <el-tag v-for="item in byType" :key="item.bot_type" effect="plain">
              {{ item.bot_type }}: {{ item.crawl_count }}
            </el-tag>
          </div>
        </div>
        <div class="summary-panel top-pages">
          <h3>热门抓取页面</h3>
          <div class="top-page-list">
            <div v-for="item in topPages" :key="item.request_url" class="top-page-item">
              <span class="top-page-url">{{ item.request_url }}</span>
              <span class="top-page-count">{{ item.crawl_count }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="table-wrapper">
        <el-table v-loading="loading" :data="list" border height="100%">
          <el-table-column prop="id" label="ID" width="88" align="center" />
          <el-table-column prop="bot_type" label="蜘蛛类型" width="110" align="center">
            <template #default="{ row }">
              <el-tag size="small" effect="plain">{{ row.bot_type || 'unknown' }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="bot_name" label="蜘蛛标识" width="180" show-overflow-tooltip />
          <el-table-column prop="request_url" label="抓取 URL" min-width="320" show-overflow-tooltip />
          <el-table-column prop="request_method" label="方法" width="88" align="center" />
          <el-table-column prop="status_code" label="状态码" width="90" align="center" />
          <el-table-column prop="ip_address" label="IP" width="140" align="center" />
          <el-table-column label="移动端" width="80" align="center">
            <template #default="{ row }">
              {{ Number(row.is_mobile) === 1 ? '是' : '否' }}
            </template>
          </el-table-column>
          <el-table-column prop="created_at" label="抓取时间" width="180" align="center" />
        </el-table>
      </div>

      <div class="pagination-bar">
        <span class="total-text">共 {{ pagination.total }} 条</span>
        <div class="pagination-controls">
          <el-select v-model="pagination.pageSize" size="small" style="width: 110px" @change="handlePageSizeChange">
            <el-option v-for="size in [10, 20, 50, 100]" :key="size" :label="`${size} 条/页`" :value="size" />
          </el-select>
          <el-pagination
            background
            layout="prev, pager, next"
            :current-page="pagination.page"
            :page-size="pagination.pageSize"
            :total="pagination.total"
            @current-change="handlePageChange"
          />
        </div>
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Refresh, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../api'

const loading = ref(false)
const list = ref([])
const botTypes = ref([])
const byType = ref([])
const topPages = ref([])
const dateRange = ref([])
const cleanupDate = ref('')

const stats = reactive({
  total_crawls: 0,
  total_pages: 0,
  today_crawls: 0,
  today_pages: 0,
})

const filters = reactive({
  bot_type: '',
  url: '',
})

const pagination = reactive({
  page: 1,
  pageSize: 10,
  total: 0,
})

onMounted(() => {
  refreshAll()
})

async function refreshAll() {
  await Promise.all([fetchLogs(), fetchStats(), fetchBotTypes()])
}

async function fetchLogs() {
  loading.value = true
  try {
    const res = await adminApi.getCrawlerLogs({
      page: pagination.page,
      page_size: pagination.pageSize,
      bot_type: filters.bot_type || undefined,
      url: filters.url || undefined,
      start_date: dateRange.value?.[0] || undefined,
      end_date: dateRange.value?.[1] || undefined,
    })
    if (res.code === 0) {
      list.value = res.data?.list || []
      pagination.total = Number(res.data?.pagination?.total || 0)
      pagination.page = Number(res.data?.pagination?.page || 1)
      pagination.pageSize = Number(res.data?.pagination?.page_size || pagination.pageSize)
    }
  } catch (error) {
    ElMessage.error(error?.message || '加载蜘蛛日志失败')
  } finally {
    loading.value = false
  }
}

async function fetchStats() {
  try {
    const res = await adminApi.getCrawlerStats({
      start_date: dateRange.value?.[0] || undefined,
      end_date: dateRange.value?.[1] || undefined,
    })
    if (res.code === 0) {
      Object.assign(stats, res.data?.summary || {})
      byType.value = res.data?.by_type || []
      topPages.value = (res.data?.top_pages || []).slice(0, 8)
    }
  } catch (error) {
    ElMessage.error(error?.message || '加载蜘蛛统计失败')
  }
}

async function fetchBotTypes() {
  try {
    const res = await adminApi.getCrawlerBotTypes()
    if (res.code === 0) {
      botTypes.value = res.data || []
    }
  } catch (error) {
    ElMessage.error(error?.message || '加载蜘蛛类型失败')
  }
}

function handleSearch() {
  pagination.page = 1
  refreshAll()
}

function handleReset() {
  filters.bot_type = ''
  filters.url = ''
  dateRange.value = []
  pagination.page = 1
  refreshAll()
}

function handlePageChange(page) {
  pagination.page = page
  fetchLogs()
}

function handlePageSizeChange(size) {
  pagination.pageSize = size
  pagination.page = 1
  fetchLogs()
}

function handleCleanup() {
  ElMessageBox.confirm(
    `确定清理 ${cleanupDate.value || '90 天前'} 之前的蜘蛛日志吗？`,
    '清理确认',
    {
      type: 'warning',
      confirmButtonText: '确定',
      cancelButtonText: '取消',
    }
  ).then(async () => {
    try {
      const res = await adminApi.cleanupCrawlerLogs({
        before_date: cleanupDate.value || undefined,
      })
      if (res.code === 0) {
        ElMessage.success(`清理完成，删除 ${res.data?.deleted || 0} 条日志`)
        refreshAll()
      }
    } catch (error) {
      ElMessage.error(error?.message || '清理失败')
    }
  }).catch(() => {})
}
</script>

<style scoped lang="scss">
.crawler-log-page {
  height: 100%;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.stats-card {
  padding: 18px 20px;
  border: 1px solid var(--el-border-color-light);
  border-radius: 18px;
  background: var(--el-bg-color-overlay);
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.stats-card strong {
  font-size: 28px;
  line-height: 1;
}

.stats-label {
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.crawler-log-card {
  flex: 1;
  min-height: 0;
  border-radius: 20px;
}

.crawler-log-card :deep(.el-card__body) {
  height: 100%;
  min-height: 0;
  display: flex;
  flex-direction: column;
}

.toolbar {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 16px;
}

.toolbar-left,
.toolbar-right {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.bot-select {
  width: 170px;
}

.url-input {
  width: 260px;
}

.summary-row {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
  gap: 16px;
  margin-bottom: 16px;
}

.summary-panel {
  padding: 16px 18px;
  border-radius: 16px;
  border: 1px solid var(--el-border-color-lighter);
  background: color-mix(in srgb, var(--el-fill-color-light) 60%, transparent);
}

.summary-panel h3 {
  margin: 0 0 12px;
  font-size: 14px;
}

.summary-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.top-page-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 220px;
  overflow: auto;
}

.top-page-item {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 12px;
  align-items: center;
}

.top-page-url {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: var(--el-text-color-regular);
}

.top-page-count {
  color: var(--el-color-primary);
  font-weight: 600;
}

.table-wrapper {
  flex: 1;
  min-height: 0;
}

.pagination-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 16px;
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 12px;
}

.total-text {
  color: var(--el-text-color-secondary);
}

@media (max-width: 1100px) {
  .stats-grid,
  .summary-row {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 768px) {
  .stats-grid,
  .summary-row {
    grid-template-columns: 1fr;
  }

  .toolbar {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
