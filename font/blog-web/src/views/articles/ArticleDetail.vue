<template>
  <div class="article-detail-page">
    <div class="page-container">
      <template v-if="loading">
        <div class="glass-card detail-skeleton">
          <el-skeleton animated>
            <template #template>
              <el-skeleton-item variant="h1" style="width: 70%; height: 36px; margin-bottom: 16px" />
              <el-skeleton-item variant="p" style="width: 40%; margin-bottom: 32px" />
              <el-skeleton-item
                v-for="n in 6"
                :key="n"
                variant="text"
                style="margin-bottom: 12px"
              />
            </template>
          </el-skeleton>
        </div>
      </template>

      <template v-else-if="article">
        <div class="detail-header glass-card">
          <div class="detail-breadcrumb">
            <router-link to="/"><el-icon><House /></el-icon> 首页</router-link>
            <el-icon><ArrowRight /></el-icon>
            <router-link :to="category ? '/categories/' + category.id : '/articles'">
              {{ category?.name || '文章' }}
            </router-link>
            <el-icon><ArrowRight /></el-icon>
            <span class="current">{{ article.title }}</span>
          </div>

          <h1 class="detail-title">{{ article.title }}</h1>

          <div class="detail-meta">
            <span><el-icon><User /></el-icon> {{ article.author || '站长' }}</span>
            <span><el-icon><Clock /></el-icon> {{ formatDate(article.published_at) }}</span>
            <span><el-icon><View /></el-icon> {{ article.view_count }} 阅读</span>
            <span><el-icon><StarFilled /></el-icon> {{ article.like_count }} 点赞</span>
            <span><el-icon><ChatDotSquare /></el-icon> {{ article.comment_count || 0 }} 评论</span>
          </div>

          <div v-if="tagsList.length" class="detail-tags">
            <el-tag
              v-for="tag in tagsList"
              :key="getTagId(tag)"
              :color="tag.color || '#3b82f6'"
              effect="dark"
              size="small"
            >
              {{ getTagName(tag) }}
            </el-tag>
          </div>
        </div>

        <div class="detail-content glass-card">
          <MdPreview
            v-if="contentRenderMode === 'markdown'"
            editor-id="article-detail-preview"
            :model-value="contentRenderSource"
            :theme="previewTheme"
            preview-theme="github"
            code-theme="atom"
            :code-foldable="false"
          />
          <div v-else class="article-html-content" v-html="contentRenderSource"></div>
        </div>

        <div class="detail-actions glass-card">
          <el-button
            :type="isLiked ? 'primary' : 'default'"
            :class="{ 'action-active': isLiked }"
            :loading="likeLoading"
            @click="handleLike"
          >
            <el-icon><StarFilled /></el-icon>
            {{ isLiked ? '已点赞' : '点赞' }} ({{ article.like_count }})
          </el-button>
          <el-button
            :type="isFavorited ? 'warning' : 'default'"
            :class="{ 'action-active': isFavorited }"
            :loading="favLoading"
            @click="handleFavorite"
          >
            <el-icon><Star /></el-icon>
            {{ isFavorited ? '已收藏' : '收藏' }}
          </el-button>
        </div>

        <div v-if="relatedArticles.length" class="related-section">
          <h2 class="section-title gradient-text">相关文章</h2>
          <div class="related-grid">
            <div
              v-for="item in relatedArticles"
              :key="item.id"
              class="related-card glass-card"
              @click="router.push('/articles/' + item.id)"
            >
              <h3>{{ item.title }}</h3>
              <p>{{ item.summary }}</p>
              <div class="related-meta">
                <span><el-icon><View /></el-icon> {{ item.view_count }}</span>
                <span>{{ formatDate(item.published_at) }}</span>
              </div>
            </div>
          </div>
        </div>

        <div class="comment-section">
          <h2 class="section-title gradient-text">评论 ({{ commentTotal }})</h2>

          <div v-if="userStore.isLoggedIn" class="comment-form glass-card">
            <div class="comment-form-header">
              <el-avatar :size="32" :icon="UserFilled" :src="userStore.userInfo?.avatar" />
              <span class="comment-form-nick">{{ userStore.nickname }}</span>
            </div>
            <el-input
              v-model="commentContent"
              type="textarea"
              :rows="3"
              placeholder="写下你的评论..."
              maxlength="500"
              show-word-limit
            />
            <div class="comment-form-actions">
              <el-button
                class="gradient-btn"
                size="small"
                :loading="commentLoading"
                :disabled="!commentContent.trim()"
                @click="handlePostComment"
              >
                发表评论
              </el-button>
            </div>
          </div>

          <div v-else class="comment-login-tip glass-card">
            <el-icon><ChatDotSquare /></el-icon>
            <span>请 <router-link to="/login">登录</router-link> 后发表评论</span>
          </div>

          <div v-if="comments.length" class="comment-list">
            <div
              v-for="comment in comments"
              :key="comment.id"
              class="comment-item glass-card"
            >
              <div class="comment-header">
                <el-avatar :size="36" :icon="UserFilled" :src="comment.user?.avatar" />
                <div class="comment-user">
                  <span class="comment-nickname">{{ comment.user?.nickname || '匿名用户' }}</span>
                  <span class="comment-time">{{ formatDate(comment.created_at) }}</span>
                </div>
                <el-tag
                  v-if="Number(comment.status) !== 1"
                  class="comment-status-tag"
                  :type="commentStatusType(comment.status)"
                  size="small"
                  effect="plain"
                >
                  {{ commentStatusLabel(comment.status) }}
                </el-tag>
                <el-button
                  v-if="userStore.isLoggedIn"
                  class="comment-reply-btn"
                  text
                  type="primary"
                  @click="toggleReply(comment.id)"
                >
                  {{ activeReplyId === comment.id ? '取消回复' : '回复' }}
                </el-button>
              </div>

              <p class="comment-content">{{ comment.content }}</p>

              <div v-if="activeReplyId === comment.id" class="reply-form">
                <el-input
                  v-model="replyContent"
                  type="textarea"
                  :rows="2"
                  placeholder="回复这条评论..."
                  maxlength="500"
                  show-word-limit
                />
                <div class="reply-form-actions">
                  <el-button
                    type="primary"
                    size="small"
                    :loading="replyLoading"
                    :disabled="!replyContent.trim()"
                    @click="handleReply(comment.id)"
                  >
                    发送回复
                  </el-button>
                </div>
              </div>

              <div
                v-if="Array.isArray(comment.children) && comment.children.length"
                class="reply-list"
              >
                <div
                  v-for="reply in comment.children"
                  :key="reply.id"
                  class="reply-item"
                >
                  <div class="reply-header">
                    <el-avatar :size="28" :icon="UserFilled" :src="reply.user?.avatar" />
                    <div class="reply-user">
                      <span class="reply-nickname">{{ reply.user?.nickname || '匿名用户' }}</span>
                      <span class="reply-time">{{ formatDate(reply.created_at) }}</span>
                    </div>
                    <el-tag
                      v-if="Number(reply.status) !== 1"
                      class="comment-status-tag"
                      :type="commentStatusType(reply.status)"
                      size="small"
                      effect="plain"
                    >
                      {{ commentStatusLabel(reply.status) }}
                    </el-tag>
                  </div>
                  <p class="reply-content">{{ reply.content }}</p>
                </div>
              </div>
            </div>
          </div>

          <el-empty
            v-else-if="!loadingComments"
            description="暂无评论，来发表第一条吧"
            :image-size="80"
            style="margin-top: 20px"
          />

          <el-skeleton :loading="loadingComments" animated :count="3" style="margin-top: 20px">
            <template #template>
              <div
                v-for="n in 3"
                :key="n"
                class="glass-card"
                style="padding: 16px; margin-bottom: 12px"
              >
                <el-skeleton-item variant="circle" style="width: 36px; height: 36px; display: inline-block" />
                <el-skeleton-item variant="p" style="width: 30%; margin-top: 10px" />
                <el-skeleton-item variant="text" style="margin-top: 10px" />
              </div>
            </template>
          </el-skeleton>
        </div>
      </template>

      <el-empty v-else description="文章不存在" :image-size="120" />
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  ArrowRight,
  ChatDotSquare,
  Clock,
  House,
  Star,
  StarFilled,
  User,
  UserFilled,
  View,
} from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { MdPreview } from 'md-editor-v3'
import 'md-editor-v3/lib/style.css'
import { webApi, userApi } from '../../api'
import { useAppStore } from '../../stores/app'
import { useUserStore } from '../../stores/user'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()
const appStore = useAppStore()

