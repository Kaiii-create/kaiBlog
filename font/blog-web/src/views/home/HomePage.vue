<template>
  <div class="home-page">
    <!-- 蓝白通透个人博客 Hero -->
    <section class="hero-section">
      <div class="page-container hero-grid">
        <div class="hero-intro anim-fade-up">
          <div class="hero-status">
            <span class="status-dot" aria-hidden="true"></span>
            <span>{{ site.notice || '持续更新 · 个人技术与思考空间' }}</span>
          </div>

          <h1 class="hero-title">
            你好，欢迎来到
            <span class="hero-highlight">{{ site.name || 'KaiBlog' }}</span>
          </h1>

          <p class="hero-desc">
            {{
              site.description ||
              '专注 Web 全栈开发、后端架构与工程实践，把真实的项目思考与学习笔记沉淀为清晰、可复用的文章与教程。'
            }}
          </p>

          <!-- 快捷搜索栏 -->
          <form class="hero-search" @submit.prevent="handleQuickSearch">
            <Search :size="17" class="hero-search-icon" aria-hidden="true" />
            <input
              v-model="quickKeyword"
              type="text"
              placeholder="搜索文章、关键词，例如 Vue、ThinkPHP、MySQL..."
              aria-label="搜索文章"
            />
            <button type="submit" class="hero-search-btn">搜索</button>
          </form>

          <div class="hero-actions">
            <router-link to="/articles" class="hero-btn hero-btn-primary">
              <BookOpen :size="17" aria-hidden="true" />
              <span>探索全部文章</span>
              <ArrowRight :size="16" aria-hidden="true" />
            </router-link>

            <router-link to="/tutorials" class="hero-btn hero-btn-secondary">
              <Layers :size="17" aria-hidden="true" />
              <span>系统教程</span>
            </router-link>
          </div>
        </div>

        <!-- 右侧：蓝白玻璃态博主名片 + 精选文章速览 -->
        <div class="hero-showcase anim-fade-up anim-delay-1">
          <div class="profile-card">
            <div class="profile-card-glow" aria-hidden="true"></div>

            <div class="profile-head">
              <div class="profile-avatar" :class="{ 'has-logo': !!siteLogo }">
                <img v-if="siteLogo" :src="siteLogo" :alt="siteName" />
                <span v-else>{{ brandInitial }}</span>
              </div>
              <div class="profile-meta">
                <div class="profile-name-row">
                  <strong>{{ siteName }}</strong>
                  <span class="profile-badge">
                    <Sparkles :size="12" aria-hidden="true" />
                    博主
                  </span>
                </div>
                <p>写代码、做产品、长期主义者</p>
              </div>
            </div>

            <div class="profile-stack" aria-label="技术栈">
              <span v-for="tech in techStack" :key="tech" class="stack-pill">{{ tech }}</span>
            </div>

            <div class="profile-stats">
              <div class="stat-box">
                <strong>{{ loading ? '—' : homeData.latest_articles.length }}</strong>
                <span>最新文章</span>
              </div>
              <div class="stat-box">
                <strong>{{ loading ? '—' : homeData.article_categories.length }}</strong>
                <span>内容栏目</span>
              </div>
              <div class="stat-box">
                <strong>{{ loading ? '—' : homeData.tutorials.length }}</strong>
                <span>系统教程</span>
              </div>
            </div>

            <!-- 焦点推荐文章 -->
            <div v-if="spotlightArticle" class="spotlight-post" @click="router.push(`/articles/${spotlightArticle.id}`)">
              <div class="spotlight-label">
                <Flame :size="13" aria-hidden="true" />
                <span>焦点推荐</span>
              </div>
              <h3>{{ spotlightArticle.title }}</h3>
              <p>{{ spotlightArticle.summary || '点击查看最新推荐的技术实践与详细解析。' }}</p>
              <div class="spotlight-foot">
                <span>{{ formatDate(spotlightArticle.published_at) }}</span>
                <span class="spotlight-link">
                  立即阅读
                  <ArrowUpRight :size="14" aria-hidden="true" />
                </span>
              </div>
            </div>

            <div v-else-if="loading" class="spotlight-post spotlight-skeleton">
              <div class="sk-line sk-w-30"></div>
              <div class="sk-line sk-w-85 sk-h-lg"></div>
              <div class="sk-line sk-w-70"></div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 最新文章 -->
    <section class="section">
      <div class="page-container">
        <div class="section-head">
          <div class="section-heading">
            <p class="section-kicker">Latest Articles</p>
            <h2>最新文章</h2>
          </div>
          <router-link to="/articles" class="section-link">
            <span>查看全部</span>
            <ArrowUpRight :size="15" aria-hidden="true" />
          </router-link>
        </div>

        <div v-if="loading" class="article-grid">
          <div v-for="n in 6" :key="n" class="skeleton-card glass-card">
            <div class="sk-cover"></div>
            <div class="sk-body">
              <div class="sk-line sk-w-35"></div>
              <div class="sk-line sk-w-90 sk-h-lg"></div>
              <div class="sk-line sk-w-100"></div>
              <div class="sk-line sk-w-65"></div>
            </div>
          </div>
        </div>

        <div v-else-if="homeData.latest_articles.length" class="article-grid">
          <ArticleCard
            v-for="(article, index) in homeData.latest_articles"
            :key="article.id"
            :article="article"
            class="anim-card"
            :style="{ '--stagger': `${Math.min(index, 5) * 45}ms` }"
          />
        </div>

        <div v-else class="empty-panel glass-card">
          <el-empty description="暂无文章内容" :image-size="110" />
        </div>
      </div>
    </section>

    <!-- 系统教程（全宽三列网格，不再与分类栏错位留白） -->
    <section v-if="loading || featuredTutorials.length" class="section">
      <div class="page-container">
        <div class="section-head">
          <div class="section-heading">
            <p class="section-kicker">Tutorials</p>
            <h2>系统教程</h2>
          </div>
          <router-link to="/tutorials" class="section-link">
            <span>全部教程 ({{ homeData.tutorials.length }})</span>
            <ArrowUpRight :size="15" aria-hidden="true" />
          </router-link>
        </div>

        <div v-if="loading" class="tutorial-grid">
          <div v-for="n in 3" :key="n" class="category-skeleton glass-card">
            <div class="sk-line sk-w-55 sk-h-lg"></div>
            <div class="sk-line sk-w-90"></div>
            <div class="sk-line sk-w-70"></div>
          </div>
        </div>

        <div v-else class="tutorial-grid">
          <article
            v-for="tutorial in featuredTutorials"
            :key="tutorial.id"
            class="tutorial-card glass-card"
            @click="router.push(`/tutorials/${tutorial.id}`)"
          >
            <div class="tutorial-card-top">
              <span class="tutorial-topic-tag">{{ tutorialTopic(tutorial) }}</span>
              <span class="difficulty-pill" :class="'diff-' + (tutorial.difficulty || 1)">
                {{ difficultyLabel(tutorial.difficulty) }}
              </span>
            </div>
            <h3>{{ tutorial.title }}</h3>
            <p>{{ tutorial.description || '系统整理的学习路径与章节内容。' }}</p>
            <div class="tutorial-meta">
              <span><BookMarked :size="13" aria-hidden="true" /> {{ tutorial.chapter_count || 0 }} 章节</span>
              <span><Eye :size="13" aria-hidden="true" /> {{ tutorial.view_count || 0 }} 阅读</span>
              <span class="tutorial-go">学习 <ArrowUpRight :size="13" aria-hidden="true" /></span>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- 内容栏目（横向三列卡片，彻底消除左右高度不均留白） -->
    <section v-if="homeData.article_categories.length" class="section">
      <div class="page-container">
        <div class="section-head">
          <div class="section-heading">
            <p class="section-kicker">Categories</p>
            <h2>内容栏目</h2>
          </div>
        </div>

        <div class="category-grid">
          <button
            v-for="category in homeData.article_categories"
            :key="category.id"
            type="button"
            class="category-card glass-card"
            @click="openCategory(category)"
          >
            <div class="category-icon" aria-hidden="true">
              <FolderOpen :size="20" />
            </div>
            <div class="category-copy">
              <div class="category-title-row">
                <strong>{{ category.name }}</strong>
                <span v-if="categoryCount(category) > 0" class="category-count">{{ categoryCount(category) }} 篇</span>
              </div>
              <p>{{ categoryDescription(category) }}</p>
            </div>
            <ChevronRight :size="17" class="category-arrow" aria-hidden="true" />
          </button>
        </div>
      </div>
    </section>

    <!-- 热门标签 -->
    <section v-if="homeData.hot_tags.length" class="section">
      <div class="page-container">
        <div class="section-head">
          <div class="section-heading">
            <p class="section-kicker">Explore Tags</p>
            <h2>热门标签</h2>
          </div>
        </div>

        <div class="tag-cloud glass-card">
          <button
            v-for="tag in homeData.hot_tags"
            :key="tag.id"
            type="button"
            class="tag-pill"
            @click="router.push(`/search?q=${encodeURIComponent(tag.name)}`)"
          >
            <Hash :size="13" class="tag-hash" aria-hidden="true" />
            <span>{{ tag.name }}</span>
            <small>{{ tag.article_count || 0 }}</small>
          </button>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import {
  ArrowRight,
  ArrowUpRight,
  BookMarked,
  BookOpen,
  ChevronRight,
  Eye,
  Flame,
  FolderOpen,
  Hash,
  Layers,
  Search,
  Sparkles,
} from 'lucide-vue-next'
import ArticleCard from '../../components/ArticleCard.vue'
import { resolveAssetUrl, webApi } from '../../api'
import { useAppStore } from '../../stores/app'

