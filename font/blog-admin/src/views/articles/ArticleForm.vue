<template>
  <div class="article-form-page">
    <el-card shadow="never" class="article-form-card">
      <div class="form-toolbar">
        <div class="form-toolbar__left">
          <el-button @click="goBack">
            <el-icon><ArrowLeft /></el-icon>
            返回列表
          </el-button>
        </div>

        <div class="form-toolbar__right">
          <el-button @click="handleReset">重置</el-button>
          <el-button type="primary" :loading="submitLoading" @click="handleSubmit">
            {{ isEdit ? '保存修改' : '发布文章' }}
          </el-button>
        </div>
      </div>

      <el-form ref="formRef" :model="form" :rules="rules" label-width="96px" class="article-form">
        <el-row :gutter="16">
          <el-col :xs="24" :md="16">
            <el-form-item label="文章标题" prop="title">
              <el-input
                v-model="form.title"
                maxlength="200"
                show-word-limit
                placeholder="请输入文章标题"
              />
            </el-form-item>
          </el-col>

          <el-col :xs="24" :md="8">
            <el-form-item label="文章标识" prop="slug">
              <el-input
                :model-value="slugPreview"
                readonly
                maxlength="120"
                show-word-limit
                placeholder="保存时自动生成文章标识"
              >
                <template #prefix>/</template>
              </el-input>
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :xs="24" :md="8">
            <el-form-item label="所属栏目" prop="category_id">
              <el-select
                v-model="form.category_id"
                filterable
                placeholder="请选择所属栏目"
                style="width: 100%"
              >
                <el-option
                  v-for="item in categoryOptions"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                />
              </el-select>
            </el-form-item>
          </el-col>

          <el-col :xs="24" :md="8">
            <el-form-item label="发布状态" prop="status">
              <el-select v-model="form.status" placeholder="请选择状态" style="width: 100%">
                <el-option label="发布" :value="1" />
                <el-option label="草稿" :value="0" />
                <el-option label="隐藏" :value="2" />
              </el-select>
            </el-form-item>
          </el-col>

          <el-col :xs="24" :md="8">
            <el-form-item label="文章标签">
              <el-select
                v-model="form.tags"
                multiple
                filterable
                allow-create
                default-first-option
                collapse-tags
                collapse-tags-tooltip
                placeholder="输入或选择标签"
                style="width: 100%"
              >
                <el-option
                  v-for="item in tagOptions"
                  :key="item.name"
                  :label="item.name"
                  :value="item.name"
                />
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="文章摘要">
          <div class="extract-block">
            <div class="extract-actions">
              <el-button type="primary" plain @click="handleExtractAll">一键提取</el-button>
              <el-button plain @click="handleExtractSummary">提取摘要</el-button>
              <el-button plain @click="handleExtractSeoDescription">提取 SEO 描述</el-button>
              <el-button plain @click="handleExtractPreviewContent">提取试读内容</el-button>
            </div>
            <el-input
              v-model="form.summary"
              type="textarea"
              :rows="3"
              maxlength="300"
              show-word-limit
              placeholder="留空时可由系统自动提取"
            />
          </div>
        </el-form-item>

        <el-form-item label="封面图片">
          <div class="cover-block">
            <el-upload
              action="#"
              :auto-upload="false"
              :show-file-list="false"
              accept="image/*"
              :on-change="handleCoverChange"
            >
              <img v-if="form.cover" :src="form.cover" class="cover-preview" />
              <div v-else class="cover-placeholder">
                <el-icon :size="24"><Plus /></el-icon>
                <span>上传封面</span>
              </div>
            </el-upload>

            <el-input v-model="form.cover" placeholder="或直接填写图片地址" />
          </div>
        </el-form-item>

        <el-divider content-position="left">展示与权限</el-divider>

        <el-row :gutter="16">
          <el-col :xs="24" :md="8">
            <el-form-item label="访问权限" prop="access_type">
              <el-select v-model="form.access_type" style="width: 100%">
                <el-option label="公开可见" value="public" />
                <el-option label="登录可见" value="login" />
                <el-option label="积分解锁" value="points" />
              </el-select>
            </el-form-item>
          </el-col>

          <el-col :xs="24" :md="8">
            <el-form-item label="所需积分">
              <el-input-number
                v-model="form.points_cost"
                :min="0"
                :disabled="form.access_type !== 'points'"
                controls-position="right"
                style="width: 100%"
              />
            </el-form-item>
          </el-col>

          <el-col :xs="24" :md="8">
            <el-form-item label="评论开关">
              <el-switch v-model="commentEnabledBool" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :xs="24" :md="8">
            <el-form-item label="试读模式">
              <el-select v-model="form.preview_mode" style="width: 100%">
                <el-option label="摘要优先" value="summary" />
                <el-option label="正文自动截取" value="auto" />
                <el-option label="自定义试读" value="custom" />
              </el-select>
            </el-form-item>
          </el-col>

          <el-col :xs="24" :md="8">
            <el-form-item label="置顶文章">
              <el-switch v-model="isTopBool" />
            </el-form-item>
          </el-col>

          <el-col :xs="24" :md="8">
            <el-form-item label="推荐文章">
              <el-switch v-model="isRecommendBool" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item v-if="form.preview_mode === 'custom'" label="试读内容">
          <el-input
            v-model="form.preview_content"
            type="textarea"
            :rows="4"
            maxlength="600"
            show-word-limit
            placeholder="未解锁时显示的内容"
          />
        </el-form-item>

        <el-divider content-position="left">SEO 设置</el-divider>

        <el-row :gutter="16">
          <el-col :xs="24" :md="12">
            <el-form-item label="自动摘要">
              <el-switch v-model="excerptAutoBool" />
            </el-form-item>
          </el-col>

          <el-col :xs="24" :md="12">
            <el-form-item label="自动 SEO">
              <el-switch v-model="seoAutoBool" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="SEO 标题">
          <el-input
            v-model="form.seo_title"
            maxlength="255"
            show-word-limit
            placeholder="留空默认使用文章标题"
          />
        </el-form-item>

        <el-form-item label="SEO 关键词">
          <el-input
            v-model="form.seo_keywords"
            maxlength="255"
            show-word-limit
            placeholder="多个关键词用英文逗号分隔"
          />
        </el-form-item>

        <el-form-item label="SEO 描述">
          <el-input
            v-model="form.seo_description"
            type="textarea"
            :rows="3"
            maxlength="500"
            show-word-limit
            placeholder="留空时可由系统自动生成"
          />
        </el-form-item>

        <el-form-item label="文章内容" prop="content" class="editor-form-item">
          <div class="editor-wrapper">
            <MdEditor
              v-model="form.content"
              :theme="editorTheme"
              language="zh-CN"
              :toolbars="toolbars"
              :preview="true"
              :code-theme="editorTheme"
              :footers="['markdownTotal', '=', 'scrollSwitch']"
              class="article-editor"
            />
          </div>
        </el-form-item>
      </el-form>
    </el-card>
  </div>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { ArrowLeft, Plus } from '@element-plus/icons-vue'
