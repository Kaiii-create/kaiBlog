<template>
  <div class="message-page">
    <el-card shadow="never" class="message-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button @click="markAll">全部已读</el-button>
        </div>

        <div class="toolbar-right">
          <el-select v-model="filterType" clearable placeholder="全部类型" style="width: 160px" @change="handleFilterChange">
            <el-option label="评论通知" value="comment" />
            <el-option label="系统通知" value="system" />
            <el-option label="用户通知" value="user" />
          </el-select>
          <el-select v-model="filterStatus" clearable placeholder="全部状态" style="width: 160px" @change="handleFilterChange">
            <el-option label="未读" value="unread" />
            <el-option label="已读" value="read" />
          </el-select>
          <el-button @click="resetFilters">重置</el-button>
        </div>
      </div>

      <div class="table-wrapper">
        <el-table v-loading="loading" :data="list" border height="100%">
          <el-table-column label="内容" min-width="360">
            <template #default="{ row }">
              <div class="msg-cell">
                <span class="msg-dot" :class="{ unread: row.is_read === 0 || row.is_read === false }" />
                <span :class="{ 'msg-unread': row.is_read === 0 || row.is_read === false }">
                  {{ row.content }}
                </span>
              </div>
            </template>
          </el-table-column>
          <el-table-column prop="type" label="类型" width="120" align="center">
            <template #default="{ row }">
              <el-tag :type="typeTag(row.type)" size="small" effect="plain">
                {{ typeLabel(row.type) }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="状态" width="100" align="center">
            <template #default="{ row }">
              <el-tag :type="row.is_read ? 'info' : 'primary'" size="small" effect="plain">
                {{ row.is_read ? '已读' : '未读' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="created_at" label="时间" width="180" align="center" />
          <el-table-column label="操作" width="180" align="center" fixed="right">
            <template #default="{ row }">
              <el-button
                v-if="row.is_read === 0 || row.is_read === false"
                type="primary"
                size="small"
                @click="markRead(row)"
              >
                标为已读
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
          :page-sizes="[10, 15, 20, 50]"
          :pager-count="7"
          background
          layout="sizes, prev, pager, next, jumper"
          :total="pagination.total"
          @size-change="fetchList"
          @current-change="fetchList"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Refresh } from '@element-plus/icons-vue'
import { adminApi } from '../../api'

const loading = ref(false)
const list = ref([])
const filterType = ref('')
const filterStatus = ref('')
const pagination = reactive({
  page: 1,
  page_size: 15,
  total: 0,
})

onMounted(() => {
  fetchList()
})

function handleFilterChange() {
  pagination.page = 1
  fetchList()
}

function resetFilters() {
  filterType.value = ''
  filterStatus.value = ''
  pagination.page = 1
  fetchList()
}

async function fetchList() {
  loading.value = true
  try {
    const params = {
      page: pagination.page,
      page_size: pagination.page_size,
    }
    if (filterType.value) params.type = filterType.value
    if (filterStatus.value) params.is_read = filterStatus.value === 'unread' ? 0 : 1

    const res = await adminApi.getMessages(params)
    if (res.code === 0) {
      list.value = res.data.list || []
      pagination.total = res.data.pagination?.total || 0
      pagination.page = res.data.pagination?.page || pagination.page
      pagination.page_size = res.data.pagination?.page_size || pagination.page_size
    }
  } catch {
    ElMessage.error('加载消息失败')
  } finally {
    loading.value = false
  }
}

async function markRead(row) {
  try {
    const res = await adminApi.markMessageRead(row.id)
    if (res.code === 0) {
      row.is_read = 1
      ElMessage.success('已标为已读')
    }
  } catch {
    ElMessage.error('操作失败')
  }
}

async function markAll() {
  try {
    const res = await adminApi.markAllRead()
    if (res.code === 0) {
      ElMessage.success('全部已读')
      fetchList()
    }
  } catch {
    ElMessage.error('操作失败')
  }
}

function handleDelete(row) {
  ElMessageBox.confirm('确定删除这条消息吗？', '确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      const res = await adminApi.deleteMessage(row.id)
      if (res.code === 0) {
        ElMessage.success('删除成功')
        fetchList()
      } else {
        ElMessage.error(res.message || '删除失败')
      }
    })
    .catch(() => {})
}

function typeTag(type) {
  if (type === 'comment') return 'primary'
  if (type === 'system') return 'warning'
  if (type === 'user') return 'success'
  return 'info'
}

function typeLabel(type) {
  if (type === 'comment') return '评论通知'
  if (type === 'system') return '系统通知'
  if (type === 'user') return '用户通知'
  return type || '-'
}
</script>

<style scoped lang="scss">
.message-page {
  height: 100%;
  min-height: 0;
}

.message-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.message-card :deep(.el-card__body) {
  height: 100%;
  min-height: 0;
  display: flex;
  flex-direction: column;
  padding: 20px;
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
  gap: 16px;
  padding-top: 16px;
}

.pagination-total {
  font-size: 14px;
  white-space: nowrap;
}

.msg-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.msg-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
  background: var(--el-border-color);
}

.msg-dot.unread {
  background: var(--el-color-primary);
}

.msg-unread {
  font-weight: 600;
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
  .pagination-bar {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
