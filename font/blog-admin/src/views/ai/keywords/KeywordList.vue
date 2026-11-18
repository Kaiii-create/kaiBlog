<template>
  <div class="keyword-page">
    <el-card shadow="never" class="keyword-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button @click="handleBatchGenerate" :loading="batchLoading">
            <el-icon><MagicStick /></el-icon>
            批量生成
          </el-button>
          <el-button type="primary" @click="openDialog()">
            <el-icon><Plus /></el-icon>
            新增关键词
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="filters.keyword"
            class="keyword-input"
            placeholder="请输入关键词"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select
            v-model="filters.status"
            clearable
            placeholder="全部状态"
            style="width: 150px"
          >
            <el-option label="启用" :value="1" />
            <el-option label="禁用" :value="0" />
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
          empty-text="暂无关键词数据"
        >
          <el-table-column prop="id" label="ID" width="80" align="center" />

          <el-table-column label="关键词" min-width="220" show-overflow-tooltip>
            <template #default="{ row }">
              <div class="keyword-name">{{ row.keyword }}</div>
            </template>
          </el-table-column>

          <el-table-column label="栏目" width="150" align="center" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.category?.name || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="模板" min-width="180" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.template?.name || '默认模板' }}
            </template>
          </el-table-column>

          <el-table-column label="渠道" width="160" align="center" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.channel?.name || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="目标数" prop="article_count" width="90" align="center" />

          <el-table-column label="已生成" prop="generated_count" width="90" align="center" />

          <el-table-column label="状态" width="100" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.status) === 1 ? 'success' : 'danger'" size="small" effect="plain">
                {{ Number(row.status) === 1 ? '启用' : '禁用' }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="操作" width="240" fixed="right" align="center">
            <template #default="{ row }">
              <el-button type="success" size="small" @click="handleGenerate(row)">生成</el-button>
              <el-button type="primary" size="small" @click="openDialog(row)">编辑</el-button>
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

    <el-dialog
      v-model="dialogVisible"
      :title="editId ? '编辑关键词' : '新增关键词'"
      width="640px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="96px">
        <el-form-item label="关键词" prop="keyword">
          <el-input v-model="form.keyword" placeholder="例如：Vue3 最佳实践" />
        </el-form-item>

        <el-form-item label="所属栏目" prop="category_id">
          <el-select v-model="form.category_id" style="width: 100%">
            <el-option
              v-for="item in categories"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="AI 模板" prop="template_id">
          <el-select v-model="form.template_id" style="width: 100%" clearable>
            <el-option
              v-for="item in templates"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="AI 渠道" prop="channel_id">
          <el-select v-model="form.channel_id" style="width: 100%">
            <el-option
              v-for="item in channels"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="目标篇数" prop="article_count">
          <el-input-number v-model="form.article_count" :min="1" :max="999" />
        </el-form-item>

        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">启用</el-radio>
            <el-radio :value="0">禁用</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitLoading" @click="handleSubmit">确认</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { MagicStick, Plus, Refresh, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../../api'

const loading = ref(false)
const list = ref([])
const categories = ref([])
const templates = ref([])
const channels = ref([])

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const filters = reactive({
  keyword: '',
  status: undefined,
})

const dialogVisible = ref(false)
const editId = ref(null)
const submitLoading = ref(false)
const batchLoading = ref(false)
const formRef = ref(null)

const form = reactive({
  keyword: '',
  category_id: null,
  template_id: null,
  channel_id: null,
  article_count: 5,
  status: 1,
})

const rules = {
  keyword: [{ required: true, message: '请输入关键词', trigger: 'blur' }],
  category_id: [{ required: true, message: '请选择栏目', trigger: 'change' }],
  channel_id: [{ required: true, message: '请选择 AI 渠道', trigger: 'change' }],
}

onMounted(async () => {
  await loadOptions()
  fetchList()
})

async function loadOptions() {
  try {
    const [catRes, tplRes, chRes] = await Promise.all([
      adminApi.getAllCategories(),
      adminApi.getAiTemplates(),
      adminApi.getAiChannels({ page: 1, page_size: 100 }),
    ])

    if (catRes.code === 0) categories.value = catRes.data.list || catRes.data || []
    if (tplRes.code === 0) templates.value = tplRes.data.list || tplRes.data || []
    if (chRes.code === 0) channels.value = chRes.data.list || chRes.data || []
  } catch (error) {
    ElMessage.error(error?.message || '加载选项失败')
  }
}

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getAiKeywords({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: filters.keyword || undefined,
      status: filters.status,
    })
    const data = res.data || {}
    list.value = data.list || []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取关键词列表失败')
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
  filters.status = undefined
  pagination.page = 1
  fetchList()
}

function handleSizeChange() {
  pagination.page = 1
  fetchList()
}

function openDialog(row = null) {
  editId.value = row?.id || null
  if (row) {
    Object.assign(form, {
      keyword: row.keyword || '',
      category_id: row.category_id ?? null,
      template_id: row.template_id ?? null,
      channel_id: row.channel_id ?? null,
      article_count: row.article_count ?? 5,
      status: Number(row.status ?? 1),
    })
  } else {
    Object.assign(form, {
      keyword: '',
      category_id: null,
      template_id: null,
      channel_id: null,
      article_count: 5,
      status: 1,
    })
  }
  dialogVisible.value = true
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  submitLoading.value = true
  try {
    if (editId.value) {
      await adminApi.updateAiKeyword(editId.value, form)
      ElMessage.success('关键词更新成功')
    } else {
      await adminApi.createAiKeyword(form)
      ElMessage.success('关键词创建成功')
    }
    dialogVisible.value = false
    fetchList()
  } catch (error) {
    ElMessage.error(error?.message || '保存失败')
  } finally {
    submitLoading.value = false
  }
}

async function handleGenerate(row) {
  try {
    const res = await adminApi.generateAiArticle(row.id, 1)
    const count = res?.data?.count ?? 0
    ElMessage.success(`已创建 ${count} 个生成任务`)
  } catch (error) {
    ElMessage.error(error?.message || '生成任务创建失败')
  }
}

async function handleBatchGenerate() {
  batchLoading.value = true
  try {
    const res = await adminApi.batchGenerateAi({ count: 1 })
    const count = res?.data?.count ?? 0
    ElMessage.success(`已创建 ${count} 个生成任务`)
    fetchList()
  } catch (error) {
    ElMessage.error(error?.message || '批量生成失败')
  } finally {
    batchLoading.value = false
  }
}

function handleDelete(row) {
  ElMessageBox.confirm(`确定删除关键词“${row.keyword}”吗？删除后将无法恢复。`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteAiKeyword(row.id)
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

function resetForm() {
  formRef.value?.resetFields()
  editId.value = null
}
</script>

<style scoped lang="scss">
.keyword-page {
  height: 100%;
  min-height: 0;
}

.keyword-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.keyword-card :deep(.el-card__body) {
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

.keyword-name {
  font-weight: 600;
  color: var(--el-text-color-primary);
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
