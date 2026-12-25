<template>
  <div class="tutorial-list-page">
    <div class="page-container">
      <section class="list-hero">
        <p class="hero-kicker">Tutorials</p>
        <h1>系统教程</h1>
        <p>按章节编排的专题教程，循序渐进掌握核心技术栈。</p>
      </section>

      <section v-if="rootCategory || rootChildren.length" class="filters glass-card">
        <button
          type="button"
          class="filter-chip"
          :class="{ active: currentCategorySlug === '' }"
          @click="switchCategory('')"
        >
          全部
        </button>
        <button
          v-for="category in rootChildren"
          :key="category.id"
          type="button"
          class="filter-chip"
          :class="{ active: currentCategorySlug === category.slug }"
          @click="switchCategory(category.slug)"
        >
          {{ category.name }}
        </button>
      </section>

      <div v-if="loading" class="tutorial-grid">
        <div v-for="n in 4" :key="n" class="tutorial-card glass-card skeleton-tutorial">
          <div class="sk-side"></div>
          <div class="sk-body">
            <div class="sk-line sk-w-35"></div>
            <div class="sk-line sk-w-85 sk-h-lg"></div>
            <div class="sk-line sk-w-70"></div>
          </div>
        </div>
      </div>

      <div v-else-if="tutorials.length" class="tutorial-grid">
        <div
          v-for="tutorial in tutorials"
          :key="tutorial.id"
          class="tutorial-card glass-card"
          @click="$router.push('/tutorials/' + tutorial.id)"
        >
          <div class="tutorial-cover">
            <img
              :src="resolveTutorialCover(tutorial)"
              :alt="tutorial.title"
              loading="lazy"
              decoding="async"
              @error="handleCoverError(tutorial.id)"
            />
            <span class="tutorial-cover-badge">{{ tutorialBadge(tutorial) }}</span>
          </div>
          <div class="tutorial-body">
            <div class="tutorial-meta-top">
              <div class="tutorial-difficulty" :class="'diff-' + tutorial.difficulty">
                {{ difficultyLabel(tutorial.difficulty) }}
              </div>
              <span class="tutorial-category">{{ tutorial.category?.name || '教程' }}</span>
            </div>
            <h3>{{ tutorial.title }}</h3>
            <p>{{ tutorial.description || '系统整理的教程内容，按章节逐步学习。' }}</p>
            <div class="tutorial-footer">
              <div class="tutorial-meta">
                <span><el-icon><Collection /></el-icon> {{ tutorial.chapter_count || 0 }} 章</span>
                <span><el-icon><View /></el-icon> {{ tutorial.view_count || 0 }}</span>
                <span><el-icon><Clock /></el-icon> {{ formatDate(tutorial.published_at) }}</span>
              </div>
              <el-button class="start-btn" type="primary" plain round size="small">
                开始学习
                <el-icon><ArrowRight /></el-icon>
              </el-button>
            </div>
          </div>
        </div>
      </div>

      <el-empty v-else description="暂无教程" :image-size="120" />

      <div v-if="total > pageSize" class="pagination-wrap">
        <el-pagination
          background
          layout="prev, pager, next"
          :total="total"
          :page-size="pageSize"
          :current-page="currentPage"
          @current-change="handlePageChange"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowRight, Clock, Collection, View } from '@element-plus/icons-vue'
import { resolveAssetUrl, webApi } from '../../api'
import { getTutorialCover } from '../../utils/defaultCovers'

const route = useRoute()
const router = useRouter()
const tutorials = ref([])
const categories = ref([])
const loading = ref(true)
const total = ref(0)
const failedCoverIds = ref({})
const currentPage = ref(Number(route.query.page) || 1)
const pageSize = ref(6)

const rootCategory = computed(() => {
  return (
    categories.value.find((item) => item.slug === 'tutorials') ||
    categories.value.find((item) => item.name === '教程') ||
    categories.value[0] ||
    null
  )
})

const rootChildren = computed(() => rootCategory.value?.children || [])

