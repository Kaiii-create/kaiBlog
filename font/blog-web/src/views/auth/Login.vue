<template>
  <div class="login-page">
    <div class="page-container">
      <div class="login-container">
        <div class="login-card glass-card">
          <template v-if="!wxLoginMode">
            <div class="login-header">
              <div class="login-logo">
                <img v-if="siteLogo" :src="siteLogo" :alt="siteName" class="logo-image" />
                <span v-else class="logo-icon">K</span>
              </div>
              <h2 class="gradient-text">账号登录</h2>
              <p>使用管理员账号或邮箱验证码进入 KaiBlog。</p>
            </div>

            <div v-if="loginModeOptions.length > 1" class="login-mode-switch">
              <button
                v-for="option in loginModeOptions"
                :key="option.value"
                type="button"
                class="mode-pill"
                :class="{ active: loginMode === option.value }"
                @click="switchMode(option.value)"
              >
                {{ option.label }}
              </button>
            </div>

            <el-form ref="formRef" :model="form" :rules="activeRules" class="login-form" @keyup.enter="handleSubmit">
              <template v-if="loginMode === 'password'">
                <el-form-item prop="username">
                  <el-input v-model="form.username" placeholder="用户名 / 邮箱" :prefix-icon="User" size="large" />
                </el-form-item>
                <el-form-item prop="password">
                  <el-input v-model="form.password" type="password" placeholder="请输入密码" :prefix-icon="Lock" size="large" show-password />
                </el-form-item>
              </template>

              <template v-else>
                <el-form-item prop="email">
                  <el-input v-model="form.email" placeholder="请输入邮箱" :prefix-icon="Message" size="large" />
                </el-form-item>
                <el-form-item prop="emailCode">
                  <div class="code-row">
                    <el-input v-model="form.emailCode" placeholder="请输入验证码" :prefix-icon="Key" size="large" />
                    <el-button class="send-code-btn" size="large" :loading="sendingCode" :disabled="sendingCode || countdown > 0" @click="handleSendLoginCode">
                      {{ sendCodeText }}
                    </el-button>
                  </div>
                </el-form-item>
              </template>

              <el-form-item prop="captcha">
                <div class="captcha-row">
                  <el-input v-model="form.captcha" placeholder="请输入图形验证码" :prefix-icon="Key" size="large" maxlength="6" />
                  <button class="captcha-image" type="button" :disabled="captchaLoading" @click="fetchCaptcha">
                    <img v-if="captchaImage" :src="captchaImage" alt="图形验证码" />
                    <span v-else>{{ captchaLoading ? '加载中...' : '获取验证码' }}</span>
                  </button>
                </div>
              </el-form-item>

              <div v-if="showForgotPassword" class="login-actions">
                <router-link to="/forgot-password" class="forgot-link">忘记密码？</router-link>
              </div>

              <el-form-item>
                <el-button class="gradient-btn submit-btn" :loading="loading" @click="handleSubmit">
                  {{ submitLabel }}
                </el-button>
              </el-form-item>
            </el-form>

            <template v-if="showWechatLogin">
              <div class="divider"><span>或</span></div>
              <el-button class="wechat-login-btn" :loading="wxLoading" @click="startWxLogin">
                <el-icon :size="18" style="margin-right: 8px"><Promotion /></el-icon>
                微信扫码登录
              </el-button>
            </template>

            <div class="login-footer">
              <template v-if="showRegisterEntry">
                还没有账号？
                <router-link to="/register" class="register-link">立即注册</router-link>
              </template>
              <template v-else>
                当前站点暂未开放公开注册
              </template>
            </div>
          </template>

          <template v-else>
            <div class="login-header">
              <div class="login-logo wechat">
                <el-icon :size="28"><Promotion /></el-icon>
              </div>
              <h2 class="gradient-text">微信扫码登录</h2>
              <p>{{ wxLoginStatus.tip }}</p>
            </div>

            <div v-if="wxLoginStatus.qr_url" class="qr-code-container">
              <img :src="wxLoginStatus.qr_url" alt="微信扫码登录二维码" class="qr-code-image" />
            </div>
            <div v-else class="dynamic-code-container">
              <div class="dynamic-code">{{ wxLoginStatus.key }}</div>
              <p class="dynamic-code-tip">请在微信公众号中发送这串动态码完成登录。</p>
            </div>

            <div class="login-status" :class="wxLoginStatus.status">
              <el-icon v-if="wxLoginStatus.status === 'pending'" class="is-loading"><Loading /></el-icon>
              <el-icon v-else-if="wxLoginStatus.status === 'confirmed'" color="#67c23a"><CircleCheckFilled /></el-icon>
              <el-icon v-else-if="wxLoginStatus.status === 'expired'" color="#f56c6c"><CircleCloseFilled /></el-icon>
              <span>{{ wxStatusText }}</span>
            </div>

            <el-button class="back-btn" @click="cancelWxLogin">返回其他登录方式</el-button>
          </template>
        </div>
      </div>
    </div>

    <el-dialog v-model="bindDialogVisible" title="绑定手机号" width="420px" append-to-body>
      <p class="bind-tip">为了避免第三方登录生成多个账号，首次扫码登录前需要先绑定手机号。</p>
      <el-form ref="bindFormRef" :model="bindForm" :rules="bindRules" label-position="top">
        <el-form-item label="手机号" prop="mobile">
          <el-input v-model="bindForm.mobile" maxlength="11" placeholder="请输入手机号" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="cancelBindDialog">取消</el-button>
        <el-button type="primary" :loading="bindSubmitting" @click="submitBindMobile">绑定并登录</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { CircleCheckFilled, CircleCloseFilled, Key, Loading, Lock, Message, Promotion, User } from '@element-plus/icons-vue'
