<template>
  <article class="article-card glass-card" @click="goDetail">
    <div class="card-cover" :class="{ 'is-fallback': usingFallback }">
      <img
        :src="coverSrc"
        :alt="article.title"
        loading="lazy"
        decoding="async"
        @error="handleCoverError"
      />
      <div class="cover-scrim" aria-hidden="true"></div>

      <div v-if="hasFlags" class="card-flags">
        <span v-if="Number(article.is_top) === 1" class="flag flag-top">置顶</span>
        <span v-if="Number(article.is_recommend) === 1" class="flag flag-rec">精选</span>
      </div>

      <div class="cover-overlay">
        <div v-if="categoryName || tags.length" class="cover-taxonomy">
          <span v-if="categoryName" class="cover-category">{{ categoryName }}</span>
          <span v-for="tag in tags" :key="tag.id || tag.name" class="cover-tag">
            # {{ tag.name || tag }}
          </span>
        </div>
        <h3 class="cover-title">{{ article.title }}</h3>
      </div>
    </div>

    <div class="card-body">
      <p class="card-summary">{{ article.summary || '点击阅读全文，查看详细记录与实践总结。' }}</p>

      <div class="card-footer">
        <div class="meta-row">
          <span class="meta-item">
            <Calendar :size="13" aria-hidden="true" />
            {{ formatDate(article.published_at) }}
          </span>
          <span class="meta-item">
            <Eye :size="13" aria-hidden="true" />
            {{ article.view_count || 0 }}
          </span>
          <span v-if="typeof article.like_count !== 'undefined'" class="meta-item">
            <Heart :size="13" aria-hidden="true" />
            {{ article.like_count }}
          </span>
        </div>

        <span class="read-more" aria-hidden="true">
          阅读
          <ArrowUpRight :size="14" />
        </span>
      </div>
    </div>
  </article>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowUpRight, Calendar, Eye, Heart } from 'lucide-vue-next'
import { resolveAssetUrl } from '../api'
import { getFallbackCover } from '../utils/defaultCovers'

const props = defineProps({
  article: {
    type: Object,
    required: true,
  },
})

const router = useRouter()
const coverFailed = ref(false)

const fallbackCover = computed(() => getFallbackCover(props.article))
const resolvedCustomCover = computed(() => {
  const raw = props.article.cover
  if (!raw || coverFailed.value) return ''
  return resolveAssetUrl(raw)
})
const usingFallback = computed(() => !resolvedCustomCover.value)
const coverSrc = computed(() => resolvedCustomCover.value || fallbackCover.value)

const categoryName = computed(() => props.article.category?.name || props.article.category_name || '')
const tags = computed(() => (Array.isArray(props.article.tags) ? props.article.tags.slice(0, 2) : []))
const hasFlags = computed(() => Number(props.article.is_top) === 1 || Number(props.article.is_recommend) === 1)

watch(
  () => props.article.cover,
  () => {
    coverFailed.value = false
  }
)

function handleCoverError() {
  coverFailed.value = true
}

function goDetail() {
  const target = props.article.id
  if (!target) return
  router.push(`/articles/${target}`)
}

function formatDate(value) {
  if (!value) return '最近更新'
  return String(value).split(' ')[0]
}
</script>

<style scoped lang="scss">
.article-card {
  overflow: hidden;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  height: 100%;

  &:hover {
    transform: translateY(-4px);

    .card-cover img {
      transform: scale(1.06);
    }

    .cover-scrim {
      opacity: 0.96;
    }

    .read-more {
      color: var(--color-primary);
      transform: translateX(2px);
    }
  }
}

.card-cover {
  position: relative;
  aspect-ratio: 16 / 10;
  overflow: hidden;
  background: var(--color-bg-elevated);

  img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
  }
}

.cover-scrim {
  position: absolute;
  inset: 0;
  background: linear-gradient(
    180deg,
    rgba(15, 23, 42, 0.06) 0%,
    rgba(15, 23, 42, 0.16) 42%,
    rgba(15, 31, 66, 0.78) 100%
  );
  transition: opacity 0.25s ease;
  pointer-events: none;
}

.card-flags {
  position: absolute;
  top: 12px;
  left: 12px;
  display: flex;
  gap: 6px;
  z-index: 2;
}

.flag {
  display: inline-flex;
  align-items: center;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.02em;
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
}

.flag-top {
  background: rgba(37, 99, 235, 0.92);
  color: #ffffff;
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.28);
}

.flag-rec {
  background: rgba(255, 255, 255, 0.9);
  color: #1d4ed8;
  border: 1px solid rgba(37, 99, 235, 0.2);
}

.cover-overlay {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 2;
  padding: 16px 18px 14px;
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.cover-taxonomy {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
}

.cover-category {
  padding: 2px 9px;
  border-radius: 999px;
  background: rgba(37, 99, 235, 0.88);
  color: #ffffff;
  font-size: 0.72rem;
  font-weight: 600;
  backdrop-filter: blur(6px);
}

.cover-tag {
  padding: 2px 8px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.18);
  border: 1px solid rgba(255, 255, 255, 0.28);
  color: rgba(255, 255, 255, 0.94);
  font-size: 0.7rem;
  backdrop-filter: blur(6px);
}

.cover-title {
  font-size: 1.08rem;
  font-weight: 700;
  line-height: 1.4;
  color: #ffffff;
  text-shadow: 0 2px 10px rgba(15, 23, 42, 0.35);
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.card-body {
  padding: 14px 18px 15px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  flex: 1;
}

.card-summary {
  color: var(--color-text-secondary);
  font-size: 0.86rem;
  line-height: 1.62;
  flex: 1;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.card-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding-top: 10px;
  border-top: 1px solid var(--color-border);
}

.meta-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
  font-size: 0.76rem;
  color: var(--color-text-muted);
}

.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.read-more {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--color-primary);
  flex-shrink: 0;
  transition: color 0.2s ease, transform 0.2s ease;
}
</style>
