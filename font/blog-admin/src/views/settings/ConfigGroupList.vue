<template>
  <div class="config-group-page">
    <el-card shadow="never" class="config-group-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchGroups">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="openCreateDialog">
            <el-icon><Plus /></el-icon>
            新增分组
          </el-button>
        </div>
      </div>

      <div class="table-wrapper">
        <el-table v-loading="loading" :data="groups" border height="100%">
          <el-table-column prop="id" label="ID" width="90" align="center" />
          <el-table-column prop="label" label="分组名称" min-width="180" />
          <el-table-column prop="name" label="分组标识" min-width="180" />
          <el-table-column prop="description" label="说明" min-width="220" show-overflow-tooltip />
          <el-table-column prop="configs_count" label="配置项数量" width="120" align="center" />
          <el-table-column prop="sort" label="排序" width="90" align="center" />
          <el-table-column label="操作" width="180" fixed="right" align="center">
            <template #default="{ row }">
              <el-button type="primary" size="small" @click="openEditDialog(row)">编辑</el-button>
              <el-button type="danger" size="small" @click="handleDelete(row)">删除</el-button>
            </template>
          </el-table-column>
        </el-table>
      </div>
    </el-card>

    <el-dialog
      v-model="dialogVisible"
      :title="editingId ? '编辑分组' : '新增分组'"
      width="520px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form ref="formRef" :model="formData" :rules="rules" label-width="92px">
        <el-form-item label="分组标识" prop="name">
          <el-input v-model="formData.name" :disabled="!!editingId" placeholder="例如 config_quick_entrance" />
        </el-form-item>
        <el-form-item label="分组名称" prop="label">
          <el-input v-model="formData.label" placeholder="例如 参数分类" />
        </el-form-item>
        <el-form-item label="图标">
          <el-input v-model="formData.icon" placeholder="例如 Setting" />
        </el-form-item>
        <el-form-item label="说明">
          <el-input v-model="formData.description" type="textarea" :rows="3" />
        </el-form-item>
        <el-form-item label="排序">
          <el-input-number v-model="formData.sort" :min="0" :max="9999" controls-position="right" />
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="handleSubmit">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Refresh } from '@element-plus/icons-vue'
import { adminApi } from '../../api'

const loading = ref(false)
const saving = ref(false)
const groups = ref([])
const dialogVisible = ref(false)
const editingId = ref(null)
const formRef = ref(null)

const formData = reactive({
  name: '',
  label: '',
  icon: 'Setting',
  description: '',
  sort: 0,
})

const rules = {
  name: [{ required: true, message: '请输入分组标识', trigger: 'blur' }],
  label: [{ required: true, message: '请输入分组名称', trigger: 'blur' }],
}

onMounted(() => {
  fetchGroups()
})

async function fetchGroups() {
  loading.value = true
  try {
    const res = await adminApi.getConfigGroups()
    if (res.code === 0) {
      groups.value = res.data || []
    }
  } catch (error) {
    ElMessage.error(error?.message || '加载分组失败')
  } finally {
    loading.value = false
  }
}

function resetForm() {
  editingId.value = null
  formData.name = ''
  formData.label = ''
  formData.icon = 'Setting'
  formData.description = ''
  formData.sort = 0
}

function openCreateDialog() {
  resetForm()
  formData.sort = (groups.value.at(-1)?.sort || 0) + 1
  dialogVisible.value = true
}

function openEditDialog(row) {
  editingId.value = row.id
  formData.name = row.name
  formData.label = row.label
  formData.icon = row.icon || 'Setting'
  formData.description = row.description || ''
  formData.sort = row.sort || 0
  dialogVisible.value = true
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  saving.value = true
  try {
    const payload = {
      name: formData.name,
      label: formData.label,
      icon: formData.icon,
      description: formData.description,
      sort: formData.sort,
    }

    const res = editingId.value
      ? await adminApi.updateConfigGroup(editingId.value, payload)
      : await adminApi.createConfigGroup(payload)

    if (res.code === 0) {
      ElMessage.success(editingId.value ? '更新成功' : '创建成功')
      dialogVisible.value = false
      await fetchGroups()
    } else {
      ElMessage.error(res.message || '保存失败')
    }
  } catch (error) {
    ElMessage.error(error?.message || '保存失败')
  } finally {
    saving.value = false
  }
}

function handleDelete(row) {
  ElMessageBox.confirm(`确定删除分组「${row.label}」吗？`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  }).then(async () => {
    try {
      const res = await adminApi.deleteConfigGroup(row.id)
      if (res.code === 0) {
        ElMessage.success('删除成功')
        await fetchGroups()
      } else {
        ElMessage.error(res.message || '删除失败')
      }
    } catch (error) {
      ElMessage.error(error?.message || '删除失败')
    }
  }).catch(() => {})
}
</script>

<style scoped lang="scss">
.config-group-page {
  height: 100%;
  display: flex;
  flex-direction: column;
}

.config-group-card {
  flex: 1;
  min-height: 0;
  border-radius: 20px;
}

.config-group-card :deep(.el-card__body) {
  height: 100%;
  display: flex;
  flex-direction: column;
  min-height: 0;
}

.toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.toolbar-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.icon-button {
  padding-inline: 12px;
}

.table-wrapper {
  flex: 1;
  min-height: 0;
}
</style>
