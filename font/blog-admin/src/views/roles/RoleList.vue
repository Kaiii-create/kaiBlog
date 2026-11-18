<template>
  <div class="role-page">
    <el-card shadow="never" class="role-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="getRoleList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="handleAdd">
            <el-icon><Plus /></el-icon>
            添加
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="queryParams.name"
            class="keyword-input"
            placeholder="请输入角色名称"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select
            v-model="queryParams.status"
            clearable
            placeholder="全部状态"
            style="width: 160px"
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
        <el-table v-loading="loading" :data="roleList" border height="100%">
          <el-table-column prop="id" label="ID" width="88" align="center" />
          <el-table-column prop="name" label="角色名称" min-width="220" />
          <el-table-column prop="description" label="描述" min-width="260" show-overflow-tooltip />
          <el-table-column label="是否超管" width="120" align="center">
            <template #default="{ row }">
              <el-tag :type="row.id === 1 ? 'danger' : 'success'" size="small" effect="plain">
                {{ row.id === 1 ? '是' : '否' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="状态" width="120" align="center">
            <template #default="{ row }">
              <el-switch
                v-model="row.status"
                :active-value="1"
                :inactive-value="0"
                :loading="row._switchLoading"
                @change="handleStatusChange(row)"
              />
            </template>
          </el-table-column>
          <el-table-column label="修改时间" width="180" align="center">
            <template #default="{ row }">
              {{ row.updated_at || row.created_at || '-' }}
            </template>
          </el-table-column>
          <el-table-column label="操作" width="260" fixed="right" align="center">
            <template #default="{ row }">
              <el-button type="primary" size="small" @click="handleEdit(row)">编辑</el-button>
              <el-button type="warning" size="small" @click="handleAssignPermissions(row)">分配权限</el-button>
              <el-button type="danger" size="small" @click="handleDelete(row)">删除</el-button>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <div class="pagination-bar">
        <div class="pagination-total">共 {{ total }} 条</div>
        <el-pagination
          v-model:current-page="queryParams.page"
          v-model:page-size="queryParams.pageSize"
          :page-sizes="[10, 20, 50, 100]"
          :pager-count="7"
          background
          layout="sizes, prev, pager, next, jumper"
          :total="total"
          @size-change="getRoleList"
          @current-change="getRoleList"
        />
      </div>
    </el-card>

    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑角色' : '添加角色'"
      width="560px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="formData" :rules="formRules" label-width="88px">
        <el-form-item label="角色名称" prop="name">
          <el-input v-model="formData.name" maxlength="50" show-word-limit placeholder="请输入角色名称" />
        </el-form-item>
        <el-form-item label="描述" prop="description">
          <el-input
            v-model="formData.description"
            type="textarea"
            :rows="3"
            maxlength="200"
            show-word-limit
            placeholder="请输入角色描述"
          />
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="formData.status">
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

    <el-dialog
      v-model="permDialogVisible"
      title="分配权限"
      width="920px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetPermDialog"
    >
      <div class="perm-dialog">
        <div class="perm-toolbar">
          <el-input
            v-model.trim="permKeyword"
            placeholder="搜索权限名称"
            clearable
            style="width: 280px"
          />
          <div class="perm-toolbar__actions">
            <el-button @click="expandAll">展开</el-button>
            <el-button @click="collapseAll">收起</el-button>
          </div>
        </div>

        <div v-if="permLoading" class="perm-loading">
          <el-icon class="is-loading"><Loading /></el-icon>
          <span>正在加载权限数据...</span>
        </div>

        <el-scrollbar v-else height="500px" class="perm-tree-scroll">
          <el-tree
            ref="permTreeRef"
            :data="permissionTree"
            :props="treeProps"
            node-key="id"
            show-checkbox
            default-expand-all
            check-on-click-node
            class="perm-tree"
            :filter-node-method="filterTreeNode"
          />
        </el-scrollbar>
      </div>

      <template #footer>
        <el-button @click="resetCheckedPermissions">重置</el-button>
        <el-button @click="permDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="permSubmitLoading" :disabled="permLoading" @click="handlePermSubmit">
          保存
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { nextTick, onMounted, reactive, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Loading, Plus, Refresh, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../api'

const loading = ref(false)
const total = ref(0)
const roleList = ref([])

const queryParams = reactive({
  page: 1,
  pageSize: 10,
  name: '',
  status: undefined,
})

const dialogVisible = ref(false)
const isEdit = ref(false)
const editId = ref(null)
const submitLoading = ref(false)
const formRef = ref(null)

const formData = reactive({
  name: '',
  description: '',
  status: 1,
})

const formRules = {
  name: [{ required: true, message: '请输入角色名称', trigger: 'blur' }],
}

const permDialogVisible = ref(false)
const permLoading = ref(false)
const permSubmitLoading = ref(false)
const currentRole = ref(null)
const permissionTree = ref([])
const permTreeRef = ref(null)
const permKeyword = ref('')
const currentCheckedKeys = ref([])

const treeProps = {
  children: 'children',
  label: 'name',
}

watch(permKeyword, (keyword) => {
  permTreeRef.value?.filter(keyword)
})

onMounted(() => {
  getRoleList()
})

async function getRoleList() {
  loading.value = true
  try {
    const res = await adminApi.getRoles({
      page: queryParams.page,
      page_size: queryParams.pageSize,
      name: queryParams.name,
      status: queryParams.status,
    })

    const list = res.data?.list || []
    roleList.value = list.map((item) => ({
      ...item,
      _switchLoading: false,
    }))
    total.value = res.data?.pagination?.total ?? res.data?.total ?? 0
  } catch {
    ElMessage.error('获取角色列表失败')
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  queryParams.page = 1
  getRoleList()
}

function handleReset() {
  queryParams.page = 1
  queryParams.pageSize = 10
  queryParams.name = ''
  queryParams.status = undefined
  getRoleList()
}

function handleAdd() {
  isEdit.value = false
  editId.value = null
  dialogVisible.value = true
}

function handleEdit(row) {
  isEdit.value = true
  editId.value = row.id
  formData.name = row.name
  formData.description = row.description || ''
  formData.status = row.status
  dialogVisible.value = true
}

function resetForm() {
  formData.name = ''
  formData.description = ''
  formData.status = 1
  editId.value = null
  formRef.value?.clearValidate()
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  submitLoading.value = true
  try {
    const payload = {
      name: formData.name,
      description: formData.description,
      status: formData.status,
    }

    if (isEdit.value) {
      await adminApi.updateRole(editId.value, payload)
      ElMessage.success('角色更新成功')
    } else {
      await adminApi.createRole({ ...payload, permission_ids: [] })
      ElMessage.success('角色创建成功')
    }

    dialogVisible.value = false
    getRoleList()
  } catch {
    ElMessage.error(isEdit.value ? '角色更新失败' : '角色创建失败')
  } finally {
    submitLoading.value = false
  }
}

async function handleStatusChange(row) {
  const nextStatus = row.status
  row._switchLoading = true
  try {
    await adminApi.updateRole(row.id, {
      name: row.name,
      description: row.description || '',
      status: nextStatus,
    })
    ElMessage.success('状态更新成功')
  } catch {
    row.status = nextStatus === 1 ? 0 : 1
    ElMessage.error('状态更新失败')
  } finally {
    row._switchLoading = false
  }
}

function handleDelete(row) {
  ElMessageBox.confirm(`确定删除角色“${row.name}”吗？此操作不可恢复。`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteRole(row.id)
      ElMessage.success('删除成功')
      getRoleList()
    })
    .catch((error) => {
      if (error !== 'cancel' && error !== 'close') {
        ElMessage.error('删除失败')
      }
    })
}

async function handleAssignPermissions(row) {
  currentRole.value = row
  permDialogVisible.value = true
  permLoading.value = true
  permissionTree.value = []
  permKeyword.value = ''
  currentCheckedKeys.value = []

  try {
    const [permRes, detailRes] = await Promise.all([
      adminApi.getPermissions(),
      adminApi.getRoleDetail(row.id),
    ])

    permissionTree.value = permRes.data || []
    const rawPermissions = detailRes.data?.permissions || detailRes.data?.permission_ids || []
    currentCheckedKeys.value = rawPermissions.map((item) => (typeof item === 'object' ? item.id : item))

    await nextTick()
    permTreeRef.value?.setCheckedKeys(currentCheckedKeys.value)
  } catch (error) {
    ElMessage.error(error?.message || '获取权限数据失败')
  } finally {
    permLoading.value = false
  }
}

function expandAll() {
  toggleTreeExpanded(permissionTree.value, true)
}

function collapseAll() {
  toggleTreeExpanded(permissionTree.value, false)
}

function toggleTreeExpanded(nodes, expanded) {
  nodes.forEach((node) => {
    const current = permTreeRef.value?.store.nodesMap[node.id]
    if (current) current.expanded = expanded
    if (node.children?.length) toggleTreeExpanded(node.children, expanded)
  })
}

function resetCheckedPermissions() {
  permTreeRef.value?.setCheckedKeys(currentCheckedKeys.value)
}

async function handlePermSubmit() {
  if (!currentRole.value || !permTreeRef.value) return

  permSubmitLoading.value = true
  try {
    const checkedKeys = permTreeRef.value.getCheckedKeys(false)
    const halfCheckedKeys = permTreeRef.value.getHalfCheckedKeys()
    const permissionIds = Array.from(new Set([...checkedKeys, ...halfCheckedKeys]))

    await adminApi.assignRolePermissions(currentRole.value.id, {
      permission_ids: permissionIds,
    })
    ElMessage.success('权限分配成功')
    permDialogVisible.value = false
  } catch {
    ElMessage.error('权限分配失败')
  } finally {
    permSubmitLoading.value = false
  }
}

function resetPermDialog() {
  currentRole.value = null
  permissionTree.value = []
  permKeyword.value = ''
  currentCheckedKeys.value = []
  permTreeRef.value = null
  permLoading.value = false
  permSubmitLoading.value = false
}

function filterTreeNode(value, data) {
  if (!value) return true
  return String(data.name || '').toLowerCase().includes(String(value).toLowerCase())
}
</script>

<style scoped lang="scss">
.role-page {
  height: 100%;
  min-height: 0;
}

.role-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.role-card :deep(.el-card__body) {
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

.perm-dialog {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.perm-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.perm-toolbar__actions {
  display: flex;
  gap: 10px;
}

.perm-loading {
  min-height: 320px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  color: var(--el-text-color-secondary);
}

.perm-tree-scroll {
  border: 1px solid var(--el-border-color);
  border-radius: 10px;
}

.perm-tree {
  padding: 12px;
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

  .pagination-bar,
  .perm-toolbar {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
