<template>
  <div class="floating-toolbar" :class="{ visible: show }">
    <div
      v-show="showBackTop"
      class="toolbar-item back-top"
      title="回到顶部"
      @click="scrollToTop"
    >
      <el-icon><ArrowUp /></el-icon>
    </div>

    <a
      v-if="contactEmail"
      class="toolbar-item"
      :href="`mailto:${contactEmail}`"
      target="_blank"
      rel="noreferrer"
      title="邮箱联系"
    >
      <el-icon><Message /></el-icon>
      <span class="toolbar-label">邮箱</span>
    </a>

    <a
      v-if="qqLink"
      class="toolbar-item"
      :href="qqLink"
      target="_blank"
      rel="noreferrer"
      title="QQ 联系"
    >
      <el-icon><ChatDotSquare /></el-icon>
      <span class="toolbar-label">QQ</span>
    </a>

    <div
      v-if="wechatQr"
      class="toolbar-item wechat-item"
      title="公众号"
      @mouseenter="showWechat = true"
      @mouseleave="showWechat = false"
    >
      <el-icon><ChatLineRound /></el-icon>
      <span class="toolbar-label">公众号</span>
      <Transition name="pop">
        <div v-if="showWechat" class="qr-popup" @mouseenter="showWechat = true" @mouseleave="showWechat = false">
          <img :src="resolveAssetUrl(wechatQr)" alt="公众号二维码" />
          <p>{{ wechatName || '扫码关注公众号' }}</p>
        </div>
      </Transition>
    </div>

    <div
      v-if="reward?.enabled"
      class="toolbar-item reward-item"
      title="赞赏"
      @mouseenter="showReward = true"
      @mouseleave="showReward = false"
    >
      <el-icon><Coin /></el-icon>
      <span class="toolbar-label">赞赏</span>
      <Transition name="pop">
        <div v-if="showReward" class="qr-popup reward-popup" @mouseenter="showReward = true" @mouseleave="showReward = false">
          <p class="reward-text">{{ reward.text || '请作者喝杯咖啡' }}</p>
          <div class="reward-qrs">
            <div v-if="reward.wechat_qr" class="reward-qr-item">
              <img :src="resolveAssetUrl(reward.wechat_qr)" alt="微信收款码" />
              <span>微信</span>
            </div>
            <div v-if="reward.alipay_qr" class="reward-qr-item">
              <img :src="resolveAssetUrl(reward.alipay_qr)" alt="支付宝收款码" />
              <span>支付宝</span>
            </div>
          </div>
        </div>
      </Transition>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { ArrowUp, ChatDotSquare, ChatLineRound, Coin, Message } from '@element-plus/icons-vue'
import { resolveAssetUrl } from '../api'
import { useAppStore } from '../stores/app'

const appStore = useAppStore()
const show = ref(false)
const showBackTop = ref(false)
const showWechat = ref(false)
const showReward = ref(false)

const contact = computed(() => appStore.siteConfig?.contact || {})
const reward = computed(() => appStore.siteConfig?.reward || null)
const contactEmail = computed(() => String(contact.value?.email || '').trim())
const wechatQr = computed(() => String(contact.value?.wechat_qr || '').trim())
const wechatName = computed(() => String(contact.value?.wechat || '').trim())
const qqLink = computed(() => {
  const qq = String(contact.value?.qq || '').trim()
  if (!qq) return ''
  return `https://wpa.qq.com/msgrd?v=3&uin=${encodeURIComponent(qq)}&site=qq&menu=yes`
})

let scrollHandler = null

onMounted(() => {
  show.value = true
  scrollHandler = () => {
    showBackTop.value = window.scrollY > 400
  }
  window.addEventListener('scroll', scrollHandler, { passive: true })
  scrollHandler()
})

onUnmounted(() => {
  if (scrollHandler) {
    window.removeEventListener('scroll', scrollHandler)
  }
})

function scrollToTop() {
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
</script>

<style scoped lang="scss">
.floating-toolbar {
  position: fixed;
  right: 20px;
  bottom: 100px;
  z-index: 99;
  display: flex;
  flex-direction: column;
  gap: 8px;
  opacity: 0;
  transform: translateX(20px);
  transition: all 0.3s ease;

  &.visible {
    opacity: 1;
    transform: translateX(0);
  }
}

.toolbar-item {
  position: relative;
  width: 46px;
  min-height: 46px;
  border-radius: 14px;
  background: color-mix(in srgb, var(--color-bg-card) 92%, #fff 8%);
  border: 1px solid var(--color-border);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  color: var(--color-text-secondary);
  text-decoration: none;
  cursor: pointer;
  transition: 0.22s ease;

  &:hover {
    color: var(--color-primary);
    border-color: color-mix(in srgb, var(--color-primary) 46%, var(--color-border));
    box-shadow: 0 12px 26px rgba(44, 118, 255, 0.14);
    transform: translateY(-2px);
  }
}

.toolbar-label {
  font-size: 9px;
  line-height: 1;
}

.back-top {
  color: #fff;
  border: none;
  background: linear-gradient(180deg, #4da8ff 0%, #2f6bff 100%);

  &:hover {
    color: #fff;
    box-shadow: 0 14px 30px rgba(47, 107, 255, 0.28);
  }
}

.qr-popup {
  position: absolute;
  right: 58px;
  bottom: 0;
  width: 188px;
  padding: 14px;
  border-radius: 18px;
  border: 1px solid var(--color-border);
  background: color-mix(in srgb, var(--color-bg-card) 96%, #fff 4%);
  box-shadow: 0 18px 48px rgba(15, 23, 42, 0.16);
  text-align: center;

  img {
    display: block;
    width: 100%;
    aspect-ratio: 1;
    object-fit: cover;
    border-radius: 12px;
    background: var(--color-bg-muted);
  }

  p {
    margin-top: 10px;
    font-size: 13px;
    color: var(--color-text-secondary);
  }
}

.reward-popup {
  width: 224px;
}

.reward-text {
  margin-bottom: 12px;
  color: var(--color-text);
  font-size: 13px;
  font-weight: 600;
}

.reward-qrs {
  display: flex;
  justify-content: center;
  gap: 12px;
}

.reward-qr-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;

  img {
    width: 92px;
    height: 92px;
  }

  span {
    color: var(--color-text-muted);
    font-size: 11px;
  }
}

.pop-enter-active,
.pop-leave-active {
  transition: all 0.18s ease;
}

.pop-enter-from,
.pop-leave-to {
  opacity: 0;
  transform: translateX(8px) scale(0.96);
}

@media (max-width: 768px) {
  .floating-toolbar {
    right: 12px;
    bottom: 84px;
  }

  .toolbar-item {
    width: 40px;
    min-height: 40px;
    border-radius: 12px;
  }

  .qr-popup {
    right: 50px;
    width: 156px;
    padding: 12px;
  }

  .reward-popup {
    width: 186px;
  }

  .reward-qr-item img {
    width: 72px;
    height: 72px;
  }
}
</style>
