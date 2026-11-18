<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h2 class="page-title">章节管理</h2>
        <p v-if="tutorial" class="page-subtitle">{{ tutorial.title }} · 共 {{ chapters.length }} 个章节</p>
      </div>
      <div class="header-actions">
        <el-button @click="$router.push('/admin/tutorials')">
          <el-icon><ArrowLeft /></el-icon> 返回
        </el-button>
        <el-button type="primary" @click="openChapterDialog(null)">
          <el-icon><Plus /></el-icon> 新增章节
        </el-button>
      </div>
    </div>

    <div v-if="tutorial" class="admin-card tutorial-info">
      <div class="info-row">
        <span class="info-label">教程名称</span>
        <span class="info-value">{{ tutorial.title }}</span>
      </div>
      <div class="info-row">
        <span class="info-label">难度</span>
        <span class="info-value">
          <el-tag :type="difficultyType(tutorial.difficulty)" size="small" effect="dark">
            {{ difficultyLabel(tutorial.difficulty) }}
          </el-tag>
        </span>
      </div>
      <div class="info-row">
        <span class="info-label">总浏览量</span>
        <span class="info-value">{{ tutorial.view_count }}</span>
      </div>
    </div>

    <div class="admin-card">
      <el-table
        v-loading="loading"
        :data="chapters"
        stripe
        style="width: 100%"
        empty-text="暂无章节，点击上方按钮添加"
      >
        <el-table-column type="index" label="#" width="55" align="center" />
        <el-table-column label="排序" width="80" align="center">
          <template #default="{ row, $index }">
            <div class="sort-controls">
              <el-button link size="small" :disabled="$index === 0" @click="moveUp($index)">
                <el-icon><Top /></el-icon>
              </el-button>
              <span class="sort-num">{{ row.sort }}</span>
              <el-button link size="small" :disabled="$index === chapters.length - 1" @click="moveDown($index)">
                <el-icon><Bottom /></el-icon>
              </el-button>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="title" label="章节标题" min-width="240">
          <template #default="{ row }">
            <span class="chapter-title">{{ row.title }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="summary" label="简介" min-width="220" show-overflow-tooltip>
          <template #default="{ row }">
            <span class="text-secondary">{{ row.summary || '-' }}</span>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="80" align="center">
          <template #default="{ row }">
            <el-switch
              :model-value="row.status === 1"
              @change="(val) => handleToggleStatus(row, val)"
              active-color="#10b981"
              inactive-color="#475569"
              size="small"
            />
          </template>
        </el-table-column>
        <el-table-column prop="view_count" label="浏览量" width="90" align="center" />
        <el-table-column label="操作" width="160" align="center" fixed="right">
          <template #default="{ row }">
            <el-button link type="primary" size="small" @click="openChapterDialog(row)">编辑</el-button>
            <el-button link type="danger" size="small" @click="handleDeleteChapter(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <el-dialog
      v-model="chapterDialogVisible"
      :title="chapterEditId ? '编辑章节' : '新增章节'"
      width="min(1280px, 92vw)"
      :close-on-click-modal="false"
      class="admin-dialog chapter-dialog"
    >
      <el-form ref="chapterFormRef" :model="chapterForm" :rules="chapterRules" label-width="88px" class="chapter-form">
        <div class="chapter-form-grid">
          <el-form-item label="标题" prop="title" class="span-2">
            <el-input v-model="chapterForm.title" placeholder="章节标题" />
          </el-form-item>

          <el-form-item label="简介" prop="summary" class="span-2">
            <el-input v-model="chapterForm.summary" type="textarea" :rows="4" placeholder="章节简介" />
          </el-form-item>

          <el-form-item label="SEO标题">
            <el-input v-model="chapterForm.seo_title" placeholder="留空默认使用章节标题" />
          </el-form-item>

          <el-form-item label="SEO关键词">
            <el-input v-model="chapterForm.seo_keywords" placeholder="多个关键词用英文逗号分隔" />
          </el-form-item>

          <el-form-item label="SEO描述" class="span-2">
            <el-input v-model="chapterForm.seo_description" type="textarea" :rows="4" placeholder="章节 SEO 描述" />
          </el-form-item>

          <el-form-item label="状态" class="span-2 chapter-status-row">
            <el-radio-group v-model="chapterForm.status">
              <el-radio :value="1">发布</el-radio>
              <el-radio :value="0">隐藏</el-radio>
            </el-radio-group>
          </el-form-item>
        </div>

        <el-form-item label="内容" prop="content" class="chapter-editor-item">
          <MdEditor
            v-model="chapterForm.content"
            :theme="editorTheme"
            language="zh-CN"
            :toolbars="toolbars"
            :preview="true"
            :code-theme="editorTheme"
            :footers="['markdownTotal', '=', 'scrollSwitch']"
            class="chapter-editor"
          />
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="chapterDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="chapterSubmitLoading" @click="handleChapterSubmit">确认</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ArrowLeft, Bottom, Plus, Top } from '@element-plus/icons-vue'
import { MdEditor } from 'md-editor-v3'
import 'md-editor-v3/lib/style.css'
import { adminApi } from '../../api'
import { useThemeStore } from '../../stores/theme'

const route = useRoute()
const router = useRouter()
const tutorialId = route.params.id
const themeStore = useThemeStore()
const editorTheme = computed(() => (themeStore.isDark ? 'dark' : 'light'))
const toolbars = [
  'bold', 'underline', 'italic', '-', 'title', 'strikeThrough', 'sub', 'sup', 'quote',
  'unorderedList', 'orderedList', 'task', '-', 'codeRow', 'code', 'link', 'image',
  'table', 'mermaid', 'katex', '-', 'revoke', 'next', '=', 'pageFullscreen', 'fullscreen',
  'preview', 'previewOnly',
]

const loading = ref(false)
const tutorial = ref(null)
const chapters = ref([])

const chapterDialogVisible = ref(false)
const chapterEditId = ref(null)
const chapterSubmitLoading = ref(false)
const chapterFormRef = ref(null)
const chapterForm = reactive({
  title: '',
  summary: '',
  content: '',
  status: 1,
  seo_title: '',
  seo_keywords: '',
  seo_description: '',
  markdown: '',
})

const chapterRules = {
  title: [{ required: true, message: '请输入章节标题', trigger: 'blur' }],
}

onMounted(() => {
  loadData()
})

async function loadData() {
  loading.value = true
  try {
    const res = await adminApi.getTutorialDetail(tutorialId)
    if (res.code === 0) {
      tutorial.value = res.data.tutorial
      chapters.value = (res.data.chapters || []).sort((a, b) => a.sort - b.sort)
      return
    }
    ElMessage.error('教程不存在')
    router.push('/admin/tutorials')
  } catch (error) {
    ElMessage.error('获取数据失败')
  } finally {
    loading.value = false
  }
}

function difficultyType(level) {
  if (level === 1) return 'success'
  if (level === 2) return 'warning'
  return 'danger'
}

function difficultyLabel(level) {
  if (level === 1) return '初级'
  if (level === 2) return '中级'
  return '高级'
}

function openChapterDialog(row) {
  if (row) {
    chapterEditId.value = row.id
    chapterForm.title = row.title
    chapterForm.summary = row.summary || ''
    chapterForm.content = row.content || ''
    chapterForm.status = row.status
    chapterForm.seo_title = row.seo_title || ''
    chapterForm.seo_keywords = row.seo_keywords || ''
    chapterForm.seo_description = row.seo_description || ''
    chapterForm.markdown = row.markdown || row.content || ''
  } else {
    chapterEditId.value = null
    chapterForm.title = ''
    chapterForm.summary = ''
    chapterForm.content = ''
    chapterForm.status = 1
    chapterForm.seo_title = ''
    chapterForm.seo_keywords = ''
    chapterForm.seo_description = ''
    chapterForm.markdown = ''
  }
  chapterDialogVisible.value = true
}

async function handleChapterSubmit() {
  const valid = await chapterFormRef.value.validate().catch(() => false)
  if (!valid) return

  chapterSubmitLoading.value = true
  try {
    const payload = {
      ...chapterForm,
      tutorial_id: Number(tutorialId),
      markdown: chapterForm.content,
    }
    const res = chapterEditId.value
      ? await adminApi.updateChapter(chapterEditId.value, payload)
      : await adminApi.createChapter(payload)

    if (res.code === 0) {
      ElMessage.success(res.message || '操作成功')
      chapterDialogVisible.value = false
      loadData()
      return
    }

    ElMessage.error(res.message || '操作失败')
  } catch (error) {
    ElMessage.error('操作失败')
  } finally {
    chapterSubmitLoading.value = false
  }
}

async function handleToggleStatus(row, value) {
  try {
    const res = await adminApi.updateChapter(row.id, { status: value ? 1 : 0 })
    if (res.code === 0) {
      row.status = value ? 1 : 0
      ElMessage.success('状态已更新')
    }
  } catch (error) {
    ElMessage.error('更新失败')
  }
}

function handleDeleteChapter(row) {
  ElMessageBox.confirm(`确定要删除章节“${row.title}”吗？`, '删除确认', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning',
  }).then(async () => {
    try {
      const res = await adminApi.deleteChapter(row.id)
      if (res.code === 0) {
        ElMessage.success('删除成功')
        loadData()
      }
    } catch (error) {
      ElMessage.error('删除失败')
    }
  }).catch(() => {})
}

