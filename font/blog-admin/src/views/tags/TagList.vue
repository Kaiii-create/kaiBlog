<template>
  <div class="tag-page">
    <el-card shadow="never" class="tag-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="openDialog()">
            <el-icon><Plus /></el-icon>
            添加标签
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="keyword"
            class="keyword-input"
            placeholder="请输入标签名称或标识"
            clearable
            @keyup.enter="handleSearch"
          />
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

          <el-table-column label="标签名称" min-width="180">
            <template #default="{ row }">
              <el-tag :color="row.color || '#4f6ef7'" effect="dark" class="tag-chip">
                {{ row.name }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column prop="slug" label="标识" min-width="180" show-overflow-tooltip>
            <template #default="{ row }">/{{ row.slug }}</template>
          </el-table-column>

          <el-table-column prop="article_count" label="文章数" width="100" align="center" />

          <el-table-column label="颜色值" width="140" align="center">
            <template #default="{ row }">
              <span class="color-text">{{ row.color || '#4f6ef7' }}</span>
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
      :title="editId ? '编辑标签' : '新增标签'"
      width="480px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
        <el-form-item label="标签名称" prop="name">
          <el-input
            v-model="form.name"
            maxlength="50"
            show-word-limit
            placeholder="请输入标签名称"
          />
        </el-form-item>

        <el-form-item label="标签标识" prop="slug">
          <el-input
            v-model="form.slug"
            maxlength="100"
            show-word-limit
            placeholder="请输入标签英文标识"
          >
            <template #prefix>/</template>
          </el-input>
        </el-form-item>

        <el-form-item label="标签颜色">
          <el-color-picker v-model="form.color" :predefine="preColors" />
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
import { adminApi } from '../../api'

const loading = ref(false)
const list = ref([])
const keyword = ref('')
const dialogVisible = ref(false)
const editId = ref(null)
const submitLoading = ref(false)
const formRef = ref(null)

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const preColors = ['#4f6ef7', '#06b6d4', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#64748b']

const form = reactive({
  name: '',
  slug: '',
  color: '#4f6ef7',
})

const rules = {
  name: [{ required: true, message: '请输入标签名称', trigger: 'blur' }],
  slug: [{ required: true, message: '请输入标签标识', trigger: 'blur' }],
}

onMounted(() => {
  fetchList()
})

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getTags({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: keyword.value || undefined,
    })
    const data = res.data || {}
    list.value = data.list || data || []
    pagination.total = data.pagination?.total || list.value.length || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取标签列表失败')
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  pagination.page = 1
  fetchList()
}

function handleReset() {
  keyword.value = ''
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
    form.name = row.name || ''
    form.slug = row.slug || ''
    form.color = row.color || '#4f6ef7'
  } else {
    form.name = ''
    form.slug = ''
    form.color = '#4f6ef7'
  }
  dialogVisible.value = true
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  submitLoading.value = true
  try {
    const payload = {
      name: form.name,
      slug: form.slug,
      color: form.color,
    }

    if (editId.value) {
      await adminApi.updateTag(editId.value, payload)
      ElMessage.success('标签更新成功')
    } else {
      await adminApi.createTag(payload)
      ElMessage.success('标签创建成功')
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
  ElMessageBox.confirm(`确定删除标签“${row.name}”吗？删除后将无法恢复。`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteTag(row.id)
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
.tag-page {
  height: 100%;
  min-height: 0;
}

.tag-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.tag-card :deep(.el-card__body) {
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

.tag-chip {
  border: none;
}

.color-text {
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