const router = useRouter()
const appStore = useAppStore()
const loading = ref(true)
const quickKeyword = ref('')

const techStack = ['Vue 3', 'ThinkPHP', 'MySQL', 'Redis', 'Linux', 'Docker']

const homeData = reactive({
  top_articles: [],
  latest_articles: [],
  recommend_articles: [],
  article_categories: [],
  tutorial_categories: [],
  hot_tags: [],
  tutorials: [],
})

const { site } = storeToRefs(appStore)
const siteName = computed(() => site.value?.name || 'KaiBlog')
const brandInitial = computed(() => (siteName.value || 'K').slice(0, 1).toUpperCase())
const siteLogo = computed(() => (site.value?.logo ? resolveAssetUrl(site.value.logo) : ''))

const spotlightArticle = computed(() => {
  return homeData.top_articles[0] || homeData.recommend_articles[0] || homeData.latest_articles[0] || null
})

const featuredTutorials = computed(() => homeData.tutorials.slice(0, 6))

function tutorialTopic(tutorial) {
  const text = `${tutorial?.title || ''} ${tutorial?.category?.name || ''}`.toLowerCase()
  if (text.includes('mysql')) return 'MySQL'
  if (text.includes('redis')) return 'Redis'
  if (text.includes('docker')) return 'Docker'
  if (text.includes('linux')) return 'Linux'
  if (text.includes('git')) return 'Git'
  if (text.includes('nginx')) return 'Nginx'
  if (text.includes('rabbitmq')) return 'RabbitMQ'
  return '专题教程'
}

