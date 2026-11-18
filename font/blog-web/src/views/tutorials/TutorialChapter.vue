<template>
  <div class="tutorial-chapter-page">
    <div class="page-container">
      <div class="chapter-layout">
        <aside class="chapter-sidebar glass-card">
          <div class="sidebar-header">
            <h4>{{ tutorial?.title || '教程目录' }}</h4>
            <p v-if="tutorial?.description">{{ tutorial.description }}</p>
          </div>

          <div class="sidebar-chapters">
            <button
              v-for="(ch, idx) in allChapters"
              :key="ch.id"
              type="button"
              class="sidebar-chapter"
              :class="{ active: ch.id == currentChapter?.id }"
              @click="switchChapter(ch.id)"
            >
              <span class="ch-index">{{ idx + 1 }}</span>
              <span class="ch-title">{{ ch.title }}</span>
              <el-icon v-if="ch.id == currentChapter?.id" class="ch-active-icon"><ArrowRight /></el-icon>
            </button>
          </div>
        </aside>

        <main class="chapter-main">
          <div class="chapter-content glass-card">
            <div v-if="pageLoading" class="chapter-loading">
              <el-skeleton animated :rows="10" />
            </div>

            <template v-else>
            <div class="chapter-nav-top">
              <el-button v-if="prevChapter" class="nav-btn" @click="switchChapter(prevChapter.id)">
                <el-icon><ArrowLeft /></el-icon>
                上一章
              </el-button>
              <span class="nav-title" v-if="currentChapter">{{ currentChapter.title }}</span>
              <el-button v-if="nextChapter" class="nav-btn" @click="switchChapter(nextChapter.id)">
                下一章
                <el-icon><ArrowRight /></el-icon>
              </el-button>
            </div>

            <header v-if="currentChapter" class="chapter-header">
              <div class="chapter-breadcrumb">
                <router-link :to="`/tutorials/${tutorialId}`">{{ tutorial?.title || '教程' }}</router-link>
                <span>/</span>
                <span>第 {{ currentChapter.sort || chapterOrder }} 讲</span>
              </div>
              <h1>{{ currentChapter.title }}</h1>
              <div class="chapter-meta">
                <span>第 {{ currentChapter.sort || chapterOrder }} 讲</span>
                <span>{{ currentChapter.view_count || 0 }} 次浏览</span>
                <span v-if="displayDate">更新于 {{ displayDate }}</span>
              </div>
            </header>

            <div v-if="hasContent" class="chapter-body">
              <MdPreview
                v-if="renderMode === 'markdown'"
                editor-id="tutorial-chapter-preview"
                :model-value="renderSource"
                :theme="previewTheme"
                preview-theme="github"
                code-theme="atom"
                :code-foldable="false"
              />
              <div v-else class="chapter-html-content" v-html="renderSource"></div>
            </div>

            <div v-else class="chapter-empty">
              <h3>这一章内容暂未补充</h3>
              <p>当前章节已经预留好了标题，但正文还没有录入。你可以先阅读后面的完整章节。</p>
              <el-button
                v-if="nextReadableChapter"
                class="gradient-btn"
                @click="switchChapter(nextReadableChapter.id)"
              >
                继续看下一章可用内容
              </el-button>
            </div>

            <div class="chapter-nav-bottom">
              <el-button v-if="prevChapter" class="nav-btn" @click="switchChapter(prevChapter.id)">
                <el-icon><ArrowLeft /></el-icon>
                {{ prevChapter.title }}
              </el-button>
              <el-button v-if="nextChapter" class="nav-btn" @click="switchChapter(nextChapter.id)">
                {{ nextChapter.title }}
                <el-icon><ArrowRight /></el-icon>
              </el-button>
            </div>
            </template>
          </div>
        </main>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, ArrowRight } from '@element-plus/icons-vue'
import { MdPreview } from 'md-editor-v3'
import 'md-editor-v3/lib/style.css'
import { webApi } from '../../api'
import { useAppStore } from '../../stores/app'

const route = useRoute()
const router = useRouter()
const appStore = useAppStore()

const tutorial = ref(null)
const currentChapter = ref(null)
const prevChapter = ref(null)
const nextChapter = ref(null)
const allChapters = ref([])
const pageLoading = ref(true)

const tutorialId = computed(() => route.params.id)
const chapterId = computed(() => route.params.chapterId)
const previewTheme = computed(() => (appStore.darkMode ? 'dark' : 'light'))

const hasContent = computed(() => Boolean(renderSource.value.trim()))
const renderSource = computed(() => {
  const markdown = String(currentChapter.value?.markdown || '').trim()
  const content = String(currentChapter.value?.content || '').trim()
  return markdown || content
})
const renderMode = computed(() => {
  const content = String(currentChapter.value?.content || '').trim()
  const markdown = String(currentChapter.value?.markdown || '').trim()
  if (markdown) return 'markdown'
  if (/<[a-z][\s\S]*>/i.test(content)) return 'html'
  return 'markdown'
})

