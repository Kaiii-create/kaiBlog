<template>
  <div class="article-page">
    <el-card shadow="never" class="article-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="goCreate">
            <el-icon><Plus /></el-icon>
            发布文章
          </el-button>
          <el-button
            type="danger"
            plain
            :disabled="!selectedRows.length"
            @click="handleBatchDelete"
          >
            批量删除
            <span v-if="selectedRows.length">({{ selectedRows.length }})</span>
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="filters.keyword"
            class="keyword-input"
            placeholder="请输入标题或摘要"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select
            v-model="filters.category_id"
            clearable
            filterable
            placeholder="全部栏目"
            style="width: 180px"
          >
            <el-option
              v-for="item in categoryOptions"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            />
          </el-select>
          <el-select
            v-model="filters.access_type"
            clearable
            placeholder="全部权限"
            style="width: 160px"
          >
            <el-option label="公开可见" value="public" />
            <el-option label="登录可见" value="login" />
            <el-option label="积分解锁" value="points" />
          </el-select>
          <el-select
            v-model="filters.comment_enabled"
            clearable
            placeholder="评论状态"
            style="width: 150px"
          >
            <el-option label="允许评论" :value="1" />
            <el-option label="关闭评论" :value="0" />
          </el-select>
          <el-select
            v-model="filters.status"
            clearable
            placeholder="全部状态"
            style="width: 150px"
          >
            <el-option label="已发布" :value="1" />
            <el-option label="草稿" :value="0" />
            <el-option label="隐藏" :value="2" />
          </el-select>
          <el-button type="primary" class="icon-button" @click="handleSearch">
            <el-icon><Search /></el-icon>
          </el-button>
          <el-button @click="handleReset">重置</el-button>
        </div>
      </div>

      <div class="table-wrapper">
        <el-table
          ref="tableRef"
          v-loading="loading"
          :data="list"
          border
          height="100%"
          @selection-change="handleSelectionChange"
        >
          <el-table-column type="selection" width="48" align="center" />
          <el-table-column prop="id" label="ID" width="80" align="center" />

          <el-table-column label="标题" min-width="300" show-overflow-tooltip>
            <template #default="{ row }">
              <div class="title-cell">
                <div class="title-row">
                  <div class="title-text">{{ row.title }}</div>
                  <div class="flag-group">
                    <el-tag v-if="Number(row.is_top) === 1" size="small" type="danger" effect="plain">置顶</el-tag>
                    <el-tag v-if="Number(row.is_recommend) === 1" size="small" type="warning" effect="plain">推荐</el-tag>
                  </div>
                </div>
                <div v-if="row.summary" class="summary-text">{{ row.summary }}</div>
              </div>
            </template>
          </el-table-column>

          <el-table-column label="栏目" width="150" align="center" show-overflow-tooltip>
            <template #default="{ row }">
              {{ getCategoryName(row.category_id) }}
            </template>
          </el-table-column>

          <el-table-column label="访问权限" width="120" align="center">
            <template #default="{ row }">
              <el-tag :type="accessTypeTag(row.access_type)" size="small" effect="plain">
                {{ accessTypeLabel(row.access_type) }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="积分" width="90" align="center">
            <template #default="{ row }">
              {{ Number(row.points_cost || 0) }}
            </template>
          </el-table-column>

          <el-table-column label="评论" width="90" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.comment_enabled) === 1 ? 'success' : 'info'" size="small" effect="plain">
                {{ Number(row.comment_enabled) === 1 ? '开启' : '关闭' }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column prop="view_count" label="浏览量" width="100" align="center" />
          <el-table-column prop="like_count" label="点赞" width="90" align="center" />
          <el-table-column prop="comment_count" label="评论数" width="100" align="center" />

          <el-table-column label="状态" width="100" align="center">
            <template #default="{ row }">
              <el-tag :type="statusType(row.status)" size="small" effect="plain">
                {{ statusLabel(row.status) }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="发布时间" width="190" align="center" class-name="publish-time-column">
            <template #default="{ row }">
              <span class="publish-time-text">{{ row.published_at || row.created_at || '-' }}</span>
            </template>
          </el-table-column>

          <el-table-column label="操作" width="300" fixed="right" align="center" class-name="article-action-column">
            <template #default="{ row }">
              <div class="action-group">
                <el-button type="primary" size="small" @click="goEdit(row.id)">编辑</el-button>
                <el-button plain size="small" @click="handleViewUnlockLogs(row)">解锁记录</el-button>
                <el-button type="danger" size="small" @click="handleDelete(row)">删除</el-button>
              </div>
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

    <el-dialog v-model="unlockDialogVisible" title="文章解锁记录" width="760px">
      <el-table :data="unlockLogs" border>
        <el-table-column prop="id" label="ID" width="80" align="center" />
        <el-table-column label="用户" min-width="160">
          <template #default="{ row }">
            {{ row.user?.nickname || row.user?.username || '-' }}
          </template>
        </el-table-column>
        <el-table-column prop="points_cost" label="消耗积分" width="100" align="center" />
        <el-table-column label="解锁时间" width="180" align="center">
          <template #default="{ row }">
            {{ row.created_at || '-' }}
          </template>
        </el-table-column>
      </el-table>
    </el-dialog>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Refresh, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../api'

const router = useRouter()

const loading = ref(false)
const tableRef = ref(null)
const list = ref([])
const categories = ref([])
const categoryOptions = ref([])
const unlockDialogVisible = ref(false)
const unlockLogs = ref([])
const selectedRows = ref([])

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const filters = reactive({
  keyword: '',
  category_id: undefined,
  status: undefined,
  access_type: undefined,
  comment_enabled: undefined,
})

onMounted(async () => {
  await loadCategories()
  fetchList()
})

async function loadCategories() {
  try {
    const res = await adminApi.getAllCategories({ content_type: 'article', tree: 1 })
    const source = res.data?.list || res.data || []
    categories.value = source
    categoryOptions.value = flattenCategories(source)
  } catch {
    categories.value = []
    categoryOptions.value = []
  }
}

async function fetchList() {
  loading.value = true
  try {
    const params = {
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: filters.keyword || undefined,
      category_id: filters.category_id || undefined,
      status: filters.status,
      access_type: filters.access_type,
      comment_enabled: filters.comment_enabled,
    }
    const res = await adminApi.getArticles(params)
    const data = res.data || {}
    list.value = data.list || []
    selectedRows.value = []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取文章列表失败')
  } finally {
    loading.value = false
  }
}

function handleSelectionChange(rows) {
  selectedRows.value = rows || []
}

function handleSearch() {
  pagination.page = 1
  fetchList()
}

function handleReset() {
  filters.keyword = ''
  filters.category_id = undefined
  filters.status = undefined
  filters.access_type = undefined
  filters.comment_enabled = undefined
  pagination.page = 1
  fetchList()
}

function handleSizeChange() {
  pagination.page = 1
  fetchList()
}

function goCreate() {
  router.push('/admin/articles/create')
}

function goEdit(id) {
  router.push(`/admin/articles/edit/${id}`)
}

function getCategoryName(id) {
  const item = categoryOptions.value.find((entry) => entry.id === id)
  return item?.name || '-'
}

function statusType(status) {
  if (Number(status) === 1) return 'success'
  if (Number(status) === 0) return 'warning'
  return 'info'
}

function statusLabel(status) {
  if (Number(status) === 1) return '已发布'
  if (Number(status) === 0) return '草稿'
  return '隐藏'
}

function accessTypeLabel(type) {
  return ({
    public: '公开',
    login: '登录可见',
    points: '积分解锁',
  })[type] || '公开'
}

function accessTypeTag(type) {
  return ({
    public: 'success',
    login: 'warning',
    points: 'danger',
  })[type] || 'info'
}

async function handleViewUnlockLogs(row) {
  try {
    const res = await adminApi.getArticleUnlockLogs(row.id)
    unlockLogs.value = res.data?.list || []
    unlockDialogVisible.value = true
  } catch (error) {
    ElMessage.error(error?.message || '获取解锁记录失败')
  }
}

function handleDelete(row) {
  ElMessageBox.confirm(`确定删除文章“${row.title}”吗？删除后将无法恢复。`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteArticle(row.id)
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

function handleBatchDelete() {
  const ids = selectedRows.value.map((row) => row.id).filter(Boolean)
  if (!ids.length) {
    ElMessage.info('请选择要删除的文章')
    return
  }

  ElMessageBox.confirm(`确定批量删除选中的 ${ids.length} 篇文章吗？删除后将无法恢复。`, '批量删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.batchDeleteArticles(ids)
      ElMessage.success('批量删除成功')
      tableRef.value?.clearSelection?.()
      if (ids.length >= list.value.length && pagination.page > 1) {
        pagination.page -= 1
      }
      fetchList()
    })
    .catch((error) => {
      if (error !== 'cancel' && error !== 'close') {
        ElMessage.error('批量删除失败')
      }
    })
}

function flattenCategories(source, depth = 0) {
  const rows = []
  for (const item of source || []) {
    rows.push({
      id: item.id,
      name: `${'— '.repeat(depth)}${item.name}`,
    })
    if (item.children?.length) {
      rows.push(...flattenCategories(item.children, depth + 1))
    }
  }
  return rows
}
</script>

<style scoped lang="scss">
.article-page {
  height: 100%;
  min-height: 0;
}

.article-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.article-card :deep(.el-card__body) {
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
  flex-wrap: wrap;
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

.title-cell {
  min-width: 0;
}

.title-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.title-text {
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.flag-group {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  flex-shrink: 0;
}

.summary-text {
  margin-top: 4px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.action-group {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  flex-wrap: nowrap;
  min-width: 260px;
}

.action-group :deep(.el-button) {
  margin-left: 0;
}

.publish-time-text {
  display: inline-block;
  white-space: nowrap;
}

.table-wrapper :deep(.publish-time-column .cell),
.table-wrapper :deep(.article-action-column .cell) {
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
