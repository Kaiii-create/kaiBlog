<template>
  <div class="login-page">
    <div class="login-background">
      <div class="grid-mask" />
      <div class="glow glow-a" />
      <div class="glow glow-b" />
      <div class="glow glow-c" />
    </div>

    <div class="login-shell">
      <section class="login-card">
        <div class="login-card__head">
          <div>
            <h2>后台登录</h2>
            <p>KaiBlog 管理后台</p>
          </div>
        </div>

        <el-form
          ref="formRef"
          :model="form"
          :rules="rules"
          class="login-form"
          @keyup.enter="handleLogin"
        >
          <el-form-item prop="username">
            <el-input
              v-model="form.username"
              placeholder="请输入账号"
              size="large"
              :prefix-icon="User"
              clearable
            />
          </el-form-item>

          <el-form-item prop="password">
            <el-input
              v-model="form.password"
              type="password"
              placeholder="请输入密码"
              size="large"
              :prefix-icon="Lock"
              show-password
            />
          </el-form-item>

          <el-form-item prop="captcha">
            <div class="captcha-row">
              <el-input
                v-model="form.captcha"
                placeholder="请输入验证码"
                size="large"
                :prefix-icon="Key"
                clearable
              />
              <img
                v-if="captchaImage"
                :src="captchaImage"
                class="captcha-img"
                title="点击刷新验证码"
                @click="refreshCaptcha"
              />
              <button v-else type="button" class="captcha-placeholder" @click="refreshCaptcha">
                重新加载
              </button>
            </div>
          </el-form-item>

          <el-button
            type="primary"
            size="large"
            class="login-btn"
            :loading="loading"
            @click="handleLogin"
          >
            {{ loading ? '登录中...' : '进入后台' }}
          </el-button>
        </el-form>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAdminStore } from '../../stores/admin'
import { adminApi } from '../../api'
import { User, Lock, Key } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'

const router = useRouter()
const adminStore = useAdminStore()

const formRef = ref(null)
const loading = ref(false)
const captchaKey = ref('')
const captchaImage = ref('')
const form = reactive({
  username: '',
  password: '',
  captcha: '',
})

const rules = {
  username: [{ required: true, message: '请输入账号', trigger: 'blur' }],
  password: [{ required: true, message: '请输入密码', trigger: 'blur' }],
  captcha: [{ required: true, message: '请输入验证码', trigger: 'blur' }],
}

async function refreshCaptcha() {
  try {
    const res = await adminApi.getCaptcha()
    if (res.code === 0) {
      captchaKey.value = res.data.key
      captchaImage.value = res.data.image
    }
  } catch (error) {
    ElMessage.error('获取验证码失败')
  }
}

async function handleLogin() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  loading.value = true
  try {
    const res = await adminApi.login({
      username: form.username,
      password: form.password,
      captcha_key: captchaKey.value,
      captcha: form.captcha,
    })

    if (res.code !== 0) {
      throw new Error(res.message || '登录失败')
    }

    adminStore.setToken(res.data.token)
    adminStore.setAdminInfo(res.data.admin || res.data)

    const profileRes = await adminApi.getProfile()
    if (profileRes.code === 0) {
      adminStore.setProfile(profileRes.data)
    }

    ElMessage.success('登录成功')
    router.push('/dashboard')
  } catch (error) {
    ElMessage.error(error?.message || '登录失败，请重试')
    form.captcha = ''
    refreshCaptcha()
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  refreshCaptcha()
})
</script>

<style scoped lang="scss">
.login-page {
  position: relative;
  min-height: 100vh;
  overflow: hidden;
  background:
    radial-gradient(circle at top left, rgba(96, 165, 250, 0.18), transparent 28%),
    radial-gradient(circle at bottom right, rgba(125, 211, 252, 0.16), transparent 26%),
    linear-gradient(135deg, #f4f8ff 0%, #e9f3ff 42%, #f8fbff 100%);
  color: #1e293b;
}

.login-background {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.grid-mask {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(96, 165, 250, 0.06) 1px, transparent 1px),
    linear-gradient(90deg, rgba(96, 165, 250, 0.06) 1px, transparent 1px);
  background-size: 36px 36px;
  mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 0.5), transparent 82%);
}

