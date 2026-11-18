<template>
  <div class="channel-page">
    <el-card shadow="never" class="channel-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="openDialog()">
            <el-icon><Plus /></el-icon>
            新增渠道
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="filters.keyword"
            class="keyword-input"
            placeholder="请输入渠道名称或模型"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select
            v-model="filters.type"
            clearable
            placeholder="全部类型"
            style="width: 150px"
          >
            <el-option label="OpenAI" value="openai" />
            <el-option label="DeepSeek" value="deepseek" />
            <el-option label="Claude" value="claude" />
            <el-option label="Gemini" value="gemini" />
            <el-option label="Ollama" value="ollama" />
            <el-option label="其他" value="other" />
          </el-select>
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
          empty-text="暂无渠道数据"
        >
          <el-table-column prop="id" label="ID" width="80" align="center" />

          <el-table-column label="渠道名称" min-width="180">
            <template #default="{ row }">
              <div class="channel-name">{{ row.name }}</div>
            </template>
          </el-table-column>

          <el-table-column label="类型" width="120" align="center">
            <template #default="{ row }">
              <el-tag size="small" effect="plain">{{ row.type || '-' }}</el-tag>
            </template>
          </el-table-column>

          <el-table-column label="模型" min-width="180" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.model || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="接口地址" min-width="260" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.api_url || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="API Key" min-width="180" show-overflow-tooltip>
            <template #default="{ row }">
              <span class="masked-key">{{ maskKey(row.api_key) }}</span>
            </template>
          </el-table-column>

          <el-table-column label="排序" prop="sort" width="90" align="center" />

          <el-table-column label="状态" width="100" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.status) === 1 ? 'success' : 'danger'" size="small" effect="plain">
                {{ Number(row.status) === 1 ? '启用' : '禁用' }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="操作" width="220" fixed="right" align="center">
            <template #default="{ row }">
              <el-button type="success" size="small" @click="handleTest(row)">测试</el-button>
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
      :title="editId ? '编辑渠道' : '新增渠道'"
      width="620px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="96px">
        <el-form-item label="渠道名称" prop="name">
          <el-input v-model="form.name" placeholder="如：DeepSeek 主渠道" />
        </el-form-item>

        <el-form-item label="类型" prop="type">
          <el-select v-model="form.type" style="width: 100%">
            <el-option label="OpenAI" value="openai" />
            <el-option label="DeepSeek" value="deepseek" />
            <el-option label="Claude" value="claude" />
            <el-option label="Gemini" value="gemini" />
            <el-option label="Ollama" value="ollama" />
            <el-option label="其他" value="other" />
          </el-select>
        </el-form-item>

        <el-form-item label="API Key" prop="api_key">
          <el-input v-model="form.api_key" type="password" show-password placeholder="请输入 API Key" />
        </el-form-item>

        <el-form-item label="接口地址" prop="api_url">
          <el-input v-model="form.api_url" placeholder="https://api.deepseek.com/v1" />
        </el-form-item>

        <el-form-item label="模型名称" prop="model">
          <el-input v-model="form.model" placeholder="例如：deepseek-chat" />
        </el-form-item>

        <el-form-item label="排序">
          <el-input-number v-model="form.sort" :min="0" :max="999" />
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
  type: undefined,
  status: undefined,
})

const dialogVisible = ref(false)
const editId = ref(null)
const submitLoading = ref(false)
const formRef = ref(null)

const form = reactive({
  name: '',
  type: 'deepseek',
  api_key: '',
  api_url: '',
  model: '',
  sort: 0,
  status: 1,
})

const rules = {
  name: [{ required: true, message: '请输入渠道名称', trigger: 'blur' }],
  type: [{ required: true, message: '请选择类型', trigger: 'change' }],
  api_key: [{ required: true, message: '请输入 API Key', trigger: 'blur' }],
}

onMounted(() => {
  fetchList()
})

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getAiChannels({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: filters.keyword || undefined,
      type: filters.type || undefined,
      status: filters.status,
    })
    const data = res.data || {}
    list.value = data.list || []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取渠道列表失败')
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
  filters.type = undefined
  filters.status = undefined
  pagination.page = 1
  fetchList()
}

function handleSizeChange() {
  pagination.page = 1
  fetchList()
}

function maskKey(key) {
  if (!key) return '-'
  if (key.length <= 8) return '*'.repeat(key.length)
  return `${key.slice(0, 4)}****${key.slice(-4)}`
}

function openDialog(row = null) {
  editId.value = row?.id || null
  if (row) {
    Object.assign(form, {
      name: row.name || '',
      type: row.type || 'deepseek',
      api_key: row.api_key || '',
      api_url: row.api_url || '',
      model: row.model || '',
      sort: row.sort || 0,
      status: Number(row.status ?? 1),
    })
  } else {
    Object.assign(form, {
      name: '',
      type: 'deepseek',
      api_key: '',
      api_url: '',
      model: '',
      sort: 0,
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
      await adminApi.updateAiChannel(editId.value, form)
      ElMessage.success('渠道更新成功')
    } else {
      await adminApi.createAiChannel(form)
      ElMessage.success('渠道创建成功')
    }
    dialogVisible.value = false
    fetchList()
  } catch (error) {
    ElMessage.error(error?.message || '保存失败')
  } finally {
    submitLoading.value = false
  }
}

async function handleTest(row) {
  try {
    const res = await adminApi.testAiChannel(row.id)
    const text = res?.data?.response ? `，响应：${res.data.response}` : ''
    ElMessage.success(`连接测试成功${text}`)
  } catch (error) {
    ElMessage.error(error?.message || '连接测试失败')
  }
}

function handleDelete(row) {
  ElMessageBox.confirm(`确定删除渠道“${row.name}”吗？删除后将无法恢复。`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteAiChannel(row.id)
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
.channel-page {
  height: 100%;
  min-height: 0;
}

.channel-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.channel-card :deep(.el-card__body) {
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

.channel-name {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.masked-key {
  color: var(--el-text-color-secondary);
  font-family: 'SF Mono', 'Fira Code', monospace;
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
