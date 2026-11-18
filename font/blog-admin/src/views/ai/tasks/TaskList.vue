<template>
  <div class="task-page">
    <el-card shadow="never" class="task-card">
      <div class="stats-row" v-if="stats">
        <div class="stat-card">
          <div class="stat-value">{{ stats.total || 0 }}</div>
          <div class="stat-label">任务总数</div>
        </div>
        <div class="stat-card">
          <div class="stat-value">{{ stats.pending || 0 }}</div>
          <div class="stat-label">待执行</div>
        </div>
        <div class="stat-card">
          <div class="stat-value">{{ stats.generating || 0 }}</div>
          <div class="stat-label">生成中</div>
        </div>
        <div class="stat-card">
          <div class="stat-value">{{ stats.completed || 0 }}</div>
          <div class="stat-label">已完成</div>
        </div>
        <div class="stat-card">
          <div class="stat-value">{{ stats.published || 0 }}</div>
          <div class="stat-label">已发布</div>
        </div>
        <div class="stat-card">
          <div class="stat-value danger">{{ (stats.failed || 0) + (stats.dead || 0) }}</div>
          <div class="stat-label">失败/死任务</div>
        </div>
      </div>

      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="reloadAll">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button @click="handleBatchRetry" :loading="batchLoading">
            <el-icon><RefreshRight /></el-icon>
            批量执行
          </el-button>
          <el-button @click="handleCleanup">
            <el-icon><Delete /></el-icon>
            清理死任务
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-select
            v-model="filters.status"
            clearable
            placeholder="全部状态"
            style="width: 170px"
          >
            <el-option label="待执行" value="pending" />
            <el-option label="生成中" value="generating" />
            <el-option label="已完成" value="completed" />
            <el-option label="已发布" value="published" />
            <el-option label="失败" value="failed" />
            <el-option label="死任务" value="dead" />
          </el-select>
          <el-button type="primary" class="icon-button" @click="handleSearch">
            <el-icon><Search /></el-icon>
          </el-button>
          <el-button @click="handleReset">重置</el-button>
        </div>
      </div>

      <div class="table-wrapper">
        <el-table
          v-loading="loading"
          :data="list"
          border
          height="100%"
          empty-text="暂无任务数据"
        >
          <el-table-column prop="id" label="ID" width="80" align="center" />

          <el-table-column label="关键词" min-width="180" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.keyword?.keyword || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="渠道" width="160" align="center" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.channel?.name || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="栏目" width="140" align="center" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.category?.name || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="状态" width="110" align="center">
            <template #default="{ row }">
              <el-tag :type="statusType(row.status)" size="small" effect="plain">
                {{ statusLabel(row.status) }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="错误信息" min-width="220" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.error_msg || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="创建时间" width="180" align="center">
            <template #default="{ row }">
              {{ row.created_at || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="操作" width="180" fixed="right" align="center">
            <template #default="{ row }">
              <el-button
                v-if="['pending', 'failed', 'dead'].includes(row.status)"
                type="warning"
                size="small"
                @click="handleRetry(row)"
              >
                执行
              </el-button>
              <el-button type="danger" size="small" @click="handleDelete(row)">删除</el-button>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <div class="pagination-bar">
        <div class="pagination-total">共 {{ pagination.total }} 条</div>
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.page_size"
          background
          layout="sizes, prev, pager, next, jumper"
          :total="pagination.total"
          :page-sizes="[10, 20, 50, 100]"
          @size-change="handleSizeChange"
          @current-change="fetchList"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, Refresh, RefreshRight, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../../api'

const loading = ref(false)
const batchLoading = ref(false)
const list = ref([])
const stats = ref(null)

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const filters = reactive({
  status: undefined,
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
  } catch (error) {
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

function statusType(status) {
  if (status === 'published') return 'success'
  if (status === 'completed') return 'primary'
  if (status === 'generating') return 'warning'
  if (status === 'failed' || status === 'dead') return 'danger'
  return 'info'
}

function statusLabel(status) {
  if (status === 'pending') return '待执行'
  if (status === 'generating') return '生成中'
  if (status === 'completed') return '已完成'
  if (status === 'published') return '已发布'
  if (status === 'failed') return '失败'
  if (status === 'dead') return '死任务'
  return status || '-'
}

async function handleRetry(row) {
  try {
    await adminApi.retryAiTask(row.id)
    ElMessage.success('任务已开始执行')
    reloadAll()
  } catch (error) {
    ElMessage.error(error?.message || '执行失败')
  }
}

async function handleBatchRetry() {
  batchLoading.value = true
  try {
    await adminApi.batchRetryAiTasks(5)
    ElMessage.success('批量执行已触发')
    reloadAll()
  } catch (error) {
    ElMessage.error(error?.message || '批量执行失败')
  } finally {
    batchLoading.value = false
  }
}

function handleCleanup() {
  ElMessageBox.confirm('确定清理死任务吗？该操作会删除状态为死任务的历史任务。', '清理确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.cleanupAiTasks()
      ElMessage.success('清理完成')
      reloadAll()
    })
    .catch((error) => {
      if (error !== 'cancel' && error !== 'close') {
        ElMessage.error('清理失败')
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
  border-radius: 18px;
}

.task-card :deep(.el-card__body) {
  height: 100%;
  min-height: 0;
  display: flex;
  flex-direction: column;
  padding: 20px;
}

.stats-row {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 16px;
}

.stat-card {
  border: 1px solid var(--el-border-color);
  border-radius: 14px;
  padding: 16px;
  background: var(--el-fill-color-blank);
}

.stat-value {
  font-size: 24px;
  font-weight: 700;
  color: var(--el-color-primary);
}

.stat-value.danger {
  color: var(--el-color-danger);
}

.stat-label {
  margin-top: 6px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 16px;
}

.toolbar-left,
.toolbar-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.icon-button {
  width: 42px;
  padding: 0;
}

.table-wrapper {
  flex: 1;
  min-height: 0;
}

.table-wrapper :deep(.el-table) {
  height: 100%;
}

.pagination-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 16px;
}

.pagination-total {
  color: var(--el-text-color-secondary);
  font-size: 14px;
}

@media (max-width: 1400px) {
  .stats-row {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 1200px) {
  .toolbar {
    flex-direction: column;
    align-items: stretch;
  }

  .toolbar-left,
  .toolbar-right {
    justify-content: space-between;
    flex-wrap: wrap;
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
