<template>
  <div class="admin-page">
    <el-card shadow="never" class="admin-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="openDialog()">
            <el-icon><Plus /></el-icon>
            添加
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="filters.keyword"
            class="keyword-input"
            placeholder="请输入用户名或昵称"
            clearable
            @keyup.enter="search"
          />
          <el-button type="primary" class="icon-button" @click="search">
            <el-icon><Search /></el-icon>
          </el-button>
          <el-button @click="resetFilters">重置</el-button>
        </div>
      </div>

      <div class="table-wrapper">
        <el-table v-loading="loading" :data="list" border height="100%">
          <el-table-column prop="id" label="ID" width="88" align="center" />
          <el-table-column prop="username" label="用户名" min-width="160">
            <template #default="{ row }">
              <span class="admin-username">@{{ row.username }}</span>
            </template>
          </el-table-column>
          <el-table-column prop="nickname" label="昵称" min-width="140">
            <template #default="{ row }">
              {{ row.nickname || '-' }}
            </template>
          </el-table-column>
          <el-table-column label="角色" min-width="180">
            <template #default="{ row }">
              <el-tag v-if="getPrimaryRole(row)" size="small" class="role-tag">
                {{ getPrimaryRole(row)?.name }}
              </el-tag>
              <span v-else class="text-muted">-</span>
            </template>
          </el-table-column>
          <el-table-column label="状态" width="120" align="center">
            <template #default="{ row }">
              <el-switch
                v-model="row.status"
                :active-value="1"
                :inactive-value="0"
                :loading="row._statusLoading"
                :disabled="isSuperAdminRow(row)"
                @change="handleToggleStatus(row)"
              />
            </template>
          </el-table-column>
          <el-table-column prop="created_at" label="创建时间" width="180" align="center" />
          <el-table-column label="操作" width="240" align="center" fixed="right">
            <template #default="{ row }">
              <el-button type="primary" size="small" @click="openDialog(row)">
                {{ isSuperAdminRow(row) ? '修改密码' : '编辑' }}
              </el-button>
              <el-button
                type="danger"
                size="small"
                :disabled="isSuperAdminRow(row)"
                @click="handleDelete(row)"
              >
                删除
              </el-button>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <div class="pagination-bar">
        <div class="pagination-total">共 {{ pagination.total }} 条</div>
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.page_size"
          :page-sizes="[10, 20, 50, 100]"
          :pager-count="7"
          background
          layout="sizes, prev, pager, next, jumper"
          :total="pagination.total"
          @size-change="fetchList"
          @current-change="fetchList"
        />
      </div>
    </el-card>

    <el-dialog
      v-model="dialogVisible"
      :title="dialogTitle"
      width="560px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
        <el-form-item label="用户名" prop="username">
          <el-input v-model="form.username" placeholder="请输入用户名" :disabled="!!editId" />
        </el-form-item>
        <el-form-item label="密码" prop="password">
          <el-input
            v-model="form.password"
            type="password"
            show-password
            :placeholder="editId ? '留空则不修改' : '请输入密码'"
          />
        </el-form-item>
        <el-form-item label="昵称" prop="nickname">
          <el-input v-model="form.nickname" placeholder="请输入昵称" :disabled="passwordOnlyMode" />
        </el-form-item>
        <el-form-item label="角色" prop="role_id">
          <el-select v-model="form.role_id" placeholder="请选择角色" style="width: 100%" :disabled="passwordOnlyMode">
            <el-option
              v-for="role in roleOptions"
              :key="role.id"
              :label="role.name"
              :value="role.id"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="form.status" :disabled="passwordOnlyMode">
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
import { computed, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Refresh, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../api'

const loading = ref(false)
const list = ref([])
const roleOptions = ref([])

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const filters = reactive({
  keyword: '',
})

const dialogVisible = ref(false)
const editId = ref(null)
const submitLoading = ref(false)
const formRef = ref(null)
const passwordOnlyMode = ref(false)

const form = reactive({
  username: '',
  password: '',
  nickname: '',
  role_id: undefined,
  status: 1,
})

const rules = computed(() => ({
  username: [{ required: true, message: '请输入用户名', trigger: 'blur' }],
  password: passwordOnlyMode.value
    ? [{ required: true, message: '请输入新密码', trigger: 'blur' }]
    : [],
  nickname: [{ required: !passwordOnlyMode.value, message: '请输入昵称', trigger: 'blur' }],
  role_id: [{ required: !passwordOnlyMode.value, message: '请选择角色', trigger: 'change' }],
}))

const dialogTitle = computed(() => {
  if (!editId.value) return '添加管理员'
  return passwordOnlyMode.value ? '修改管理员密码' : '编辑管理员'
})

onMounted(() => {
  fetchList()
  fetchRoles()
})

function search() {
  pagination.page = 1
  fetchList()
}

function resetFilters() {
  filters.keyword = ''
  pagination.page = 1
  fetchList()
}

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getAdmins({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: filters.keyword || undefined,
    })

    if (res.code === 0) {
      list.value = (res.data.list || []).map((item) => ({
        ...item,
        _statusLoading: false,
      }))
      pagination.total = res.data.pagination.total
      pagination.page = res.data.pagination.page
      pagination.page_size = res.data.pagination.page_size || pagination.page_size
    }
  } catch {
    ElMessage.error('获取管理员列表失败')
  } finally {
    loading.value = false
  }
}

