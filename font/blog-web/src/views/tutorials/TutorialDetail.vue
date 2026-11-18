<template>
  <div class="tutorial-detail-page">
    <div class="page-container">
      <div class="tutorial-header glass-card">
        <div class="header-icon">
          <el-icon><Reading /></el-icon>
        </div>
        <div class="header-info">
          <div class="header-meta-top">
            <span class="difficulty-badge" :class="'diff-' + (tutorial.difficulty || 1)">
              {{ difficultyLabel(tutorial.difficulty) }}
            </span>
            <span v-if="tutorial.is_recommend" class="recommend-badge">推荐</span>
          </div>
          <h1>{{ tutorial.title }}</h1>
          <p>{{ tutorial.description || '系统整理的教程内容，按章节逐步学习。' }}</p>
          <div class="header-stats">
            <span><el-icon><Collection /></el-icon> {{ tutorial.chapter_count || chapters.length }} 章节</span>
            <span><el-icon><View /></el-icon> {{ tutorial.view_count || 0 }} 次浏览</span>
            <span><el-icon><Clock /></el-icon> {{ formatDate(tutorial.published_at) }}</span>
          </div>
          <el-button class="gradient-btn start-btn" :loading="locatingChapter" @click="startLearning">
            <el-icon><VideoPlay /></el-icon>
            开始学习
          </el-button>
        </div>
      </div>

      <div class="chapter-section">
        <h2 class="section-title gradient-text">课程目录</h2>
        <div class="chapter-list">
          <div
            v-for="(chapter, idx) in chapters"
            :key="chapter.id"
            class="chapter-item glass-card"
            @click="openChapter(chapter.id)"
          >
            <div class="chapter-index">{{ String(idx + 1).padStart(2, '0') }}</div>
            <div class="chapter-info">
              <h3>{{ chapter.title }}</h3>
              <p>{{ chapter.summary || chapterPreview(chapter) }}</p>
            </div>
            <div class="chapter-meta">
              <span v-if="isReadableChapter(chapter)" class="chapter-state ready">可阅读</span>
              <span v-else class="chapter-state pending">待补充</span>
              <span><el-icon><View /></el-icon> {{ chapter.view_count || 0 }}</span>
            </div>
            <div class="chapter-action">
              <el-icon><ArrowRight /></el-icon>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowRight, Clock, Collection, Reading, VideoPlay, View } from '@element-plus/icons-vue'
import { webApi } from '../../api'

const route = useRoute()
const router = useRouter()

const tutorial = ref({})
const chapters = ref([])
const locatingChapter = ref(false)

const tutorialId = computed(() => tutorial.value?.id || route.params.id)
const firstReadableChapter = computed(() => chapters.value.find((chapter) => isReadableChapter(chapter)) || chapters.value[0] || null)

function isReadableChapter(chapter) {
  const content = String(chapter?.content || '')
  const markdown = String(chapter?.markdown || '')
  return Boolean(content.trim() || markdown.trim())
}

async function resolveFirstReadableChapterId() {
  for (const chapter of chapters.value) {
    if (isReadableChapter(chapter)) {
      return chapter.id
    }
    try {
      const res = await webApi.getChapterDetail(chapter.id)
      if (res.code === 0) {
        const detail = res.data || {}
        if (isReadableChapter(detail)) {
          return detail.id
        }
      }
    } catch {
      // Ignore individual chapter failures and continue scanning.
    }
  }
  return chapters.value[0]?.id || null
}

function chapterPreview(chapter) {
  return isReadableChapter(chapter) ? '点击进入本章节内容。' : '这一章内容暂时留空，后面可以再补。'
}

async function fetchTutorialDetail() {
  const id = route.params.id
  try {
    const res = await webApi.getTutorialDetail(id)
    if (res.code === 0 && res.data) {
      const payload = res.data.tutorial || res.data || {}
      tutorial.value = payload
      chapters.value = payload.chapters || res.data.chapters || []
    }
  } catch (error) {
    console.error('获取教程详情失败:', error)
  }
}

function openChapter(chapterId) {
  router.push(`/tutorials/${tutorialId.value}/chapter/${chapterId}`)
}

async function startLearning() {
  if (!chapters.value.length || locatingChapter.value) return
  locatingChapter.value = true
  try {
    const targetId = await resolveFirstReadableChapterId()
    if (targetId) {
      openChapter(targetId)
    }
  } finally {
    locatingChapter.value = false
  }
}

function difficultyLabel(level) {
  return ['', '入门', '进阶', '高级'][level] || '入门'
}