function handleQuickSearch() {
  const q = quickKeyword.value.trim()
  if (!q) {
    router.push('/search')
    return
  }
  router.push(`/search?q=${encodeURIComponent(q)}`)
}

async function fetchHomeData() {
  loading.value = true
  try {
    const res = await webApi.getHomeData()
    if (res.code === 0 && res.data) {
      Object.assign(homeData, res.data)
    }
  } finally {
    loading.value = false
  }
}

function difficultyLabel(level) {
  return ({ 1: '入门', 2: '进阶', 3: '高级' }[level] || '教程')
}

function categoryCount(category) {
  if (!category || typeof category !== 'object') return 0
  const selfCount = Number(category.articles_count ?? category.article_count ?? category.tutorials_count ?? 0)
  const childCount = Array.isArray(category.children)
    ? category.children.reduce((sum, child) => sum + categoryCount(child), 0)
    : 0
  return selfCount + childCount
}

function categoryDescription(category) {
  return category?.description || '浏览该栏目下的精选文章与专题笔记。'
}

function openCategory(category) {
  if (!category?.slug) return
  const target = category.content_type === 'tutorial' ? '/tutorials' : '/articles'
  router.push(`${target}?category_slug=${category.slug}`)
}

function formatDate(value) {
  if (!value) return '最近更新'
  return String(value).split(' ')[0]
}

