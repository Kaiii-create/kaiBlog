<template>
  <div class="home-page">
    <section class="hero-section">
      <div class="hero-orb hero-orb-left"></div>
      <div class="hero-orb hero-orb-right"></div>

      <div class="page-container hero-grid solo">
        <div class="hero-copy">
          <p class="hero-kicker">{{ site.name || 'KaiBlog' }}</p>

          <div class="hero-terminal glass-card">
            <div class="terminal-head">
              <div class="terminal-dots">
                <span class="dot red"></span>
                <span class="dot yellow"></span>
                <span class="dot green"></span>
              </div>
              <span class="terminal-title">~/workspace/kai-blog/home.ts</span>
            </div>

            <div ref="terminalBodyRef" class="terminal-body">
              <div class="terminal-line terminal-line-muted">// personal blog bootstrap</div>
              <div class="typed-code" v-html="typedCodeHtml"></div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="page-container">
        <div class="section-head">
          <div>
            <p class="section-kicker">Latest</p>
            <h2>最新文章</h2>
          </div>
          <router-link to="/articles" class="section-link">查看全部</router-link>
        </div>

        <div v-if="homeData.latest_articles.length" class="article-grid">
          <ArticleCard v-for="article in homeData.latest_articles" :key="article.id" :article="article" />
        </div>
        <el-empty v-else description="暂无文章内容" :image-size="120" />
      </div>
    </section>

    <section v-if="homeData.article_categories.length || homeData.tutorials.length" class="section">
      <div
        class="page-container section-split"
        :class="{ single: !(homeData.article_categories.length && homeData.tutorials.length) }"
      >
        <div v-if="homeData.article_categories.length" class="categories-panel glass-card">
          <div class="section-head compact">
            <div>
              <p class="section-kicker">Categories</p>
              <h2>内容栏目</h2>
            </div>
          </div>

          <div class="category-list">
            <button
              v-for="category in homeData.article_categories"
              :key="category.id"
              type="button"
              class="category-item"
              @click="openCategory(category)"
            >
              <div>
                <strong>{{ category.name }}</strong>
                <p>{{ categoryDescription(category) }}</p>
              </div>
              <span v-if="categoryCount(category) > 0">{{ categoryCount(category) }}</span>
            </button>
          </div>
        </div>

        <div v-if="homeData.tutorials.length" class="tutorials-panel glass-card">
          <div class="section-head compact">
            <div>
              <p class="section-kicker">Tutorials</p>
              <h2>推荐教程</h2>
            </div>
            <router-link to="/tutorials" class="section-link">全部教程</router-link>
          </div>

          <div class="tutorial-list">
            <article
              v-for="tutorial in homeData.tutorials"
              :key="tutorial.id"
              class="tutorial-item"
              @click="router.push(`/tutorials/${tutorial.id}`)"
            >
              <h3>{{ tutorial.title }}</h3>
              <p>{{ tutorial.description || '系统整理的学习路径与章节内容。' }}</p>
              <div class="tutorial-meta">
                <span>{{ tutorial.chapter_count || 0 }} 章节</span>
                <span>{{ tutorial.view_count || 0 }} 阅读</span>
                <span>{{ difficultyLabel(tutorial.difficulty) }}</span>
              </div>
            </article>
          </div>
        </div>
      </div>
    </section>

    <section v-if="homeData.hot_tags.length" class="section">
      <div class="page-container">
        <div class="section-head">
          <div>
            <p class="section-kicker">Tags</p>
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
            # {{ tag.name }}
            <span>{{ tag.article_count || 0 }}</span>
          </button>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import ArticleCard from '../../components/ArticleCard.vue'
import { webApi } from '../../api'
import { useAppStore } from '../../stores/app'

const router = useRouter()
const appStore = useAppStore()
const terminalBodyRef = ref(null)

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

