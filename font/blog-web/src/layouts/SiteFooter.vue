<template>
  <footer class="site-footer">
    <div class="page-container footer-shell">
      <section class="footer-top">
        <div class="footer-brand">
          <div class="footer-brand-row">
            <span class="footer-brand-badge" :class="{ 'has-logo': !!siteLogo }">
              <img v-if="siteLogo" :src="siteLogo" :alt="site.name || 'KaiBlog'" class="footer-brand-logo" />
              <span v-else>{{ brandInitial }}</span>
            </span>
            <div>
              <p class="footer-kicker">Personal Blog</p>
              <h2>{{ site.name || 'KaiBlog' }}</h2>
            </div>
          </div>
          <p class="footer-desc">
            {{ site.description || '记录技术、产品与长期主义，把真实的学习和思考沉淀下来。' }}
          </p>
        </div>

        <nav class="footer-nav" aria-label="页脚导航">
          <router-link to="/" class="footer-link">首页</router-link>
          <router-link to="/articles" class="footer-link">文章</router-link>
          <router-link to="/tutorials" class="footer-link">教程</router-link>
          <router-link to="/search" class="footer-link">搜索</router-link>
        </nav>
      </section>

      <section v-if="hasSocialOrFriends" class="footer-middle">
        <div v-if="contact.github || contact.gitee || contact.bilibili" class="footer-meta">
          <a v-if="contact.github" :href="contact.github" target="_blank" rel="noreferrer" class="footer-chip">GitHub</a>
          <a v-if="contact.gitee" :href="contact.gitee" target="_blank" rel="noreferrer" class="footer-chip">Gitee</a>
          <a v-if="contact.bilibili" :href="contact.bilibili" target="_blank" rel="noreferrer" class="footer-chip">Bilibili</a>
        </div>

        <div v-if="footer.links?.length" class="footer-friends">
          <span class="friends-label">友情链接</span>
          <a
            v-for="link in footer.links"
            :key="link.id || link.url"
            :href="link.url"
            target="_blank"
            rel="noreferrer"
            class="footer-chip footer-friend-link"
          >
            <span v-if="link.logo" class="footer-friend-logo-wrap">
              <img :src="resolveAssetUrl(link.logo)" :alt="link.title" class="footer-friend-logo" />
            </span>
            <span class="footer-friend-title">{{ link.title }}</span>
          </a>
        </div>
      </section>

      <section class="footer-bottom">
        <div class="footer-legal">
          <span>{{ footer.copyright || `© ${new Date().getFullYear()} ${site.name || 'KaiBlog'}` }}</span>
          <span v-if="footer.icp">{{ footer.icp }}</span>
          <span v-if="footer.beian">{{ footer.beian }}</span>
        </div>
        <span class="footer-motto">{{ footer.text || site.notice || '愿每一次发布都比上一次更完整。' }}</span>
      </section>
    </div>
  </footer>
</template>

<script setup>
import { computed } from 'vue'
import { storeToRefs } from 'pinia'
import { resolveAssetUrl } from '../api'
import { useAppStore } from '../stores/app'

const appStore = useAppStore()
const { site, contact, footer } = storeToRefs(appStore)
const siteLogo = computed(() => {
  const logo = site.value?.logo || ''
  return logo ? resolveAssetUrl(logo) : ''
})
const brandInitial = computed(() => (site.value?.name || 'K').slice(0, 1).toUpperCase())
const hasSocialOrFriends = computed(() => {
  return Boolean(
    contact.value?.github ||
      contact.value?.gitee ||
      contact.value?.bilibili ||
      footer.value?.links?.length
  )
})
</script>

<style scoped lang="scss">
.site-footer {
  margin-top: 84px;
  border-top: 1px solid var(--color-border);
  background: var(--footer-bg);
}

.footer-shell {
  padding-top: 40px;
  padding-bottom: 28px;
}

.footer-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 32px;
  padding-bottom: 28px;
  border-bottom: 1px solid var(--color-border);
}

.footer-brand {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.footer-brand-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.footer-brand-badge {
  width: 44px;
  height: 44px;
  border-radius: 14px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--gradient-primary);
  color: #ffffff;
  font-weight: 800;
  font-size: 1.05rem;
  box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
  flex-shrink: 0;
}

.footer-brand-badge.has-logo {
  padding: 0;
  overflow: hidden;
  background: #ffffff;
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-sm);
}

.footer-brand-logo {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.footer-kicker {
  letter-spacing: 0.14em;
  text-transform: uppercase;
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--color-primary);
  margin-bottom: 2px;
}

.footer-top h2 {
  font-size: 1.25rem;
  line-height: 1.2;
  color: var(--color-text);
}

.footer-desc {
  max-width: 560px;
  color: var(--color-text-secondary);
  font-size: 0.92rem;
  line-height: 1.7;
}

.footer-nav {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 6px;
}

.footer-link {
  padding: 8px 15px;
  border-radius: 10px;
  color: var(--color-text-secondary);
  font-size: 0.9rem;
  font-weight: 500;
  transition: color 0.2s ease, background-color 0.2s ease;

  &:hover {
    color: var(--color-primary);
    background: var(--color-bg-elevated);
  }
}

.footer-middle {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 14px;
  padding: 20px 0;
  border-bottom: 1px solid var(--color-border);
}

.footer-meta,
.footer-friends,
.footer-legal {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}

.friends-label {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--color-text-muted);
  margin-right: 4px;
}

.footer-chip {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 36px;
  padding: 6px 13px;
  border-radius: 999px;
  border: 1px solid var(--color-border);
  background: var(--color-bg);
  color: var(--color-text-secondary);
  font-size: 0.86rem;
  transition: border-color 0.2s ease, color 0.2s ease, background-color 0.2s ease;

  &:hover {
    border-color: var(--color-border-hover);
    color: var(--color-primary);
    background: var(--color-bg-elevated);
  }
}

.footer-friend-logo-wrap {
  width: 22px;
  height: 22px;
  border-radius: 6px;
  overflow: hidden;
  flex: 0 0 auto;
  background: #ffffff;
  border: 1px solid var(--color-border);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.footer-friend-logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}

.footer-friend-title {
  white-space: nowrap;
}

.footer-bottom {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding-top: 20px;
  color: var(--color-text-muted);
  font-size: 0.83rem;
}

@media (max-width: 900px) {
  .footer-top,
  .footer-bottom {
    flex-direction: column;
    align-items: flex-start;
  }

  .footer-nav {
    justify-content: flex-start;
  }
}

@media (max-width: 640px) {
  .site-footer {
    margin-top: 64px;
  }

  .footer-shell {
    padding-top: 28px;
    padding-bottom: 20px;
  }
}
</style>