onMounted(() => {
  fetchHomeData().catch((error) => {
    console.error('获取首页数据失败:', error)
  })
})
</script>

<style scoped lang="scss">
.home-page {
  position: relative;
  z-index: 1;
  padding-bottom: 24px;
}

/* 纯 GPU 合成层入场动效 */
.anim-fade-up {
  animation: fade-up 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.anim-delay-1 {
  animation-delay: 80ms;
}

.anim-card {
  animation: fade-up 0.42s cubic-bezier(0.22, 1, 0.36, 1) var(--stagger, 0ms) both;
}

@keyframes fade-up {
  from {
    opacity: 0;
    transform: translate3d(0, 14px, 0);
  }
  to {
    opacity: 1;
    transform: translate3d(0, 0, 0);
  }
}

.hero-section {
  padding: 46px 0 32px;
}

.hero-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.08fr) minmax(340px, 0.92fr);
  gap: 36px;
  align-items: center;
}

.hero-intro {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

.hero-status {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  padding: 7px 15px;
  border-radius: 999px;
  background: var(--glass-bg);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border: 1px solid rgba(37, 99, 235, 0.16);
  box-shadow: 0 4px 16px rgba(37, 99, 235, 0.08);
  font-size: 0.82rem;
  font-weight: 600;
  color: var(--color-primary);
  margin-bottom: 22px;
}

.status-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--color-primary);
  box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.45);
  animation: pulse-ring 2.2s ease-out infinite;
}

@keyframes pulse-ring {
  0% {
    box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.45);
  }
  70% {
    box-shadow: 0 0 0 8px rgba(37, 99, 235, 0);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(37, 99, 235, 0);
  }
}

.hero-title {
  font-size: clamp(2.1rem, 3.9vw, 3.05rem);
  font-weight: 800;
  line-height: 1.2;
  letter-spacing: -0.025em;
  color: var(--color-text);
  margin-bottom: 16px;
}

