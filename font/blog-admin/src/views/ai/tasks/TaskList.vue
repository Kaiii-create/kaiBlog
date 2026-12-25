<template>
  <div class="task-page">
    <el-card shadow="never" class="task-card">
      <!-- 紧凑可点击状态统计栏 -->
      <div v-if="stats" class="stats-row">
        <button
          v-for="card in statCards"
          :key="card.key"
          type="button"
          class="stat-pill"
          :class="[card.tone, { 'is-active': activeStatKey === card.key }]"
          @click="selectStatFilter(card.filterValue)"
        >
          <span class="stat-pill__label">{{ card.label }}</span>
          <strong class="stat-pill__value">{{ card.value }}</strong>
        </button>
      </div>

      <!-- 工具栏 -->
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button type="primary" :loading="batchLoading" @click="handleBatchRetry">
            <el-icon><RefreshRight /></el-icon>
            批量执行
          </el-button>
          <el-button type="success" plain :loading="batchPublishLoading" @click="handleBatchPublish">
            <el-icon><Promotion /></el-icon>
            批量发布
          </el-button>
          <el-button plain @click="handleCleanup">
            <el-icon><Delete /></el-icon>
            清理死任务
          </el-button>
          <el-button class="icon-button" title="刷新" @click="reloadAll">
            <el-icon><Refresh /></el-icon>
          </el-button>

          <span v-if="stats" class="today-summary">
            今日生成 <b>{{ stats.today_generated || 0 }}</b> · 今日发布 <b>{{ stats.today_published || 0 }}</b>
          </span>
        </div>

        <div class="toolbar-right">
          <el-select
            v-model="filters.status"
            clearable
            placeholder="全部状态"
            style="width: 136px"
            @change="handleSearch"
          >
            <el-option label="待执行" value="pending" />
            <el-option label="生成中" value="generating" />
            <el-option label="已完成" value="completed" />
            <el-option label="已发布" value="published" />
            <el-option label="失败" value="failed" />
            <el-option label="死任务" value="dead" />
          </el-select>
          <el-button @click="handleReset">重置</el-button>
        </div>
      </div>

      <!-- 任务表格 -->
      <div class="table-wrapper">
        <el-table
          v-loading="loading"
          :data="list"
          height="100%"
          empty-text="暂无 AI 生成任务"
        >
          <el-table-column prop="id" label="ID" width="68" align="center" />

          <el-table-column label="主题 / 生成标题" min-width="260" show-overflow-tooltip>
            <template #default="{ row }">
              <div class="title-cell">
                <button type="button" class="title-link" @click="openDetail(row)">
                  {{ row.generated_title || row.title || row.keyword_display || row.keyword?.keyword || '未命名任务' }}
                </button>
                <div class="meta-line">
                  <span v-if="row.keyword_display || row.keyword?.keyword">
                    关键词：{{ row.keyword_display || row.keyword?.keyword }}
                  </span>
                  <span v-if="row.schedule_name">· 排期：{{ row.schedule_name }}</span>
                </div>
              </div>
            </template>
          </el-table-column>

          <el-table-column label="渠道 / 栏目" width="170" show-overflow-tooltip>
            <template #default="{ row }">
              <div class="channel-cell">
                <div>{{ row.channel_name || row.channel?.name || '-' }}</div>
                <small>{{ row.category_name || row.category?.name || '未指定栏目' }}</small>
              </div>
            </template>
          </el-table-column>

          <el-table-column label="状态" width="110" align="center">
            <template #default="{ row }">
              <el-tag :type="statusType(row.status)" size="small" effect="light">
                {{ statusLabel(row.status) }}
              </el-tag>
              <div v-if="Number(row.retry_count || 0) > 0" class="retry-hint">
                重试 {{ row.retry_count }} 次
              </div>
            </template>
          </el-table-column>

          <el-table-column label="错误信息" min-width="200" show-overflow-tooltip>
            <template #default="{ row }">
              <span v-if="row.error_msg" class="error-text">{{ row.error_msg }}</span>
              <span v-else class="muted-text">-</span>
            </template>
          </el-table-column>

          <el-table-column label="创建时间" width="150" align="center">
            <template #default="{ row }">
              <span class="time-text">{{ formatTime(row.created_at) }}</span>
            </template>
          </el-table-column>

          <el-table-column label="操作" width="210" fixed="right" align="center">
            <template #default="{ row }">
              <div class="action-group">
                <el-button link type="primary" size="small" @click="openDetail(row)">详情</el-button>
                <el-button
                  v-if="canRetryTask(row)"
                  link
                  type="warning"
                  size="small"
                  @click="handleRetry(row)"
                >
                  {{ row.status === 'pending' ? '执行' : '重试' }}
                </el-button>
                <el-button
                  v-if="row.status === 'completed'"
                  link
                  type="success"
                  size="small"
                  @click="handlePublish(row)"
                >
                  发布
                </el-button>
                <el-button
                  v-if="row.article_id"
                  link
                  type="info"
                  size="small"
                  @click="router.push(`/articles/edit/${row.article_id}`)"
                >
                  看文章
                </el-button>
                <el-button link type="danger" size="small" @click="handleDelete(row)">删除</el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <div class="pagination-bar">
        <div class="pagination-total">共 {{ pagination.total }} 条任务</div>
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.page_size"
          background
          small
          layout="sizes, prev, pager, next, jumper"
          :total="pagination.total"
          :page-sizes="[10, 20, 50, 100]"
          @size-change="handleSizeChange"
          @current-change="fetchList"
        />
      </div>
    </el-card>

    <!-- 任务详情抽屉 -->
    <el-drawer v-model="detailVisible" title="任务详情" size="560px" destroy-on-close>
      <div v-loading="detailLoading" class="detail-body">
        <template v-if="detailData">
          <div class="detail-head">
            <h3>{{ detailData.generated_title || detailData.title || detailData.keyword_display || '未命名任务' }}</h3>
            <el-tag :type="statusType(detailData.status)" size="small" effect="light">
              {{ statusLabel(detailData.status) }}
            </el-tag>
          </div>

          <el-descriptions :column="2" border size="small" class="detail-desc">
            <el-descriptions-item label="任务 ID">{{ detailData.id }}</el-descriptions-item>
            <el-descriptions-item label="关键词">{{ detailData.keyword_display || detailData.keyword?.keyword || '-' }}</el-descriptions-item>
            <el-descriptions-item label="AI 渠道">{{ detailData.channel_name || detailData.channel?.name || '-' }}</el-descriptions-item>
            <el-descriptions-item label="目标栏目">{{ detailData.category_name || detailData.category?.name || '-' }}</el-descriptions-item>
            <el-descriptions-item label="调度排期">{{ detailData.schedule_name || '-' }}</el-descriptions-item>
            <el-descriptions-item label="重试次数">{{ detailData.retry_count || 0 }} / {{ detailData.max_retry || 3 }}</el-descriptions-item>
            <el-descriptions-item label="Token 消耗">
              输入 {{ detailData.input_tokens || 0 }} / 输出 {{ detailData.output_tokens || 0 }}
            </el-descriptions-item>
            <el-descriptions-item label="耗时">{{ detailData.cost_time ? `${detailData.cost_time}s` : '-' }}</el-descriptions-item>
            <el-descriptions-item label="创建时间" :span="2">{{ detailData.created_at || '-' }}</el-descriptions-item>
            <el-descriptions-item v-if="detailData.completed_at" label="完成时间" :span="2">{{ detailData.completed_at }}</el-descriptions-item>
            <el-descriptions-item v-if="detailData.published_at" label="发布时间" :span="2">{{ detailData.published_at }}</el-descriptions-item>
          </el-descriptions>

          <div v-if="detailData.error_msg" class="detail-block error-block">
            <div class="detail-block__title">错误信息</div>
            <pre class="detail-pre">{{ detailData.error_msg }}</pre>
          </div>

          <div v-if="detailData.summary" class="detail-block">
            <div class="detail-block__title">生成摘要</div>
            <p class="detail-text">{{ detailData.summary }}</p>
          </div>

          <div v-if="detailData.markdown || detailData.content" class="detail-block">
            <div class="detail-block__title">正文预览</div>
            <pre class="detail-pre content-pre">{{ detailData.markdown || detailData.content }}</pre>
          </div>

          <div class="detail-footer">
            <el-button v-if="canRetryTask(detailData)" type="warning" plain @click="handleRetry(detailData)">
              重新执行
            </el-button>
            <el-button v-if="detailData.status === 'completed'" type="success" @click="handlePublish(detailData)">
              立即发布文章
            </el-button>
            <el-button
              v-if="detailData.article_id"
              type="primary"
              @click="router.push(`/articles/edit/${detailData.article_id}`)"
            >
              编辑关联文章
            </el-button>
          </div>
        </template>
      </div>
    </el-drawer>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, Promotion, Refresh, RefreshRight } from '@element-plus/icons-vue'
