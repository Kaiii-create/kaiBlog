<template>
  <div class="category-page">
    <el-card shadow="never" class="category-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="handleAddRoot">
            <el-icon><Plus /></el-icon>
            新增栏目
          </el-button>
          <el-button @click="expandAll">展开</el-button>
          <el-button @click="collapseAll">收起</el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="keyword"
            class="keyword-input"
            placeholder="请输入栏目名称或标识"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select v-model="contentTypeFilter" clearable placeholder="全部类型" style="width: 150px">
            <el-option label="文章栏目" value="article" />
            <el-option label="教程栏目" value="tutorial" />
            <el-option label="跳转链接" value="link" />
          </el-select>
          <el-select v-model="statusFilter" clearable placeholder="全部状态" style="width: 140px">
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
        <el-table
          v-loading="loading"
          :data="tableData"
          :key="tableRenderKey"
          row-key="id"
          border
          height="100%"
          :default-expand-all="expandAllRows"
          :tree-props="{ children: 'children' }"
        >
          <el-table-column label="栏目名称" min-width="260">
            <template #default="{ row }">
              <div class="name-cell">
                <el-icon :size="16" class="name-icon">
                  <FolderOpened v-if="isGroup(row)" />
                  <Document v-else />
                </el-icon>
                <span class="name-text">{{ row.name }}</span>
              </div>
            </template>
          </el-table-column>

          <el-table-column prop="slug" label="Slug" min-width="160" show-overflow-tooltip>
            <template #default="{ row }">/{{ row.slug }}</template>
          </el-table-column>

          <el-table-column label="内容类型" width="120" align="center">
            <template #default="{ row }">
              <el-tag :type="contentTypeTag(row.content_type)" size="small" effect="plain">
                {{ contentTypeLabel(row.content_type) }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="导航显示" width="100" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.show_in_nav) === 1 ? 'success' : 'info'" size="small" effect="plain">
                {{ Number(row.show_in_nav) === 1 ? '显示' : '隐藏' }}
              </el-tag>
            </template>
          </el-table-column>

          <el-table-column label="跳转地址" min-width="220" show-overflow-tooltip>
            <template #default="{ row }">
              <span v-if="row.content_type === 'link'">{{ row.link_url || '-' }}</span>
              <span v-else>-</span>
            </template>
          </el-table-column>

          <el-table-column label="文章数" width="90" align="center">
            <template #default="{ row }">{{ row.articles_count || 0 }}</template>
          </el-table-column>

          <el-table-column label="教程数" width="90" align="center">
            <template #default="{ row }">{{ row.tutorials_count || 0 }}</template>
          </el-table-column>

          <el-table-column prop="nav_sort" label="导航序" width="90" align="center" />
          <el-table-column prop="sort" label="排序" width="80" align="center" />

          <el-table-column label="状态" width="100" align="center">
            <template #default="{ row }">
              <el-switch
                :model-value="Number(row.status) === 1"
                :loading="Boolean(row._loading)"
                @change="(value) => toggleStatus(row, value)"
              />
            </template>
          </el-table-column>

          <el-table-column label="操作" width="280" fixed="right" align="center">
            <template #default="{ row }">
              <div class="action-cell">
                <el-button type="primary" size="small" @click="handleEdit(row)">编辑</el-button>
                <el-button type="warning" size="small" @click="handleAddChild(row)">子级</el-button>
                <el-button type="danger" size="small" @click="handleDelete(row)">删除</el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>
      </div>
    </el-card>

    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑栏目' : '新增栏目'"
      width="680px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="formData" :rules="formRules" label-width="108px">
          <el-form-item label="内容类型" prop="content_type">
            <el-radio-group v-model="formData.content_type" :disabled="Boolean(parentLockedType)">
              <el-radio value="article">文章栏目</el-radio>
              <el-radio value="tutorial">教程栏目</el-radio>
              <el-radio value="link">跳转链接</el-radio>
            </el-radio-group>
          </el-form-item>

        <el-form-item label="上级栏目" prop="parent_id">
          <el-tree-select
            v-model="formData.parent_id"
            :data="parentOptions"
            :props="treeProps"
            clearable
            check-strictly
            filterable
            placeholder="不选则为顶级栏目"
            style="width: 100%"
          />
        </el-form-item>

        <el-form-item label="栏目名称" prop="name">
          <el-input v-model="formData.name" maxlength="50" show-word-limit placeholder="请输入栏目名称" />
        </el-form-item>

        <el-form-item label="Slug" prop="slug">
          <el-input v-model="formData.slug" maxlength="100" show-word-limit placeholder="请输入栏目英文标识">
            <template #prefix>/</template>
          </el-input>
        </el-form-item>

        <el-form-item label="栏目描述">
          <el-input
            v-model="formData.description"
            type="textarea"
            :rows="3"
            placeholder="请输入栏目描述"
          />
        </el-form-item>

        <template v-if="formData.content_type === 'link'">
          <el-row :gutter="16">
            <el-col :span="16">
              <el-form-item label="跳转地址" prop="link_url">
                <el-input v-model="formData.link_url" placeholder="例如 /articles 或 https://example.com" />
              </el-form-item>
            </el-col>
            <el-col :span="8">
              <el-form-item label="打开方式">
                <el-select v-model="formData.link_target" style="width: 100%">
                  <el-option label="当前窗口" value="_self" />
                  <el-option label="新窗口" value="_blank" />
                </el-select>
              </el-form-item>
            </el-col>
          </el-row>
        </template>

        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="导航显示">
              <el-switch v-model="showInNavBool" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="导航名称">
              <el-input v-model="formData.nav_title" placeholder="留空则使用栏目名称" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="导航排序">
              <el-input-number v-model="formData.nav_sort" :min="0" :max="9999" controls-position="right" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="栏目排序">
              <el-input-number v-model="formData.sort" :min="0" :max="9999" controls-position="right" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="显示状态">
          <el-radio-group v-model="formData.status">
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
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Document, FolderOpened, Plus, Refresh, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../api'