import { resolveAssetUrl, userApi, webApi } from '../../api'
import { useAppStore } from '../../stores/app'
import { useUserStore } from '../../stores/user'

const router = useRouter()
const route = useRoute()
const appStore = useAppStore()
const userStore = useUserStore()

const formRef = ref(null)
const bindFormRef = ref(null)
const loading = ref(false)
const wxLoading = ref(false)
const sendingCode = ref(false)
const captchaLoading = ref(false)
const countdown = ref(0)
const wxLoginMode = ref(false)
const bindDialogVisible = ref(false)
const bindSubmitting = ref(false)
const loginMode = ref('password')
let countdownTimer = null

const form = reactive({
  username: '',
  password: '',
  email: '',
  emailCode: '',
  captcha: '',
  captcha_key: '',
})

const captchaImage = ref('')

const wxLoginStatus = reactive({
  key: '',
  qr_url: '',
  status: '',
  tip: '',
  checkInterval: null,
})

const bindForm = reactive({
  bindToken: '',
  mobile: '',
})

const authConfig = computed(() => appStore.auth || {})
const showPasswordLogin = computed(() => true)
const showEmailLogin = computed(() => authConfig.value.email_enabled !== false)
const showWechatLogin = computed(() => authConfig.value.wechat_enabled === true)
const showRegisterEntry = computed(() => authConfig.value.email_enabled !== false)
const showForgotPassword = computed(() => showEmailLogin.value)

const loginModeOptions = computed(() => {
  const options = []
  if (showPasswordLogin.value) options.push({ value: 'password', label: '密码登录' })
  if (showEmailLogin.value) options.push({ value: 'email', label: '邮箱验证码' })
  return options
})

const siteName = computed(() => appStore.site.name || 'KaiBlog')
const siteLogo = computed(() => {
  const logo = appStore.site.logo || ''
  return logo ? resolveAssetUrl(logo) : ''
})

const wxStatusText = computed(() => {
  switch (wxLoginStatus.status) {
    case 'pending': return '等待扫码确认...'
    case 'confirmed': return '登录确认中...'
    case 'expired': return '二维码已过期，请重新获取'
    default: return ''
  }
})

const submitLabel = computed(() => (loginMode.value === 'email' ? '邮箱验证码登录' : '登录'))
const sendCodeText = computed(() => {
  if (sendingCode.value) return '发送中...'
  if (countdown.value > 0) return `${countdown.value}s 后重试`
  return '发送验证码'
})

const passwordRules = {
  username: [{ required: true, message: '请输入用户名或邮箱', trigger: 'blur' }],
  password: [{ required: true, message: '请输入密码', trigger: 'blur' }],
  captcha: [{ required: true, message: '请输入图形验证码', trigger: 'blur' }],
}

const emailRules = {
  email: [
    { required: true, message: '请输入邮箱', trigger: 'blur' },
    { type: 'email', message: '邮箱格式不正确', trigger: 'blur' },
  ],
  emailCode: [{ required: true, message: '请输入邮箱验证码', trigger: 'blur' }],
  captcha: [{ required: true, message: '请输入图形验证码', trigger: 'blur' }],
}

const bindRules = {
  mobile: [
    { required: true, message: '请输入手机号', trigger: 'blur' },
    { pattern: /^1\d{10}$/, message: '手机号格式不正确', trigger: 'blur' },
  ],
}

const activeRules = computed(() => (loginMode.value === 'email' ? emailRules : passwordRules))

watch(loginModeOptions, (options) => {
  const first = options[0]?.value || 'password'
  if (!options.some((item) => item.value === loginMode.value)) {
    loginMode.value = first
  }
}, { immediate: true })

onMounted(() => {
  fetchCaptcha()
})