import { MdEditor } from 'md-editor-v3'
import 'md-editor-v3/lib/style.css'
import { adminApi } from '../../api'
import { useThemeStore } from '../../stores/theme'

const route = useRoute()
const router = useRouter()
const themeStore = useThemeStore()

const isEdit = computed(() => Boolean(route.params.id))
const editorTheme = computed(() => (themeStore.isDark ? 'dark' : 'light'))

const formRef = ref(null)
const submitLoading = ref(false)
const categories = ref([])
const categoryOptions = ref([])
const tagOptions = ref([])

const toolbars = [
  'bold', 'underline', 'italic', '-', 'title', 'strikeThrough', 'sub', 'sup', 'quote',
  'unorderedList', 'orderedList', 'task', '-', 'codeRow', 'code', 'link', 'image',
  'table', 'mermaid', 'katex', '-', 'revoke', 'next', '=', 'pageFullscreen', 'fullscreen',
  'preview', 'previewOnly',
]

const form = reactive(initialForm())

const rules = {
  title: [{ required: true, message: '请输入文章标题', trigger: 'blur' }],
  category_id: [{ required: true, message: '请选择所属栏目', trigger: 'change' }],
  status: [{ required: true, message: '请选择发布状态', trigger: 'change' }],
  access_type: [{ required: true, message: '请选择访问权限', trigger: 'change' }],
  content: [{ required: true, message: '请输入文章内容', trigger: 'blur' }],
}

