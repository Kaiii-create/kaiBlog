<template>
  <div class="template-page">
    <el-card shadow="never" class="template-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="openDialog()">
            <el-icon><Plus /></el-icon>
            新增模板
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="filters.keyword"
            class="keyword-input"
            placeholder="请输入模板名称或提示词"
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
          empty-text="暂无模板数据"
        >
          <el-table-column prop="id" label="ID" width="80" align="center" />

          <el-table-column label="模板名称" min-width="180" show-overflow-tooltip>
            <template #default="{ row }">
              <div class="template-name">{{ row.name }}</div>
            </template>
          </el-table-column>

          <el-table-column label="提示词预览" min-width="420" show-overflow-tooltip>
            <template #default="{ row }">
              <span class="prompt-preview">{{ formatPrompt(row.prompt) }}</span>
            </template>
          </el-table-column>

          <el-table-column label="状态" width="100" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.status) === 1 ? 'success' : 'danger'" size="small" effect="plain">
                {{ Number(row.status) === 1 ? '启用' : '禁用' }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="操作" width="160" fixed="right" align="center">
            <template #default="{ row }">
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
      :title="editId ? '编辑模板' : '新增模板'"
      width="720px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="84px">
        <el-form-item label="模板名" prop="name">
          <el-input v-model="form.name" placeholder="例如：技术文章模板" />
        </el-form-item>

        <el-form-item label="提示词" prop="prompt">
          <el-input
            v-model="form.prompt"
            type="textarea"
            :rows="12"
            resize="vertical"
            placeholder="输入提示词，使用 {keyword} 作为关键词占位符"
          />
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
import { Plus, Refresh, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../../api'

const loading = ref(false)
const list = ref([])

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
const formRef = ref(null)

const form = reactive({
  name: '',
  prompt: '',
  status: 1,
})

const rules = {
  name: [{ required: true, message: '请输入模板名称', trigger: 'blur' }],
  prompt: [{ required: true, message: '请输入提示词', trigger: 'blur' }],
}

onMounted(() => {
  fetchList()
})

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getAiTemplates({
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
    ElMessage.error(error?.message || '获取模板列表失败')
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

function formatPrompt(prompt) {
  if (!prompt) return '-'
  return prompt.replace(/\s+/g, ' ').trim().slice(0, 120)
}

function openDialog(row = null) {
  editId.value = row?.id || null
  if (row) {
    Object.assign(form, {
      name: row.name || '',
      prompt: row.prompt || '',
      status: Number(row.status ?? 1),
    })
  } else {
    Object.assign(form, {
      name: '',
      prompt: '',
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
      await adminApi.updateAiTemplate(editId.value, form)
      ElMessage.success('模板更新成功')
    } else {
      await adminApi.createAiTemplate(form)
      ElMessage.success('模板创建成功')
    }
    dialogVisible.value = false
    fetchList()
  } catch (error) {
    ElMessage.error(error?.message || '保存失败')
  } finally {
    submitLoading.value = false
  }
}

function handleDelete(row) {
  ElMessageBox.confirm(`确定删除模板“${row.name}”吗？删除后将无法恢复。`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteAiTemplate(row.id)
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
.template-page {
  height: 100%;
  min-height: 0;
}

.template-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.template-card :deep(.el-card__body) {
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

.template-name {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.prompt-preview {
  color: var(--el-text-color-secondary);
  font-size: 13px;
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