onBeforeUnmount(() => {
  if (countdownTimer) window.clearInterval(countdownTimer)
  if (wxLoginStatus.checkInterval) window.clearInterval(wxLoginStatus.checkInterval)
})

function setUserSession(payload = {}) {
  const user = payload.user || payload
  userStore.setToken(payload.token || '')
  userStore.setUserInfo({
    id: user.id,
    username: user.username,
    nickname: user.nickname,
    email: user.email,
    mobile: user.mobile || '',
    avatar: user.avatar || '',
    bio: user.bio || '',
    last_login_at: user.last_login_at || '',
    last_login_ip: user.last_login_ip || '',
  })
}

function getRedirectPath() {
  const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : ''
  return redirect || '/'
}

async function finishLogin(payload) {
  setUserSession(payload)
  await router.replace(getRedirectPath())
}

function switchMode(mode) {
  loginMode.value = mode
  form.captcha = ''
  form.emailCode = ''
  formRef.value?.clearValidate?.()
}

async function fetchCaptcha() {
  captchaLoading.value = true
  try {
    const res = await webApi.getCaptcha()
    captchaImage.value = res.data?.image || ''
    form.captcha_key = res.data?.key || ''
  } catch (error) {
    ElMessage.error(error?.message || '获取验证码失败')
  } finally {
    captchaLoading.value = false
  }
}

function startCountdown(seconds = 60) {
  countdown.value = seconds
  if (countdownTimer) window.clearInterval(countdownTimer)
  countdownTimer = window.setInterval(() => {
    countdown.value -= 1
    if (countdown.value <= 0) {
      window.clearInterval(countdownTimer)
      countdownTimer = null
      countdown.value = 0
    }
  }, 1000)
}

async function handleSendLoginCode() {
  try {
    await formRef.value?.validateField('email')
  } catch {
    return
  }

  sendingCode.value = true
  try {
    const res = await userApi.sendEmailCode({ email: form.email, purpose: 'login' })
    startCountdown(res.data?.cooldown_seconds || 60)
    ElMessage.success(res.message || '邮箱验证码已发送')
  } catch (error) {
    ElMessage.error(error?.message || '发送验证码失败')
  } finally {
    sendingCode.value = false
  }
}

async function handleSubmit() {
  try {
    await formRef.value?.validate()
  } catch {
    return
  }

  loading.value = true
  try {
    const payload = {
      captcha: form.captcha,
      captcha_key: form.captcha_key,
    }

    const res = loginMode.value === 'email'
      ? await userApi.emailLogin({
        ...payload,
        email: form.email,
        email_code: form.emailCode,
      })
      : await userApi.login({
        ...payload,
        username: form.username,
        password: form.password,
      })

    ElMessage.success(res.message || '登录成功')
    await finishLogin(res.data)
  } catch (error) {
    ElMessage.error(error?.message || '登录失败')
    await fetchCaptcha()
  } finally {
    loading.value = false
  }
}

async function startWxLogin() {
  wxLoading.value = true
  try {
    const res = await webApi.wxLogin()
    wxLoginMode.value = true
    wxLoginStatus.key = res.data?.key || ''
    wxLoginStatus.qr_url = res.data?.qr_url || ''
    wxLoginStatus.status = 'pending'
    wxLoginStatus.tip = res.data?.tip || '请使用微信扫码确认登录'
    startWxPolling()
  } catch (error) {
    ElMessage.error(error?.message || '获取微信登录二维码失败')
  } finally {
    wxLoading.value = false
  }
}

function startWxPolling() {
  if (wxLoginStatus.checkInterval) window.clearInterval(wxLoginStatus.checkInterval)
  wxLoginStatus.checkInterval = window.setInterval(checkWxLoginStatus, 2000)
}

async function checkWxLoginStatus() {
  if (!wxLoginStatus.key) return
  try {
    const res = await webApi.wxCheck({ key: wxLoginStatus.key })
    const status = res.data?.status
    wxLoginStatus.status = status || 'pending'

    if (status === 'bind_required') {
      if (wxLoginStatus.checkInterval) {
        window.clearInterval(wxLoginStatus.checkInterval)
        wxLoginStatus.checkInterval = null
      }
      bindForm.bindToken = res.data?.bind_token || wxLoginStatus.key
      bindForm.mobile = res.data?.user?.mobile || ''
      bindDialogVisible.value = true
      wxLoginStatus.tip = '请先绑定手机号后再完成登录'
      return
    }

    if (status === 'confirmed' && res.data?.token) {
      if (wxLoginStatus.checkInterval) {
        window.clearInterval(wxLoginStatus.checkInterval)
        wxLoginStatus.checkInterval = null
      }
      ElMessage.success(res.message || '登录成功')
      await finishLogin(res.data)
    }
  } catch (error) {
    if (error?.code === 410) {
      wxLoginStatus.status = 'expired'
      wxLoginStatus.tip = error.message || '二维码已过期，请重新获取'
      return
    }
  }
}