const chapterOrder = computed(() => {
  if (!currentChapter.value) return 0
  const index = allChapters.value.findIndex((item) => String(item.id) === String(currentChapter.value.id))
  return index >= 0 ? index + 1 : 0
})

const displayDate = computed(() => {
  const value = currentChapter.value?.updated_at || currentChapter.value?.created_at || tutorial.value?.updated_at || tutorial.value?.created_at
  if (!value) return ''
  return String(value).split(' ')[0]
})

const nextReadableChapter = computed(() => {
  if (!currentChapter.value || !allChapters.value.length) return null
  const currentIndex = allChapters.value.findIndex((item) => String(item.id) === String(currentChapter.value.id))
  if (currentIndex < 0) return null
  return allChapters.value.slice(currentIndex + 1).find((item) => {
    const content = String(item?.content || '')
    const markdown = String(item?.markdown || '')
    return Boolean(content.trim() || markdown.trim())
  }) || null
})

function syncNeighborChapters(targetId) {
  const index = allChapters.value.findIndex((item) => String(item.id) === String(targetId))
  prevChapter.value = index > 0 ? allChapters.value[index - 1] : null
  nextChapter.value = index >= 0 && index < allChapters.value.length - 1 ? allChapters.value[index + 1] : null
}

function chapterHasContent(chapter) {
  const content = String(chapter?.content || '').trim()
  const markdown = String(chapter?.markdown || '').trim()
  return Boolean(content || markdown)
}

async function fetchTutorialMeta() {
  if (!tutorialId.value) return
  const res = await webApi.getTutorialDetail(tutorialId.value)
  if (res.code === 0 && res.data) {
    const payload = res.data.tutorial || res.data || {}
    tutorial.value = payload
    allChapters.value = payload.chapters || res.data.chapters || []
    syncNeighborChapters(chapterId.value)
  }
}

async function resolveReadableChapter(startId) {
  const currentIndex = allChapters.value.findIndex((item) => String(item.id) === String(startId))
  if (currentIndex < 0) return null

  const queue = [allChapters.value[currentIndex], ...allChapters.value.slice(currentIndex + 1)]
  for (const chapter of queue) {
    try {
      const res = await webApi.getChapterDetail(chapter.id)
      if (res.code === 0 && chapterHasContent(res.data)) {
        return { id: chapter.id, data: res.data }
      }
    } catch {
      // Ignore chapter-level lookup failures while scanning forward.
    }
  }

  return null
}

async function fetchChapter() {
  if (!chapterId.value) return
  pageLoading.value = true
  try {
    const localMatch = allChapters.value.find((item) => String(item.id) === String(chapterId.value))
    if (localMatch) {
      currentChapter.value = {
        ...localMatch,
        tutorial: tutorial.value,
      }
      syncNeighborChapters(chapterId.value)
    }

    const res = await webApi.getChapterDetail(chapterId.value)
    if (res.code === 0 && res.data) {
      let detail = res.data
      if (!chapterHasContent(detail)) {
        const resolved = await resolveReadableChapter(chapterId.value)
        if (resolved && String(resolved.id) !== String(chapterId.value)) {
          await router.replace(`/tutorials/${tutorialId.value}/chapter/${resolved.id}`)
          return
        }
        if (resolved?.data) {
          detail = resolved.data
        }
      }

      currentChapter.value = detail
      if (!tutorial.value && detail.tutorial) {
        tutorial.value = detail.tutorial
      }
      syncNeighborChapters(currentChapter.value.id || chapterId.value)
    }
  } catch (error) {
    console.error('获取章节内容失败:', error)
  } finally {
    pageLoading.value = false
  }
}

function switchChapter(targetChapterId) {
  if (String(targetChapterId) === String(chapterId.value)) return
  const localMatch = allChapters.value.find((item) => String(item.id) === String(targetChapterId))
  if (localMatch) {
    currentChapter.value = {
      ...localMatch,
      tutorial: tutorial.value,
    }
    syncNeighborChapters(targetChapterId)
  }
  router.push(`/tutorials/${tutorialId.value}/chapter/${targetChapterId}`)
}

watch(
  () => tutorialId.value,
  async () => {
    await fetchTutorialMeta()
    await fetchChapter()
  },
  { immediate: true }
)

watch(
  () => chapterId.value,
  (value, oldValue) => {
    if (!value || value === oldValue) return
    fetchChapter()
  }
)

</script>

<style scoped lang="scss">
.tutorial-chapter-page {
  padding: 24px 0 60px;
}

.chapter-layout {
  display: flex;
  gap: 24px;
  align-items: flex-start;
}

