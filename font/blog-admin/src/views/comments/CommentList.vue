<template>
  <div class="comment-page">
    <el-card shadow="never" class="comment-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="filters.keyword"
            class="keyword-input"
            placeholder="请输入评论内容"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select
            v-model="filters.target_type"
            clearable
            placeholder="全部对象"
            style="width: 150px"
          >
            <el-option label="文章" value="article" />
            <el-option label="章节" value="chapter" />
          </el-select>
          <el-select
            v-model="filters.status"
            clearable
            placeholder="全部状态"
            style="width: 150px"
          >
            <el-option label="待审核" :value="0" />
            <el-option label="已通过" :value="1" />
            <el-option label="已拒绝" :value="2" />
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
        >
          <el-table-column prop="id" label="ID" width="80" align="center" />

          <el-table-column label="评论内容" min-width="320" show-overflow-tooltip>
            <template #default="{ row }">
              <div class="content-cell">
                <div class="content-text">{{ row.content }}</div>
              </div>
            </template>
          </el-table-column>

          <el-table-column label="评论用户" width="160" align="center" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.user?.nickname || row.user?.username || '匿名用户' }}
            </template>
          </el-table-column>

          <el-table-column label="评论对象" width="100" align="center">
            <template #default="{ row }">
              <el-tag size="small" effect="plain" :type="row.target_type === 'article' ? 'primary' : 'success'">
                {{ row.target_type === 'article' ? '文章' : '章节' }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="状态" width="100" align="center">
            <template #default="{ row }">
              <el-tag :type="statusType(row.status)" size="small" effect="plain">
                {{ statusLabel(row.status) }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="评论时间" width="180" align="center">
            <template #default="{ row }">
              {{ row.created_at || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="操作" width="220" fixed="right" align="center">
            <template #default="{ row }">
              <el-button
                v-if="Number(row.status) !== 1"
                type="success"
                size="small"
                @click="handleApprove(row)"
              >
                通过
              </el-button>
              <el-button
                v-if="Number(row.status) !== 2"
                type="warning"
                size="small"
                @click="handleReject(row)"
              >
                拒绝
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
import { Refresh, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../api'

const loading = ref(false)
const list = ref([])

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const filters = reactive({
  keyword: '',
  target_type: undefined,
  status: undefined,
})

onMounted(() => {
  fetchList()
})

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getComments({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: filters.keyword || undefined,
      target_type: filters.target_type || undefined,
      status: filters.status,
    })
    const data = res.data || {}
    list.value = data.list || []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取评论列表失败')
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  pagination.page = 1
  fetchList()
}

function handleReset() {
  filters.keyword = ''
  filters.target_type = undefined
  filters.status = undefined
  pagination.page = 1
  fetchList()
}

function handleSizeChange() {
  pagination.page = 1
  fetchList()
}

function statusType(status) {
  if (Number(status) === 1) return 'success'
  if (Number(status) === 0) return 'warning'
  return 'danger'
}

function statusLabel(status) {
  if (Number(status) === 1) return '已通过'
  if (Number(status) === 0) return '待审核'
  return '已拒绝'
}

async function handleApprove(row) {
  try {
    await adminApi.auditComment(row.id, 1)
    ElMessage.success('审核通过')
    fetchList()
  } catch (error) {
    ElMessage.error(error?.message || '操作失败')
  }
}

async function handleReject(row) {
  try {
    await adminApi.auditComment(row.id, 2)
    ElMessage.success('已拒绝')
    fetchList()
  } catch (error) {
    ElMessage.error(error?.message || '操作失败')
  }
}

function handleDelete(row) {
  ElMessageBox.confirm('确定删除这条评论吗？删除后将无法恢复。', '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteComment(row.id)
      ElMessage.success('删除成功')
      if (list.value.length === 1 && pagination.page > 1) {
        pagination.page -= 1
      }
      fetchList()
    })
    .catch((error) => {
      if (error !== 'cancel' && error !== 'close') {
        ElMessage.error('删除失败')
      }
    })
}
</script>

<style scoped lang="scss">
.comment-page {
  height: 100%;
  min-height: 0;
}

.comment-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.comment-card :deep(.el-card__body) {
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

.keyword-input {
  width: 260px;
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

.content-text {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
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
  .keyword-input {
    width: 100%;
  }

  .pagination-bar {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
