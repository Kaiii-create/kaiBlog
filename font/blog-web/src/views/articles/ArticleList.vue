<template>
  <div class="article-list-page">
    <div class="page-container">
      <section class="list-hero">
        <p class="hero-kicker">{{ pageKicker }}</p>
        <h1>{{ pageTitle }}</h1>
        <p>{{ pageDescription }}</p>
      </section>

      <section v-if="rootChildren.length" class="filters glass-card">
        <button
          type="button"
          class="filter-chip"
          :class="{ active: currentSubSlug === '' }"
          @click="switchCategory('')"
        >
          全部
        </button>
        <button
          v-for="category in rootChildren"
          :key="category.id"
          type="button"
          class="filter-chip"
          :class="{ active: currentSubSlug === category.slug }"
          @click="switchCategory(category.slug)"
        >
          {{ category.name }}
        </button>
      </section>

      <div v-if="loading" class="article-grid">
        <div v-for="n in 6" :key="n" class="skeleton-card glass-card">
          <div class="sk-cover"></div>
          <div class="sk-body">
            <div class="sk-line sk-w-35"></div>
            <div class="sk-line sk-w-90 sk-h-lg"></div>
            <div class="sk-line sk-w-75"></div>
          </div>
        </div>
      </div>

      <div v-else-if="articles.length" class="article-grid">
        <ArticleCard v-for="article in articles" :key="article.id" :article="article" />
      </div>

      <div v-else class="empty-card glass-card">
        <div class="empty-icon" aria-hidden="true">
          <Inbox :size="30" />
        </div>
        <h3>「{{ pageTitle }}」暂时还没有内容</h3>
        <p>博主正在整理和筹备中，可以先去看看其他栏目的文章或系统教程。</p>
        <div class="empty-actions">
          <router-link to="/articles" class="empty-btn primary">浏览全部文章</router-link>
          <router-link to="/tutorials" class="empty-btn secondary">查看系统教程</router-link>
        </div>
      </div>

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
import { Inbox } from 'lucide-vue-next'
import ArticleCard from '../../components/ArticleCard.vue'
import { webApi } from '../../api'

const route = useRoute()
const router = useRouter()
const articles = ref([])
const categories = ref([])
const loading = ref(true)
const total = ref(0)
const currentPage = ref(Number(route.query.page) || 1)
const pageSize = ref(9)

const rawCategorySlug = computed(() => String(route.query.category_slug || '').trim())

const defaultRootCategory = computed(() => {
  return (
    categories.value.find((item) => item.slug === 'articles') ||
    categories.value.find((item) => item.name === '文章') ||
    categories.value[0] ||
    null
  )
})

const matchedContext = computed(() => {
  const slug = rawCategorySlug.value
  if (!slug) {
    return { root: defaultRootCategory.value, current: null, isChild: false }
  }

  for (const root of categories.value) {
    if (root.slug === slug) {
      return { root, current: root, isChild: false }
    }
    const child = (root.children || []).find((item) => item.slug === slug)
    if (child) {
      return { root, current: child, isChild: true }
    }
  }

  return { root: null, current: null, isChild: false }
})

const activeRootCategory = computed(() => matchedContext.value.root)
const rootChildren = computed(() => activeRootCategory.value?.children || [])

const currentSubSlug = computed(() => {
  return matchedContext.value.isChild ? rawCategorySlug.value : ''
})

const pageTitle = computed(() => {
  if (matchedContext.value.current?.name) {
    return matchedContext.value.current.name
  }
  if (rawCategorySlug.value) {
    return activeRootCategory.value?.name || '栏目内容'
  }
  return '全部文章'
})

const pageKicker = computed(() => {
  const slug = matchedContext.value.current?.slug || activeRootCategory.value?.slug || 'articles'
  return slug.replace(/[_-]+/g, ' ').toUpperCase()
})

