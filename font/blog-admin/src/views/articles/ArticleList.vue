<template>
  <div class="article-page">
    <el-card shadow="never" class="article-card">
      <div class="toolbar">
        <div class="toolbar-left">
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
          <el-button class="icon-button" title="刷新列表" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="filters.keyword"
            class="keyword-input"
            placeholder="搜索标题或摘要..."
            clearable
            @keyup.enter="handleSearch"
            @clear="handleSearch"
          >
            <template #prefix><el-icon><Search /></el-icon></template>
          </el-input>

          <el-select
            v-model="filters.category_id"
            clearable
            filterable
            placeholder="全部栏目"
            style="width: 148px"
            @change="handleSearch"
          >
            <el-option
              v-for="item in categoryOptions"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            />
          </el-select>

          <el-select
            v-model="filters.status"
            clearable
            placeholder="状态"
            style="width: 110px"
            @change="handleSearch"
          >
            <el-option label="已发布" :value="1" />
            <el-option label="草稿" :value="0" />
            <el-option label="隐藏" :value="2" />
          </el-select>

          <el-button
            :type="showMoreFilters || activeMoreFilterCount ? 'primary' : 'default'"
            plain
            @click="showMoreFilters = !showMoreFilters"
          >
            筛选{{ activeMoreFilterCount ? ` (${activeMoreFilterCount})` : '' }}
          </el-button>

          <el-button type="primary" @click="handleSearch">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
        </div>
      </div>

      <div v-if="showMoreFilters" class="sub-filters">
        <el-select
          v-model="filters.access_type"
          clearable
          placeholder="访问权限"
          style="width: 140px"
          @change="handleSearch"
        >
          <el-option label="公开可见" value="public" />
          <el-option label="登录可见" value="login" />
          <el-option label="积分解锁" value="points" />
        </el-select>
        <el-select
          v-model="filters.comment_enabled"
          clearable
          placeholder="评论状态"
          style="width: 140px"
          @change="handleSearch"
        >
          <el-option label="允许评论" :value="1" />
          <el-option label="关闭评论" :value="0" />
        </el-select>
      </div>

      <div class="table-wrapper">
        <el-table
          ref="tableRef"
          v-loading="loading"
          :data="list"
          height="100%"
          @selection-change="handleSelectionChange"
        >
          <el-table-column type="selection" width="44" align="center" />
          <el-table-column prop="id" label="ID" width="68" align="center" />

          <el-table-column label="文章标题" min-width="280" show-overflow-tooltip>
            <template #default="{ row }">
              <div class="title-cell">
                <div class="title-row">
                  <button type="button" class="title-link" @click="goEdit(row.id)">
                    {{ row.title }}
                  </button>
                  <div class="flag-group">
                    <el-tag v-if="Number(row.is_top) === 1" size="small" type="danger" effect="light">置顶</el-tag>
                    <el-tag v-if="Number(row.is_recommend) === 1" size="small" type="warning" effect="light">推荐</el-tag>
                  </div>
                </div>
                <div v-if="row.summary" class="summary-text">{{ row.summary }}</div>
              </div>
            </template>
          </el-table-column>

          <el-table-column label="栏目" width="130" align="center" show-overflow-tooltip>
            <template #default="{ row }">
              {{ getCategoryName(row.category_id) }}
            </template>
          </el-table-column>

          <el-table-column label="权限 / 积分" width="120" align="center">
            <template #default="{ row }">
              <el-tag :type="accessTypeTag(row.access_type)" size="small" effect="light">
                {{ accessTypeLabel(row.access_type) }}
                <template v-if="row.access_type === 'points' && Number(row.points_cost || 0) > 0">
                  · {{ Number(row.points_cost) }}
                </template>
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="评论" width="76" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.comment_enabled) === 1 ? 'success' : 'info'" size="small" effect="light">
                {{ Number(row.comment_enabled) === 1 ? '开启' : '关闭' }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="数据" width="135" align="center">
            <template #default="{ row }">
              <span class="metrics-inline" title="浏览 / 点赞 / 评论">
                {{ row.view_count || 0 }} / {{ row.like_count || 0 }} / {{ row.comment_count || 0 }}
              </span>
            </template>
          </el-table-column>

          <el-table-column label="状态" width="88" align="center">
            <template #default="{ row }">
              <el-tag :type="statusType(row.status)" size="small" effect="light">
                {{ statusLabel(row.status) }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="发布时间" width="160" align="center" class-name="publish-time-column">
            <template #default="{ row }">
              <span class="publish-time-text">{{ formatTime(row.published_at || row.created_at) }}</span>
            </template>
          </el-table-column>

          <el-table-column label="操作" width="186" fixed="right" align="center" class-name="article-action-column">
            <template #default="{ row }">
              <div class="action-group">
                <el-button link type="primary" size="small" @click="goEdit(row.id)">编辑</el-button>
                <el-button link type="info" size="small" @click="handleViewUnlockLogs(row)">解锁记录</el-button>
                <el-button link type="danger" size="small" @click="handleDelete(row)">删除</el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <div class="pagination-bar">
        <div class="pagination-total">共 {{ pagination.total }} 篇文章</div>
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

    <el-dialog v-model="unlockDialogVisible" title="文章解锁记录" width="720px">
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
import { computed, onMounted, reactive, ref } from 'vue'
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
const showMoreFilters = ref(false)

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

const activeMoreFilterCount = computed(() => {
  let count = 0
  if (filters.access_type) count += 1
  if (filters.comment_enabled !== undefined && filters.comment_enabled !== '') count += 1
  return count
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
  router.push('/articles/create')
}

function goEdit(id) {
  router.push(`/articles/edit/${id}`)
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
    points: '积分',
  })[type] || '公开'
}

function accessTypeTag(type) {
  return ({
    public: 'success',
    login: 'warning',
    points: 'danger',
  })[type] || 'info'
}

function formatTime(value) {
  if (!value) return '-'
  return String(value).slice(0, 16).replace('T', ' ')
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
}

.article-card :deep(.el-card__body) {
  height: 100%;
  min-height: 0;
  display: flex;
  flex-direction: column;
  padding: var(--card-padding, 16px);
}

.toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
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

.sub-filters {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  padding: 10px 12px;
  margin-bottom: 12px;
  border-radius: 9px;
  background: var(--color-bg-soft);
  border: 1px solid var(--color-border-light);
}

.keyword-input {
  width: 210px;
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

.title-row {
  display: flex;
  align-items: center;
  gap: 8px;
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
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;

  &:hover {
    color: var(--color-primary);
  }
}

.flag-group {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
}

.summary-text {
  margin-top: 2px;
  font-size: 12px;
  color: var(--color-text-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.metrics-inline {
  font-size: 12.5px;
  color: var(--color-text-secondary);
  font-variant-numeric: tabular-nums;
}

.action-group {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  flex-wrap: nowrap;
}

.action-group :deep(.el-button) {
  margin-left: 0;
}

.publish-time-text {
  display: inline-block;
  white-space: nowrap;
  font-size: 12.5px;
  color: var(--color-text-secondary);
  font-variant-numeric: tabular-nums;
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
  padding-top: 12px;
}

.pagination-total {
  color: var(--color-text-muted);
  font-size: 13px;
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
