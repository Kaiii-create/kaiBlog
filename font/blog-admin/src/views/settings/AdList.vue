<template>
  <div class="ad-page">
    <el-card shadow="never" class="ad-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="openDialog()">
            <el-icon><Plus /></el-icon>
            新增广告
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="keyword"
            class="keyword-input"
            placeholder="请输入广告标题或广告主名称"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select v-model="slotId" clearable placeholder="全部广告位" class="slot-select">
            <el-option
              v-for="item in slotOptions"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            />
          </el-select>
          <el-select v-model="status" clearable placeholder="全部状态" class="status-select">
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

          <el-table-column label="广告内容" min-width="280">
            <template #default="{ row }">
              <div class="ad-info">
                <div class="ad-cover">
                  <img v-if="row.image" :src="resolveAssetUrl(row.image)" class="ad-cover__image" />
                  <div v-else class="ad-cover__empty">无图</div>
                </div>
                <div class="ad-meta">
                  <div class="ad-title">{{ row.title || '-' }}</div>
                  <div v-if="row.subtitle" class="ad-subtitle">{{ row.subtitle }}</div>
                  <div class="ad-link">{{ row.link_url || '未配置跳转地址' }}</div>
                </div>
              </div>
            </template>
          </el-table-column>

          <el-table-column label="广告位" min-width="160">
            <template #default="{ row }">
              <div>{{ row.slot?.name || '-' }}</div>
              <div class="muted-text">{{ row.slot?.code || '-' }}</div>
            </template>
          </el-table-column>

          <el-table-column label="广告主" min-width="150">
            <template #default="{ row }">
              <div>{{ row.advertiser_name || '-' }}</div>
              <div class="muted-text">{{ row.advertiser_contact || '-' }}</div>
            </template>
          </el-table-column>

          <el-table-column label="投放时间" width="220" align="center">
            <template #default="{ row }">
              <div>{{ row.start_time || '不限' }}</div>
              <div class="muted-text">{{ row.end_time || '长期展示' }}</div>
            </template>
          </el-table-column>

          <el-table-column label="展示端" width="130" align="center">
            <template #default="{ row }">
              <div class="device-tags">
                <el-tag v-if="Number(row.show_desktop) === 1" size="small">桌面</el-tag>
                <el-tag v-if="Number(row.show_mobile) === 1" size="small" type="success">移动</el-tag>
                <span v-if="Number(row.show_desktop) !== 1 && Number(row.show_mobile) !== 1" class="muted-text">未启用</span>
              </div>
            </template>
          </el-table-column>

          <el-table-column label="统计" width="120" align="center">
            <template #default="{ row }">
              <div>展示 {{ row.impression_count || 0 }}</div>
              <div class="muted-text">点击 {{ row.click_count || 0 }}</div>
            </template>
          </el-table-column>

          <el-table-column prop="sort" label="排序" width="90" align="center" />

          <el-table-column label="状态" width="90" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.status) === 1 ? 'success' : 'info'">
                {{ Number(row.status) === 1 ? '启用' : '停用' }}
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

    <input ref="fileInput" type="file" accept="image/*" style="display: none" @change="onFileSelected('image', $event)" />
    <input ref="mobileFileInput" type="file" accept="image/*" style="display: none" @change="onFileSelected('mobile_image', $event)" />

    <el-dialog
      v-model="dialogVisible"
      :title="editId ? '编辑广告' : '新增广告'"
      width="760px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="96px">
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="广告位" prop="slot_id">
              <el-select v-model="form.slot_id" style="width: 100%" placeholder="请选择广告位">
                <el-option
                  v-for="item in slotOptions"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="广告标题" prop="title">
              <el-input v-model="form.title" maxlength="160" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="副标题">
              <el-input v-model="form.subtitle" maxlength="255" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="广告主">
              <el-input v-model="form.advertiser_name" maxlength="120" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="联系方式">
              <el-input v-model="form.advertiser_contact" maxlength="120" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="跳转方式">
              <el-select v-model="form.link_target" style="width: 100%">
                <el-option label="新窗口打开" value="_blank" />
                <el-option label="当前窗口打开" value="_self" />
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="跳转地址">
          <el-input v-model="form.link_url" maxlength="255" placeholder="例如 https://example.com" />
        </el-form-item>

        <el-form-item label="广告描述">
          <el-input v-model="form.description" type="textarea" :rows="3" maxlength="500" show-word-limit />
        </el-form-item>

        <el-form-item label="广告内容">
          <el-input v-model="form.content" type="textarea" :rows="4" maxlength="2000" show-word-limit />
        </el-form-item>

        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="桌面图片">
              <div class="upload-box" @click="fileInput?.click()">
                <img v-if="form.image" :src="resolveAssetUrl(form.image)" class="upload-box__preview" />
                <div v-else class="upload-box__placeholder">
                  <el-icon><Plus /></el-icon>
                  <span>上传图片</span>
                </div>
              </div>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="移动图片">
              <div class="upload-box" @click="mobileFileInput?.click()">
                <img v-if="form.mobile_image" :src="resolveAssetUrl(form.mobile_image)" class="upload-box__preview" />
                <div v-else class="upload-box__placeholder">
                  <el-icon><Plus /></el-icon>
                  <span>上传图片</span>
                </div>
              </div>
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="开始时间">
              <el-date-picker
                v-model="form.start_time"
                type="datetime"
                value-format="YYYY-MM-DD HH:mm:ss"
                placeholder="不限开始时间"
                style="width: 100%"
              />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="结束时间">
              <el-date-picker
                v-model="form.end_time"
                type="datetime"
                value-format="YYYY-MM-DD HH:mm:ss"
                placeholder="不限结束时间"
                style="width: 100%"
              />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="桌面展示">
              <el-switch v-model="showDesktopBool" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="移动展示">
              <el-switch v-model="showMobileBool" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="状态">
              <el-switch v-model="statusBool" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="排序">
              <el-input-number v-model="form.sort" :min="0" :max="9999" controls-position="right" style="width: 100%" />
            </el-form-item>
          </el-col>
        </el-row>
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
import { adminApi, resolveAssetUrl } from '../../api'