const pageDescription = computed(() => {
  return (
    matchedContext.value.current?.description ||
    activeRootCategory.value?.description ||
    '收录日常技术笔记、项目复盘与工程实践思考。'
  )
})

async function fetchCategories() {
  const res = await webApi.getCategories({ content_type: 'article', tree: 1 })
  if (res.code === 0) {
    categories.value = res.data || []
  }
}

async function fetchArticles() {
  loading.value = true
  try {
    const params = {
      page: currentPage.value,
      page_size: pageSize.value,
    }

    if (rawCategorySlug.value) {
      params.category_slug = rawCategorySlug.value
    }

    const res = await webApi.getArticles(params)
    if (res.code === 0 && res.data) {
      articles.value = res.data.list || []
      total.value = res.data.pagination?.total || 0
    }
  } finally {
    loading.value = false
  }
}

function updateRoute(categorySlug = '', page = 1) {
  const query = {}
  if (categorySlug) {
    query.category_slug = categorySlug
  }
  if (page > 1) {
    query.page = page
  }
  router.replace({ query })
}

function switchCategory(subSlug) {
  currentPage.value = 1
  if (subSlug) {
    updateRoute(subSlug, 1)
    return
  }
  const rootSlug = activeRootCategory.value?.slug
  const targetSlug = rootSlug && rootSlug !== defaultRootCategory.value?.slug ? rootSlug : ''
  updateRoute(targetSlug, 1)
}

function handlePageChange(page) {
  currentPage.value = page
  updateRoute(rawCategorySlug.value, page)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

watch(
  () => route.query,
  async () => {
    currentPage.value = Number(route.query.page) || 1
    await fetchArticles()
  },
  { deep: true }
)

onMounted(() => {
  Promise.all([fetchCategories(), fetchArticles()]).catch((error) => {
    console.error('获取文章列表失败:', error)
  })
})
</script>

<style scoped lang="scss">
.article-list-page {
  padding: 28px 0 56px;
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
  margin-bottom: 24px;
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

.article-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
}

.empty-card {
  padding: 56px 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;

  h3 {
    font-size: 1.12rem;
    font-weight: 700;
    color: var(--color-text);
  }

  p {
    font-size: 0.92rem;
    color: var(--color-text-secondary);
    max-width: 420px;
  }
}

.empty-icon {
  width: 62px;
  height: 62px;
  border-radius: 18px;
  background: var(--color-bg-elevated);
  border: 1px solid rgba(37, 99, 235, 0.14);
  color: var(--color-primary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 4px;
}

.empty-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 10px;
  margin-top: 8px;
}

.empty-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 40px;
  padding: 0 18px;
  border-radius: 11px;
  font-size: 0.88rem;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.2s ease;

  &.primary {
    background: var(--gradient-button);
    color: #ffffff;
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.22);

    &:hover {
      color: #ffffff;
      transform: translateY(-1px);
    }
  }

  &.secondary {
    background: var(--color-bg);
    color: var(--color-text);
    border: 1px solid var(--color-border);

    &:hover {
      color: var(--color-primary);
      border-color: var(--color-border-hover);
      background: var(--color-bg-elevated);
    }
  }
}

.skeleton-card {
  overflow: hidden;
  pointer-events: none;
}

.sk-cover {
  aspect-ratio: 16 / 9.5;
  background: linear-gradient(90deg, var(--color-bg-elevated) 25%, var(--color-bg-card) 50%, var(--color-bg-elevated) 75%);
  background-size: 200% 100%;
  animation: sk-shimmer 1.4s ease-in-out infinite;
}

.sk-body {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 10px;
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
.sk-w-75 { width: 75%; }
.sk-w-90 { width: 90%; }

@keyframes sk-shimmer {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}

.pagination-wrap {
  display: flex;
  justify-content: center;
  margin-top: 40px;
}

@media (max-width: 1024px) {
  .article-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 768px) {
  .filters {
    padding: 12px;
  }

  .article-grid {
    grid-template-columns: 1fr;
  }
}
</style>
