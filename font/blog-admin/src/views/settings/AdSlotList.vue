<template>
  <div class="ad-slot-page">
    <el-card shadow="never" class="ad-slot-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="openDialog()">
            <el-icon><Plus /></el-icon>
            新增广告位
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="keyword"
            class="keyword-input"
            placeholder="请输入广告位名称或编码"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select v-model="pageKey" class="page-select" clearable placeholder="全部页面">
            <el-option label="首页" value="home" />
            <el-option label="文章详情页" value="article_detail" />
          </el-select>
          <el-select v-model="status" class="status-select" clearable placeholder="全部状态">
            <el-option label="启用" :value="1" />
            <el-option label="停用" :value="0" />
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
          <el-table-column prop="name" label="广告位名称" min-width="160" />
          <el-table-column prop="code" label="编码" min-width="160" />
          <el-table-column label="页面" width="130" align="center">
            <template #default="{ row }">{{ pageKeyLabel(row.page_key) }}</template>
          </el-table-column>
          <el-table-column prop="position_key" label="位置标识" min-width="130" />
          <el-table-column prop="description" label="说明" min-width="220" show-overflow-tooltip />
          <el-table-column label="多条展示" width="90" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.allow_multiple) === 1 ? 'success' : 'info'">
                {{ Number(row.allow_multiple) === 1 ? '是' : '否' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="max_items" label="最大条数" width="90" align="center" />
          <el-table-column prop="ads_count" label="广告数量" width="90" align="center" />
          <el-table-column prop="sort" label="排序" width="90" align="center" />
          <el-table-column label="状态" width="90" align="center">
            <template #default="{ row }">
              <el-tag :type="row.status === 1 ? 'success' : 'info'">
                {{ row.status === 1 ? '启用' : '停用' }}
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
      :title="editId ? '编辑广告位' : '新增广告位'"
      width="620px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="96px">
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="广告位名称" prop="name">
              <el-input v-model="form.name" maxlength="120" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="广告位编码" prop="code">
              <el-input v-model="form.code" maxlength="80" placeholder="如 home_hero" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="页面标识" prop="page_key">
              <el-select v-model="form.page_key" style="width: 100%">
                <el-option label="首页" value="home" />
                <el-option label="文章详情页" value="article_detail" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="位置标识">
              <el-input v-model="form.position_key" maxlength="60" placeholder="如 hero/sidebar/content" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="广告位说明">
          <el-input v-model="form.description" type="textarea" :rows="3" maxlength="255" show-word-limit />
        </el-form-item>

        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="允许多条">
              <el-switch v-model="allowMultipleBool" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="最大条数">
              <el-input-number v-model="form.max_items" :min="1" :max="20" controls-position="right" style="width: 100%" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="排序">
              <el-input-number v-model="form.sort" :min="0" :max="9999" controls-position="right" style="width: 100%" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">启用</el-radio>
            <el-radio :value="0">停用</el-radio>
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
const keyword = ref('')
const pageKey = ref('')
const status = ref('')
const dialogVisible = ref(false)
const editId = ref(null)
const submitLoading = ref(false)
const formRef = ref(null)

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const form = reactive({
  name: '',
  code: '',
  page_key: 'home',
  position_key: '',
  description: '',
  allow_multiple: 0,
  max_items: 1,
  sort: 0,
  status: 1,
})

const rules = {
  name: [{ required: true, message: '请输入广告位名称', trigger: 'blur' }],
  code: [{ required: true, message: '请输入广告位编码', trigger: 'blur' }],
  page_key: [{ required: true, message: '请选择页面标识', trigger: 'change' }],
}

const allowMultipleBool = computed({
  get: () => Number(form.allow_multiple) === 1,
  set: (value) => {
    form.allow_multiple = value ? 1 : 0
    if (!value) form.max_items = 1
  },
})

onMounted(fetchList)

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getAdSlots({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: keyword.value || undefined,
      page_key: pageKey.value || undefined,
      status: status.value === '' ? undefined : status.value,
    })
    const data = res.data || {}
    list.value = data.list || []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取广告位失败')
  } finally {
    loading.value = false
  }
}

function pageKeyLabel(value) {
  return {
    home: '首页',
    article_detail: '文章详情页',
  }[value] || value || '-'
}

function handleSearch() {
  pagination.page = 1
  fetchList()
}

function handleReset() {
  keyword.value = ''
  pageKey.value = ''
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
  form.name = row?.name || ''
  form.code = row?.code || ''
  form.page_key = row?.page_key || 'home'
  form.position_key = row?.position_key || ''
  form.description = row?.description || ''
  form.allow_multiple = Number(row?.allow_multiple) === 1 ? 1 : 0
  form.max_items = Number(row?.max_items) || 1
  form.sort = Number(row?.sort) || 0
  form.status = row?.status ?? 1
  dialogVisible.value = true
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  submitLoading.value = true
  try {
    const payload = { ...form }
    if (editId.value) {
      await adminApi.updateAdSlot(editId.value, payload)
      ElMessage.success('广告位更新成功')
    } else {
      await adminApi.createAdSlot(payload)
      ElMessage.success('广告位创建成功')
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
  ElMessageBox.confirm(`确定删除广告位“${row.name}”吗？删除后该广告位下的广告内容将无法正常投放。`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteAdSlot(row.id)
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
  form.name = ''
  form.code = ''
  form.page_key = 'home'
  form.position_key = ''
  form.description = ''
  form.allow_multiple = 0
  form.max_items = 1
  form.sort = 0
  form.status = 1
}
</script>

<style scoped lang="scss">
.ad-slot-page {
  height: 100%;
  min-height: 0;
}

.ad-slot-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.ad-slot-card :deep(.el-card__body) {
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

.page-select,
.status-select {
  width: 150px;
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
  justify-content: space-between;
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
  .keyword-input,
  .page-select,
  .status-select {
    width: 100%;
  }

  .pagination-bar {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
