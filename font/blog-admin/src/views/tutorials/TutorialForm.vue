<template>
  <div class="tutorial-form-page">
    <el-card shadow="never" class="tutorial-form-card">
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
            {{ isEdit ? '保存修改' : '创建教程' }}
          </el-button>
        </div>
      </div>

      <el-form ref="formRef" :model="form" :rules="rules" label-width="96px" class="tutorial-form">
        <el-row :gutter="16">
          <el-col :xs="24" :md="16">
            <el-form-item label="教程标题" prop="title">
              <el-input v-model="form.title" maxlength="200" show-word-limit placeholder="请输入教程标题" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="8">
            <el-form-item label="教程标识" prop="slug">
              <el-input v-model="form.slug" maxlength="120" show-word-limit placeholder="请输入教程标识">
                <template #prefix>/</template>
              </el-input>
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="16">
          <el-col :xs="24" :md="8">
            <el-form-item label="所属栏目" prop="category_id">
              <el-select v-model="form.category_id" filterable placeholder="请选择教程栏目" style="width: 100%">
                <el-option v-for="item in categoryOptions" :key="item.id" :label="item.name" :value="item.id" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="8">
            <el-form-item label="教程难度" prop="difficulty">
              <el-select v-model="form.difficulty" style="width: 100%">
                <el-option :value="1" label="初级" />
                <el-option :value="2" label="中级" />
                <el-option :value="3" label="高级" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="8">
            <el-form-item label="发布状态" prop="status">
              <el-select v-model="form.status" style="width: 100%">
                <el-option :value="1" label="发布" />
                <el-option :value="0" label="隐藏" />
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="教程简介">
          <el-input
            v-model="form.description"
            type="textarea"
            :rows="3"
            maxlength="300"
            show-word-limit
            placeholder="教程简介，留空可自动提取"
          />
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
                <el-option label="简介优先" value="summary" />
                <el-option label="正文自动截取" value="auto" />
                <el-option label="自定义试读" value="custom" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="8">
            <el-form-item label="推荐教程">
              <el-switch v-model="isRecommendBool" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="8">
            <el-form-item label="排序">
              <el-input-number v-model="form.sort" :min="0" :max="9999" controls-position="right" style="width: 100%" />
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
          <el-input v-model="form.seo_title" maxlength="255" show-word-limit placeholder="留空默认使用教程标题" />
        </el-form-item>

        <el-form-item label="SEO 关键词">
          <el-input v-model="form.seo_keywords" maxlength="255" show-word-limit placeholder="多个关键词用英文逗号分隔" />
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

        <el-form-item label="教程正文" prop="content" class="editor-form-item">
          <div class="editor-wrapper">
            <MdEditor
              v-model="form.content"
              :theme="editorTheme"
              language="zh-CN"
              :toolbars="toolbars"
              :preview="true"
              :code-theme="editorTheme"
              :footers="['markdownTotal', '=', 'scrollSwitch']"
              class="tutorial-editor"
            />
          </div>
        </el-form-item>
      </el-form>
    </el-card>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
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
const categoryOptions = ref([])

const toolbars = [
  'bold', 'underline', 'italic', '-', 'title', 'strikeThrough', 'sub', 'sup', 'quote',
  'unorderedList', 'orderedList', 'task', '-', 'codeRow', 'code', 'link', 'image',
  'table', 'mermaid', 'katex', '-', 'revoke', 'next', '=', 'pageFullscreen', 'fullscreen',
  'preview', 'previewOnly',
]

const form = reactive(initialForm())