import { adminApi } from '../../../api'

const router = useRouter()

const loading = ref(false)
const batchLoading = ref(false)
const batchPublishLoading = ref(false)
const list = ref([])
const stats = ref(null)

const detailVisible = ref(false)
const detailLoading = ref(false)
const detailData = ref(null)

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const filters = reactive({
  status: undefined,
})

const statCards = computed(() => {
  const s = stats.value || {}
  return [
    { key: 'all', label: '任务总数', value: s.total || 0, filterValue: undefined, tone: 'default' },
    { key: 'pending', label: '待执行', value: s.pending || 0, filterValue: 'pending', tone: 'info' },
    { key: 'generating', label: '生成中', value: s.generating || 0, filterValue: 'generating', tone: 'warning' },
    { key: 'completed', label: '已完成', value: s.completed || 0, filterValue: 'completed', tone: 'primary' },
    { key: 'published', label: '已发布', value: s.published || 0, filterValue: 'published', tone: 'success' },
    { key: 'failed', label: '失败 / 死任务', value: (s.failed || 0) + (s.dead || 0), filterValue: 'failed', tone: 'danger' },
  ]
})

const activeStatKey = computed(() => {
  if (!filters.status) return 'all'
  if (filters.status === 'dead') return 'failed'
  return filters.status
})