.hero-highlight {
  display: inline-block;
  background: linear-gradient(120deg, #1d4ed8 0%, #2563eb 48%, #0ea5e9 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.hero-desc {
  font-size: 1.02rem;
  line-height: 1.78;
  color: var(--color-text-secondary);
  max-width: 540px;
  margin-bottom: 24px;
}

/* 首页快捷搜索条 */
.hero-search {
  width: 100%;
  max-width: 490px;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 6px 6px 6px 16px;
  border-radius: 14px;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  box-shadow: 0 6px 20px rgba(37, 99, 235, 0.06);
  margin-bottom: 20px;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;

  &:focus-within {
    border-color: var(--color-primary);
    box-shadow: 0 8px 24px rgba(37, 99, 235, 0.14);
  }

  input {
    flex: 1;
    min-width: 0;
    border: 0;
    outline: none;
    background: transparent;
    color: var(--color-text);
    font-size: 0.92rem;

    &::placeholder {
      color: var(--color-text-muted);
    }
  }
}

.hero-search-icon {
  color: var(--color-primary);
  flex-shrink: 0;
}

.hero-search-btn {
  border: 0;
  border-radius: 10px;
  padding: 8px 16px;
  background: var(--color-bg-elevated);
  color: var(--color-primary);
  font-size: 0.86rem;
  font-weight: 600;
  transition: background-color 0.2s ease, color 0.2s ease;

  &:hover {
    background: var(--color-primary);
    color: #ffffff;
  }
}

.hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.hero-btn {
  position: relative;
  overflow: hidden;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 44px;
  padding: 0 22px;
  border-radius: 12px;
  font-size: 0.92rem;
  font-weight: 600;
  text-decoration: none;
  transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease, background-color 0.22s ease;
}

.hero-btn-primary {
  background: linear-gradient(135deg, #2563eb 0%, #0ea5e9 100%);
  color: #ffffff;
  box-shadow: 0 10px 24px rgba(37, 99, 235, 0.26);

  &::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(110deg, transparent 20%, rgba(255, 255, 255, 0.28) 50%, transparent 80%);
    transform: translateX(-120%);
    transition: transform 0.55s ease;
  }

  &:hover {
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 14px 30px rgba(37, 99, 235, 0.34);

    &::after {
      transform: translateX(120%);
    }
  }
}

.hero-btn-secondary {
  background: var(--color-bg-card);
  color: var(--color-text);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-sm);

  &:hover {
    color: var(--color-primary);
    border-color: var(--color-border-hover);
    background: var(--color-bg-elevated);
    transform: translateY(-2px);
  }
}

/* 右侧蓝白玻璃态博主名片 */
.profile-card {
  position: relative;
  overflow: hidden;
  padding: 26px;
  border-radius: 24px;
  background: var(--glass-bg);
  backdrop-filter: blur(18px);
  -webkit-backdrop-filter: blur(18px);
  border: 1px solid rgba(37, 99, 235, 0.16);
  box-shadow: 0 14px 40px rgba(37, 99, 235, 0.1), 0 1px 2px rgba(15, 23, 42, 0.04);
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.profile-card-glow {
  position: absolute;
  top: -70px;
  right: -60px;
  width: 220px;
  height: 220px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(56, 189, 248, 0.22) 0%, rgba(37, 99, 235, 0.04) 65%, transparent 100%);
  pointer-events: none;
}

.profile-head {
  position: relative;
  display: flex;
  align-items: center;
  gap: 14px;
}

.profile-avatar {
  width: 54px;
  height: 54px;
  border-radius: 16px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--gradient-primary);
  color: #ffffff;
  font-size: 1.35rem;
  font-weight: 800;
  box-shadow: 0 10px 24px rgba(37, 99, 235, 0.24);
  flex-shrink: 0;
  overflow: hidden;

  &.has-logo {
    background: #ffffff;
    border: 1px solid var(--color-border);
  }

  img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }
}

.profile-meta {
  min-width: 0;

  p {
    margin-top: 4px;
    font-size: 0.86rem;
    color: var(--color-text-secondary);
  }
}

.profile-name-row {
  display: flex;
  align-items: center;
  gap: 8px;

  strong {
    font-size: 1.12rem;
    font-weight: 800;
    color: var(--color-text);
  }
}

.profile-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 9px;
  border-radius: 999px;
  background: var(--color-bg-elevated);
  color: var(--color-primary);
  font-size: 0.72rem;
  font-weight: 700;
}

.profile-stack {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
}

.stack-pill {
  padding: 4px 11px;
  border-radius: 999px;
  font-size: 0.76rem;
  font-weight: 600;
  color: var(--color-primary-dark);
  background: var(--color-bg-elevated);
  border: 1px solid rgba(37, 99, 235, 0.14);
}

:global([data-theme="dark"]) .stack-pill {
  color: #93c5fd;
}

.profile-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
}