function formatDate(dateStr) {
  if (!dateStr) return '最近更新'
  return String(dateStr).split(' ')[0]
}

watch(
  () => route.params.id,
  () => {
    fetchTutorialDetail()
  }
)

onMounted(fetchTutorialDetail)
</script>

<style scoped lang="scss">
.tutorial-detail-page {
  padding: 24px 0 60px;
}

.tutorial-header {
  display: flex;
  gap: 28px;
  margin-bottom: 40px;
  padding: 36px;
}

.header-icon {
  width: 80px;
  height: 80px;
  flex-shrink: 0;
  border-radius: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(6, 182, 212, 0.08));

  .el-icon {
    font-size: 38px;
    color: var(--color-primary-light);
  }
}

.header-info {
  flex: 1;

  h1 {
    margin-bottom: 10px;
    font-size: 1.6rem;
    font-weight: 700;
  }

  p {
    margin-bottom: 16px;
    font-size: 14px;
    line-height: 1.6;
    color: var(--color-text-secondary);
  }
}

.header-meta-top {
  display: flex;
  gap: 8px;
  margin-bottom: 12px;
}

.difficulty-badge {
  padding: 2px 10px;
  border-radius: 4px;
  font-size: 11px;
}

.diff-1 {
  background: rgba(16, 185, 129, 0.15);
  color: #10b981;
}

.diff-2 {
  background: rgba(245, 158, 11, 0.15);
  color: #f59e0b;
}

.diff-3 {
  background: rgba(239, 68, 68, 0.15);
  color: #ef4444;
}

.recommend-badge {
  padding: 2px 10px;
  border-radius: 4px;
  font-size: 11px;
  color: #fff;
  background: linear-gradient(135deg, #f59e0b, #d97706);
}

.header-stats {
  display: flex;
  gap: 20px;
  margin-bottom: 20px;
  font-size: 13px;
  color: var(--color-text-muted);

  .el-icon {
    font-size: 14px;
    vertical-align: middle;
    margin-right: 4px;
  }
}

.start-btn {
  padding: 10px 24px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.section-title {
  margin-bottom: 20px;
  font-size: 1.4rem;
  font-weight: 700;
}

.chapter-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.chapter-item {
  display: flex;
  align-items: center;
  gap: 20px;
  padding: 20px 24px;
  cursor: pointer;
  transition: all 0.3s;

  &:hover {
    border-color: var(--color-primary);

    .chapter-action .el-icon {
      color: var(--color-primary-light);
      transform: translateX(4px);
    }
  }
}

.chapter-index {
  width: 40px;
  height: 40px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 700;
  color: var(--color-primary-light);
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.12), rgba(6, 182, 212, 0.06));
}

.chapter-info {
  flex: 1;

  h3 {
    margin-bottom: 4px;
    font-size: 15px;
    font-weight: 600;
  }

  p {
    font-size: 13px;
    color: var(--color-text-secondary);
  }
}

.chapter-meta {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 12px;
  color: var(--color-text-muted);

  .el-icon {
    vertical-align: middle;
    margin-right: 2px;
  }
}

.chapter-state {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 999px;
}

.chapter-state.ready {
  background: rgba(16, 185, 129, 0.14);
  color: #10b981;
}

.chapter-state.pending {
  background: rgba(148, 163, 184, 0.14);
  color: var(--color-text-muted);
}

.chapter-action {
  .el-icon {
    font-size: 18px;
    color: var(--color-text-muted);
    transition: all 0.3s;
  }
}

@media (max-width: 768px) {
  .tutorial-header {
    flex-direction: column;
    padding: 24px;
  }

  .header-icon {
    width: 60px;
    height: 60px;

    .el-icon {
      font-size: 28px;
    }
  }

  .header-info h1 {
    font-size: 1.3rem;
  }

  .header-stats {
    flex-wrap: wrap;
    gap: 12px;
  }

  .start-btn {
    width: 100%;
    justify-content: center;
  }

  .chapter-item {
    display: grid;
    grid-template-columns: 32px minmax(0, 1fr) auto;
    align-items: start;
    padding: 16px;
    gap: 12px;
  }

  .chapter-index {
    width: 32px;
    height: 32px;
    font-size: 12px;
  }

  .chapter-info {
    min-width: 0;
  }

  .chapter-meta {
    grid-column: 2 / 3;
    flex-wrap: wrap;
    gap: 8px 12px;
    margin-top: 6px;
  }

  .chapter-action {
    grid-column: 3 / 4;
    grid-row: 1 / span 2;
    align-self: center;
  }
}
</style>
