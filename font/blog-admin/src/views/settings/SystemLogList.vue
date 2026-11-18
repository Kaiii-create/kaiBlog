<template>
  <div class="system-log-page">
    <el-card shadow="never" class="system-log-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchLogs">
            <el-icon><Refresh /></el-icon>
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="keyword"
            class="keyword-input"
            placeholder="请输入管理员、操作名称或路径"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select v-model="moduleName" clearable placeholder="全部模块" style="width: 180px">
            <el-option v-for="item in modules" :key="item" :label="item" :value="item" />
          </el-select>
          <el-select v-model="resultStatus" clearable placeholder="全部状态" style="width: 140px">
            <el-option label="成功" :value="1" />
            <el-option label="失败" :value="0" />
          </el-select>
          <el-button type="primary" class="icon-button" @click="handleSearch">
            <el-icon><Search /></el-icon>
          </el-button>
          <el-button @click="handleReset">重置</el-button>
        </div>
      </div>

      <div class="table-wrapper">
        <el-table v-loading="loading" :data="list" border height="100%">
          <el-table-column prop="id" label="ID" width="88" align="center" />
          <el-table-column prop="admin_name" label="操作人" width="120" />
          <el-table-column prop="operation_name" label="操作名称" min-width="180" show-overflow-tooltip />
          <el-table-column prop="http_method" label="请求方法" width="100" align="center">
            <template #default="{ row }">
              <el-tag size="small" :type="methodTagType(row.http_method)" effect="plain">
                {{ row.http_method }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="route_path" label="请求路径" min-width="180" show-overflow-tooltip />
          <el-table-column label="状态" width="100" align="center">
            <template #default="{ row }">
              <el-tag size="small" :type="row.result_status === 1 ? 'success' : 'danger'" effect="plain">
                {{ row.result_status === 1 ? '成功' : '失败' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="result_message" label="结果" min-width="140" show-overflow-tooltip />
          <el-table-column prop="ip" label="IP" width="140" align="center" />
          <el-table-column label="操作时间" width="170" align="center">
            <template #default="{ row }">
              {{ formatDateTime(row.created_at) }}
            </template>
          </el-table-column>
          <el-table-column label="详情" width="100" fixed="right" align="center">
            <template #default="{ row }">
              <el-button type="primary" size="small" @click="openDetail(row)">查看</el-button>
            </template>
          </el-table-column>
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

    <el-dialog v-model="detailVisible" title="日志详情" width="720px">
      <el-descriptions :column="2" border>
        <el-descriptions-item label="操作人">{{ currentRow?.admin_name || '-' }}</el-descriptions-item>
        <el-descriptions-item label="操作名称">{{ currentRow?.operation_name || '-' }}</el-descriptions-item>
        <el-descriptions-item label="请求方法">{{ currentRow?.http_method || '-' }}</el-descriptions-item>
        <el-descriptions-item label="请求路径">{{ currentRow?.route_path || '-' }}</el-descriptions-item>
        <el-descriptions-item label="IP">{{ currentRow?.ip || '-' }}</el-descriptions-item>
        <el-descriptions-item label="操作时间">{{ formatDateTime(currentRow?.created_at) }}</el-descriptions-item>
        <el-descriptions-item label="结果" :span="2">{{ currentRow?.result_message || '-' }}</el-descriptions-item>
        <el-descriptions-item label="请求参数" :span="2">
          <pre class="request-data">{{ formatRequestData(currentRow?.request_data) }}</pre>
        </el-descriptions-item>
      </el-descriptions>
    </el-dialog>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { Refresh, Search } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { adminApi } from '../../api'

const loading = ref(false)
const list = ref([])
const modules = ref([])
const keyword = ref('')
const moduleName = ref('')
const resultStatus = ref('')
const detailVisible = ref(false)
const currentRow = ref(null)

const pagination = reactive({
  page: 1,
  pageSize: 10,
  total: 0,
})

onMounted(() => {
  fetchLogs()
})

async function fetchLogs() {
  loading.value = true
  try {
    const res = await adminApi.getSystemLogs({
      page: pagination.page,
      page_size: pagination.pageSize,
      keyword: keyword.value,
      module_name: moduleName.value,
      result_status: resultStatus.value,
    })

    if (res.code === 0) {
      list.value = res.data?.list || []
      modules.value = res.data?.modules || []
      pagination.total = Number(res.data?.pagination?.total || 0)
      pagination.page = Number(res.data?.pagination?.page || 1)
      pagination.pageSize = Number(res.data?.pagination?.page_size || pagination.pageSize)
    }
  } catch (error) {
    ElMessage.error(error?.message || '加载系统日志失败')
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  pagination.page = 1
  fetchLogs()
}

function handleReset() {
  keyword.value = ''
  moduleName.value = ''
  resultStatus.value = ''
  pagination.page = 1
  fetchLogs()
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

function openDetail(row) {
  currentRow.value = row
  detailVisible.value = true
}

function formatDateTime(value) {
  if (!value) return '-'
  return String(value).replace('T', ' ').slice(0, 19)
}

function formatRequestData(value) {
  if (!value) return '{}'
  try {
    return JSON.stringify(JSON.parse(value), null, 2)
  } catch {
    return String(value)
  }
}

function methodTagType(method) {
  if (method === 'POST') return 'success'
  if (method === 'PUT' || method === 'PATCH') return 'warning'
  if (method === 'DELETE') return 'danger'
  return 'info'
}
</script>

<style scoped lang="scss">
.system-log-page {
  height: 100%;
  display: flex;
  flex-direction: column;
}

.system-log-card {
  flex: 1;
  min-height: 0;
  border-radius: 20px;
}

.system-log-card :deep(.el-card__body) {
  height: 100%;
  display: flex;
  flex-direction: column;
  min-height: 0;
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
}

.toolbar-right {
  margin-left: auto;
  flex-wrap: wrap;
}

.keyword-input {
  width: 260px;
}

.icon-button {
  padding-inline: 12px;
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

.request-data {
  margin: 0;
  white-space: pre-wrap;
  word-break: break-all;
  font-size: 12px;
  line-height: 1.6;
}
</style>