async function fetchRoles() {
  try {
    const res = await adminApi.getRoles({ page_size: 100 })
    if (res.code === 0) {
      roleOptions.value = res.data.list || res.data || []
    }
  } catch {
    roleOptions.value = []
  }
}

function getPrimaryRole(row) {
  return row.roles?.[0] || null
}

function isSuperAdminRow(row) {
  return row.id === 1 || !!row.roles?.some((role) => role.id === 1 || role.name === '超级管理员')
}

async function handleToggleStatus(row) {
  if (isSuperAdminRow(row)) {
    row.status = 1
    return
  }

  const nextStatus = row.status
  row._statusLoading = true
  try {
    const res = await adminApi.updateAdmin(row.id, { status: nextStatus })
    if (res.code === 0) {
      ElMessage.success('状态更新成功')
    } else {
      row.status = nextStatus === 1 ? 0 : 1
      ElMessage.error(res.message || '状态更新失败')
    }
  } catch {
    row.status = nextStatus === 1 ? 0 : 1
    ElMessage.error('状态更新失败')
  } finally {
    row._statusLoading = false
  }
}

function openDialog(row = null) {
  if (row) {
    editId.value = row.id
    passwordOnlyMode.value = isSuperAdminRow(row)
    form.username = row.username
    form.password = ''
    form.nickname = row.nickname || ''
    form.role_id = getPrimaryRole(row)?.id
    form.status = row.status
  } else {
    editId.value = null
    passwordOnlyMode.value = false
    resetForm()
  }
  dialogVisible.value = true
}

function resetForm() {
  form.username = ''
  form.password = ''
  form.nickname = ''
  form.role_id = undefined
  form.status = 1
  editId.value = null
  passwordOnlyMode.value = false
  formRef.value?.clearValidate()
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  submitLoading.value = true
  try {
    let payload
    let res

    if (editId.value) {
      payload = passwordOnlyMode.value
        ? { password: form.password }
        : {
            nickname: form.nickname,
            role_ids: form.role_id ? [form.role_id] : [],
            status: form.status,
          }

      if (!passwordOnlyMode.value && form.password) {
        payload.password = form.password
      }

      res = await adminApi.updateAdmin(editId.value, payload)
    } else {
      payload = {
        username: form.username,
        password: form.password,
        nickname: form.nickname,
        role_ids: form.role_id ? [form.role_id] : [],
        status: form.status,
      }
      res = await adminApi.createAdmin(payload)
    }

    if (res.code === 0) {
      ElMessage.success(res.message || '操作成功')
      dialogVisible.value = false
      fetchList()
    } else {
      ElMessage.error(res.message || '操作失败')
    }
  } catch {
    ElMessage.error('操作失败')
  } finally {
    submitLoading.value = false
  }
}

function handleDelete(row) {
  if (isSuperAdminRow(row)) {
    ElMessage.warning('超级管理员禁止删除')
    return
  }

  ElMessageBox.confirm(`确定删除管理员“${row.username}”吗？此操作不可恢复。`, '删除确认', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning',
  })
    .then(async () => {
      const res = await adminApi.deleteAdmin(row.id)
      if (res.code === 0) {
        ElMessage.success('删除成功')
        const totalPage = Math.ceil((pagination.total - 1) / pagination.page_size)
        if (pagination.page > totalPage && pagination.page > 1) {
          pagination.page = totalPage
        }
        fetchList()
      } else {
        ElMessage.error(res.message || '删除失败')
      }
    })
    .catch(() => {})
}
</script>

<style scoped lang="scss">
.admin-page {
  height: 100%;
  min-height: 0;
}

.admin-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.admin-card :deep(.el-card__body) {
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

.admin-username {
  font-weight: 500;
  font-family: 'SF Mono', 'Fira Code', monospace;
  font-size: 13px;
}

.role-tag {
  margin-right: 6px;
}

.text-muted {
  color: var(--el-text-color-secondary);
  font-size: 13px;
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
    align-items: flex-start;
  }
}
</style>