const commentEnabledBool = computed({
  get: () => Number(form.comment_enabled) === 1,
  set: (value) => { form.comment_enabled = value ? 1 : 0 },
})

const excerptAutoBool = computed({
  get: () => Number(form.excerpt_auto_generated) === 1,
  set: (value) => { form.excerpt_auto_generated = value ? 1 : 0 },
})

const seoAutoBool = computed({
  get: () => Number(form.seo_auto_generated) === 1,
  set: (value) => { form.seo_auto_generated = value ? 1 : 0 },
})

const isTopBool = computed({
  get: () => Number(form.is_top) === 1,
  set: (value) => { form.is_top = value ? 1 : 0 },
})

const isRecommendBool = computed({
  get: () => Number(form.is_recommend) === 1,
  set: (value) => { form.is_recommend = value ? 1 : 0 },
})

const slugPreview = computed(() => buildSlugPreview(form.title, form.slug))

watch(
  () => [route.name, route.params.id],
  () => {
    initPage()
  },
  { immediate: true }
)

watch(
  () => form.title,
  (value) => {
    form.slug = buildSlugPreview(value, form.slug)
  }
)

function initialForm() {
  return {
    title: '',
    slug: '',
    category_id: undefined,
    status: 0,
    tags: [],
    summary: '',
    content: '',
    cover: '',
    access_type: 'public',
    points_cost: 0,
    preview_mode: 'summary',
    preview_content: '',
    comment_enabled: 1,
    excerpt_auto_generated: 1,
    seo_auto_generated: 1,
    seo_title: '',
    seo_keywords: '',
    seo_description: '',
    is_top: 0,
    is_recommend: 0,
  }
}

async function initPage() {
  await Promise.all([loadCategories(), loadTags()])

  if (isEdit.value) {
    await loadArticle()
  } else {
    Object.assign(form, initialForm())
    await nextTick()
    formRef.value?.clearValidate()
  }
}

async function loadCategories() {
  try {
    const res = await adminApi.getAllCategories({ content_type: 'article', tree: 1 })
    const source = res.data?.list || res.data || []
    categories.value = source
    categoryOptions.value = flattenCategories(source)
  } catch {
    categories.value = []
    categoryOptions.value = []
  }
}

async function loadTags() {
  try {
    const res = await adminApi.getTags()
    const source = res.data?.list || res.data || []
    tagOptions.value = source.map((item) => ({
      id: item.id,
      name: item.name,
    }))
  } catch {
    tagOptions.value = []
  }
}

async function loadArticle() {
  try {
    const res = await adminApi.getArticleDetail(route.params.id)
    const data = res.data || {}
    form.title = data.title || ''
    form.slug = data.slug || ''
    form.category_id = data.category_id || undefined
    form.status = Number(data.status ?? 0)
    form.tags = Array.isArray(data.tags)
      ? data.tags.map((item) => (typeof item === 'string' ? item : item?.name)).filter(Boolean)
      : []
    form.summary = data.summary || ''
    form.content = data.content || ''
    form.cover = data.cover || ''
    form.access_type = data.access_type || 'public'
    form.points_cost = Number(data.points_cost || 0)
    form.preview_mode = data.preview_mode || 'summary'
    form.preview_content = data.preview_content || ''
    form.comment_enabled = Number(data.comment_enabled ?? 1)
    form.excerpt_auto_generated = Number(data.excerpt_auto_generated ?? 1)
    form.seo_auto_generated = Number(data.seo_auto_generated ?? 1)
    form.seo_title = data.seo_title || ''
    form.seo_keywords = data.seo_keywords || ''
    form.seo_description = data.seo_description || ''
    form.is_top = Number(data.is_top ?? 0)
    form.is_recommend = Number(data.is_recommend ?? 0)
  } catch (error) {
    ElMessage.error(error?.message || '加载文章失败')
    router.push('/admin/articles')
  }
}

