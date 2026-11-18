<template>
  <div class="article-list-page">
    <div class="page-container">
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

      <div v-if="articles.length" class="article-grid">
        <ArticleCard v-for="article in articles" :key="article.id" :article="article" />
      </div>
      <el-empty v-else description="暂无文章内容" :image-size="120" />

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
import ArticleCard from '../../components/ArticleCard.vue'
import { webApi } from '../../api'

const route = useRoute()
const router = useRouter()
const articles = ref([])
const categories = ref([])
const total = ref(0)
const currentPage = ref(Number(route.query.page) || 1)
const pageSize = ref(9)

const rootCategory = computed(() => {
  return (
    categories.value.find((item) => item.slug === 'articles') ||
    categories.value.find((item) => item.name === '文章') ||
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

async function fetchCategories() {
  const res = await webApi.getCategories({ content_type: 'article', tree: 1 })
  if (res.code === 0) {
    categories.value = res.data || []
  }
}

async function fetchArticles() {
  const params = {
    page: currentPage.value,
    page_size: pageSize.value,
  }

  if (currentCategorySlug.value) {
    params.category_slug = currentCategorySlug.value
  }

  const res = await webApi.getArticles(params)
  if (res.code === 0 && res.data) {
    articles.value = res.data.list || []
    total.value = res.data.pagination?.total || 0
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

function switchCategory(categorySlug) {
  currentPage.value = 1
  updateRoute(categorySlug, 1)
}

function handlePageChange(page) {
  currentPage.value = page
  updateRoute(currentCategorySlug.value, page)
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

onMounted(async () => {
  try {
    await fetchCategories()
    await fetchArticles()
  } catch (error) {
    console.error('获取文章列表失败:', error)
  }
})
</script>

<style scoped lang="scss">
.article-list-page {
  padding: 24px 0 48px;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 24px;
  padding: 14px;
}

.filter-chip {
  border: 1px solid var(--color-border);
  background: color-mix(in srgb, var(--color-bg-card) 92%, var(--color-primary) 8%);
  color: var(--color-text-secondary);
  border-radius: 999px;
  padding: 9px 16px;
  transition: all 0.22s ease;

  &:hover {
    border-color: color-mix(in srgb, var(--color-primary) 32%, var(--color-border) 68%);
    color: var(--color-text-primary);
  }

  &.active {
    background: color-mix(in srgb, var(--color-primary) 14%, var(--color-bg-card) 86%);
    border-color: color-mix(in srgb, var(--color-primary) 42%, transparent);
    color: var(--color-primary);
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--color-primary) 10%, transparent);
  }
}

.article-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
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
    padding: 14px;
  }

  .article-grid {
    grid-template-columns: 1fr;
  }
}
</style>
