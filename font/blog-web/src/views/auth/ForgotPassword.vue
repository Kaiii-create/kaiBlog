<template>
  <div class="forgot-page">
    <div class="page-container">
      <div class="forgot-container">
        <div class="forgot-card glass-card">
          <template v-if="emailResetEnabled">
            <div class="forgot-header">
              <div class="forgot-logo">
                <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="logo-image" />
                <span v-else class="logo-icon">K</span>
              </div>
              <h2 class="gradient-text">找回密码</h2>
              <p>通过邮箱验证码重置你的登录密码</p>
            </div>

            <el-form
              ref="formRef"
              :model="form"
              :rules="rules"
              class="forgot-form"
              @keyup.enter="handleResetPassword"
            >
              <el-form-item prop="email">
                <el-input
                  v-model="form.email"
                  placeholder="邮箱"
                  :prefix-icon="Message"
                  size="large"
                />
              </el-form-item>

              <el-form-item prop="emailCode">
                <div class="code-row">
                  <el-input
                    v-model="form.emailCode"
                    placeholder="邮箱验证码"
                    :prefix-icon="Key"
                    size="large"
                  />
                  <el-button
                    class="send-code-btn"
                    size="large"
                    :loading="sendingCode"
                    :disabled="sendingCode || countdown > 0"
                    @click="handleSendCode"
                  >
                    {{ sendCodeText }}
                  </el-button>
                </div>
              </el-form-item>

              <el-form-item prop="password">
                <el-input
                  v-model="form.password"
                  type="password"
                  placeholder="新密码"
                  :prefix-icon="Lock"
                  size="large"
                  show-password
                />
              </el-form-item>

              <el-form-item prop="confirmPassword">
                <el-input
                  v-model="form.confirmPassword"
                  type="password"
                  placeholder="确认新密码"
                  :prefix-icon="Lock"
                  size="large"
                  show-password
                />
              </el-form-item>

              <el-form-item>
                <el-button
                  class="gradient-btn"
                  style="width: 100%; padding: 14px 0; font-size: 15px;"
                  :loading="loading"
                  @click="handleResetPassword"
                >
                  重置密码
                </el-button>
              </el-form-item>
            </el-form>

            <div class="forgot-footer">
              想起密码了？
              <router-link to="/login" class="login-link">返回登录</router-link>
            </div>
          </template>

          <template v-else>
            <div class="forgot-header">
              <div class="forgot-logo">
                <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="logo-image" />
                <span v-else class="logo-icon">K</span>
              </div>
              <h2 class="gradient-text">邮箱重置未开启</h2>
              <p>当前站点没有开启邮箱方式，请返回登录页使用其它方式登录。</p>
            </div>

            <router-link to="/login" class="login-link fallback-link">返回登录</router-link>
          </template>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { Key, Lock, Message } from '@element-plus/icons-vue'
import { resolveAssetUrl, userApi } from '../../api'
import { useAppStore } from '../../stores/app'

const router = useRouter()
const appStore = useAppStore()
const formRef = ref(null)
const loading = ref(false)
const sendingCode = ref(false)
const countdown = ref(0)
let countdownTimer = null

const siteName = computed(() => appStore.site.name || 'KaiBlog')
const siteLogo = computed(() => {
  const logo = appStore.site.logo || ''
  return logo ? resolveAssetUrl(logo) : ''
})
const emailResetEnabled = computed(() => (appStore.auth?.email_enabled ?? true) === true)

const form = reactive({
  email: '',
  emailCode: '',
  password: '',
  confirmPassword: '',
})

const sendCodeText = computed(() => {
  if (sendingCode.value) return '发送中...'
  if (countdown.value > 0) return `${countdown.value}s 后重试`
  return '发送验证码'
})

const validatePass = (rule, value, callback) => {
  if (value !== form.password) {
    callback(new Error('两次输入的密码不一致'))
    return
  }
  callback()
}

const rules = {
  email: [
    { required: true, message: '请输入邮箱地址', trigger: 'blur' },
    { type: 'email', message: '请输入正确的邮箱格式', trigger: 'blur' },
  ],
  emailCode: [
    { required: true, message: '请输入邮箱验证码', trigger: 'blur' },
    { len: 6, message: '邮箱验证码为 6 位数字', trigger: 'blur' },
  ],
  password: [
    { required: true, message: '请输入新密码', trigger: 'blur' },
    { min: 6, message: '新密码至少 6 位', trigger: 'blur' },
  ],
  confirmPassword: [
    { required: true, message: '请确认新密码', trigger: 'blur' },
    { validator: validatePass, trigger: 'blur' },
  ],
}