const article = ref(null)
const category = ref(null)
const relatedArticles = ref([])
const loading = ref(true)
const likeLoading = ref(false)
const favLoading = ref(false)
const isLiked = ref(false)
const isFavorited = ref(false)

const comments = ref([])
const commentTotal = ref(0)
const commentContent = ref('')
const commentLoading = ref(false)
const loadingComments = ref(false)
const activeReplyId = ref(null)
const replyContent = ref('')
const replyLoading = ref(false)

const previewTheme = computed(() => (appStore.darkMode ? 'dark' : 'light'))

function normalizeContentValue(value) {
  if (value === null || typeof value === 'undefined') return ''
  const text = String(value).trim()
  if (text === '' || text.toLowerCase() === 'null' || text.toLowerCase() === 'undefined') {
    return ''
  }
  return text
}

const contentRenderSource = computed(() => {
  const markdown = normalizeContentValue(article.value?.markdown)
  const content = normalizeContentValue(article.value?.content)
  return markdown || content
})

const contentRenderMode = computed(() => {
  const markdown = normalizeContentValue(article.value?.markdown)
  const content = normalizeContentValue(article.value?.content)
  if (markdown) return 'markdown'
  if (looksLikeHtml(content)) return 'html'
  return 'markdown'
})

const tagsList = computed(() => {
  if (!article.value?.tags) return []
  return article.value.tags.map((item) => (typeof item === 'object' ? item : { id: item, name: item }))
})

