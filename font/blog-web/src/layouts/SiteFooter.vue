<template>
  <footer class="site-footer">
    <div class="page-container footer-shell">
      <section class="footer-top">
        <div class="footer-brand">
          <span v-if="siteLogo" class="footer-brand-logo-wrap">
            <img :src="siteLogo" :alt="site.name || 'KaiBlog'" class="footer-brand-logo" />
          </span>
          <p class="footer-kicker">Personal Blog</p>
          <h2>{{ site.name || 'KaiBlog' }}</h2>
          <p class="footer-desc">
            {{ site.description || '记录技术、产品与长期主义，把真实的学习和思考沉淀下来。' }}
          </p>
        </div>

        <nav class="footer-nav">
          <router-link to="/" class="footer-link">首页</router-link>
          <router-link to="/articles" class="footer-link">文章</router-link>
          <router-link to="/tutorials" class="footer-link">教程</router-link>
          <router-link to="/search" class="footer-link">搜索</router-link>
        </nav>
      </section>

      <section class="footer-middle">
        <div class="footer-meta">
          <a v-if="contact.github" :href="contact.github" target="_blank" rel="noreferrer" class="footer-meta-item">GitHub</a>
          <a v-if="contact.gitee" :href="contact.gitee" target="_blank" rel="noreferrer" class="footer-meta-item">Gitee</a>
          <a v-if="contact.bilibili" :href="contact.bilibili" target="_blank" rel="noreferrer" class="footer-meta-item">Bilibili</a>
        </div>

        <div v-if="footer.links?.length" class="footer-friends">
          <a
            v-for="link in footer.links"
            :key="link.id || link.url"
            :href="link.url"
            target="_blank"
            rel="noreferrer"
            class="footer-friend-link"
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
        <span>{{ footer.text || site.notice || '愿每一次发布都比上一次更完整。' }}</span>
      </section>
    </div>
  </footer>
</template>

<script setup>
import { storeToRefs } from 'pinia'
import { resolveAssetUrl } from '../api'
import { useAppStore } from '../stores/app'
import { computed } from 'vue'

const appStore = useAppStore()
const { site, contact, footer } = storeToRefs(appStore)
const siteLogo = computed(() => {
  const logo = site.value?.logo || ''
  return logo ? resolveAssetUrl(logo) : ''
})
</script>

<style scoped lang="scss">
.site-footer {
  margin-top: 96px;
  padding: 0 0 28px;
  border-top: 1px solid var(--color-border);
  background:
    linear-gradient(180deg, transparent 0%, color-mix(in srgb, var(--footer-bg) 86%, transparent) 18%, var(--footer-bg) 100%),
    radial-gradient(circle at top center, rgba(15, 130, 255, 0.12), transparent 30%);
}

.footer-shell {
  padding-top: 34px;
}

.footer-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 32px;
  padding-bottom: 26px;
  border-bottom: 1px solid var(--color-border);
}

.footer-brand {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.footer-brand-logo-wrap {
  width: 54px;
  height: 54px;
  border-radius: 18px;
  overflow: hidden;
  border: 1px solid rgba(15, 130, 255, 0.12);
  background: #fff;
  box-shadow: 0 14px 26px rgba(15, 130, 255, 0.12);
}

.footer-brand-logo {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.footer-kicker {
  letter-spacing: 0.12em;
  text-transform: uppercase;
  font-size: 0.78rem;
  color: var(--color-primary-light);
}

.footer-top h2 {
  font-size: 1.42rem;
  line-height: 1.15;
}

.footer-desc {
  max-width: 620px;
  color: var(--color-text-secondary);
  font-size: 0.95rem;
}

.footer-nav {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 10px;
  padding: 6px;
  border-radius: 999px;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
}

.footer-link {
  padding: 10px 16px;
  border-radius: 999px;
  color: var(--color-text-secondary);
  transition: 0.24s ease;

  &:hover {
    color: var(--color-text);
    background: var(--color-bg-elevated);
  }
}

.footer-middle {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 18px;
  padding: 20px 0 18px;
  border-bottom: 1px solid var(--color-border);
}

.footer-meta,
.footer-friends,
.footer-legal {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.footer-friends {
  justify-content: flex-start;
}

.footer-meta-item,
.footer-friend-link {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  min-height: 42px;
  padding: 8px 14px;
  border-radius: 999px;
  border: 1px solid var(--color-border);
  background: color-mix(in srgb, var(--color-bg-card) 92%, transparent);
  color: var(--color-text-secondary);
  font-size: 0.9rem;
  line-height: 1;
}

.footer-friend-link {
  justify-content: flex-start;
}

.footer-friend-logo-wrap {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  overflow: hidden;
  flex: 0 0 auto;
  background: #fff;
  border: 1px solid rgba(15, 130, 255, 0.14);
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
  gap: 12px;
  padding-top: 18px;
  color: var(--color-text-muted);
  font-size: 0.84rem;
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
  .footer-shell {
    padding-top: 28px;
  }

  .site-footer {
    margin-top: 72px;
    padding-bottom: 20px;
  }

  .footer-nav {
    width: 100%;
    justify-content: flex-start;
    border-radius: 24px;
  }

  .footer-meta,
  .footer-friends,
  .footer-legal {
    width: 100%;
  }

  .footer-bottom {
    gap: 8px;
    font-size: 0.8rem;
  }
}
</style>
