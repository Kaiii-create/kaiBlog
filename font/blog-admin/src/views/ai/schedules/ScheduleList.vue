<template>
  <div class="schedule-page">
    <el-card shadow="never" class="schedule-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
          <el-button type="primary" @click="openDialog()">
            <el-icon><Plus /></el-icon>
            新增调度
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="filters.keyword"
            class="keyword-input"
            placeholder="请输入调度名称"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select v-model="filters.status" clearable placeholder="全部状态" style="width: 140px">
            <el-option label="启用" :value="1" />
            <el-option label="停用" :value="0" />
          </el-select>
          <el-button type="primary" class="icon-button" @click="handleSearch">
            <el-icon><Search /></el-icon>
          </el-button>
        </div>
      </div>

      <div class="table-wrapper">
        <el-table v-loading="loading" :data="list" border height="100%">
          <el-table-column prop="name" label="调度名称" min-width="160" />
          <el-table-column label="栏目" width="140" align="center">
            <template #default="{ row }">{{ row.category?.name || '-' }}</template>
          </el-table-column>
          <el-table-column label="模板" min-width="160">
            <template #default="{ row }">{{ row.template?.name || '-' }}</template>
          </el-table-column>
          <el-table-column label="渠道" width="140" align="center">
            <template #default="{ row }">{{ row.channel?.name || '-' }}</template>
          </el-table-column>
          <el-table-column label="每日篇数" prop="daily_count" width="100" align="center" />
          <el-table-column label="时间窗口" width="180" align="center">
            <template #default="{ row }">{{ formatTime(row.time_start) }} - {{ formatTime(row.time_end) }}</template>
          </el-table-column>
          <el-table-column label="今日排期" width="100" align="center">
            <template #default="{ row }">{{ row.today_slot_count || 0 }}</template>
          </el-table-column>
          <el-table-column label="状态" width="90" align="center">
            <template #default="{ row }">
              <el-tag :type="Number(row.status) === 1 ? 'success' : 'info'" size="small" effect="plain">
                {{ Number(row.status) === 1 ? '启用' : '停用' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="操作" width="320" fixed="right" align="center">
            <template #default="{ row }">
              <el-button type="success" size="small" @click="handlePlan(row)">生成今日排期</el-button>
              <el-button size="small" @click="handleViewSlots(row)">查看排期</el-button>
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
      :title="editId ? '编辑调度计划' : '新增调度计划'"
      width="860px"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="110px" class="schedule-form">
        <div class="form-grid">
          <el-form-item label="调度名称" prop="name">
            <el-input v-model="form.name" maxlength="100" placeholder="例如：工作日随机发文" />
          </el-form-item>

          <el-form-item label="内容类型" prop="content_type">
            <el-select v-model="form.content_type" style="width: 100%">
              <el-option label="文章" value="article" />
              <el-option label="教程" value="tutorial" />
            </el-select>
          </el-form-item>

          <el-form-item label="所属栏目">
            <el-select v-model="form.category_id" clearable style="width: 100%">
              <el-option v-for="item in categories" :key="item.id" :label="item.name" :value="item.id" />
            </el-select>
          </el-form-item>

          <el-form-item label="AI 模板">
            <el-select v-model="form.template_id" clearable style="width: 100%">
              <el-option v-for="item in templates" :key="item.id" :label="item.name" :value="item.id" />
            </el-select>
          </el-form-item>

          <el-form-item label="AI 渠道">
            <el-select v-model="form.channel_id" clearable style="width: 100%">
              <el-option v-for="item in channels" :key="item.id" :label="item.name" :value="item.id" />
            </el-select>
          </el-form-item>

          <el-form-item label="每日篇数" prop="daily_count">
            <el-input-number v-model="form.daily_count" :min="1" :max="100" style="width: 100%" />
          </el-form-item>

          <el-form-item label="开始时间" prop="time_start">
            <el-time-picker
              v-model="form.time_start"
              value-format="HH:mm:ss"
              format="HH:mm"
              style="width: 100%"
              placeholder="08:00"
            />
          </el-form-item>

          <el-form-item label="结束时间" prop="time_end">
            <el-time-picker
              v-model="form.time_end"
              value-format="HH:mm:ss"
              format="HH:mm"
              style="width: 100%"
              placeholder="15:00"
            />
          </el-form-item>

          <el-form-item label="最小间隔">
            <el-input-number v-model="form.min_gap_minutes" :min="5" :max="600" style="width: 100%" />
          </el-form-item>

          <el-form-item label="提前生成">
            <el-input-number v-model="form.generate_lead_minutes" :min="0" :max="1440" style="width: 100%" />
          </el-form-item>

          <el-form-item label="开始日期">
            <el-date-picker v-model="form.date_start" type="date" value-format="YYYY-MM-DD" style="width: 100%" />
          </el-form-item>

          <el-form-item label="结束日期">
            <el-date-picker v-model="form.date_end" type="date" value-format="YYYY-MM-DD" style="width: 100%" />
          </el-form-item>
        </div>

        <el-form-item label="执行星期">
          <el-checkbox-group v-model="form.weekdays">
            <el-checkbox v-for="item in weekdayOptions" :key="item.value" :label="item.value">{{ item.label }}</el-checkbox>
          </el-checkbox-group>
        </el-form-item>

        <el-form-item label="关键词池">
          <el-select v-model="form.keyword_ids" multiple collapse-tags collapse-tags-tooltip style="width: 100%">
            <el-option v-for="item in keywords" :key="item.id" :label="item.keyword" :value="item.id" />
          </el-select>
        </el-form-item>

        <div class="form-grid">
          <el-form-item label="发布时间模式">
            <el-select v-model="form.publish_mode" style="width: 100%">
              <el-option label="随机发布" value="random" />
              <el-option label="均匀发布" value="even" />
            </el-select>
          </el-form-item>

          <el-form-item label="自动发布">
            <el-switch v-model="form.auto_publish" />
          </el-form-item>

          <el-form-item label="启用状态">
            <el-switch v-model="form.status" />
          </el-form-item>
        </div>
      </el-form>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitLoading" @click="handleSubmit">确认</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="slotDialogVisible" title="今日排期" width="720px">
      <div class="slot-toolbar">
        <el-date-picker v-model="slotDate" type="date" value-format="YYYY-MM-DD" @change="fetchSlots" />
      </div>
      <el-table :data="slotList" border>
        <el-table-column prop="publish_at" label="发布时间" min-width="170" />
        <el-table-column prop="generate_at" label="生成时间" min-width="170" />
        <el-table-column label="关键词" min-width="180">
          <template #default="{ row }">{{ row.keyword?.keyword || '-' }}</template>
        </el-table-column>
        <el-table-column prop="status" label="状态" width="120" align="center" />
      </el-table>
    </el-dialog>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Refresh, Search } from '@element-plus/icons-vue'
import { adminApi } from '../../../api'

const loading = ref(false)
const submitLoading = ref(false)
const dialogVisible = ref(false)
const slotDialogVisible = ref(false)
const editId = ref(null)
const currentSlotScheduleId = ref(null)
const formRef = ref(null)

const list = ref([])
const categories = ref([])
const templates = ref([])
const channels = ref([])
const keywords = ref([])
const slotList = ref([])
const slotDate = ref(new Date().toISOString().slice(0, 10))

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const filters = reactive({
  keyword: '',
  status: undefined,
})

const weekdayOptions = [
  { label: '一', value: 1 },
  { label: '二', value: 2 },
  { label: '三', value: 3 },
  { label: '四', value: 4 },
  { label: '五', value: 5 },
  { label: '六', value: 6 },
  { label: '日', value: 7 },
]

const form = reactive({
  name: '',
  content_type: 'article',
  category_id: null,
  template_id: null,
  channel_id: null,
  daily_count: 5,
  time_start: '08:00:00',
  time_end: '15:00:00',
  publish_mode: 'random',
  min_gap_minutes: 30,
  generate_lead_minutes: 45,
  weekdays: [1, 2, 3, 4, 5, 6, 7],
  keyword_ids: [],
  date_start: '',
  date_end: '',
  auto_publish: true,
  status: true,
})

const rules = {
  name: [{ required: true, message: '请输入调度名称', trigger: 'blur' }],
  daily_count: [{ required: true, message: '请输入每日篇数', trigger: 'change' }],
  time_start: [{ required: true, message: '请选择开始时间', trigger: 'change' }],
  time_end: [{ required: true, message: '请选择结束时间', trigger: 'change' }],
}

onMounted(async () => {
  await loadOptions()
  fetchList()
})

async function loadOptions() {
  const [catRes, tplRes, chRes, kwRes] = await Promise.all([
    adminApi.getAllCategories(),
    adminApi.getAiTemplates({ page_size: 100 }),
    adminApi.getAiChannels({ page_size: 100 }),
    adminApi.getAiKeywords({ page_size: 200 }),
  ])

  categories.value = catRes?.data?.list || catRes?.data || []
  templates.value = tplRes?.data?.list || tplRes?.data || []
  channels.value = chRes?.data?.list || chRes?.data || []
  keywords.value = kwRes?.data?.list || kwRes?.data || []
}

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getAiSchedules({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: filters.keyword || undefined,
      status: filters.status,
    })
    const data = res.data || {}
    list.value = data.list || []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取调度计划失败')
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  pagination.page = 1
  fetchList()
}