const loading = ref(false)
const rawList = ref([])
const keyword = ref('')
const contentTypeFilter = ref(undefined)
const statusFilter = ref(undefined)
const expandAllRows = ref(true)
const tableRenderKey = ref(0)

const dialogVisible = ref(false)
const isEdit = ref(false)
const editId = ref(null)
const submitLoading = ref(false)
const formRef = ref(null)
const parentLockedType = ref('')

const defaultForm = {
  name: '',
  slug: '',
  description: '',
  sort: 0,
  status: 1,
  parent_id: undefined,
  content_type: 'article',
  show_in_nav: 0,
  nav_sort: 0,
  nav_title: '',
  link_url: '',
  link_target: '_self',
}

const formData = reactive({ ...defaultForm })

const formRules = {
  name: [{ required: true, message: '请输入栏目名称', trigger: 'blur' }],
  slug: [{ required: true, message: '请输入栏目 Slug', trigger: 'blur' }],
  content_type: [{ required: true, message: '请选择内容类型', trigger: 'change' }],
  link_url: [{
    validator: (_rule, value, callback) => {
      if (formData.content_type === 'link' && !String(value || '').trim()) {
        callback(new Error('请输入跳转地址'))
        return
      }
      callback()
    },
    trigger: 'blur',
  }],
}

const tableData = computed(() => {
  const tree = buildTree(rawList.value)
  return filterTree(tree, keyword.value.trim(), contentTypeFilter.value, statusFilter.value)
})

const selectableParentTree = computed(() => {
  const tree = buildTree(rawList.value)
  return cloneTree(
    tree
      .filter((item) => !formData.content_type || item.content_type === formData.content_type)
      .map((item) => filterTypeTree(item, formData.content_type))
      .filter(Boolean)
  )
})

const parentOptions = computed(() => selectableParentTree.value)

const treeProps = {
  label: 'name',
  children: 'children',
  value: 'id',
  disabled: (data) => data.id === editId.value,
}

const showInNavBool = computed({
  get: () => Number(formData.show_in_nav) === 1,
  set: (value) => {
    formData.show_in_nav = value ? 1 : 0
  },
})

watch(
  () => formData.parent_id,
  (parentId) => {
    if (!parentId) {
      parentLockedType.value = ''
      return
    }
    const parent = rawList.value.find((item) => Number(item.id) === Number(parentId))
    if (parent?.content_type) {
      parentLockedType.value = parent.content_type
      formData.content_type = parent.content_type
    }
  }
)

onMounted(fetchList)

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getAllCategories()
    rawList.value = res.data || []
    expandAllRows.value = true
    tableRenderKey.value += 1
  } catch (error) {
    ElMessage.error(error?.message || '获取栏目列表失败')
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  tableRenderKey.value += 1
}

function handleReset() {
  keyword.value = ''
  contentTypeFilter.value = undefined
  statusFilter.value = undefined
  expandAllRows.value = true
  tableRenderKey.value += 1
}

function handleAddRoot() {
  isEdit.value = false
  editId.value = null
  parentLockedType.value = ''
  Object.assign(formData, { ...defaultForm, parent_id: undefined })
  dialogVisible.value = true
}

function handleAddChild(row) {
  isEdit.value = false
  editId.value = null
  parentLockedType.value = row.content_type
  Object.assign(formData, {
    ...defaultForm,
    parent_id: row.id,
    content_type: row.content_type || 'article',
    nav_sort: Number(row.nav_sort || row.sort || 0) + 1,
  })
  dialogVisible.value = true
}