function getTagId(tag) {
  return tag.id ?? tag
}

function getTagName(tag) {
  return tag.name || `标签${tag.id}`
}

function looksLikeHtml(content) {
  if (!content) return false
  // Avoid treating placeholders like <username> as HTML.
  return /<(p|div|section|article|h[1-6]|ul|ol|li|blockquote|pre|code|img|table|thead|tbody|tr|td|th|hr|br)(\s|>)/i.test(content)
    || /<\/(p|div|section|article|h[1-6]|ul|ol|li|blockquote|pre|code|img|table|thead|tbody|tr|td|th)>/i.test(content)
}

onMounted(async () => {
  const id = route.params.id
  await fetchArticle(id)
  await fetchComments()
})

watch(
  () => route.params.id,
  async (id) => {
    if (!id) return
    await fetchArticle(id)
    await fetchComments()
  }
)

async function fetchArticle(id) {
  loading.value = true
  try {
    const res = await webApi.getArticleDetail(id)
    if (res.code === 0 && res.data) {
      const data = res.data
      article.value = data.article || data
      relatedArticles.value = data.related || []
      isLiked.value = !!article.value?.is_liked
      isFavorited.value = !!article.value?.is_favorited

      if (article.value?.category?.id) {
        category.value = article.value.category
      }
    }
  } catch (error) {
    console.error('获取文章详情失败:', error)
    ElMessage.error(error.message || '获取文章详情失败')
  } finally {
    loading.value = false
  }
}

async function fetchComments() {
  loadingComments.value = true
  try {
    const res = await webApi.getComments('article', article.value?.id)
    if (res.code === 0) {
      const data = res.data
      if (Array.isArray(data)) {
        comments.value = data
        commentTotal.value = data.length
      } else if (data?.list) {
        comments.value = data.list
        commentTotal.value = data.pagination?.total || data.list.length
      }
    }
  } catch (error) {
    console.warn('获取评论失败:', error)
  } finally {
    loadingComments.value = false
  }
}

async function handleLike() {
  if (!userStore.isLoggedIn) {
    ElMessage.info('请先登录')
    router.push('/login?redirect=' + route.fullPath)
    return
  }

  likeLoading.value = true
  try {
    const res = await userApi.toggleLike('article', article.value.id)
    if (res.code === 0) {
      isLiked.value = !isLiked.value
      article.value.like_count = (article.value.like_count || 0) + (isLiked.value ? 1 : -1)
      ElMessage.success(isLiked.value ? '点赞成功' : '已取消点赞')
    } else {
      ElMessage.error(res.message || '操作失败')
    }
  } catch (error) {
    ElMessage.error(error.message || '操作失败')
  } finally {
    likeLoading.value = false
  }
}

