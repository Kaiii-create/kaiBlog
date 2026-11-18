<template>
  <div class="friend-link-page">
    <el-card shadow="never" class="friend-link-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="openDialog()">
            <el-icon><Plus /></el-icon>
            新增友链
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="keyword"
            class="keyword-input"
            placeholder="请输入显示名称或链接地址"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select v-model="status" class="status-select" clearable placeholder="全部状态">
            <el-option label="显示" :value="1" />
            <el-option label="隐藏" :value="0" />
          </el-select>
          <el-button type="primary" class="icon-button" @click="handleSearch">
            <el-icon><Search /></el-icon>
          </el-button>
          <el-button @click="handleReset">重置</el-button>
        </div>
      </div>

      <div class="table-wrapper">
        <el-table v-loading="loading" :data="list" border height="100%">
          <el-table-column prop="id" label="ID" width="80" align="center" />

          <el-table-column label="Logo" width="100" align="center">
            <template #default="{ row }">
              <div class="logo-cell">
                <img v-if="row.logo" :src="resolveAssetUrl(row.logo)" class="logo-image" />
                <span v-else class="logo-empty">无</span>
              </div>
            </template>
          </el-table-column>

          <el-table-column prop="title" label="显示名称" min-width="160" />

          <el-table-column prop="url" label="链接地址" min-width="260" show-overflow-tooltip />

          <el-table-column prop="description" label="简介" min-width="220" show-overflow-tooltip />

          <el-table-column prop="sort" label="排序" width="90" align="center" />

          <el-table-column label="状态" width="90" align="center">
            <template #default="{ row }">
              <el-tag :type="row.status === 1 ? 'success' : 'info'">
                {{ row.status === 1 ? '显示' : '隐藏' }}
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

    <input ref="fileInput" type="file" accept="image/*" style="display: none" @change="onFileSelected" />

    <el-dialog
      v-model="dialogVisible"
      :title="editId ? '编辑友链' : '新增友链'"
      width="560px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="92px">
        <el-form-item label="显示名称" prop="title">
          <el-input v-model="form.title" maxlength="120" show-word-limit placeholder="例如 OpenAI" />
        </el-form-item>

        <el-form-item label="链接地址" prop="url">
          <el-input v-model="form.url" maxlength="255" placeholder="例如 https://openai.com" />
        </el-form-item>

        <el-form-item label="Logo">
          <div class="logo-upload" @click="triggerUpload">
            <img v-if="form.logo" :src="resolveAssetUrl(form.logo)" class="logo-upload__preview" />
            <div v-else class="logo-upload__placeholder">
              <el-icon><Plus /></el-icon>
              <span>上传 Logo</span>
            </div>
          </div>
        </el-form-item>

        <el-form-item label="简介">
          <el-input v-model="form.description" type="textarea" :rows="3" maxlength="255" show-word-limit />
        </el-form-item>

        <el-form-item label="排序">
          <el-input-number v-model="form.sort" :min="0" :max="9999" controls-position="right" style="width: 100%" />
        </el-form-item>

        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">显示</el-radio>
            <el-radio :value="0">隐藏</el-radio>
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
import { adminApi, resolveAssetUrl } from '../../api'

const loading = ref(false)
const list = ref([])
const keyword = ref('')
const status = ref('')
const dialogVisible = ref(false)
const editId = ref(null)
const submitLoading = ref(false)
const formRef = ref(null)
const fileInput = ref(null)

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const form = reactive({
  title: '',
  url: '',
  logo: '',
  description: '',
  sort: 0,
  status: 1,
})

const rules = {
  title: [{ required: true, message: '请输入显示名称', trigger: 'blur' }],
  url: [{ required: true, message: '请输入链接地址', trigger: 'blur' }],
}

onMounted(() => {
  fetchList()
})

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getFriendLinks({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: keyword.value || undefined,
      status: status.value === '' ? undefined : status.value,
    })
    const data = res.data || {}
    list.value = data.list || []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取友情链接失败')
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
  status.value = ''
  pagination.page = 1
  fetchList()
}

function handleSizeChange() {
  pagination.page = 1
  fetchList()
}

function openDialog(row = null) {
  editId.value = row?.id || null
  form.title = row?.title || ''
  form.url = row?.url || ''
  form.logo = row?.logo || ''
  form.description = row?.description || ''
  form.sort = row?.sort || 0
  form.status = row?.status ?? 1
  dialogVisible.value = true
}

function triggerUpload() {
  fileInput.value?.click()
}

async function onFileSelected(event) {
  const file = event.target.files?.[0]
  if (!file) return
  try {
    const res = await adminApi.uploadFile(file)
    if (res.code === 0) {
      form.logo = res.data?.file_url || res.data?.url || ''
      ElMessage.success('Logo 上传成功')
    } else {
      ElMessage.error(res.message || 'Logo 上传失败')
    }
  } catch (error) {
    ElMessage.error(error?.message || 'Logo 上传失败')
  } finally {
    event.target.value = ''
  }
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  submitLoading.value = true
  try {
    const payload = { ...form }
    if (editId.value) {
      await adminApi.updateFriendLink(editId.value, payload)
      ElMessage.success('友情链接更新成功')
    } else {
      await adminApi.createFriendLink(payload)
      ElMessage.success('友情链接创建成功')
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
  ElMessageBox.confirm(`确定删除友情链接“${row.title}”吗？`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteFriendLink(row.id)
      ElMessage.success('删除成功')
      if (list.value.length === 1 && pagination.page > 1) {
        pagination.page -= 1
      }
      fetchList()
    })
    .catch(() => {})
}

function resetForm() {
  formRef.value?.resetFields()
  editId.value = null
  form.logo = ''
  form.sort = 0
  form.status = 1
}
</script>

<style scoped lang="scss">
.friend-link-page {
  height: 100%;
  min-height: 0;
}

.friend-link-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.friend-link-card :deep(.el-card__body) {
  height: 100%;
  min-height: 0;
  display: flex;
  flex-direction: column;
  padding: 20px;
}

.toolbar,
.toolbar-left,
.toolbar-right,
.pagination-bar {
  display: flex;
  align-items: center;
  gap: 12px;
}

.toolbar {
  justify-content: space-between;
  margin-bottom: 16px;
}

.keyword-input {
  width: 260px;
}

.status-select {
  width: 140px;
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

.logo-cell {
  display: flex;
  align-items: center;
  justify-content: center;
}

.logo-image {
  width: 44px;
  height: 44px;
  object-fit: cover;
  border-radius: 10px;
  border: 1px solid var(--el-border-color-light);
}

.logo-empty {
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.pagination-bar {
  justify-content: space-between;
  padding-top: 16px;
}

.pagination-total {
  color: var(--el-text-color-secondary);
  font-size: 14px;
}

.logo-upload {
  width: 92px;
  height: 92px;
  border: 1px dashed var(--el-border-color);
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  overflow: hidden;
  background: var(--el-fill-color-light);
}

.logo-upload__preview {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.logo-upload__placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  color: var(--el-text-color-secondary);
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
  .keyword-input,
  .status-select {
    width: 100%;
  }

  .pagination-bar {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