async function moveUp(index) {
  if (index <= 0) return
  const items = [...chapters.value]
  ;[items[index - 1], items[index]] = [items[index], items[index - 1]]
  await updateSortOrder(items)
}

async function moveDown(index) {
  if (index >= chapters.value.length - 1) return
  const items = [...chapters.value]
  ;[items[index], items[index + 1]] = [items[index + 1], items[index]]
  await updateSortOrder(items)
}

async function updateSortOrder(items) {
  const updated = items.map((item, index) => ({ ...item, sort: index + 1 }))
  chapters.value = updated

  try {
    const sortData = updated.map((item) => ({ id: item.id, sort: item.sort }))
    const res = await adminApi.sortChapters({ list: sortData })
    if (res.code === 0) {
      ElMessage.success('排序已更新')
      return
    }
    ElMessage.error(res.message || '排序更新失败')
    loadData()
  } catch (error) {
    ElMessage.error('排序更新失败')
    loadData()
  }
}
</script>

<style scoped lang="scss">
.page-container {
  padding: 0;
}

.page-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 24px;

  .page-title {
    margin-bottom: 4px;
    font-size: 22px;
    font-weight: 700;
  }

  .page-subtitle {
    font-size: 13px;
    color: var(--color-text-muted);
  }

  .header-actions {
    display: flex;
    gap: 8px;
  }
}