async function handleFavorite() {
  if (!userStore.isLoggedIn) {
    ElMessage.info('请先登录')
    router.push('/login?redirect=' + route.fullPath)
    return
  }

  favLoading.value = true
  try {
    const res = await userApi.toggleFavorite('article', article.value.id)
    if (res.code === 0) {
      isFavorited.value = !isFavorited.value
      ElMessage.success(isFavorited.value ? '收藏成功' : '已取消收藏')
    } else {
      ElMessage.error(res.message || '操作失败')
    }
  } catch (error) {
    ElMessage.error(error.message || '操作失败')
  } finally {
    favLoading.value = false
  }
}

async function handlePostComment() {
  if (!commentContent.value.trim()) return

  commentLoading.value = true
  try {
    const res = await userApi.postComment({
      target_type: 'article',
      target_id: article.value.id,
      content: commentContent.value.trim(),
    })
    if (res.code === 0) {
      ElMessage.success(res.message || '评论已提交')
      commentContent.value = ''
      await fetchComments(article.value.id)
    } else {
      ElMessage.error(res.message || '评论失败')
    }
  } catch (error) {
    ElMessage.error(error.message || '评论失败，请重试')
  } finally {
    commentLoading.value = false
  }
}

function toggleReply(commentId) {
  if (activeReplyId.value === commentId) {
    activeReplyId.value = null
    replyContent.value = ''
    return
  }
  activeReplyId.value = commentId
  replyContent.value = ''
}

async function handleReply(parentId) {
  if (!userStore.isLoggedIn) {
    ElMessage.info('请先登录')
    router.push('/login?redirect=' + route.fullPath)
    return
  }
  if (!replyContent.value.trim()) return

  replyLoading.value = true
  try {
    const res = await userApi.postComment({
      target_type: 'article',
      target_id: article.value.id,
      parent_id: parentId,
      content: replyContent.value.trim(),
    })
    if (res.code === 0) {
      ElMessage.success(res.message || '回复已提交')
      activeReplyId.value = null
      replyContent.value = ''
      await fetchComments(article.value.id)
    } else {
      ElMessage.error(res.message || '回复失败')
    }
  } catch (error) {
    ElMessage.error(error.message || '回复失败，请稍后重试')
  } finally {
    replyLoading.value = false
  }
}

function formatDate(dateStr) {
  if (!dateStr) return ''
  return String(dateStr)
}

function commentStatusType(status) {
  if (Number(status) === 0) return 'warning'
  if (Number(status) === 2) return 'danger'
  return 'success'
}

function commentStatusLabel(status) {
  if (Number(status) === 0) return '审核中'
  if (Number(status) === 2) return '未通过'
  return '已通过'
}
</script>

<style scoped lang="scss">
.article-detail-page {
  padding: 24px 0 60px;
}

.detail-skeleton {
  padding: 40px;
}

.detail-header {
  padding: 32px 36px;
  margin-bottom: 24px;
}

.detail-breadcrumb {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  font-size: 13px;
  margin-bottom: 20px;

  a {
    color: var(--color-text-muted);

    &:hover {
      color: var(--color-primary-light);
    }
  }

  .current {
    color: var(--color-text-secondary);
  }

  .el-icon {
    font-size: 13px;
    color: var(--color-text-muted);
  }
}

.detail-title {
  font-size: 2rem;
  font-weight: 700;
  line-height: 1.4;
  margin-bottom: 16px;
}

.detail-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
  font-size: 13px;
  color: var(--color-text-secondary);
  margin-bottom: 16px;

  .el-icon {
    font-size: 14px;
    vertical-align: middle;
    margin-right: 4px;
  }
}

.detail-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.detail-content {
  padding: 40px 36px;
  line-height: 1.8;
  font-size: 15px;
  color: var(--color-text);

  :deep(h2) {
    font-size: 1.5rem;
    font-weight: 700;
    margin: 28px 0 16px;
  }

  :deep(h3) {
    font-size: 1.2rem;
    font-weight: 600;
    margin: 24px 0 12px;
  }

  :deep(p) {
    margin-bottom: 16px;
  }

  :deep(ul),
  :deep(ol) {
    padding-left: 24px;
    margin-bottom: 16px;
  }

  :deep(li) {
    margin-bottom: 8px;
  }

  :deep(code) {
    background: rgba(59, 130, 246, 0.1);
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 13px;
    color: var(--color-primary-light);
  }

  :deep(pre) {
    background: rgba(0, 0, 0, 0.3);
    padding: 20px;
    border-radius: 12px;
    overflow-x: auto;
    margin-bottom: 16px;
    white-space: pre-wrap;
    word-break: break-word;
  }

  :deep(blockquote) {
    border-left: 3px solid var(--color-primary);
    padding-left: 16px;
    margin: 16px 0;
    color: var(--color-text-secondary);
  }
}