onMounted(() => {
  reloadAll()
})

async function reloadAll() {
  await Promise.all([loadStats(), fetchList()])
}

async function loadStats() {
  try {
    const res = await adminApi.getAiTaskStats()
    stats.value = res.data || null
  } catch {
    stats.value = null
  }
}

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getAiTasks({
      page: pagination.page,
      page_size: pagination.page_size,
      status: filters.status,
    })
    const data = res.data || {}
    list.value = data.list || []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取任务列表失败')
  } finally {
    loading.value = false
  }
}

function selectStatFilter(statusVal) {
  filters.status = filters.status === statusVal ? undefined : statusVal
  pagination.page = 1
  fetchList()
}

function handleSearch() {
  pagination.page = 1
  fetchList()
}

function handleReset() {
  filters.status = undefined
  pagination.page = 1
  fetchList()
}

function handleSizeChange() {
  pagination.page = 1
  fetchList()
}

function canRetryTask(row) {
  if (!row) return false
  if (['pending', 'failed', 'dead'].includes(row.status)) return true
  if (row.status === 'generating' && row.updated_at) {
    const updatedMs = new Date(String(row.updated_at).replace(' ', 'T')).getTime()
    return Number.isFinite(updatedMs) && Date.now() - updatedMs >= 10 * 60 * 1000
  }
  return false
}

function statusType(status) {
  if (status === 'published') return 'success'
  if (status === 'completed') return 'primary'
  if (status === 'generating') return 'warning'
  if (status === 'failed' || status === 'dead') return 'danger'
  return 'info'
}

function statusLabel(status) {
  const map = {
    pending: '待执行',
    generating: '生成中',
    completed: '已完成',
    published: '已发布',
    failed: '失败',
    dead: '死任务',
  }
  return map[status] || status || '-'
}

function formatTime(value) {
  if (!value) return '-'
  return String(value).slice(0, 16).replace('T', ' ')
}

async function openDetail(row) {
  detailVisible.value = true
  detailLoading.value = true
  detailData.value = null
  try {
    const res = await adminApi.getAiTaskDetail(row.id)
    detailData.value = res.data || row
  } catch (error) {
    detailData.value = row
    ElMessage.error(error?.message || '加载任务详情失败')
  } finally {
    detailLoading.value = false
  }
}

async function handleRetry(row) {
  try {
    const res = await adminApi.retryAiTask(row.id)
    ElMessage.success(res.message || '任务已加入生成队列')
    detailVisible.value = false
    reloadAll()
  } catch (error) {
    ElMessage.error(error?.message || '执行失败')
  }
}

async function handlePublish(row) {
  try {
    const res = await adminApi.publishAiTask(row.id)
    ElMessage.success(res.message || '文章发布成功')
    detailVisible.value = false
    reloadAll()
  } catch (error) {
    ElMessage.error(error?.message || '发布失败')
  }
}

async function handleBatchRetry() {
  batchLoading.value = true
  try {
    const res = await adminApi.batchRetryAiTasks(5)
    const count = res.data?.results?.length ?? 0
    ElMessage.success(count ? `批量执行完成，处理了 ${count} 条任务` : (res.message || '当前没有待执行的任务'))
    reloadAll()
  } catch (error) {
    ElMessage.error(error?.message || '批量执行失败')
  } finally {
    batchLoading.value = false
  }
}

async function handleBatchPublish() {
  batchPublishLoading.value = true
  try {
    const res = await adminApi.batchPublishAiTasks(3)
    const count = Array.isArray(res.data) ? res.data.length : 0
    ElMessage.success(count ? `批量发布完成，发布了 ${count} 篇文章` : '当前没有可发布的已完成任务')
    reloadAll()
  } catch (error) {
    ElMessage.error(error?.message || '批量发布失败')
  } finally {
    batchPublishLoading.value = false
  }
}