const typingSnippets = [
  [
    'const profile = {',
    "  name: 'KaiBlog',",
    "  title: '懂一点技术的咸鱼',",
    "  focus: ['PHP', 'MySQL', 'Redis', 'MQTT'],",
    "  stack: ['Vue', 'ThinkPHP', 'Docker', 'Linux'],",
    "  slogan: '长期主义者，终会发光。',",
    "  location: 'hangzhou / cn',",
    "  status: '持续更新中。。。',",
    "  mood: 'coding <3',",
    "  updatedAt: '2026-05-15 10:00:00',",
    '}',
  ],
  [
    'function keepWriting(topic) {',
    '  if (!topic) return false',
    "  const tags = ['php', 'mysql', 'redis']",
    '  const deadline = new Date().toISOString()',
    "  console.log('capture idea -> outline -> publish')",
    "  console.log('build -> test -> deploy')",
    "  console.log('shipping tiny ideas every day')",
    "  console.log(`topic: ${topic} @ ${deadline}`)",
    "  return tags.includes(topic) ? 'publish now' : 'keep drafting'",
    '}',
  ],
  [
    'async function bootstrapSite() {',
    "  const site = await fetch('/api/config')",
    "  const posts = await fetch('/api/home')",
    "  hydrate('header', site.logo, site.name)",
    "  hydrate('hero', posts.latest_articles)",
    "  hydrate('tutorials', posts.tutorials)",
    "  hydrate('footer', site.description)",
    "  return 'keep shipping'",
    '}',
  ],
  [
    '$ pnpm dev',
    '> ready in 812ms',
    '> local: http://127.0.0.1:5173',
    '> watching: articles, tutorials, heartbeats...',
    '> env: production-like local proxy enabled',
    '> assets: /uploads proxied to remote origin',
    '',
    'render("PHP")   -> ok',
    'render("Redis") -> ok',
    'render("MQTT")  -> ok',
    'render("MySQL") -> ok',
    'render("Linux") -> ok',
    'render("SEO")   -> ok',
  ],
  [
    'SELECT title, category_slug',
    'FROM articles',
    "WHERE status = 'published'",
    "  AND deleted_at IS NULL",
    "  AND visibility = 'public'",
    'ORDER BY is_top DESC, updated_at DESC;',
    '',
    'SELECT id, title, difficulty',
    'FROM tutorials',
    "WHERE status = 'published'",
    'ORDER BY updated_at DESC;',
  ],
  [
    'while (stillCurious) {',
    "  learn('backend')",
    "  ship('cms')",
    "  polish('seo + ux + access')",
    "  refactor('configs + auth + dashboard')",
    "  document('deployment + operations')",
    "  log('one more commit')",
    '}',
  ],
  [
    'const roadmap = [',
    "  'ads slots + schedule control',",
    "  'tutorial center + chapter reader',",
    "  'member login with email / qq / wechat',",
    "  'system logs + operation trace',",
    "  'clean admin ui with light / dark theme',",
    ']',
    '',
    'roadmap.forEach((item, index) => {',
    "  console.log(String(index + 1).padStart(2, '0'), item)",
    '})',
  ],
]

const typedSnippetIndex = ref(0)
const typedLength = ref(0)
const deleting = ref(false)
let typingTimer = null

const currentSnippet = computed(() => typingSnippets[typedSnippetIndex.value] || [])

const typedCodeHtml = computed(() => {
  const lines = currentSnippet.value
  let remaining = typedLength.value
  const rendered = lines
    .map((line, index) => {
      const visible = remaining > 0 ? line.slice(0, remaining) : ''
      remaining = Math.max(0, remaining - line.length - 1)
      return `
      <div class="code-row">
        <span class="code-line-no">${String(index + 1).padStart(2, '0')}</span>
        <span class="code-line-text">${highlightCode(visible)}</span>
      </div>
    `
    })
    .join('')
  return `${rendered}<span class="code-caret"></span>`
})

function totalSnippetLength(lines) {
  return lines.reduce((sum, line) => sum + line.length + 1, 0)
}

