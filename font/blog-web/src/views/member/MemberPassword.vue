<template>
  <div class="member-password-page">
    <div class="password-card glass-card">
      <h2 class="page-section-title gradient-text">修改密码</h2>
      <p class="section-desc">修改完成后会退出当前登录，请使用新密码重新登录。</p>

      <el-form ref="pwdFormRef" :model="pwdForm" :rules="pwdRules" label-position="top" class="password-form">
        <el-form-item label="当前密码" prop="old_password">
          <el-input v-model="pwdForm.old_password" type="password" placeholder="请输入当前密码" size="large" show-password />
        </el-form-item>

        <el-form-item label="新密码" prop="new_password">
          <el-input v-model="pwdForm.new_password" type="password" placeholder="请输入新密码" size="large" show-password />
        </el-form-item>

        <el-form-item label="确认新密码" prop="confirm_password">
          <el-input v-model="pwdForm.confirm_password" type="password" placeholder="请再次输入新密码" size="large" show-password />
        </el-form-item>

        <el-form-item>
          <el-button class="gradient-btn" :loading="savingPassword" @click="handleChangePassword">更新密码</el-button>
        </el-form-item>
      </el-form>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { userApi } from '../../api'
import { useUserStore } from '../../stores/user'

const userStore = useUserStore()
const pwdFormRef = ref(null)
const savingPassword = ref(false)

const pwdForm = reactive({
  old_password: '',
  new_password: '',
  confirm_password: '',
})

const validateConfirmPassword = (rule, value, callback) => {
  if (value !== pwdForm.new_password) {
    callback(new Error('两次输入的新密码不一致'))
    return
  }
  callback()
}

const pwdRules = {
  old_password: [{ required: true, message: '请输入当前密码', trigger: 'blur' }],
  new_password: [
    { required: true, message: '请输入新密码', trigger: 'blur' },
    { min: 6, max: 32, message: '密码长度需要在 6-32 位之间', trigger: 'blur' },
  ],
  confirm_password: [
    { required: true, message: '请再次输入新密码', trigger: 'blur' },
    { validator: validateConfirmPassword, trigger: 'blur' },
  ],
}

async function handleChangePassword() {
  try {
    await pwdFormRef.value?.validate()
  } catch {
    return
  }

  savingPassword.value = true
  try {
    const res = await userApi.changePassword({
      old_password: pwdForm.old_password,
      new_password: pwdForm.new_password,
    })
    ElMessage.success(res.message || '密码修改成功，请重新登录')
    userStore.logout()
    window.location.href = '/login'
  } catch (error) {
    ElMessage.error(error?.message || '密码修改失败')
  } finally {
    savingPassword.value = false
  }
}
</script>

<style scoped lang="scss">
.member-password-page {
  min-height: 100%;
}

.password-card {
  padding: 32px;
}

.section-desc {
  margin: -4px 0 20px;
  color: var(--color-text-secondary);
}

.password-form {
  max-width: 720px;
}

@media (max-width: 768px) {
  .password-card {
    padding: 22px;
  }
}
</style>