.detail-content :deep(.md-editor-preview-wrapper) {
  padding: 0;
  background: transparent;
}

.detail-content :deep(.md-editor-preview) {
  background: transparent;
  color: var(--color-text);
  font-family: inherit;
}

.article-html-content {
  color: var(--color-text);
}

.detail-actions {
  padding: 20px 36px;
  margin: 24px 0;
  display: flex;
  gap: 16px;
  justify-content: center;
}

.action-active {
  &.el-button--primary {
    background: var(--gradient-primary);
    border: none;
  }

  &.el-button--warning {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    border: none;
    color: #fff;
  }
}

.related-section {
  margin-top: 40px;
}

.section-title {
  font-size: 1.4rem;
  font-weight: 700;
  margin-bottom: 20px;
}

.related-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
}

.related-card {
  padding: 20px;
  cursor: pointer;

  h3 {
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 8px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }

  p {
    font-size: 13px;
    color: var(--color-text-secondary);
    margin-bottom: 12px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
}

.related-meta {
  display: flex;
  gap: 16px;
  font-size: 12px;
  color: var(--color-text-muted);

  .el-icon {
    font-size: 13px;
    vertical-align: middle;
  }
}

.comment-section {
  margin-top: 40px;
}

.comment-form {
  padding: 20px;
  margin-bottom: 24px;

  :deep(.el-textarea__inner) {
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid var(--color-border);
    border-radius: 10px;
    box-shadow: none;
    color: var(--color-text);

    &:hover {
      border-color: var(--color-border-hover);
    }

    &:focus {
      border-color: var(--color-primary);
    }
  }
}

.comment-form-header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 12px;
}

.comment-form-nick {
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text);
}

.comment-form-actions,
.reply-form-actions {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}

.comment-login-tip {
  padding: 24px;
  text-align: center;
  color: var(--color-text-secondary);
  font-size: 14px;
  margin-bottom: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;

  a {
    color: var(--color-primary-light);
    font-weight: 600;
  }
}

.comment-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.comment-item {
  padding: 20px;
}

.comment-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.comment-reply-btn,
.comment-status-tag {
  margin-left: auto;
}

.comment-status-tag + .comment-reply-btn {
  margin-left: 0;
}

.comment-user,
.reply-user {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.comment-nickname,
.reply-nickname {
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text);
}

.comment-time,
.reply-time {
  font-size: 11px;
  color: var(--color-text-muted);
}

.comment-content,
.reply-content {
  font-size: 14px;
  color: var(--color-text-secondary);
  line-height: 1.7;
}

.comment-content {
  padding-left: 48px;
}

.reply-form,
.reply-list {
  margin-left: 48px;
}

.reply-list {
  margin-top: 16px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.reply-item {
  padding: 14px 16px;
  border: 1px solid var(--color-border);
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.03);
}

.reply-header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 8px;
}

@media (max-width: 768px) {
  .article-detail-page {
    padding: 16px 0 40px;
  }

  .detail-header {
    padding: 20px 16px;
  }

  .detail-title {
    font-size: 1.4rem;
  }

  .detail-meta {
    gap: 12px;
    font-size: 12px;
  }

  .detail-content {
    padding: 20px 16px;
    font-size: 14px;
  }

  .detail-actions {
    padding: 16px 20px;
    flex-direction: column;
    align-items: stretch;
  }

  .detail-actions :deep(.el-button) {
    width: 100%;
    margin-left: 0;
  }

  .related-grid {
    grid-template-columns: 1fr;
  }

  .comment-section .section-title {
    font-size: 1.2rem;
  }

  .comment-item {
    padding: 16px;
  }

  .comment-content {
    padding-left: 0;
    margin-top: 8px;
  }

  .reply-form,
  .reply-list {
    margin-left: 0;
  }
}

@media (min-width: 769px) and (max-width: 1024px) {
  .related-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}
</style>