function goBack() {
  router.push('/admin/articles')
}

function handleReset() {
  if (isEdit.value) {
    loadArticle()
    return
  }
  Object.assign(form, initialForm())
  formRef.value?.clearValidate()
}

async function handleCoverChange(file) {
  if (!file?.raw) return
  try {
    const res = await adminApi.uploadFile(file.raw)
    if (res.code === 0) {
      form.cover = res.data?.url || res.data?.path || res.data || ''
      ElMessage.success('封面上传成功')
    } else {
      ElMessage.error(res.message || '封面上传失败')
    }
  } catch {
    ElMessage.error('封面上传失败')
  }
}

function extractPlainText(content = '') {
  return String(content)
    .replace(/```[\s\S]*?```/g, ' ')
    .replace(/`([^`]+)`/g, '$1')
    .replace(/!\[[^\]]*]\([^)]*\)/g, ' ')
    .replace(/\[([^\]]+)]\([^)]*\)/g, '$1')
    .replace(/^#{1,6}\s+/gm, '')
    .replace(/>\s?/g, '')
    .replace(/[*_~\-]{1,3}/g, ' ')
    .replace(/\|/g, ' ')
    .replace(/<[^>]+>/g, ' ')
    .replace(/\r?\n+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
}

function truncateText(text = '', limit = 180) {
  const normalized = String(text || '').trim()
  if (!normalized) return ''
  return normalized.length > limit ? normalized.slice(0, limit) : normalized
}

function buildSummaryText() {
  return truncateText(extractPlainText(form.content), 180)
}

function buildSeoDescriptionText() {
  const source = form.summary?.trim() || buildSummaryText()
  return truncateText(source, 180)
}

function buildPreviewText() {
  const source = extractPlainText(form.content)
  return truncateText(source, 220)
}

function getChineseInitial(char) {
  if (!char) return ''
  const code = char.charCodeAt(0)
  if (code < 0x80) {
    return /[a-z0-9]/i.test(char) ? char.toLowerCase() : ''
  }

  if (code >= 0x4e00 && code <= 0x9fa5) {
    const initials = [
      { start: 0x963f, letter: 'a' }, { start: 0x82ad, letter: 'b' }, { start: 0x64e6, letter: 'c' },
      { start: 0x642d, letter: 'd' }, { start: 0x86fe, letter: 'e' }, { start: 0x53d1, letter: 'f' },
      { start: 0x5676, letter: 'g' }, { start: 0x54c8, letter: 'h' }, { start: 0x51fb, letter: 'j' },
      { start: 0x5580, letter: 'k' }, { start: 0x5783, letter: 'l' }, { start: 0x5988, letter: 'm' },
      { start: 0x62ff, letter: 'n' }, { start: 0x54e6, letter: 'o' }, { start: 0x556a, letter: 'p' },
      { start: 0x671f, letter: 'q' }, { start: 0x7136, letter: 'r' }, { start: 0x6492, letter: 's' },
      { start: 0x584c, letter: 't' }, { start: 0x6316, letter: 'w' }, { start: 0x6614, letter: 'x' },
      { start: 0x538b, letter: 'y' }, { start: 0x531d, letter: 'z' },
    ]

    for (let i = initials.length - 1; i >= 0; i -= 1) {
      if (code >= initials[i].start) return initials[i].letter
    }
  }

  return ''
}

function buildSlugPreview(title = '', fallback = '') {
  const source = String(title || '').trim()
  if (!source) return String(fallback || '').trim()

  const chars = []
  for (const char of source) {
    if (/[a-z0-9]/i.test(char)) {
      chars.push(char.toLowerCase())
      continue
    }

    const initial = getChineseInitial(char)
    if (initial) chars.push(initial)
  }

  return chars.join('').replace(/[^a-z0-9]+/g, '') || String(fallback || '').trim()
}

function handleExtractSummary() {
  form.summary = buildSummaryText()
  ElMessage.success('摘要已提取')
}

function handleExtractSeoDescription() {
  form.seo_description = buildSeoDescriptionText()
  if (!form.seo_title?.trim()) {
    form.seo_title = form.title?.trim() || ''
  }
  ElMessage.success('SEO 描述已提取')
}

function handleExtractPreviewContent() {
  form.preview_content = buildPreviewText()
  if (form.preview_mode !== 'custom') {
    form.preview_mode = 'custom'
  }
  ElMessage.success('试读内容已提取')
}

function handleExtractAll() {
  const summary = buildSummaryText()
  form.summary = summary
  form.seo_description = truncateText(summary || extractPlainText(form.content), 180)
  form.preview_content = buildPreviewText()
  if (!form.seo_title?.trim()) {
    form.seo_title = form.title?.trim() || ''
  }
  if (form.preview_mode !== 'custom') {
    form.preview_mode = 'custom'
  }
  ElMessage.success('已完成一键提取')
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  submitLoading.value = true
  try {
    const payload = {
      title: form.title,
      category_id: form.category_id,
      status: form.status,
      tags: [...new Set((form.tags || []).map((item) => String(item).trim()).filter(Boolean))],
      summary: form.summary,
      content: form.content,
      cover: form.cover,
      access_type: form.access_type,
      points_cost: form.access_type === 'points' ? Number(form.points_cost || 0) : 0,
      preview_mode: form.preview_mode,
      preview_content: form.preview_mode === 'custom' ? form.preview_content : '',
      comment_enabled: form.comment_enabled,
      excerpt_auto_generated: form.excerpt_auto_generated,
      seo_auto_generated: form.seo_auto_generated,
      seo_title: form.seo_title,
      seo_keywords: form.seo_keywords,
      seo_description: form.seo_description,
      is_top: form.is_top,
      is_recommend: form.is_recommend,
    }

    if (isEdit.value) {
      await adminApi.updateArticle(route.params.id, payload)
      ElMessage.success('文章更新成功')
    } else {
      await adminApi.createArticle(payload)
      ElMessage.success('文章创建成功')
    }

    router.push('/admin/articles')
  } catch (error) {
    ElMessage.error(error?.message || '保存失败')
  } finally {
    submitLoading.value = false
  }
}

function flattenCategories(source, depth = 0) {
  const rows = []
  for (const item of source || []) {
    rows.push({
      id: item.id,
      name: `${'— '.repeat(depth)}${item.name}`,
    })
    if (item.children?.length) {
      rows.push(...flattenCategories(item.children, depth + 1))
    }
  }
  return rows
}
</script>

<style scoped lang="scss">
.article-form-page {
  padding: 0;
}

.article-form-card {
  border-radius: 18px;
}

.article-form-card :deep(.el-card__body) {
  padding: 20px;
}

.form-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 20px;
}

.form-toolbar__left,
.form-toolbar__right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.article-form {
  :deep(.el-form-item) {
    margin-bottom: 20px;
  }
}

.extract-block {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.extract-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.cover-block {
  display: grid;
  grid-template-columns: 140px minmax(0, 1fr);
  gap: 16px;
  width: 100%;
  align-items: center;
}

.cover-preview {
  width: 140px;
  height: 88px;
  object-fit: cover;
  border-radius: 10px;
  border: 1px solid var(--el-border-color);
  display: block;
}

.cover-placeholder {
  width: 140px;
  height: 88px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  border: 1px dashed var(--el-border-color);
  border-radius: 10px;
  color: var(--el-text-color-secondary);
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease;
}

.cover-placeholder:hover {
  border-color: var(--el-color-primary);
  color: var(--el-color-primary);
}

.editor-form-item {
  :deep(.el-form-item__content) {
    display: block;
  }
}

.editor-wrapper {
  width: 100%;
}

.article-editor {
  height: 560px;
  border-radius: 12px;
  overflow: hidden;
  border: 1px solid var(--el-border-color);
}

.article-editor :deep(.md-editor) {
  height: 100%;
}

@media (max-width: 992px) {
  .form-toolbar {
    flex-direction: column;
    align-items: stretch;
  }

  .form-toolbar__left,
  .form-toolbar__right {
    justify-content: space-between;
    flex-wrap: wrap;
  }

  .cover-block {
    grid-template-columns: 1fr;
  }

  .article-editor {
    height: 460px;
  }
}
</style>