.stat-box {
  padding: 12px 10px;
  border-radius: 14px;
  background: var(--color-bg);
  border: 1px solid var(--color-border);
  text-align: center;

  strong {
    display: block;
    font-size: 1.25rem;
    font-weight: 800;
    color: var(--color-primary);
    line-height: 1.15;
    margin-bottom: 3px;
  }

  span {
    font-size: 0.76rem;
    color: var(--color-text-muted);
  }
}

.spotlight-post {
  padding: 16px 18px;
  border-radius: 16px;
  background: linear-gradient(135deg, rgba(37, 99, 235, 0.06) 0%, rgba(14, 165, 233, 0.05) 100%);
  border: 1px solid rgba(37, 99, 235, 0.16);
  cursor: pointer;
  transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;

  &:hover {
    transform: translateY(-2px);
    border-color: var(--color-border-hover);
    box-shadow: 0 10px 24px rgba(37, 99, 235, 0.1);

    h3,
    .spotlight-link {
      color: var(--color-primary);
    }
  }

  h3 {
    font-size: 0.98rem;
    font-weight: 700;
    color: var(--color-text);
    line-height: 1.45;
    margin-bottom: 6px;
    transition: color 0.2s ease;
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }

  p {
    font-size: 0.84rem;
    color: var(--color-text-secondary);
    line-height: 1.6;
    margin-bottom: 10px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
}

.spotlight-label {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--color-primary);
  margin-bottom: 6px;
}

.spotlight-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 0.78rem;
  color: var(--color-text-muted);
}

.spotlight-link {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  font-weight: 600;
  color: var(--color-primary);
}

/* 骨架屏 Shimmer */
.skeleton-card {
  overflow: hidden;
  pointer-events: none;
}

.sk-cover {
  aspect-ratio: 16 / 9.5;
  background: linear-gradient(90deg, var(--color-bg-elevated) 25%, var(--color-bg-card) 50%, var(--color-bg-elevated) 75%);
  background-size: 200% 100%;
  animation: shimmer 1.4s ease-in-out infinite;
}

.sk-body {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.category-skeleton {
  padding: 16px;
  border-radius: 14px;
  border: 1px solid var(--color-border);
  background: var(--color-bg);
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.spotlight-skeleton {
  display: flex;
  flex-direction: column;
  gap: 10px;
  cursor: default;
}

.sk-line {
  height: 12px;
  border-radius: 6px;
  background: linear-gradient(90deg, var(--color-bg-elevated) 25%, var(--color-bg-card) 50%, var(--color-bg-elevated) 75%);
  background-size: 200% 100%;
  animation: shimmer 1.4s ease-in-out infinite;
}

.sk-h-lg { height: 18px; }
.sk-w-30 { width: 30%; }
.sk-w-35 { width: 35%; }
.sk-w-45 { width: 45%; }
.sk-w-55 { width: 55%; }
.sk-w-65 { width: 65%; }
.sk-w-70 { width: 70%; }
.sk-w-80 { width: 80%; }
.sk-w-85 { width: 85%; }
.sk-w-90 { width: 90%; }
.sk-w-100 { width: 100%; }

@keyframes shimmer {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}

/* 通用区块 */
.section {
  padding: 32px 0;
}

.section-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 22px;
}

.section-head.compact {
  align-items: center;
}

.section-kicker {
  margin-bottom: 4px;
  text-transform: uppercase;
  letter-spacing: 0.14em;
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--color-primary);
}

.section-head h2 {
  font-size: 1.55rem;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--color-text);
}

.section-link {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 0.88rem;
  font-weight: 600;
  color: var(--color-primary);
  padding: 6px 12px;
  border-radius: 999px;
  background: var(--color-bg-elevated);
  transition: background-color 0.2s ease, transform 0.2s ease;

  &:hover {
    background: color-mix(in srgb, var(--color-primary) 14%, transparent);
    transform: translateX(2px);
  }
}

.article-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 22px;
}

.empty-panel {
  padding: 32px;
}