function startCountdown(seconds = 60) {
  countdown.value = seconds
  if (countdownTimer) {
    clearInterval(countdownTimer)
  }

  countdownTimer = window.setInterval(() => {
    countdown.value -= 1
    if (countdown.value <= 0) {
      clearInterval(countdownTimer)
      countdownTimer = null
      countdown.value = 0
    }
  }, 1000)
}

async function handleSendCode() {
  try {
    await formRef.value?.validateField('email')
  } catch {
    return
  }

  sendingCode.value = true
  try {
    const res = await userApi.sendEmailCode({
      email: form.email,
      purpose: 'reset_password',
    })
    startCountdown(res.data?.cooldown_seconds || 60)
    ElMessage.success(res.message || '验证码已发送，请检查邮箱')
  } catch (error) {
    ElMessage.error(error.message || '验证码发送失败')
  } finally {
    sendingCode.value = false
  }
}

async function handleResetPassword() {
  if (!formRef.value) return
  try {
    await formRef.value.validate()
  } catch {
    return
  }

  loading.value = true
  try {
    const res = await userApi.resetPassword({
      email: form.email,
      email_code: form.emailCode,
      password: form.password,
    })
    ElMessage.success(res.message || '密码已重置')
    router.push('/login')
  } catch (error) {
    ElMessage.error(error.message || '密码重置失败')
  } finally {
    loading.value = false
  }
}

onBeforeUnmount(() => {
  if (countdownTimer) {
    clearInterval(countdownTimer)
  }
})
</script>

<style scoped lang="scss">
.forgot-page {
  min-height: calc(100vh - 70px - 200px);
  display: flex;
  align-items: center;
  padding: 40px 0;
}

.forgot-container {
  max-width: 420px;
  margin: 0 auto;
  width: 100%;
}

.forgot-card {
  padding: 40px;
}

.forgot-header {
  text-align: center;
  margin-bottom: 32px;
}

.forgot-logo {
  margin-bottom: 16px;
  width: 48px;
  height: 48px;

  .logo-image {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 12px;
  }

  .logo-icon {
    display: inline-flex;
    width: 48px;
    height: 48px;
    background: var(--gradient-primary);
    border-radius: 12px;
    color: #fff;
    font-size: 22px;
    font-weight: 800;
    align-items: center;
    justify-content: center;
  }
}

.forgot-header h2 {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 8px;
}

.forgot-header p {
  font-size: 14px;
  color: var(--color-text-secondary);
}

.forgot-form {
  width: 100%;

  :deep(.el-input__wrapper) {
    background: var(--input-bg);
    border: 1px solid var(--color-border);
    border-radius: 10px;
    box-shadow: none !important;
    padding: 0 38px 0 16px;
    height: 48px;
    box-sizing: border-box;
    width: 100%;

    &:hover {
      border-color: var(--color-border-hover);
    }

    &.is-focus {
      border-color: var(--color-primary);
      box-shadow: none !important;
    }
  }

  :deep(.el-input__inner) {
    color: var(--color-text);
    height: 46px;

    &::placeholder {
      color: var(--color-text-muted);
    }
  }

  :deep(.el-input__prefix-inner) .el-icon,
  :deep(.el-input__suffix-inner) .el-icon {
    color: var(--color-text-muted);
  }

  :deep(.el-form-item) {
    margin-bottom: 22px;
    width: 100%;
  }

  :deep(.el-form-item__content) {
    width: 100%;
  }
}

.code-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 132px;
  gap: 12px;
  width: 100%;
}

.send-code-btn {
  height: 48px;
  border-radius: 10px;
}

.forgot-footer {
  text-align: center;
  font-size: 14px;
  color: var(--color-text-secondary);
  margin-top: 8px;
}

.login-link {
  color: var(--color-primary-light);
  font-weight: 500;

  &:hover {
    color: var(--color-primary);
  }
}

.fallback-link {
  display: block;
  text-align: center;
}

@media (max-width: 768px) {
  .forgot-page {
    padding: 24px 0;
  }

  .forgot-card {
    padding: 28px 20px;
  }

  .forgot-header h2 {
    font-size: 1.3rem;
  }

  .code-row {
    grid-template-columns: 1fr;
  }
}
</style>