async function fetchHomeData() {
  const res = await webApi.getHomeData()
  if (res.code === 0 && res.data) {
    Object.assign(homeData, res.data)
  }
}

function escapeHtml(value) {
  return value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
}

function highlightCode(raw) {
  const escaped = escapeHtml(raw)
  return escaped
    .replace(/(const|function|return|if|FROM|WHERE|ORDER BY|SELECT|while)/g, '<span class="token-key">$1</span>')
    .replace(/('(?:[^'\\]|\\.)*')/g, '<span class="token-string">$1</span>')
    .replace(/(\btrue\b|\bfalse\b|\bDESC\b|\bok\b)/g, '<span class="token-bool">$1</span>')
    .replace(/(\b\d+\b)/g, '<span class="token-number">$1</span>')
    .replace(/(\$ pnpm dev|> ready in \d+ms|> local: .*|> watching: .*)/g, '<span class="token-command">$1</span>')
    .replace(/([♡♥<]3)/g, '<span class="token-heart">$1</span>')
    .replace(/(\{|\}|\[|\]|\(|\))/g, '<span class="token-punc">$1</span>')
}

function syncTerminalScroll() {
  nextTick(() => {
    const el = terminalBodyRef.value
    if (!el) return
    el.scrollTop = el.scrollHeight
  })
}

function runTypingLoop() {
  const lines = currentSnippet.value
  const fullLength = totalSnippetLength(lines)
  const atEnd = typedLength.value >= fullLength
  const atStart = typedLength.value <= 0

  let delay = deleting.value ? 14 : 30

  if (!deleting.value && !atEnd) {
    typedLength.value += 1
    syncTerminalScroll()
  } else if (!deleting.value && atEnd) {
    deleting.value = true
    delay = 1400
  } else if (deleting.value && !atStart) {
    typedLength.value -= 1
  } else {
    deleting.value = false
    typedSnippetIndex.value = (typedSnippetIndex.value + 1) % typingSnippets.length
    delay = 260
  }

  typingTimer = window.setTimeout(runTypingLoop, delay)
}

function difficultyLabel(level) {
  return (
    {
      1: '入门',
      2: '进阶',
      3: '高级',
    }[level] || '教程'
  )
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
  return category?.description || '浏览该栏目下的文章与专题内容。'
}

function openCategory(category) {
  if (!category?.slug) return
  const target = category.content_type === 'tutorial' ? '/tutorials' : '/articles'
  router.push(`${target}?category_slug=${category.slug}`)
}

onMounted(() => {
  runTypingLoop()
  fetchHomeData().catch((error) => {
    console.error('获取首页数据失败:', error)
  })
})

onBeforeUnmount(() => {
  if (typingTimer) window.clearTimeout(typingTimer)
})
</script>

<style scoped lang="scss">
.home-page {
  padding-bottom: 24px;
}

.hero-section {
  position: relative;
  overflow: hidden;
  padding: 48px 0 8px;
}

.hero-orb {
  position: absolute;
  width: 420px;
  height: 420px;
  border-radius: 50%;
  filter: blur(80px);
  opacity: 0.32;
  will-change: transform, opacity;
  animation: hero-orb-float 15s ease-in-out infinite;
}

.hero-orb-left {
  top: -140px;
  left: -110px;
  background: rgba(15, 130, 255, 0.22);
}

.hero-orb-right {
  right: -120px;
  top: 10px;
  background: rgba(53, 109, 255, 0.18);
  animation-delay: -7.5s;
}

.hero-grid {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(360px, 0.95fr);
  gap: 28px;
  align-items: stretch;
}

.hero-grid.solo {
  grid-template-columns: minmax(0, 1fr);
}

.hero-copy {
  padding: 24px 0 8px;
  width: 100%;
  max-width: 1180px;
  margin: 0 auto;
}