const rules = {
  title: [{ required: true, message: '请输入教程标题', trigger: 'blur' }],
  slug: [{ required: true, message: '请输入教程标识', trigger: 'blur' }],
  category_id: [{ required: true, message: '请选择教程栏目', trigger: 'change' }],
  access_type: [{ required: true, message: '请选择访问权限', trigger: 'change' }],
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
const isRecommendBool = computed({
  get: () => Number(form.is_recommend) === 1,
  set: (value) => { form.is_recommend = value ? 1 : 0 },
})

onMounted(async () => {
  await loadCategories()
  if (isEdit.value) {
    await loadTutorial()
  }
})

function initialForm() {
  return {
    title: '',
    slug: '',
    category_id: undefined,
    description: '',
    content: '',
    cover: '',
    difficulty: 1,
    status: 1,
    sort: 0,
    is_recommend: 0,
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
  }
}

async function loadCategories() {
  try {
    const res = await adminApi.getAllCategories({ content_type: 'tutorial', tree: 1 })
    const source = res.data?.list || res.data || []
    categoryOptions.value = flattenCategories(source)
  } catch {
    categoryOptions.value = []
  }
}

async function loadTutorial() {
  try {
    const res = await adminApi.getTutorialDetail(route.params.id)
    const d = res.data?.tutorial || res.data || {}
    form.title = d.title || ''
    form.slug = d.slug || ''
    form.category_id = d.category_id || undefined
    form.description = d.description || ''
    form.content = d.content || d.markdown || ''
    form.cover = d.cover || ''
    form.difficulty = Number(d.difficulty ?? 1)
    form.status = Number(d.status ?? 1)
    form.sort = Number(d.sort ?? 0)
    form.is_recommend = Number(d.is_recommend ?? 0)
    form.access_type = d.access_type || 'public'
    form.points_cost = Number(d.points_cost || 0)
    form.preview_mode = d.preview_mode || 'summary'
    form.preview_content = d.preview_content || ''
    form.comment_enabled = Number(d.comment_enabled ?? 1)
    form.excerpt_auto_generated = Number(d.excerpt_auto_generated ?? 1)
    form.seo_auto_generated = Number(d.seo_auto_generated ?? 1)
    form.seo_title = d.seo_title || ''
    form.seo_keywords = d.seo_keywords || ''
    form.seo_description = d.seo_description || ''
  } catch {
    ElMessage.error('加载教程失败')
    router.push('/admin/tutorials')
  }
}

function goBack() {
  router.push('/admin/tutorials')
}

function handleReset() {
  if (isEdit.value) {
    loadTutorial()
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

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return
  submitLoading.value = true
  try {
    const payload = {
      ...form,
      points_cost: form.access_type === 'points' ? Number(form.points_cost || 0) : 0,
      preview_content: form.preview_mode === 'custom' ? form.preview_content : '',
      markdown: form.content,
    }
    const res = isEdit.value
      ? await adminApi.updateTutorial(route.params.id, payload)
      : await adminApi.createTutorial(payload)
    if (res.code === 0) {
      ElMessage.success(isEdit.value ? '更新成功' : '创建成功')
      router.push('/admin/tutorials')
    } else {
      ElMessage.error(res.message || '操作失败')
    }
  } catch {
    ElMessage.error(isEdit.value ? '更新失败' : '创建失败')
  } finally {
    submitLoading.value = false
  }
}

function flattenCategories(source, depth = 0) {
  const rows = []
  for (const item of source || []) {
    rows.push({ id: item.id, name: `${'— '.repeat(depth)}${item.name}` })
    if (item.children?.length) {
      rows.push(...flattenCategories(item.children, depth + 1))
    }
  }
  return rows
}
</script>

<style scoped lang="scss">
.tutorial-form-page {
  padding: 0;
}

.tutorial-form-card {
  border-radius: 18px;
}

.tutorial-form-card :deep(.el-card__body) {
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

.tutorial-form {
  :deep(.el-form-item) {
    margin-bottom: 20px;
  }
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
}

.editor-form-item {
  :deep(.el-form-item__content) {
    display: block;
  }
}

.editor-wrapper {
  width: 100%;
}

.tutorial-editor {
  height: 520px;
  border-radius: 12px;
  overflow: hidden;
  border: 1px solid var(--el-border-color);
}

.tutorial-editor :deep(.md-editor) {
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
}
</style>