.tutorial-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
}

.tutorial-card {
  padding: 22px;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 10px;
  transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;

  &:hover {
    transform: translateY(-3px);

    h3,
    .tutorial-go {
      color: var(--color-primary);
    }
  }

  h3 {
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--color-text);
    transition: color 0.2s ease;
  }

  p {
    font-size: 0.87rem;
    color: var(--color-text-secondary);
    line-height: 1.65;
    flex: 1;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
}

.tutorial-card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.tutorial-topic-tag {
  padding: 3px 10px;
  border-radius: 999px;
  background: var(--color-bg-elevated);
  color: var(--color-primary);
  font-size: 0.74rem;
  font-weight: 700;
}

.tutorial-go {
  margin-left: auto;
  font-weight: 600;
  color: var(--color-primary);
}

.category-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 18px;
}

.category-card {
  width: 100%;
  text-align: left;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 14px;
  cursor: pointer;
  transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;

  &:hover {
    transform: translateY(-3px);

    strong,
    .category-arrow {
      color: var(--color-primary);
    }

    .category-arrow {
      transform: translateX(3px);
    }
  }
}

.category-title-row {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 4px;

  strong {
    font-size: 1rem;
    font-weight: 700;
    color: var(--color-text);
    transition: color 0.2s ease;
  }
}

.tag-cloud {
  padding: 22px 24px;
}

.category-icon {
  width: 44px;
  height: 44px;
  border-radius: 13px;
  background: var(--color-bg-elevated);
  border: 1px solid rgba(37, 99, 235, 0.14);
  color: var(--color-primary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.category-copy {
  flex: 1;
  min-width: 0;

  p {
    font-size: 0.84rem;
    color: var(--color-text-secondary);
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
}

.category-count {
  padding: 2px 9px;
  border-radius: 999px;
  background: var(--color-bg-elevated);
  color: var(--color-primary);
  font-size: 0.74rem;
  font-weight: 700;
}

.category-arrow {
  color: var(--color-text-muted);
  flex-shrink: 0;
  transition: color 0.2s ease, transform 0.2s ease;
}

.difficulty-pill {
  padding: 3px 9px;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 600;
  flex-shrink: 0;
}

.diff-1 {
  background: rgba(16, 185, 129, 0.12);
  color: #059669;
}

.diff-2 {
  background: rgba(37, 99, 235, 0.12);
  color: #2563eb;
}

.diff-3 {
  background: rgba(245, 158, 11, 0.14);
  color: #d97706;
}

.tutorial-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  color: var(--color-text-muted);
  font-size: 0.8rem;

  span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }
}

.tag-cloud {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.tag-pill {
  border: 1px solid var(--color-border);
  border-radius: 999px;
  background: var(--color-bg);
  color: var(--color-text);
  padding: 8px 14px;
  font-size: 0.86rem;
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  transition: border-color 0.2s ease, background-color 0.2s ease, color 0.2s ease, transform 0.2s ease;

  &:hover {
    border-color: var(--color-border-hover);
    background: var(--color-bg-elevated);
    color: var(--color-primary);
    transform: translateY(-1px);
  }

  small {
    padding: 2px 7px;
    border-radius: 999px;
    background: var(--color-bg-card);
    border: 1px solid var(--color-border);
    color: var(--color-primary);
    font-size: 0.72rem;
    font-weight: 600;
  }
}

.tag-hash {
  color: var(--color-primary);
  opacity: 0.8;
}

@media (max-width: 1080px) {
  .hero-grid {
    grid-template-columns: 1fr;
    gap: 28px;
  }

  .article-grid,
  .tutorial-grid,
  .category-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 768px) {
  .hero-section {
    padding: 28px 0 20px;
  }

  .article-grid,
  .tutorial-grid,
  .category-grid {
    grid-template-columns: 1fr;
  }

  .tag-cloud,
  .profile-card {
    padding: 20px;
  }
}
</style>