.hero-kicker,
.section-kicker {
  margin-bottom: 12px;
  text-transform: uppercase;
  letter-spacing: 0.16em;
  font-size: 0.76rem;
  color: var(--color-primary-light);
}

.hero-terminal {
  width: min(100%, 1120px);
  margin-bottom: 0;
  overflow: hidden;
  border-radius: 26px;
  border-color: rgba(62, 133, 255, 0.2);
  background:
    radial-gradient(circle at top right, rgba(43, 120, 255, 0.16), transparent 35%),
    linear-gradient(180deg, rgba(14, 22, 45, 0.98), rgba(10, 17, 34, 0.94));
  box-shadow: 0 26px 60px rgba(15, 34, 78, 0.24);
}

.hero-terminal::after {
  content: '';
  position: absolute;
  left: 28px;
  bottom: 26px;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: linear-gradient(135deg, rgba(78, 168, 255, 0.95), rgba(53, 109, 255, 0.95));
  box-shadow: 0 0 0 8px rgba(53, 109, 255, 0.08), 0 0 18px rgba(53, 109, 255, 0.2);
  opacity: 0.72;
  animation: terminal-beacon 3.4s ease-in-out infinite;
}

.terminal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 18px;
  border-bottom: 1px solid rgba(132, 162, 255, 0.14);
  background: rgba(255, 255, 255, 0.02);
}

.terminal-dots {
  display: flex;
  gap: 8px;
}

.dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
}

.dot.red {
  background: #ff6b6b;
}

.dot.yellow {
  background: #ffd166;
}

.dot.green {
  background: #4cd964;
}

.terminal-title {
  font-size: 0.76rem;
  letter-spacing: 0.06em;
  color: rgba(198, 214, 255, 0.72);
}

.terminal-body {
  min-height: 520px;
  max-height: 520px;
  overflow-y: auto;
  padding: 22px 0 30px;
  font-family: 'JetBrains Mono', 'Fira Code', 'Cascadia Code', monospace;
  font-size: 1rem;
  line-height: 1.85;
  color: #e9f2ff;
}

.terminal-line {
  padding: 0 26px;
}

.terminal-line-muted {
  color: rgba(151, 175, 233, 0.58);
  margin-bottom: 8px;
}

:deep(.typed-code) {
  display: grid;
  gap: 2px;
}

:deep(.code-row) {
  display: grid;
  grid-template-columns: 64px minmax(0, 1fr);
  align-items: start;
}

:deep(.code-line-no) {
  padding-left: 22px;
  padding-right: 14px;
  color: rgba(111, 140, 209, 0.72);
  font-weight: 700;
  user-select: none;
}

:deep(.code-line-text) {
  white-space: pre-wrap;
  word-break: break-word;
  padding-right: 26px;
}

:deep(.token-key) {
  color: #79b8ff;
  font-weight: 700;
}

:deep(.token-string) {
  color: #6de6a5;
  font-weight: 600;
}

:deep(.token-bool) {
  color: #ffca80;
  font-weight: 700;
}

:deep(.token-number) {
  color: #b7a0ff;
}

:deep(.token-command) {
  color: #89c8ff;
  font-weight: 600;
}

:deep(.token-heart) {
  color: #ff8ab6;
  font-weight: 700;
}

:deep(.token-punc) {
  color: rgba(218, 228, 255, 0.78);
}

:deep(.code-caret) {
  display: inline-block;
  width: 10px;
  height: 1.15em;
  margin-left: 74px;
  vertical-align: -0.18em;
  background: linear-gradient(180deg, #91d1ff, #3a83ff);
  border-radius: 2px;
  animation: blink-caret 1s steps(1) infinite;
}

.section {
  padding: 40px 0;
}

.section-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 24px;
}

.section-head h2 {
  font-size: 1.8rem;
}

.section-head.compact {
  align-items: center;
}

.section-link {
  color: var(--color-primary-light);
}

.article-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
}

