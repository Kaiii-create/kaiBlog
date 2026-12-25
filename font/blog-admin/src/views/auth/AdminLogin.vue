<template>
  <div class="login-page">
    <div class="login-grid-bg" />

    <div class="login-shell">
      <section class="login-card">
        <div class="login-brand">
          <div class="brand-badge">K</div>
          <div>
            <h1>KaiBlog 管理后台</h1>
            <p>内容运营与系统管理工作台</p>
          </div>
        </div>

        <el-form
          ref="formRef"
          :model="form"
          :rules="rules"
          label-position="top"
          class="login-form"
          @submit.prevent="handleLogin"
        >
          <el-form-item label="管理员账号" prop="username">
            <el-input
              v-model="form.username"
              placeholder="请输入账号"
              size="large"
              autocomplete="username"
              :prefix-icon="User"
              clearable
            />
          </el-form-item>

          <el-form-item label="登录密码" prop="password">
            <el-input
              v-model="form.password"
              type="password"
              placeholder="请输入密码"
              size="large"
              autocomplete="current-password"
              :prefix-icon="Lock"
              show-password
            />
          </el-form-item>

          <el-form-item label="图形验证码" prop="captcha">
            <div class="captcha-row">
              <el-input
                v-model="form.captcha"
                placeholder="请输入验证码"
                size="large"
                autocomplete="off"
                :prefix-icon="Key"
                clearable
              />
              <img
                v-if="captchaImage"
                :src="captchaImage"
                alt="点击刷新验证码"
                class="captcha-img"
                title="点击刷新验证码"
                @click="refreshCaptcha"
              />
              <button v-else type="button" class="captcha-placeholder" @click="refreshCaptcha">
                刷新
              </button>
            </div>
          </el-form-item>

          <el-button
            type="primary"
            native-type="submit"
            size="large"
            class="login-btn"
            :loading="loading"
          >
            {{ loading ? '登录中...' : '登录后台' }}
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
  if (loading.value) return
  loading.value = true

  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) {
    loading.value = false
    return
  }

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
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--color-bg);
  color: var(--color-text);
  overflow: hidden;
}

.login-grid-bg {
  position: absolute;
  inset: 0;
  pointer-events: none;
  background-image:
    linear-gradient(rgba(37, 99, 235, 0.045) 1px, transparent 1px),
    linear-gradient(90deg, rgba(37, 99, 235, 0.045) 1px, transparent 1px);
  background-size: 32px 32px;
  mask-image: radial-gradient(circle at center, rgba(0, 0, 0, 0.7), transparent 76%);
}

.login-shell {
  position: relative;
  z-index: 1;
  width: min(420px, calc(100% - 32px));
}

.login-card {
  width: 100%;
  padding: 32px 28px 28px;
  border: 1px solid var(--shell-border);
  border-radius: 16px;
  background: var(--color-bg-card);
  box-shadow: var(--shadow-dropdown);
}

.login-brand {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 24px;
  padding-bottom: 18px;
  border-bottom: 1px solid var(--color-border-light);

  h1 {
    margin: 0 0 2px;
    font-size: 20px;
    font-weight: 700;
    color: var(--color-text);
  }

  p {
    margin: 0;
    font-size: 13px;
    color: var(--color-text-secondary);
  }
}

.brand-badge {
  width: 42px;
  height: 42px;
  border-radius: 11px;
  background: var(--gradient-primary);
  color: #ffffff;
  font-size: 18px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 6px 16px rgba(37, 99, 235, 0.25);
}

.login-form :deep(.el-form-item) {
  margin-bottom: 16px;
}

.login-form :deep(.el-form-item__label) {
  padding-bottom: 5px;
  font-size: 13px;
}

.captcha-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 118px;
  gap: 10px;
  width: 100%;
}

.captcha-img,
.captcha-placeholder {
  width: 118px;
  height: 40px;
  border-radius: 8px;
  border: 1px solid var(--color-border);
  background: var(--color-bg-soft);
}

.captcha-img {
  object-fit: cover;
  cursor: pointer;
}

.captcha-placeholder {
  color: var(--color-primary);
  font-size: 13px;
  cursor: pointer;
}

.login-btn {
  width: 100%;
  height: 42px;
  margin-top: 8px;
  font-size: 15px;
  font-weight: 600;
}
</style>