const currentCategorySlug = computed(() => {
  const slug = String(route.query.category_slug || '')
  if (!slug) return ''
  return slug === rootCategory.value?.slug ? '' : slug
})

const categoryMap = computed(() => {
  const map = new Map()

  function walk(items = []) {
    items.forEach((item) => {
      map.set(item.slug, item)
      walk(item.children || [])
    })
  }

  walk(categories.value)
  return map
})

async function fetchCategories() {
  const res = await webApi.getCategories({ content_type: 'tutorial', tree: 1 })
  if (res.code === 0) {
    categories.value = res.data || []
  }
}

async function fetchData() {
  loading.value = true
  const params = {
    page: currentPage.value,
    page_size: pageSize.value,
  }

  const currentCategory = categoryMap.value.get(currentCategorySlug.value)
  if (currentCategory?.id) {
    params.category_id = currentCategory.id
  }

  try {
    const res = await webApi.getTutorials(params)
    if (res.code === 0 && res.data) {
      tutorials.value = res.data.list || []
      total.value = res.data.pagination?.total || 0
    }
  } catch (error) {
    console.error('获取教程列表失败:', error)
  } finally {
    loading.value = false
  }
}

function updateRoute(categorySlug = '', page = 1) {
  const query = {}
  if (categorySlug) query.category_slug = categorySlug
  if (page > 1) query.page = page
  router.replace({ query })
}

function switchCategory(categorySlug) {
  currentPage.value = 1
  updateRoute(categorySlug, 1)
}

function handlePageChange(page) {
  currentPage.value = page
  updateRoute(currentCategorySlug.value, page)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function difficultyLabel(level) {
  return ['', '入门', '进阶', '高级'][level] || '入门'
}

function resolveTutorialCover(tutorial) {
  if (tutorial?.cover && !failedCoverIds.value[tutorial.id]) {
    return resolveAssetUrl(tutorial.cover)
  }
  return getTutorialCover(tutorial)
}

function handleCoverError(id) {
  failedCoverIds.value = { ...failedCoverIds.value, [id]: true }
}

function tutorialBadge(tutorial) {
  const text = `${tutorial?.title || ''} ${tutorial?.category?.name || ''}`.toLowerCase()
  if (text.includes('mysql')) return 'MySQL'
  if (text.includes('redis')) return 'Redis'
  if (text.includes('docker')) return 'Docker'
  if (text.includes('linux')) return 'Linux'
  if (text.includes('git')) return 'Git'
  if (text.includes('nginx')) return 'Nginx'
  if (text.includes('rabbitmq')) return 'RabbitMQ'
  if (text.includes('php')) return 'PHP'
  if (text.includes('vue')) return 'Vue'
  return tutorial?.category?.name || '专题教程'
}

function formatDate(dateStr) {
  if (!dateStr) return ''
  return String(dateStr).split(' ')[0]
}

watch(
  () => route.query,
  async () => {
    currentPage.value = Number(route.query.page) || 1
    await fetchData()
  },
  { deep: true }
)

onMounted(async () => {
  await fetchCategories()
  await fetchData()
})
</script>

<style scoped lang="scss">
.tutorial-list-page {
  padding: 28px 0 60px;
}

.list-hero {
  margin-bottom: 24px;

  .hero-kicker {
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--color-primary);
    margin-bottom: 6px;
  }

  h1 {
    font-size: 1.9rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--color-text);
    margin-bottom: 6px;
  }

  p:last-child {
    color: var(--color-text-secondary);
    font-size: 0.95rem;
  }
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin: 0 0 24px;
  padding: 12px 14px;
}

.filter-chip {
  border: 1px solid var(--color-border);
  background: var(--color-bg);
  color: var(--color-text-secondary);
  border-radius: 999px;
  padding: 7px 16px;
  font-size: 0.88rem;
  font-weight: 500;
  transition: all 0.2s ease;

  &:hover {
    border-color: var(--color-border-hover);
    color: var(--color-primary);
    background: var(--color-bg-elevated);
  }

  &.active {
    background: var(--color-primary);
    border-color: var(--color-primary);
    color: #ffffff;
    font-weight: 600;
  }
}

