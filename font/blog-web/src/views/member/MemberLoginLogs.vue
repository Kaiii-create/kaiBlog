<template>
  <div class="member-login-logs-page">
    <div class="login-log-card glass-card">
      <div class="section-head">
        <div>
          <h2 class="page-section-title gradient-text">登录记录</h2>
          <p class="section-desc">展示最近的登录记录，包括方式、IP 和设备信息。</p>
        </div>
        <el-button text @click="loadLoginLogs">刷新</el-button>
      </div>

      <div v-if="loading" class="loading-block">
        <el-skeleton animated :count="4" />
      </div>

      <template v-else>
        <div v-if="loginLogs.length" class="login-log-list">
          <div v-for="log in loginLogs" :key="log.id" class="login-log-item">
            <div>
              <div class="log-title">{{ mapLoginType(log.login_type) }} · {{ Number(log.status) === 1 ? '成功' : '失败' }}</div>
              <div class="log-desc">{{ log.ip || '未知 IP' }} · {{ log.user_agent || '未知设备' }}</div>
            </div>
            <div class="log-time">{{ log.created_at || log.create_time || '-' }}</div>
          </div>
        </div>
        <el-empty v-else description="暂无登录记录" />
      </template>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { userApi } from '../../api'

const loading = ref(true)
const loginLogs = ref([])

onMounted(() => {
  loadLoginLogs()
})

async function loadLoginLogs() {
  loading.value = true
  try {
    const res = await userApi.getLoginLogs({ page: 1, page_size: 20 })
    loginLogs.value = res.data?.list || []
  } catch (error) {
    loginLogs.value = []
    ElMessage.error(error?.message || '获取登录记录失败')
  } finally {
    loading.value = false
  }
}

function mapLoginType(type) {
  const map = {
    password: '账号密码登录',
    email: '邮箱验证码登录',
    wechat: '微信扫码登录',
  }
  return map[type] || '其他方式登录'
}
</script>

<style scoped lang="scss">
.member-login-logs-page {
  min-height: 100%;
}

.login-log-card {
  padding: 32px;
}

.section-head {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
}

.section-desc {
  margin: -4px 0 0;
  color: var(--color-text-secondary);
}

.loading-block {
  margin-top: 20px;
}

.login-log-list {
  margin-top: 20px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.login-log-item {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  padding: 16px 18px;
  border-radius: 18px;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(118, 160, 255, 0.12);
}

.log-title {
  font-weight: 600;
  margin-bottom: 4px;
}

.log-desc {
  color: var(--color-text-secondary);
}

.log-time {
  color: var(--color-text-tertiary);
  white-space: nowrap;
}

@media (max-width: 768px) {
  .login-log-card {
    padding: 22px;
  }

  .section-head,
  .login-log-item {
    flex-direction: column;
  }

  .log-time {
    white-space: normal;
  }
}
</style>