const loading = ref(false)
const list = ref([])
const keyword = ref('')
const slotId = ref('')
const status = ref('')
const slotOptions = ref([])
const dialogVisible = ref(false)
const editId = ref(null)
const submitLoading = ref(false)
const formRef = ref(null)
const fileInput = ref(null)
const mobileFileInput = ref(null)

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const form = reactive({
  slot_id: '',
  title: '',
  subtitle: '',
  description: '',
  image: '',
  mobile_image: '',
  link_url: '',
  link_target: '_blank',
  content: '',
  advertiser_name: '',
  advertiser_contact: '',
  start_time: '',
  end_time: '',
  status: 1,
  sort: 0,
  show_desktop: 1,
  show_mobile: 1,
})

const rules = {
  slot_id: [{ required: true, message: '请选择广告位', trigger: 'change' }],
  title: [{ required: true, message: '请输入广告标题', trigger: 'blur' }],
}

const showDesktopBool = computed({
  get: () => Number(form.show_desktop) === 1,
  set: value => { form.show_desktop = value ? 1 : 0 },
})

const showMobileBool = computed({
  get: () => Number(form.show_mobile) === 1,
  set: value => { form.show_mobile = value ? 1 : 0 },
})

const statusBool = computed({
  get: () => Number(form.status) === 1,
  set: value => { form.status = value ? 1 : 0 },
})

onMounted(() => {
  fetchSlots()
  fetchList()
})

async function fetchSlots() {
  try {
    const res = await adminApi.getAdSlots({ page: 1, page_size: 1000, status: 1 })
    slotOptions.value = res.data?.list || []
  } catch (error) {
    ElMessage.error(error?.message || '获取广告位失败')
  }
}

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getAds({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: keyword.value || undefined,
      slot_id: slotId.value || undefined,
      status: status.value === '' ? undefined : status.value,
    })
    const data = res.data || {}
    list.value = data.list || []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取广告列表失败')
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
  slotId.value = ''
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
  form.slot_id = row?.slot_id || ''
  form.title = row?.title || ''
  form.subtitle = row?.subtitle || ''
  form.description = row?.description || ''
  form.image = row?.image || ''
  form.mobile_image = row?.mobile_image || ''
  form.link_url = row?.link_url || ''
  form.link_target = row?.link_target || '_blank'
  form.content = row?.content || ''
  form.advertiser_name = row?.advertiser_name || ''
  form.advertiser_contact = row?.advertiser_contact || ''
  form.start_time = row?.start_time || ''
  form.end_time = row?.end_time || ''
  form.status = Number(row?.status) === 0 ? 0 : 1
  form.sort = Number(row?.sort) || 0
  form.show_desktop = Number(row?.show_desktop) === 0 ? 0 : 1
  form.show_mobile = Number(row?.show_mobile) === 0 ? 0 : 1
  dialogVisible.value = true
}

async function onFileSelected(field, event) {
  const file = event.target.files?.[0]
  if (!file) return
  try {
    const res = await adminApi.uploadFile(file)
    if (res.code === 0) {
      form[field] = res.data?.file_url || res.data?.url || ''
      ElMessage.success('上传成功')
    } else {
      ElMessage.error(res.message || '上传失败')
    }
  } catch (error) {
    ElMessage.error(error?.message || '上传失败')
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
      await adminApi.updateAd(editId.value, payload)
      ElMessage.success('广告更新成功')
    } else {
      await adminApi.createAd(payload)
      ElMessage.success('广告创建成功')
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
  ElMessageBox.confirm(`确定删除广告“${row.title}”吗？`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteAd(row.id)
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
  form.slot_id = ''
  form.title = ''
  form.subtitle = ''
  form.description = ''
  form.image = ''
  form.mobile_image = ''
  form.link_url = ''
  form.link_target = '_blank'
  form.content = ''
  form.advertiser_name = ''
  form.advertiser_contact = ''
  form.start_time = ''
  form.end_time = ''
  form.status = 1
  form.sort = 0
  form.show_desktop = 1
  form.show_mobile = 1
}
</script>

<style scoped lang="scss">
.ad-page {
  height: 100%;
  min-height: 0;
}

.ad-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.ad-card :deep(.el-card__body) {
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

.slot-select,
.status-select {
  width: 160px;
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

.pagination-total,
.muted-text {
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.ad-info {
  display: flex;
  align-items: center;
  gap: 12px;
}

.ad-cover {
  width: 64px;
  height: 64px;
  border-radius: 12px;
  overflow: hidden;
  flex-shrink: 0;
  background: var(--el-fill-color-light);
  border: 1px solid var(--el-border-color-light);
}

.ad-cover__image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.ad-cover__empty {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

.ad-title {
  font-weight: 600;
  line-height: 1.4;
}

.ad-subtitle,
.ad-link {
  color: var(--el-text-color-secondary);
  font-size: 13px;
  line-height: 1.5;
}

.ad-link {
  word-break: break-all;
}

.device-tags {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  flex-wrap: wrap;
}

.upload-box {
  width: 108px;
  height: 108px;
  border: 1px dashed var(--el-border-color);
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  overflow: hidden;
  background: var(--el-fill-color-light);
}

.upload-box__preview {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.upload-box__placeholder {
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
  .slot-select,
  .status-select {
    width: 100%;
  }

  .pagination-bar {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
