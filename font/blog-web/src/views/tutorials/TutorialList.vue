<template>
  <div class="tutorial-list-page">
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

      <div v-if="tutorials.length" class="tutorial-grid">
        <div
          v-for="tutorial in tutorials"
          :key="tutorial.id"
          class="tutorial-card glass-card"
          @click="$router.push('/tutorials/' + tutorial.id)"
        >
          <div class="tutorial-cover">
            <el-icon><Reading /></el-icon>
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
import { ArrowRight, Clock, Collection, Reading, View } from '@element-plus/icons-vue'
import { webApi } from '../../api'

const route = useRoute()
const router = useRouter()
const tutorials = ref([])
const categories = ref([])
const total = ref(0)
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
  padding-bottom: 60px;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin: 24px 0;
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

.tutorial-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 24px;
}

.tutorial-card {
  display: flex;
  overflow: hidden;
  cursor: pointer;
  transition: all 0.3s;
}

.tutorial-cover {
  width: 160px;
  flex-shrink: 0;
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.12), rgba(6, 182, 212, 0.06));
  display: flex;
  align-items: center;
  justify-content: center;

  .el-icon {
    font-size: 56px;
    color: rgba(59, 130, 246, 0.35);
  }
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