function handleEdit(row) {
  isEdit.value = true
  editId.value = row.id
  parentLockedType.value = ''
  Object.assign(formData, {
    name: row.name || '',
    slug: row.slug || '',
    description: row.description || '',
    sort: Number(row.sort) || 0,
    status: Number(row.status) === 1 ? 1 : 0,
    parent_id: row.parent_id || undefined,
    content_type: row.content_type || 'article',
    show_in_nav: Number(row.show_in_nav) === 1 ? 1 : 0,
    nav_sort: Number(row.nav_sort) || 0,
    nav_title: row.nav_title || '',
    link_url: row.link_url || '',
    link_target: row.link_target || '_self',
  })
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
      description: formData.description || '',
      sort: formData.sort ?? 0,
      status: formData.status ?? 1,
      parent_id: formData.parent_id || 0,
      content_type: formData.content_type,
      show_in_nav: formData.show_in_nav ?? 0,
      nav_sort: formData.nav_sort ?? 0,
      nav_title: formData.nav_title || '',
      link_url: formData.content_type === 'link' ? (formData.link_url || '') : '',
      link_target: formData.content_type === 'link' ? (formData.link_target || '_self') : '_self',
    }

    if (isEdit.value) {
      await adminApi.updateCategory(editId.value, payload)
      ElMessage.success('栏目更新成功')
    } else {
      await adminApi.createCategory(payload)
      ElMessage.success('栏目创建成功')
    }

    dialogVisible.value = false
    fetchList()
  } catch (error) {
    ElMessage.error(error?.message || (isEdit.value ? '栏目更新失败' : '栏目创建失败'))
  } finally {
    submitLoading.value = false
  }
}

async function toggleStatus(row, value) {
  row._loading = true
  try {
    await adminApi.updateCategory(row.id, { status: value ? 1 : 0 })
    row.status = value ? 1 : 0
    ElMessage.success('状态更新成功')
  } catch (error) {
    ElMessage.error(error?.message || '状态更新失败')
  } finally {
    row._loading = false
  }
}

function handleDelete(row) {
  const extraTip = row.children?.length ? '该栏目下的子栏目也会一起受影响。' : '删除后将无法恢复。'
  ElMessageBox.confirm(`确定删除栏目“${row.name}”吗？${extraTip}`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteCategory(row.id)
      ElMessage.success('删除成功')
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
  nextTick(() => {
    Object.assign(formData, { ...defaultForm })
    editId.value = null
    parentLockedType.value = ''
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

function isGroup(row) {
  return Number(row.parent_id) === 0
}

function contentTypeLabel(type) {
  return ({
    article: '文章',
    tutorial: '教程',
    page: '扩展',
    link: '链接',
  })[type] || type || '-'
}

function contentTypeTag(type) {
  return ({
    article: 'primary',
    tutorial: 'success',
    page: 'warning',
    link: 'danger',
  })[type] || 'info'
}

function buildTree(list) {
  const map = new Map()
  const roots = []

  list.forEach((item) => {
    map.set(item.id, { ...item, children: [] })
  })

  map.forEach((node) => {
    if (node.parent_id && map.has(node.parent_id)) {
      map.get(node.parent_id).children.push(node)
    } else {
      roots.push(node)
    }
  })

  return roots
}

function cloneTree(nodes) {
  return (nodes || []).map((node) => ({
    ...node,
    children: cloneTree(node.children || []),
  }))
}

function filterTypeTree(node, type) {
  if (node.content_type !== type) {
    return null
  }
  return {
    ...node,
    children: (node.children || []).map((child) => filterTypeTree(child, type)).filter(Boolean),
  }
}

function filterTree(nodes, searchKeyword, type, filterStatus) {
  return (nodes || []).reduce((result, node) => {
    const children = filterTree(node.children || [], searchKeyword, type, filterStatus)
    const text = `${node.name || ''} ${node.slug || ''}`.toLowerCase()
    const matchKeyword = !searchKeyword || text.includes(searchKeyword.toLowerCase())
    const matchType = !type || node.content_type === type
    const matchStatus = filterStatus === undefined || Number(node.status) === filterStatus

    if ((matchKeyword && matchType && matchStatus) || children.length) {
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
.category-page {
  height: 100%;
  min-height: 0;
}

.category-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.category-card :deep(.el-card__body) {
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

.table-wrapper :deep(.el-table__body-wrapper) {
  overflow-x: auto;
}

.table-wrapper :deep(.el-table__row .cell) {
  overflow: visible;
}

.table-wrapper :deep(.el-table__indent),
.table-wrapper :deep(.el-table__expand-icon) {
  vertical-align: middle;
}

.table-wrapper :deep(.el-table__expand-icon) {
  margin-right: 8px;
}

.name-cell {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  vertical-align: middle;
}

.name-icon {
  color: var(--el-text-color-secondary);
  flex-shrink: 0;
}

.name-text {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.action-cell {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  flex-wrap: nowrap;
  white-space: nowrap;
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