.glow {
  position: absolute;
  border-radius: 999px;
  filter: blur(90px);
  opacity: 0.9;
}

.glow-a {
  width: 260px;
  height: 260px;
  top: 8%;
  left: 10%;
  background: rgba(96, 165, 250, 0.18);
}

.glow-b {
  width: 220px;
  height: 220px;
  right: 12%;
  top: 16%;
  background: rgba(34, 211, 238, 0.16);
}

.glow-c {
  width: 240px;
  height: 240px;
  left: 40%;
  bottom: 10%;
  background: rgba(59, 130, 246, 0.12);
}

.login-shell {
  position: relative;
  z-index: 1;
  min-height: 100vh;
  width: min(460px, calc(100% - 32px));
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: center;
}

.login-card {
  width: 100%;
  padding: 34px 30px 30px;
  border: 1px solid rgba(148, 163, 184, 0.22);
  border-radius: 32px;
  background: rgba(255, 255, 255, 0.9);
  box-shadow: 0 26px 80px rgba(72, 125, 214, 0.18);
  backdrop-filter: blur(18px);
}

.login-card__head {
  display: block;
  margin-bottom: 24px;
  text-align: center;
}

.login-card__head h2 {
  margin: 0 0 6px;
  font-size: 32px;
  font-weight: 800;
  letter-spacing: -0.03em;
  color: #1e293b;
}

.login-card__head p {
  margin: 0;
  font-size: 14px;
  color: #64748b;
}

.login-form :deep(.el-form-item) {
  margin-bottom: 18px;
}

.login-form :deep(.el-input__wrapper) {
  min-height: 52px;
  padding: 0 14px;
  background: #f8fbff;
  border: 1px solid #dbe7ff;
  border-radius: 18px;
  box-shadow: none;
}

.login-form :deep(.el-input__wrapper:hover) {
  border-color: #93c5fd;
  background: #ffffff;
}

.login-form :deep(.el-input__wrapper.is-focus) {
  border-color: #60a5fa;
  box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.14);
  background: #ffffff;
}

.login-form :deep(.el-input__inner) {
  color: #1e293b;
}

.login-form :deep(.el-input__inner::placeholder) {
  color: #94a3b8;
}

.login-form :deep(.el-input__prefix-inner) {
  color: #94a3b8;
}

.captcha-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 120px;
  gap: 12px;
  width: 100%;
}

.captcha-img,
.captcha-placeholder {
  width: 120px;
  height: 50px;
  border-radius: 18px;
  border: 1px solid #dbe7ff;
  background: #f8fbff;
}

.captcha-img {
  object-fit: cover;
  cursor: pointer;
}

.captcha-placeholder {
  color: #3b82f6;
  cursor: pointer;
}

.login-btn {
  width: 100%;
  height: 52px;
  margin-top: 6px;
  border: none;
  border-radius: 18px;
  background: linear-gradient(135deg, #3b82f6, #38bdf8);
  font-size: 16px;
  font-weight: 600;
  box-shadow: 0 16px 32px rgba(59, 130, 246, 0.24);
}

.login-btn:hover {
  transform: translateY(-1px);
}

@media (max-width: 980px) {
  .login-shell {
    width: min(460px, calc(100% - 32px));
  }
}

@media (max-width: 640px) {
  .login-card {
    padding: 24px 20px;
  }

  .login-copy h1 {
    font-size: 42px;
  }

  .captcha-row {
    grid-template-columns: 1fr;
  }

  .captcha-img,
  .captcha-placeholder {
    width: 100%;
  }
}
</style>