function handleCleanup() {
  ElMessageBox.confirm('确定清理 30 天前的死任务吗？清理后将无法恢复。', '清理确认', {
    type: 'warning',
    confirmButtonText: '确定清理',
    cancelButtonText: '取消',
  })
    .then(async () => {
      const res = await adminApi.cleanupAiTasks()
      const deleted = res.data?.deleted ?? 0
      ElMessage.success(`清理完成，共删除 ${deleted} 条死任务`)
      reloadAll()
    })
    .catch((error) => {
      if (error !== 'cancel' && error !== 'close') {
        ElMessage.error(error?.message || '清理失败')
      }
    })
}

function handleDelete(row) {
  ElMessageBox.confirm('确定删除这条任务记录吗？', '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteAiTask(row.id)
      ElMessage.success('删除成功')
      if (list.value.length === 1 && pagination.page > 1) {
        pagination.page -= 1
      }
      reloadAll()
    })
    .catch((error) => {
      if (error !== 'cancel' && error !== 'close') {
        ElMessage.error('删除失败')
      }
    })
}
</script>

<style scoped lang="scss">
.task-page {
  height: 100%;
  min-height: 0;
}

.task-card {
  height: 100%;
  min-height: 0;
}

.task-card :deep(.el-card__body) {
  height: 100%;
  min-height: 0;
  display: flex;
  flex-direction: column;
  padding: var(--card-padding, 16px);
}

.stats-row {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 10px;
  margin-bottom: 12px;
}

.stat-pill {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 14px;
  border: 1px solid var(--color-border-light);
  border-radius: 10px;
  background: var(--color-bg-soft);
  cursor: pointer;
  transition: border-color 0.15s ease, background-color 0.15s ease;

  &:hover {
    border-color: var(--color-primary-light);
  }

  &.is-active {
    border-color: var(--color-primary);
    background: var(--color-primary-bg);
  }

  &.danger .stat-pill__value {
    color: var(--color-danger);
  }

  &.success .stat-pill__value {
    color: var(--color-success);
  }

  &.warning .stat-pill__value {
    color: var(--color-warning);
  }

  &.primary .stat-pill__value {
    color: var(--color-primary);
  }
}

.stat-pill__label {
  font-size: 12.5px;
  color: var(--color-text-secondary);
}

.stat-pill__value {
  font-size: 18px;
  font-weight: 700;
  color: var(--color-text);
  font-variant-numeric: tabular-nums;
}

.toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 12px;
  flex-wrap: wrap;
}

.toolbar-left,
.toolbar-right {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.today-summary {
  font-size: 12.5px;
  color: var(--color-text-muted);
  margin-left: 6px;

  b {
    color: var(--color-text);
    font-weight: 600;
  }
}

.icon-button {
  width: 34px;
  padding: 0;
}

.table-wrapper {
  flex: 1;
  min-height: 0;
}

.table-wrapper :deep(.el-table) {
  height: 100%;
}

.title-cell {
  min-width: 0;
}

.title-link {
  border: none;
  background: transparent;
  padding: 0;
  color: var(--color-text);
  font-size: 13.5px;
  font-weight: 600;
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

.meta-line {
  margin-top: 2px;
  font-size: 12px;
  color: var(--color-text-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.channel-cell {
  font-size: 13px;
  color: var(--color-text);

  small {
    display: block;
    font-size: 11.5px;
    color: var(--color-text-muted);
  }
}

.retry-hint {
  margin-top: 2px;
  font-size: 11px;
  color: var(--color-text-muted);
}

.error-text {
  font-size: 12.5px;
  color: var(--color-danger);
}

.muted-text,
.time-text {
  font-size: 12.5px;
  color: var(--color-text-muted);
  font-variant-numeric: tabular-nums;
}

.action-group {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  flex-wrap: nowrap;
}

.action-group :deep(.el-button) {
  margin-left: 0;
}

.pagination-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 12px;
}

.pagination-total {
  color: var(--color-text-muted);
  font-size: 13px;
}

.detail-body {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.detail-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;

  h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: var(--color-text);
    line-height: 1.4;
  }
}

.detail-block {
  border: 1px solid var(--color-border-light);
  border-radius: 10px;
  padding: 12px;
  background: var(--color-bg-soft);
}

.error-block {
  border-color: rgba(239, 68, 68, 0.3);
  background: var(--color-danger-bg);
}

.detail-block__title {
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-secondary);
  margin-bottom: 6px;
}

.detail-text {
  margin: 0;
  font-size: 13px;
  line-height: 1.6;
  color: var(--color-text);
}

.detail-pre {
  margin: 0;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 12px;
  line-height: 1.6;
  white-space: pre-wrap;
  word-break: break-word;
  color: var(--color-text);
}

.content-pre {
  max-height: 320px;
  overflow: auto;
}

.detail-footer {
  display: flex;
  align-items: center;
  gap: 10px;
  padding-top: 6px;
}

@media (max-width: 1280px) {
  .stats-row {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 768px) {
  .stats-row {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .pagination-bar {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
