<template>
  <div class="member-profile-page">
    <div class="profile-card glass-card">
      <h2 class="page-section-title gradient-text">个人资料</h2>

      <template v-if="loadingProfile">
        <el-skeleton animated :count="4" style="margin-top: 20px">
          <div style="display: flex; gap: 20px; margin-bottom: 30px">
            <el-skeleton-item variant="circle" style="width: 80px; height: 80px" />
            <div style="flex: 1">
              <el-skeleton-item variant="p" style="width: 40%" />
              <el-skeleton-item variant="text" style="margin-top: 10px" />
            </div>
          </div>
          <el-skeleton-item v-for="n in 3" :key="n" variant="p" style="width: 60%; margin-bottom: 12px" />
        </el-skeleton>
      </template>

      <template v-else>
        <div class="avatar-section">
          <div class="avatar-wrapper" @click="triggerFileInput">
            <el-avatar :size="80" :icon="UserFilled" :src="avatarPreview" />
            <div class="avatar-overlay">
              <el-icon><Camera /></el-icon>
              <span>更换头像</span>
            </div>
          </div>
          <input ref="fileInputRef" type="file" accept="image/*" style="display: none" @change="handleFileChange" />

          <div class="avatar-info">
            <h3>{{ form.nickname || '未设置昵称' }}</h3>
            <p>{{ form.email || '未绑定邮箱' }}</p>
            <div class="meta-grid">
              <div class="meta-item">
                <span class="meta-label">上次登录时间</span>
                <span>{{ profileMeta.lastLoginAt || '暂无记录' }}</span>
              </div>
              <div class="meta-item">
                <span class="meta-label">上次登录 IP</span>
                <span>{{ profileMeta.lastLoginIp || '暂无记录' }}</span>
              </div>
            </div>
          </div>
        </div>

        <el-form ref="formRef" :model="form" :rules="rules" label-position="top" class="profile-form">
          <el-form-item label="昵称" prop="nickname">
            <el-input v-model="form.nickname" placeholder="请输入昵称" size="large" />
          </el-form-item>

          <el-form-item label="邮箱" prop="email">
            <el-input v-model="form.email" placeholder="请输入邮箱" size="large" />
          </el-form-item>

          <el-form-item label="手机号" prop="mobile">
            <el-input v-model="form.mobile" placeholder="请输入手机号" size="large" />
          </el-form-item>

          <el-form-item label="个人简介" prop="bio">
            <el-input
              v-model="form.bio"
              type="textarea"
              :rows="4"
              placeholder="介绍一下你自己..."
              maxlength="200"
              show-word-limit
            />
          </el-form-item>

          <el-form-item>
            <el-button class="gradient-btn" :loading="saving" @click="handleSave">保存修改</el-button>
          </el-form-item>
        </el-form>
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { Camera, UserFilled } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { resolveAssetUrl, userApi } from '../../api'
import { useUserStore } from '../../stores/user'

const userStore = useUserStore()
const formRef = ref(null)
const fileInputRef = ref(null)
const saving = ref(false)
const loadingProfile = ref(true)

const form = reactive({
  nickname: '',
  email: '',
  mobile: '',
  bio: '',
  avatar: '',
})

const profileMeta = reactive({
  lastLoginAt: '',
  lastLoginIp: '',
})

const avatarPreview = computed(() => (form.avatar ? resolveAssetUrl(form.avatar) : ''))

const rules = {
  nickname: [{ required: true, message: '请输入昵称', trigger: 'blur' }],
  email: [
    { required: true, message: '请输入邮箱', trigger: 'blur' },
    { type: 'email', message: '邮箱格式不正确', trigger: 'blur' },
  ],
  mobile: [
    {
      pattern: /^$|^1\d{10}$/,
      message: '手机号格式不正确',
      trigger: 'blur',
    },
  ],
}

onMounted(async () => {
  await loadProfile()
})

async function loadProfile() {
  loadingProfile.value = true
  try {
    const res = await userApi.getUserInfo()
    const info = res.data || {}
    userStore.setUserInfo({ ...(userStore.userInfo || {}), ...info })
    form.nickname = info.nickname || ''
    form.email = info.email || ''
    form.mobile = info.mobile || ''
    form.bio = info.bio || ''
    form.avatar = info.avatar || ''
    profileMeta.lastLoginAt = info.last_login_at || ''
    profileMeta.lastLoginIp = info.last_login_ip || ''
  } catch (error) {
    ElMessage.error(error?.message || '获取个人信息失败')
  } finally {
    loadingProfile.value = false
  }
}

function triggerFileInput() {
  fileInputRef.value?.click()
}

async function handleFileChange(event) {
  const file = event.target.files?.[0]
  if (!file) return

  try {
    const res = await userApi.uploadFile(file)
    form.avatar = res.data?.file_url || res.data?.url || ''
    ElMessage.success('头像上传成功')
  } catch (error) {
    ElMessage.error(error?.message || '头像上传失败')
  } finally {
    event.target.value = ''
  }
}

async function handleSave() {
  try {
    await formRef.value?.validate()
  } catch {
    return
  }

  saving.value = true
  try {
    const res = await userApi.updateProfile({
      nickname: form.nickname,
      email: form.email,
      mobile: form.mobile,
      bio: form.bio,
      avatar: form.avatar,
    })
    const info = res.data || {}
    userStore.setUserInfo({ ...(userStore.userInfo || {}), ...info })
    profileMeta.lastLoginAt = info.last_login_at || profileMeta.lastLoginAt
    profileMeta.lastLoginIp = info.last_login_ip || profileMeta.lastLoginIp
  } catch (error) {
    ElMessage.error(error?.message || '保存失败')
  } finally {
    saving.value = false
  }
}
</script>

<style scoped lang="scss">
.member-profile-page {
  min-height: 100%;
}

.profile-card {
  padding: 32px;
}

.avatar-section {
  display: flex;
  gap: 24px;
  margin-bottom: 28px;
}

.avatar-wrapper {
  position: relative;
  width: 96px;
  height: 96px;
  cursor: pointer;
}

.avatar-overlay {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  background: rgba(8, 15, 34, 0.62);
  color: #fff;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  opacity: 0;
  transition: opacity 0.2s ease;
}

.avatar-wrapper:hover .avatar-overlay {
  opacity: 1;
}

.avatar-info {
  flex: 1;
}

.avatar-info h3 {
  margin: 0 0 6px;
  font-size: 28px;
}

.avatar-info p {
  margin: 0 0 16px;
  color: var(--color-text-secondary);
}

.meta-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.meta-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 14px 16px;
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(118, 160, 255, 0.12);
}

.meta-label {
  color: var(--color-text-secondary);
}

.profile-form {
  max-width: 720px;
}

@media (max-width: 768px) {
  .profile-card {
    padding: 22px;
  }

  .avatar-section {
    flex-direction: column;
    align-items: flex-start;
  }

  .meta-grid {
    grid-template-columns: 1fr;
  }
}
</style>