.tutorial-info {
  display: flex;
  flex-wrap: wrap;
  gap: 40px;
  margin-bottom: 20px;

  .info-row {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .info-label {
    font-size: 13px;
    color: var(--color-text-muted);
  }

  .info-value {
    font-size: 14px;
    font-weight: 500;
    color: var(--color-text);
  }
}

.chapter-title {
  font-weight: 500;
}

.sort-controls {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 2px;

  .sort-num {
    min-width: 16px;
    font-size: 12px;
    color: var(--color-text-muted);
    text-align: center;
  }
}

.text-secondary {
  font-size: 13px;
  color: var(--color-text-secondary);
}

.chapter-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px 20px;
  margin-bottom: 20px;
}

.span-2 {
  grid-column: 1 / -1;
}

.chapter-status-row {
  margin-bottom: 0;
}

.chapter-editor-item {
  margin-bottom: 0;
}

.chapter-editor {
  width: 100%;
  height: 560px;
  border: 1px solid var(--el-border-color);
  border-radius: 12px;
  overflow: hidden;
}

.chapter-editor :deep(.md-editor) {
  height: 100%;
}

.chapter-dialog {
  :deep(.el-dialog) {
    border: 1px solid rgba(99, 102, 241, 0.15);
    border-radius: 18px;
    background: var(--el-bg-color);
  }

  :deep(.el-dialog__header) {
    padding: 22px 28px 0;
    font-weight: 600;
  }

  :deep(.el-dialog__body) {
    padding: 20px 28px 24px;
  }

  :deep(.el-dialog__footer) {
    padding: 0 28px 22px;
  }
}

@media (max-width: 900px) {
  .page-header {
    flex-direction: column;
    gap: 12px;
  }

  .chapter-form-grid {
    grid-template-columns: 1fr;
  }

  .span-2 {
    grid-column: auto;
  }

  .chapter-editor {
    height: 460px;
  }
}
</style>