.tutorial-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 24px;
}

.skeleton-tutorial {
  pointer-events: none;
  min-height: 170px;
}

.sk-side {
  width: 160px;
  flex-shrink: 0;
  background: linear-gradient(90deg, var(--color-bg-elevated) 25%, var(--color-bg-card) 50%, var(--color-bg-elevated) 75%);
  background-size: 200% 100%;
  animation: sk-shimmer 1.4s ease-in-out infinite;
}

.sk-body {
  flex: 1;
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.sk-line {
  height: 12px;
  border-radius: 6px;
  background: linear-gradient(90deg, var(--color-bg-elevated) 25%, var(--color-bg-card) 50%, var(--color-bg-elevated) 75%);
  background-size: 200% 100%;
  animation: sk-shimmer 1.4s ease-in-out infinite;
}

.sk-h-lg { height: 18px; }
.sk-w-35 { width: 35%; }
.sk-w-70 { width: 70%; }
.sk-w-85 { width: 85%; }

@keyframes sk-shimmer {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}

.tutorial-card {
  display: flex;
  overflow: hidden;
  cursor: pointer;
  transition: transform 0.24s ease, border-color 0.24s ease, box-shadow 0.24s ease;

  &:hover {
    transform: translateY(-3px);

    .tutorial-cover img {
      transform: scale(1.05);
    }

    .tutorial-body h3 {
      color: var(--color-primary);
    }
  }
}

.tutorial-cover {
  position: relative;
  width: 176px;
  flex-shrink: 0;
  overflow: hidden;
  background: var(--color-bg-elevated);
  border-right: 1px solid var(--color-border);

  img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1);
  }
}

.tutorial-cover-badge {
  position: absolute;
  left: 12px;
  bottom: 12px;
  padding: 4px 10px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.88);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  border: 1px solid rgba(37, 99, 235, 0.16);
  color: #1d4ed8;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.03em;
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
}

.tutorial-body {
  padding: 24px;
  flex: 1;
  display: flex;
  flex-direction: column;
}

.tutorial-meta-top {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 12px;
}

.tutorial-difficulty {
  display: inline-block;
  padding: 2px 10px;
  border-radius: 999px;
  font-size: 11px;
  align-self: flex-start;
}

.tutorial-category {
  color: var(--color-text-muted);
  font-size: 12px;
}

.diff-1 { background: rgba(16, 185, 129, 0.15); color: #10b981; }
.diff-2 { background: rgba(245, 158, 11, 0.15); color: #f59e0b; }
.diff-3 { background: rgba(239, 68, 68, 0.15); color: #ef4444; }

.tutorial-body h3 {
  font-size: 17px;
  font-weight: 600;
  margin-bottom: 8px;
}

.tutorial-body p {
  font-size: 13px;
  color: var(--color-text-secondary);
  line-height: 1.6;
  flex: 1;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin-bottom: 16px;
}

.tutorial-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding-top: 12px;
  border-top: 1px solid var(--color-border);
}

.tutorial-meta {
  display: flex;
  gap: 16px;
  font-size: 12px;
  color: var(--color-text-muted);

  .el-icon {
    font-size: 13px;
    vertical-align: middle;
    margin-right: 2px;
  }
}

.start-btn {
  flex-shrink: 0;
}

.pagination-wrap {
  display: flex;
  justify-content: center;
  margin-top: 48px;
}

@media (max-width: 768px) {
  .tutorial-grid {
    grid-template-columns: 1fr;
    gap: 16px;
  }

  .tutorial-card {
    flex-direction: column;
  }

  .tutorial-cover {
    width: 100%;
    height: 120px;
  }

  .tutorial-body {
    padding: 16px;
  }

  .tutorial-footer {
    flex-direction: column;
    align-items: stretch;
  }

  .tutorial-meta {
    flex-wrap: wrap;
    gap: 12px;
  }

  .start-btn {
    width: 100%;
  }
}

@media (min-width: 769px) and (max-width: 1024px) {
  .tutorial-grid {
    grid-template-columns: 1fr;
  }
}
</style>