function handleSizeChange() {
  pagination.page = 1
  fetchList()
}

function resetForm() {
  formRef.value?.resetFields()
  Object.assign(form, {
    name: '',
    content_type: 'article',
    category_id: null,
    template_id: null,
    channel_id: null,
    daily_count: 5,
    time_start: '08:00:00',
    time_end: '15:00:00',
    publish_mode: 'random',
    min_gap_minutes: 30,
    generate_lead_minutes: 45,
    weekdays: [1, 2, 3, 4, 5, 6, 7],
    keyword_ids: [],
    date_start: '',
    date_end: '',
    auto_publish: true,
    status: true,
  })
  editId.value = null
}

function openDialog(row = null) {
  resetForm()
  if (row) {
    editId.value = row.id
    Object.assign(form, {
      name: row.name || '',
      content_type: row.content_type || 'article',
      category_id: row.category_id ?? null,
      template_id: row.template_id ?? null,
      channel_id: row.channel_id ?? null,
      daily_count: Number(row.daily_count || 5),
      time_start: row.time_start || '08:00:00',
      time_end: row.time_end || '15:00:00',
      publish_mode: row.publish_mode || 'random',
      min_gap_minutes: Number(row.min_gap_minutes || 30),
      generate_lead_minutes: Number(row.generate_lead_minutes || 45),
      weekdays: Array.isArray(row.weekdays) ? row.weekdays : String(row.weekdays || '1,2,3,4,5,6,7').split(',').map(Number),
      keyword_ids: Array.isArray(row.keyword_ids) ? row.keyword_ids : [],
      date_start: row.date_start || '',
      date_end: row.date_end || '',
      auto_publish: Number(row.auto_publish) === 1,
      status: Number(row.status) === 1,
    })
  }
  dialogVisible.value = true
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  submitLoading.value = true
  try {
    const payload = {
      ...form,
      auto_publish: form.auto_publish ? 1 : 0,
      status: form.status ? 1 : 0,
    }
    if (editId.value) {
      await adminApi.updateAiSchedule(editId.value, payload)
      ElMessage.success('调度计划更新成功')
    } else {
      await adminApi.createAiSchedule(payload)
      ElMessage.success('调度计划创建成功')
    }
    dialogVisible.value = false
    fetchList()
  } catch (error) {
    ElMessage.error(error?.message || '保存失败')
  } finally {
    submitLoading.value = false
  }
}