.chapter-sidebar {
  width: 300px;
  flex-shrink: 0;
  padding: 20px 0;
  position: sticky;
  top: 90px;
  max-height: calc(100vh - 120px);
  overflow-y: auto;
}

.sidebar-header {
  padding: 0 20px 16px;
  border-bottom: 1px solid var(--color-border);

  h4 {
    margin-bottom: 8px;
    font-size: 15px;
    font-weight: 700;
  }

  p {
    font-size: 12px;
    line-height: 1.7;
    color: var(--color-text-secondary);
  }
}

.sidebar-chapters {
  display: flex;
  flex-direction: column;
  padding: 8px 0;
}

.sidebar-chapter {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  border: 0;
  border-left: 3px solid transparent;
  background: transparent;
  padding: 10px 20px;
  cursor: pointer;
  text-align: left;
  transition: all 0.18s ease;
  font-size: 13px;
  color: var(--color-text-secondary);

  &.active {
    color: var(--color-primary-light);
    background: rgba(59, 130, 246, 0.08);
    border-left-color: var(--color-primary-light);
  }

  &:hover:not(.active) {
    background: rgba(255, 255, 255, 0.02);
    color: var(--color-text);
  }
}

.ch-index {
  width: 24px;
  height: 24px;
  border-radius: 6px;
  background: rgba(59, 130, 246, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  font-weight: 600;
  color: var(--color-primary-light);
  flex-shrink: 0;
}

.sidebar-chapter.active .ch-index {
  background: var(--gradient-primary);
  color: #fff;
}

.ch-title {
  flex: 1;
  line-height: 1.5;
}

.ch-active-icon {
  font-size: 14px;
  color: var(--color-primary-light);
}

.chapter-main {
  flex: 1;
  min-width: 0;
}

.chapter-content {
  padding: 32px;
}

.chapter-nav-top,
.chapter-nav-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.chapter-nav-top {
  margin-bottom: 24px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--color-border);
}

.chapter-nav-bottom {
  margin-top: 32px;
  padding-top: 20px;
  border-top: 1px solid var(--color-border);
}

.nav-title {
  flex: 1;
  text-align: center;
  font-size: 14px;
  font-weight: 600;
  color: var(--color-text-muted);
}

.nav-btn {
  background: transparent;
  border-color: var(--color-border);
  color: var(--color-text-secondary);
  gap: 4px;

  &:hover {
    border-color: var(--color-primary);
    color: var(--color-primary-light);
  }
}

.chapter-header {
  margin-bottom: 24px;
}

.chapter-breadcrumb {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 14px;
  font-size: 12px;
  color: var(--color-text-muted);
}

.chapter-header h1 {
  margin-bottom: 12px;
  font-size: clamp(2.2rem, 4vw, 3rem);
  line-height: 1.12;
}

.chapter-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 10px 18px;
  font-size: 13px;
  color: var(--color-text-muted);
}

.chapter-body {
  min-height: 320px;
}

.chapter-body :deep(.md-editor-preview-wrapper) {
  padding: 0;
  background: transparent;
}

.chapter-body :deep(.md-editor-preview) {
  font-family: inherit;
  color: var(--color-text);
}

.chapter-body :deep(h1),
.chapter-body :deep(h2),
.chapter-body :deep(h3),
.chapter-body :deep(h4) {
  color: var(--color-text);
}

.chapter-body :deep(code) {
  border-radius: 6px;
}

.chapter-html-content {
  line-height: 1.9;
}

.chapter-empty {
  min-height: 320px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: flex-start;
  gap: 14px;

  h3 {
    font-size: 1.35rem;
  }

  p {
    max-width: 560px;
    line-height: 1.8;
    color: var(--color-text-secondary);
  }
}

@media (max-width: 900px) {
  .chapter-layout {
    flex-direction: column;
  }

  .chapter-sidebar {
    width: 100%;
    position: static;
    max-height: 280px;
    border-radius: 20px;
  }

  .sidebar-chapters {
    gap: 4px;
  }

  .chapter-content {
    padding: 22px;
  }

  .chapter-header h1 {
    font-size: 1.55rem;
  }

  .chapter-nav-top,
  .chapter-nav-bottom {
    flex-wrap: wrap;
  }

  .chapter-body {
    min-height: auto;
  }
}

@media (max-width: 640px) {
  .tutorial-chapter-page {
    padding: 16px 0 40px;
  }

  .chapter-content {
    padding: 18px 16px;
  }

  .sidebar-header {
    padding: 0 16px 14px;
  }

  .sidebar-chapter {
    padding: 10px 16px;
  }

  .chapter-header h1 {
    font-size: 1.35rem;
  }

  .chapter-breadcrumb,
  .chapter-meta {
    gap: 6px 10px;
  }
}
</style>