.section-split {
  display: grid;
  grid-template-columns: 0.9fr 1.1fr;
  gap: 20px;
}

.section-split.single {
  grid-template-columns: 1fr;
}

.categories-panel,
.tutorials-panel,
.tag-cloud {
  padding: 28px;
}

.category-list,
.tutorial-list {
  display: grid;
  gap: 14px;
}

.category-item,
.tutorial-item {
  width: 100%;
  text-align: left;
  border: 1px solid var(--color-border);
  border-radius: 20px;
  background: var(--color-bg-card);
  color: var(--color-text);
  padding: 18px 18px 16px;
  cursor: pointer;
}

.category-item {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
}

.category-item span {
  min-width: 44px;
  text-align: center;
  padding: 8px 0;
  border-radius: 999px;
  background: var(--color-bg-elevated);
  color: var(--color-primary-light);
  font-weight: 700;
}

.category-item strong,
.tutorial-item h3 {
  display: block;
  margin-bottom: 8px;
  font-size: 1rem;
  color: var(--color-text);
}

.category-item p,
.tutorial-item p {
  color: var(--color-text-secondary);
  line-height: 1.7;
}

.tutorial-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 18px;
  color: var(--color-text-muted);
  font-size: 0.84rem;
}

.tag-cloud {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.tag-pill {
  border: 1px solid var(--color-border);
  border-radius: 999px;
  background: var(--color-bg-card);
  color: var(--color-text);
  padding: 10px 14px;
  display: inline-flex;
  align-items: center;
  gap: 10px;
}

.tag-pill span {
  display: inline-flex;
  min-width: 28px;
  justify-content: center;
  padding: 4px 8px;
  border-radius: 999px;
  background: var(--color-bg-elevated);
  color: var(--color-primary-light);
  font-size: 0.74rem;
}

@keyframes blink-caret {
  0%,
  49% {
    opacity: 1;
  }

  50%,
  100% {
    opacity: 0;
  }
}

@keyframes hero-orb-float {
  0%,
  100% {
    transform: translate3d(0, 0, 0) scale(1);
    opacity: 0.24;
  }

  50% {
    transform: translate3d(18px, -12px, 0) scale(1.04);
    opacity: 0.34;
  }
}

@keyframes terminal-beacon {
  0%,
  100% {
    transform: scale(0.92);
    opacity: 0.58;
  }

  50% {
    transform: scale(1.08);
    opacity: 0.9;
  }
}

@media (max-width: 1120px) {
  .section-split {
    grid-template-columns: 1fr;
  }

  .article-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 768px) {
  .hero-section {
    padding-top: 28px;
  }

  .hero-orb-left {
    left: -160px;
  }

  .hero-orb-right {
    right: -180px;
    top: -24px;
  }

  .hero-copy {
    padding-top: 10px;
  }

  .hero-terminal {
    border-radius: 22px;
  }

  .terminal-head {
    padding: 12px 14px;
  }

  .terminal-title {
    max-width: 48%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    text-align: right;
  }

  .terminal-body {
    min-height: 320px;
    max-height: 320px;
    font-size: 0.84rem;
  }

  :deep(.code-row) {
    grid-template-columns: 42px minmax(0, 1fr);
  }

  :deep(.code-line-no) {
    padding-left: 16px;
    padding-right: 10px;
  }

  :deep(.code-line-text) {
    padding-right: 16px;
  }

  :deep(.code-caret) {
    margin-left: 58px;
  }

  .categories-panel,
  .tutorials-panel,
  .tag-cloud {
    padding: 22px;
  }

  .section {
    padding: 28px 0;
  }

  .section-head {
    align-items: flex-start;
    flex-direction: column;
  }

  .article-grid {
    grid-template-columns: 1fr;
  }

  .category-item,
  .tutorial-item {
    padding: 16px;
    border-radius: 18px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .hero-orb,
  .hero-terminal::after {
    animation: none !important;
  }
}
</style>
