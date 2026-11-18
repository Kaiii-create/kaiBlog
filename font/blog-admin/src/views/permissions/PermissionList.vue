<template>
  <div class="permission-page">
    <el-card shadow="never" class="permission-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="getPermissionTree">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="handleAdd">
            <el-icon><Plus /></el-icon>
            添加
          </el-button>
          <el-button @click="expandAll">展开</el-button>
          <el-button @click="collapseAll">收起</el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="keyword"
            class="keyword-input"
            placeholder="请输入权限名称"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select v-model="typeFilter" clearable placeholder="全部类型" style="width: 160px">
            <el-option label="菜单" :value="1" />
            <el-option label="按钮" :value="2" />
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
          :data="tableData"
          :key="tableRenderKey"
          row-key="id"
          border
          height="100%"
          :default-expand-all="expandAllRows"
          :tree-props="{ children: 'children', hasChildren: 'hasChildren' }"
        >
          <el-table-column prop="name" label="名称" min-width="220" show-overflow-tooltip />
          <el-table-column prop="slug" label="标识" min-width="180" show-overflow-tooltip />
          <el-table-column label="类型" width="100" align="center">
            <template #default="{ row }">
              <el-tag :type="row.type === 1 ? 'primary' : 'success'" size="small" effect="plain">
                {{ row.type === 1 ? '菜单' : '按钮' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="icon" label="图标" width="120" align="center" show-overflow-tooltip />
          <el-table-column prop="route_path" label="路由路径" min-width="180" show-overflow-tooltip />
          <el-table-column prop="api_path" label="接口路径" min-width="180" show-overflow-tooltip />
          <el-table-column prop="method" label="请求方法" width="110" align="center" />
          <el-table-column prop="sort" label="排序" width="88" align="center" />
          <el-table-column label="操作" width="180" fixed="right" align="center">
            <template #default="{ row }">
              <el-button type="primary" size="small" @click="handleEdit(row)">编辑</el-button>
              <el-button type="danger" size="small" @click="handleDelete(row)">删除</el-button>
            </template>
          </el-table-column>
        </el-table>
      </div>
    </el-card>

    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑权限' : '添加权限'"
      width="620px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="formData" :rules="formRules" label-width="100px">
        <el-form-item label="权限名称" prop="name">
          <el-input
            v-model="formData.name"
            placeholder="请输入权限名称"
            maxlength="50"
            show-word-limit
          />
        </el-form-item>
        <el-form-item label="权限标识" prop="slug">
          <el-input
            v-model="formData.slug"
            placeholder="请输入权限标识，例如 user.create"
            maxlength="100"
            show-word-limit
          />
        </el-form-item>
        <el-form-item label="类型" prop="type">
          <el-radio-group v-model="formData.type">
            <el-radio :value="1">菜单</el-radio>
            <el-radio :value="2">按钮</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="上级权限" prop="parent_id">
          <el-tree-select
            v-model="formData.parent_id"
            :data="parentTree"
            :props="parentTreeProps"
            placeholder="请选择上级权限"
            clearable
            filterable
            check-strictly
            style="width: 100%"
          />
        </el-form-item>
        <el-form-item v-if="formData.type === 1" label="图标" prop="icon">
          <el-input v-model="formData.icon" placeholder="请输入图标名称，例如 UserFilled" maxlength="50" />
        </el-form-item>
        <el-form-item v-if="formData.type === 1" label="路由路径" prop="route_path">
          <el-input v-model="formData.route_path" placeholder="请输入路由路径，例如 /admin/users" maxlength="200" />
        </el-form-item>
        <el-form-item label="接口路径" prop="api_path">
          <el-input v-model="formData.api_path" placeholder="请输入接口路径，例如 /admin/users" maxlength="200" />
        </el-form-item>
        <el-form-item label="请求方法" prop="method">
          <el-select v-model="formData.method" clearable placeholder="请选择请求方法" style="width: 160px">
            <el-option label="GET" value="GET" />
            <el-option label="POST" value="POST" />
            <el-option label="PUT" value="PUT" />
            <el-option label="DELETE" value="DELETE" />
          </el-select>
        </el-form-item>
        <el-form-item label="排序" prop="sort">
          <el-input-number v-model="formData.sort" :min="0" :max="9999" controls-position="right" />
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
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Refresh, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../api'

const loading = ref(false)
const rawPermissionTree = ref([])
const keyword = ref('')
const typeFilter = ref(undefined)
const expandAllRows = ref(true)
const tableRenderKey = ref(0)

const dialogVisible = ref(false)
const isEdit = ref(false)
const editId = ref(null)
const submitLoading = ref(false)
const formRef = ref(null)

const defaultForm = {
  name: '',
  slug: '',
  type: 1,
  parent_id: undefined,
  icon: '',
  route_path: '',
  api_path: '',
  method: '',
  sort: 0,
}

const formData = reactive({ ...defaultForm })

const formRules = {
  name: [
    { required: true, message: '请输入权限名称', trigger: 'blur' },
    { max: 50, message: '长度不能超过 50 个字符', trigger: 'blur' },
  ],
  slug: [
    { required: true, message: '请输入权限标识', trigger: 'blur' },
    { max: 100, message: '长度不能超过 100 个字符', trigger: 'blur' },
  ],
  type: [{ required: true, message: '请选择类型', trigger: 'change' }],
}

const tableData = computed(() => filterTree(rawPermissionTree.value, keyword.value.trim(), typeFilter.value))

const parentTree = computed(() => [
  {
    id: 0,
    name: '顶级',
    children: cloneTree(rawPermissionTree.value),
  },
])

const parentTreeProps = {
  label: 'name',
  children: 'children',
  value: 'id',
  disabled: (data) => data.id === editId.value,
  emitPath: false,
}

onMounted(() => {
  getPermissionTree()
})

async function getPermissionTree() {
  loading.value = true
  try {
    const res = await adminApi.getPermissions()
    rawPermissionTree.value = res.data || []
    expandAllRows.value = true
    tableRenderKey.value += 1
  } catch {
    ElMessage.error('获取权限列表失败')
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  tableRenderKey.value += 1
}

function handleReset() {
  keyword.value = ''
  typeFilter.value = undefined
  expandAllRows.value = true
  tableRenderKey.value += 1
}

function handleAdd() {
  isEdit.value = false
  editId.value = null
  Object.assign(formData, { ...defaultForm })
  dialogVisible.value = true
}

function handleEdit(row) {
  isEdit.value = true
  editId.value = row.id
  formData.name = row.name || ''
  formData.slug = row.slug || ''
  formData.type = row.type
  formData.parent_id = row.parent_id || undefined
  formData.icon = row.icon || ''
  formData.route_path = row.route_path || ''
  formData.api_path = row.api_path || ''
  formData.method = row.method || ''
  formData.sort = row.sort ?? 0
  dialogVisible.value = true
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  submitLoading.value = true
  try {
    const payload = {
      name: formData.name,
      slug: formData.slug,
      type: formData.type,
      parent_id: formData.parent_id || 0,
      icon: formData.type === 1 ? (formData.icon || '') : '',
      route_path: formData.type === 1 ? (formData.route_path || '') : '',
      api_path: formData.api_path || '',
      method: formData.method || '',
      sort: formData.sort ?? 0,
    }

    if (isEdit.value) {
      await adminApi.updatePermission(editId.value, payload)
      ElMessage.success('权限更新成功')
    } else {
      await adminApi.createPermission(payload)
      ElMessage.success('权限创建成功')
    }

    dialogVisible.value = false
    getPermissionTree()
  } catch {
    ElMessage.error(isEdit.value ? '权限更新失败' : '权限创建失败')
  } finally {
    submitLoading.value = false
  }
}

function handleDelete(row) {
  const tip = row.children?.length ? '该权限包含子权限，删除后会一并移除。' : '此操作不可恢复。'
  ElMessageBox.confirm(`确定删除权限“${row.name}”吗？${tip}`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deletePermission(row.id)
      ElMessage.success('删除成功')
      getPermissionTree()
    })
    .catch((error) => {
      if (error !== 'cancel' && error !== 'close') {
        ElMessage.error('删除失败')
      }
    })
}

function resetForm() {
  formRef.value?.resetFields()
  nextTick(() => {
    Object.assign(formData, { ...defaultForm })
    editId.value = null
  })
}

function expandAll() {
  expandAllRows.value = true
  tableRenderKey.value += 1
}

function collapseAll() {
  expandAllRows.value = false
  tableRenderKey.value += 1
}

function cloneTree(nodes) {
  return (nodes || []).map((node) => ({
    ...node,
    children: cloneTree(node.children || []),
  }))
}

function filterTree(nodes, searchKeyword, filterType) {
  return (nodes || []).reduce((result, node) => {
    const children = filterTree(node.children || [], searchKeyword, filterType)
    const matchKeyword = !searchKeyword || String(node.name || '').toLowerCase().includes(searchKeyword.toLowerCase())
      || String(node.slug || '').toLowerCase().includes(searchKeyword.toLowerCase())
    const matchType = !filterType || node.type === filterType

    if ((matchKeyword && matchType) || children.length) {
      result.push({
        ...node,
        children,
      })
    }

    return result
  }, [])
}
</script>

<style scoped lang="scss">
.permission-page {
  height: 100%;
  min-height: 0;
}

.permission-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.permission-card :deep(.el-card__body) {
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
}
</style>