async function handlePlan(row) {
  try {
    const res = await adminApi.planAiSchedule(row.id)
    ElMessage.success(`已生成 ${res?.data?.count ?? 0} 条今日排期`)
    fetchList()
  } catch (error) {
    ElMessage.error(error?.message || '生成排期失败')
  }
}

async function handleViewSlots(row) {
  currentSlotScheduleId.value = row.id
  slotDialogVisible.value = true
  await fetchSlots()
}

async function fetchSlots() {
  if (!currentSlotScheduleId.value) return
  try {
    const res = await adminApi.getAiScheduleSlots(currentSlotScheduleId.value, { date: slotDate.value })
    slotList.value = res?.data || []
  } catch (error) {
    ElMessage.error(error?.message || '获取排期失败')
  }
}

function handleDelete(row) {
  ElMessageBox.confirm(`确定删除调度计划“${row.name}”吗？`, '删除确认', {
    type: 'warning',
  })
    .then(async () => {
      await adminApi.deleteAiSchedule(row.id)
      ElMessage.success('删除成功')
      fetchList()
    })
    .catch(() => {})
}

function formatTime(value) {
  if (!value) return '--'
  return String(value).slice(0, 5)
}
</script>

<style scoped lang="scss">
.schedule-page {
  height: 100%;
  min-height: 0;
}

.schedule-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.schedule-card :deep(.el-card__body) {
  height: 100%;
  min-height: 0;
  display: flex;
  flex-direction: column;
  padding: 20px;
}

.toolbar,
.toolbar-left,
.toolbar-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.toolbar {
  justify-content: space-between;
  margin-bottom: 16px;
}

.keyword-input {
  width: 240px;
}

.icon-button {
  width: 42px;
  padding: 0;
}

.table-wrapper {
  flex: 1;
  min-height: 0;
}

.pagination-bar {
  margin-top: 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0 16px;
}

.slot-toolbar {
  margin-bottom: 14px;
}

@media (max-width: 960px) {
  .toolbar {
    flex-direction: column;
    align-items: stretch;
  }

  .toolbar-left,
  .toolbar-right {
    flex-wrap: wrap;
  }

  .keyword-input {
    width: 100%;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .pagination-bar {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
}
</style>