function cancelWxLogin() {
  wxLoginMode.value = false
  wxLoginStatus.key = ''
  wxLoginStatus.qr_url = ''
  wxLoginStatus.status = ''
  wxLoginStatus.tip = ''
  if (wxLoginStatus.checkInterval) {
    window.clearInterval(wxLoginStatus.checkInterval)
    wxLoginStatus.checkInterval = null
  }
}

function cancelBindDialog() {
  bindDialogVisible.value = false
  cancelWxLogin()
}

async function submitBindMobile() {
  try {
    await bindFormRef.value?.validate()
  } catch {
    return
  }

  bindSubmitting.value = true
  try {
    const res = await userApi.bindMobile({
      bind_token: bindForm.bindToken,
      mobile: bindForm.mobile,
    })
    bindDialogVisible.value = false
    ElMessage.success(res.message || '绑定成功')
    await finishLogin(res.data)
  } catch (error) {
    ElMessage.error(error?.message || '绑定手机号失败')
  } finally {
    bindSubmitting.value = false
  }
}
</script>

<style scoped lang="scss">
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px 20px;
}

.page-container {
  width: 100%;
  display: flex;
  justify-content: center;
}

.login-container {
  width: min(100%, 460px);
}

.login-card {
  padding: 32px;
  border-radius: 28px;
}

.login-header {
  text-align: center;
  margin-bottom: 24px;
}

.login-logo {
  width: 72px;
  height: 72px;
  border-radius: 22px;
  margin: 0 auto 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, rgba(64, 158, 255, 0.25), rgba(64, 158, 255, 0.1));
  border: 1px solid rgba(110, 176, 255, 0.32);
}

.login-logo.wechat {
  color: #67c23a;
}

.logo-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: inherit;
}

.logo-icon {
  font-size: 32px;
  font-weight: 700;
  color: #fff;
}

.login-header h2 {
  margin: 0 0 10px;
  font-size: 32px;
}

.login-header p {
  margin: 0;
  color: var(--color-text-secondary);
}

.login-mode-switch {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
}

.mode-pill {
  flex: 1;
  height: 42px;
  border-radius: 999px;
  border: 1px solid rgba(95, 139, 255, 0.24);
  background: rgba(255, 255, 255, 0.03);
  color: var(--color-text-secondary);
  cursor: pointer;
  transition: all 0.22s ease;
}

.mode-pill.active {
  background: linear-gradient(135deg, rgba(52, 116, 255, 0.95), rgba(67, 177, 255, 0.92));
  color: #fff;
  border-color: transparent;
}

.code-row,
.captcha-row {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 12px;
  width: 100%;
}

.send-code-btn {
  min-width: 124px;
}

.captcha-image {
  width: 140px;
  height: 40px;
  border-radius: 12px;
  border: 1px solid rgba(95, 139, 255, 0.22);
  overflow: hidden;
  background: rgba(255, 255, 255, 0.04);
  color: var(--color-text-secondary);
  cursor: pointer;
}

.captcha-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.login-actions {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 16px;
}

.forgot-link,
.register-link {
  color: var(--color-primary);
}

.submit-btn,
.wechat-login-btn,
.back-btn {
  width: 100%;
}

.divider {
  position: relative;
  margin: 20px 0;
  text-align: center;
}

.divider::before {
  content: '';
  position: absolute;
  inset: 50% 0 auto;
  height: 1px;
  background: rgba(125, 163, 255, 0.18);
}

.divider span {
  position: relative;
  padding: 0 12px;
  background: var(--color-bg-card);
  color: var(--color-text-tertiary);
}

.login-footer {
  margin-top: 18px;
  text-align: center;
  color: var(--color-text-secondary);
}

.qr-code-container,
.dynamic-code-container {
  padding: 20px;
  border-radius: 22px;
  border: 1px solid rgba(95, 139, 255, 0.18);
  background: rgba(255, 255, 255, 0.03);
  text-align: center;
}

.qr-code-image {
  width: min(100%, 260px);
  border-radius: 16px;
}

.dynamic-code {
  font-size: 24px;
  letter-spacing: 0.12em;
  font-weight: 700;
}

.dynamic-code-tip {
  margin: 12px 0 0;
  color: var(--color-text-secondary);
}

.login-status {
  margin: 18px 0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  color: var(--color-text-secondary);
}

.bind-tip {
  margin: 0 0 16px;
  color: var(--color-text-secondary);
}

@media (max-width: 768px) {
  .login-card {
    padding: 24px;
    border-radius: 22px;
  }

  .code-row,
  .captcha-row {
    grid-template-columns: 1fr;
  }

  .send-code-btn,
  .captcha-image {
    width: 100%;
  }
}
</style>
