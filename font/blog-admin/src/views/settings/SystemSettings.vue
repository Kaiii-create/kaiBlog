<template>
  <div class="settings-page">
    <el-row :gutter="20" class="settings-layout">
      <el-col :xl="5" :lg="6" :md="7" :sm="24" :xs="24">
        <el-card shadow="never" class="group-card">
          <template #header>
            <div class="group-card__header">
              <div class="panel-title">配置分组</div>
              <el-button plain @click="openAddGroupDialog">
                <el-icon><FolderAdd /></el-icon>
                新增分组
              </el-button>
            </div>
          </template>

          <el-scrollbar max-height="720px">
            <div class="group-list">
              <button
                v-for="group in groupEntries"
                :key="group.name"
                type="button"
                class="group-item"
                :class="{ 'is-active': activeGroup === group.name }"
                @click="activeGroup = group.name"
              >
                <div class="group-item__main">
                  <div class="group-item__title">{{ group.label }}</div>
                </div>
              </button>
            </div>
          </el-scrollbar>
        </el-card>
      </el-col>

      <el-col :xl="19" :lg="18" :md="17" :sm="24" :xs="24">
        <el-card shadow="never" class="settings-card">
          <template #header>
            <div class="settings-card__header">
              <div class="panel-title">{{ activeGroupMeta?.label || activeGroup }}</div>

              <div class="settings-actions">
                <el-button plain @click="openAddConfigDialog">
                  <el-icon><Plus /></el-icon>
                  新增配置项
                </el-button>
                <el-button type="primary" :loading="saving" @click="batchSave">保存修改</el-button>
              </div>
            </div>
          </template>

          <div v-loading="loading" class="settings-body">
            <template v-if="currentSections.length">
              <el-form label-position="top" class="settings-form">
                <div
                  v-for="section in currentSections"
                  :key="section.key"
                  class="settings-section"
                >
                  <div class="settings-section__header">
                    <div>
                      <div class="settings-section__title">{{ section.title }}</div>
                      <div v-if="section.description" class="settings-section__desc">{{ section.description }}</div>
                    </div>
                  </div>

                  <el-row :gutter="18">
                    <el-col
                      v-for="item in section.items"
                      :key="item.key"
                      :xl="item.type === 'textarea' || item.type === 'image' ? 24 : 12"
                      :lg="item.type === 'textarea' || item.type === 'image' ? 24 : 12"
                      :md="24"
                      :sm="24"
                      :xs="24"
                    >
                      <el-form-item class="settings-form-item">
                        <template #label>
                          <div class="field-label">
                            <div class="field-label__main">
                              <span>{{ item.description || item.key }}</span>
                              <el-tag size="small" effect="plain">{{ item.key }}</el-tag>
                            </div>
                            <button type="button" class="field-delete-btn" @click.stop="deleteItem(item)">×</button>
                          </div>
                        </template>

                        <el-switch
                          v-if="item.type === 'switch'"
                          :model-value="toSwitchValue(item.value)"
                          @change="(value) => updateSwitchItem(item, value)"
                        />

                        <el-input-number
                          v-else-if="item.type === 'number'"
                          :model-value="toNumberValue(item.value)"
                          :min="0"
                          controls-position="right"
                          style="width: 100%"
                          @change="(value) => updateNumberItem(item, value)"
                        />

                        <el-input
                          v-else-if="isPasswordField(item)"
                          v-model="item.value"
                          type="password"
                          show-password
                          @input="markChanged(item)"
                        />

                        <el-input
                          v-else-if="item.type === 'textarea'"
                          v-model="item.value"
                          type="textarea"
                          :rows="4"
                          resize="vertical"
                          @input="markChanged(item)"
                        />

                        <el-radio-group
                          v-else-if="item.type === 'radio'"
                          v-model="item.value"
                          @change="markChanged(item)"
                        >
                          <el-radio v-for="opt in parseOptions(item)" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                          </el-radio>
                        </el-radio-group>

                        <el-checkbox-group
                          v-else-if="item.type === 'checkbox'"
                          :model-value="normalizeCheckboxValue(item.value)"
                          @change="(value) => updateCheckboxItem(item, value)"
                        >
                          <el-checkbox v-for="opt in parseOptions(item)" :key="opt.value" :label="opt.value">
                            {{ opt.label }}
                          </el-checkbox>
                        </el-checkbox-group>

                        <AssetPicker
                          v-else-if="item.type === 'image'"
                          v-model="item.value"
                          :accept="item.key === 'site_favicon' ? 'image/*,.ico,.svg' : 'image/*,.svg'"
                          empty-text="未选择图片"
                          @change="() => markChanged(item)"
                        />

                        <el-input
                          v-else
                          v-model="item.value"
                          @input="markChanged(item)"
                        />

                        <div v-if="fieldTips[item.key]" class="field-tip">{{ fieldTips[item.key] }}</div>
                      </el-form-item>
                    </el-col>
                  </el-row>
                </div>
              </el-form>
            </template>

            <el-empty v-else description="当前分组暂无配置项" :image-size="72" />
          </div>
        </el-card>
      </el-col>
    </el-row>

    <el-dialog v-model="groupDialogVisible" title="新增分组" width="520px" :close-on-click-modal="false">
      <el-form ref="groupFormRef" :model="groupForm" :rules="groupRules" label-width="92px">
        <el-form-item label="分组标识" prop="name">
          <el-input v-model="groupForm.name" placeholder="例如 login_auth" />
        </el-form-item>
        <el-form-item label="分组名称" prop="label">
          <el-input v-model="groupForm.label" placeholder="例如 登录方式" />
        </el-form-item>
        <el-form-item label="图标">
          <el-input v-model="groupForm.icon" placeholder="例如 Setting" />
        </el-form-item>
        <el-form-item label="说明">
          <el-input v-model="groupForm.description" type="textarea" :rows="3" />
        </el-form-item>
        <el-form-item label="排序">
          <el-input-number v-model="groupForm.sort" :min="0" :max="9999" controls-position="right" />
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="groupDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="groupSaving" @click="confirmAddGroup">确认新增</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="configDialogVisible" title="新增配置项" width="560px" :close-on-click-modal="false">
      <el-form ref="configFormRef" :model="configForm" :rules="configRules" label-width="96px">
        <el-form-item label="配置 Key" prop="key">
          <el-input v-model="configForm.key" placeholder="例如 site_name" />
        </el-form-item>
        <el-form-item label="配置名称" prop="description">
          <el-input v-model="configForm.description" placeholder="例如 网站名称" />
        </el-form-item>
        <el-form-item label="字段类型" prop="type">
          <el-select v-model="configForm.type" style="width: 100%">
            <el-option label="单行文本" value="string" />
            <el-option label="密码" value="password" />
            <el-option label="多行文本" value="textarea" />
            <el-option label="开关" value="switch" />
            <el-option label="数字" value="number" />
            <el-option label="图片" value="image" />
            <el-option label="单选" value="radio" />
            <el-option label="多选" value="checkbox" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="configForm.type === 'radio' || configForm.type === 'checkbox'" label="选项配置">
          <el-input
            v-model="configForm.extra"
            type="textarea"
            :rows="4"
            placeholder='[{"label":"开启","value":"1"},{"label":"关闭","value":"0"}]'
          />
        </el-form-item>
        <el-form-item label="默认值">
          <el-input
            v-if="configForm.type !== 'password'"
            v-model="configForm.value"
            placeholder="可选"
          />
          <el-input
            v-else
            v-model="configForm.value"
            type="password"
            show-password
            placeholder="请输入默认密码"
          />
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="configDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="configSaving" @click="confirmAddConfig">确认新增</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { FolderAdd, Plus } from '@element-plus/icons-vue'
import AssetPicker from '../../components/AssetPicker.vue'
import { adminApi } from '../../api'
import { applySiteBranding } from '../../utils/siteBranding'

const loading = ref(false)
const saving = ref(false)
const activeGroup = ref('basic')
const configMap = ref({})
const groupMeta = ref([])
const changedKeys = reactive(new Set())

const groupDialogVisible = ref(false)
const groupSaving = ref(false)
const groupFormRef = ref(null)
const groupForm = reactive({
  name: '',
  label: '',
  icon: 'Setting',
  description: '',
  sort: 0,
})
const groupRules = {
  name: [{ required: true, message: '请输入分组标识', trigger: 'blur' }],
  label: [{ required: true, message: '请输入分组名称', trigger: 'blur' }],
}

const configDialogVisible = ref(false)
const configSaving = ref(false)
const configFormRef = ref(null)
const configForm = reactive({
  key: '',
  description: '',
  type: 'string',
  value: '',
  extra: '',
})
const configRules = {
  key: [{ required: true, message: '请输入配置 Key', trigger: 'blur' }],
  description: [{ required: true, message: '请输入配置名称', trigger: 'blur' }],
}

const fieldTips = {
  wechat_mp_redirect_uri: '这里填写公众号 OAuth 回调地址，需与微信后台保持一致。',
  wechat_mp_token: '用于微信服务器接入校验，需与公众号后台一致。',
  wechat_mp_aes_key: '消息加解密模式下使用的 EncodingAESKey。',
  login_methods: '勾选后，前台登录页会按这里的启用方式显示入口。',
  signin_points: '前台用户每日签到可获得的积分数量，保存后新的签到会按这个数值发放。',
  footer_text: '这里适合放一句站点标语、更新说明或简短提示。',
  footer_copyright: '建议填写站点版权声明，通常和年份、站点名称放在一起。',
  footer_beian: '这里放公安备案号；ICP 备案号使用单独的 icp_number 配置。',
}

const loginSectionRules = [
  {
    key: 'login_methods',
    title: '登录入口',
    description: '前台登录页使用的登录方式与基础约束。',
    matcher: (item) => ['login_methods', 'login_bind_mobile_required', 'login_bind_email_verify_required'].includes(item.key),
  },
  {
    key: 'wechat_mp',
    title: '微信公众号',
    description: '公众号登录、服务器验证和回调地址配置。',
    matcher: (item) => item.key.startsWith('wechat_mp_'),
  },
  {
    key: 'email',
    title: '邮箱登录',
    description: '邮箱验证码与 SMTP 发送配置。',
    matcher: (item) => item.key.startsWith('email_'),
  },
  {
    key: 'sms',
    title: '短信登录',
    description: '短信签名、模板和密钥配置。',
    matcher: (item) => item.key.startsWith('sms_'),
  },
  {
    key: 'qq',
    title: 'QQ 登录',
    description: 'QQ 互联授权参数。',
    matcher: (item) => item.key.startsWith('qq_'),
  },
]

const groupEntries = computed(() => {
  const metaMap = new Map(groupMeta.value.map((item) => [item.name, item]))
  const names = new Set([
    ...groupMeta.value.map((item) => item.name),
    ...Object.keys(configMap.value),
  ])

  return Array.from(names)
    .filter((name) => name !== 'homepage')
    .map((name) => ({
      name,
      label: metaMap.get(name)?.label || name,
      description: metaMap.get(name)?.description || '',
      sort: metaMap.get(name)?.sort ?? 9999,
    }))
    .sort((a, b) => a.sort - b.sort)
})

const activeGroupMeta = computed(() => groupEntries.value.find((item) => item.name === activeGroup.value))
const currentItems = computed(() => configMap.value[activeGroup.value] || [])

const currentSections = computed(() => {
  const items = currentItems.value
  if (!items.length) {
    return []
  }

  if (activeGroup.value === 'login_auth') {
    const sections = loginSectionRules
      .map((section) => ({
        ...section,
        items: items.filter(section.matcher),
      }))
      .filter((section) => section.items.length)

    const used = new Set(sections.flatMap((section) => section.items.map((item) => item.key)))
    const rest = items.filter((item) => !used.has(item.key))
    if (rest.length) {
      sections.push({
        key: 'others',
        title: '其他配置',
        description: '未归类的登录参数。',
        items: rest,
      })
    }
    return sections
  }

  return [
    {
      key: activeGroup.value,
      title: activeGroupMeta.value?.label || activeGroup.value,
      description: activeGroupMeta.value?.description || '',
      items,
    },
  ]
})

onMounted(() => {
  fetchConfig()
})

async function fetchConfig() {
  loading.value = true
  try {
    const res = await adminApi.getConfig()
    if (res.code === 0) {
      configMap.value = res.data?.configs || {}
      groupMeta.value = res.data?.groups || []

      const names = groupEntries.value.map((item) => item.name)
      if (!names.includes(activeGroup.value)) {
        activeGroup.value = names[0] || 'basic'
      }
      changedKeys.clear()
    }
  } catch (error) {
    ElMessage.error(error?.message || '加载配置失败')
  } finally {
    loading.value = false
  }
}

function changeItem(item, value) {
  item.value = value
  changedKeys.add(item.key)
}

function markChanged(item) {
  changedKeys.add(item.key)
}

function updateSwitchItem(item, value) {
  item.value = value ? '1' : '0'
  markChanged(item)
}

function updateNumberItem(item, value) {
  item.value = String(value ?? 0)
  markChanged(item)
}

function updateCheckboxItem(item, value) {
  item.value = value
  markChanged(item)
}

function parseOptions(item) {
  if (!item.extra) return []
  if (Array.isArray(item.extra)) return item.extra
  if (item.extra?.options) return item.extra.options
  if (typeof item.extra === 'string') {
    try {
      const parsed = JSON.parse(item.extra)
      return Array.isArray(parsed) ? parsed : (parsed?.options || [])
    } catch {
      return []
    }
  }
  return []
}

function isPasswordField(item) {
  const type = String(item?.type || '').toLowerCase()
  if (type === 'password') return true

  const key = String(item?.key || '').toLowerCase()
  return ['password', 'passwd', 'pwd', 'secret', 'token', 'api_key', 'access_key', 'private_key']
    .some((pattern) => key.includes(pattern))
}

function toSwitchValue(value) {
  return value === true || value === '1' || value === 1
}

function toNumberValue(value) {
  const next = Number(value)
  return Number.isFinite(next) ? next : 0
}

async function batchSave() {
  if (changedKeys.size === 0) {
    ElMessage.info('没有需要保存的修改')
    return
  }

  saving.value = true
  try {
    const configs = []
    for (const groupName of Object.keys(configMap.value)) {
      for (const item of configMap.value[groupName]) {
        if (changedKeys.has(item.key)) {
          configs.push({ key: item.key, value: serializeConfigValue(item) })
        }
      }
    }

    const res = await adminApi.updateConfig({ configs })
    if (res.code === 0) {
      ElMessage.success(`已保存 ${configs.length} 项配置`)
      const siteConfig = {}
      for (const groupName of Object.keys(configMap.value)) {
        for (const item of configMap.value[groupName]) {
          if (item.key === 'site_name') siteConfig.name = item.value
          if (item.key === 'site_favicon') siteConfig.favicon = item.value
        }
      }
      applySiteBranding({ site: siteConfig })
      changedKeys.clear()
      await fetchConfig()
    } else {
      ElMessage.error(res.message || '保存失败')
    }
  } catch (error) {
    ElMessage.error(error?.message || '保存失败')
  } finally {
    saving.value = false
  }
}

function normalizeCheckboxValue(value) {
  if (Array.isArray(value)) return value
  if (!value) return []

  if (typeof value === 'string') {
    try {
      const parsed = JSON.parse(value)
      if (Array.isArray(parsed)) return parsed
    } catch {
      return String(value).split(',').filter(Boolean)
    }
  }

  return []
}

function serializeConfigValue(item) {
  if (item.type === 'checkbox') {
    return JSON.stringify(normalizeCheckboxValue(item.value))
  }
  return item.value
}

function openAddGroupDialog() {
  groupForm.name = ''
  groupForm.label = ''
  groupForm.icon = 'Setting'
  groupForm.description = ''
  groupForm.sort = (groupEntries.value.at(-1)?.sort || 0) + 1
  groupDialogVisible.value = true
}

async function confirmAddGroup() {
  const valid = await groupFormRef.value?.validate().catch(() => false)
  if (!valid) return

  groupSaving.value = true
  try {
    const res = await adminApi.createConfigGroup({
      name: groupForm.name,
      label: groupForm.label,
      icon: groupForm.icon,
      description: groupForm.description,
      sort: groupForm.sort,
    })

    if (res.code === 0) {
      ElMessage.success('分组创建成功')
      groupDialogVisible.value = false
      await fetchConfig()
      activeGroup.value = groupForm.name
    } else {
      ElMessage.error(res.message || '分组创建失败')
    }
  } catch (error) {
    ElMessage.error(error?.message || '分组创建失败')
  } finally {
    groupSaving.value = false
  }
}

function openAddConfigDialog() {
  configForm.key = ''
  configForm.description = ''
  configForm.type = 'string'
  configForm.value = ''
  configForm.extra = ''
  configDialogVisible.value = true
}

async function confirmAddConfig() {
  const valid = await configFormRef.value?.validate().catch(() => false)
  if (!valid) return

  configSaving.value = true
  try {
    let extra = null
    if ((configForm.type === 'radio' || configForm.type === 'checkbox') && configForm.extra) {
      try {
        extra = JSON.parse(configForm.extra)
      } catch {
        ElMessage.warning('选项 JSON 格式错误')
        configSaving.value = false
        return
      }
    }

    const res = await adminApi.createConfig({
      key: configForm.key,
      description: configForm.description,
      type: configForm.type,
      value: configForm.value,
      group: activeGroup.value,
      extra,
    })

    if (res.code === 0) {
      ElMessage.success('新增成功')
      configDialogVisible.value = false
      await fetchConfig()
    } else {
      ElMessage.error(res.message || '新增失败')
    }
  } catch (error) {
    ElMessage.error(error?.message || '新增失败')
  } finally {
    configSaving.value = false
  }
}

function deleteItem(item) {
  ElMessageBox.confirm(`确定删除 “${item.key}” 吗？`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  }).then(async () => {
    try {
      const res = await adminApi.deleteConfig(item.id)
      if (res.code === 0) {
        ElMessage.success('删除成功')
        await fetchConfig()
      } else {
        ElMessage.error(res.message || '删除失败')
      }
    } catch (error) {
      ElMessage.error(error?.message || '删除失败')
    }
  }).catch(() => {})
}
</script>

<style scoped lang="scss">
.settings-page {
  min-height: 100%;
  height: 100%;
  padding: 20px;
  box-sizing: border-box;
}

.settings-layout {
  align-items: stretch;
  min-height: 100%;
}

.group-card,
.settings-card {
  border-radius: 20px;
  height: 100%;
}

.group-card :deep(.el-card__body),
.settings-card :deep(.el-card__body) {
  padding: 20px;
}

.group-card__header,
.settings-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.panel-title {
  font-size: 18px;
  font-weight: 700;
  color: var(--el-text-color-primary);
}

.group-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.group-item {
  width: 100%;
  border: 1px solid var(--el-border-color-light);
  border-radius: 16px;
  background: var(--el-bg-color-page);
  padding: 14px 16px;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  text-align: left;
  cursor: pointer;
  transition: all 0.2s ease;
}

.group-item:hover,
.group-item.is-active {
  border-color: var(--el-color-primary);
  background: color-mix(in srgb, var(--el-color-primary) 7%, white);
}

.group-item__title {
  font-size: 15px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.settings-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.settings-body {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-height: 0;
}

.settings-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.settings-section {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 18px;
  padding: 18px 18px 2px;
  background: var(--el-fill-color-blank);
}

.settings-section__header {
  margin-bottom: 10px;
}

.settings-section__title {
  font-size: 16px;
  font-weight: 700;
  color: var(--el-text-color-primary);
}

.settings-section__desc {
  margin-top: 4px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.settings-form-item {
  margin-bottom: 16px;
}

.field-label {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  font-weight: 600;
}

.field-label__main {
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 10px;
}

.field-delete-btn {
  width: 24px;
  height: 24px;
  border: none;
  border-radius: 999px;
  background: transparent;
  color: var(--el-text-color-secondary);
  font-size: 18px;
  line-height: 1;
  cursor: pointer;
}

.field-delete-btn:hover {
  background: var(--el-color-danger-light-9);
  color: var(--el-color-danger);
}

.field-tip {
  margin-top: 8px;
  font-size: 12px;
  line-height: 1.6;
  color: var(--el-text-color-secondary);
}

.settings-upload {
  width: 220px;
  height: 160px;
  border: 1px dashed var(--el-border-color);
  border-radius: 18px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  background: linear-gradient(180deg, var(--el-fill-color-light), var(--el-fill-color-blank));
  transition: all 0.2s ease;
}

.settings-upload:hover {
  border-color: var(--el-color-primary-light-5);
  box-shadow: 0 10px 24px rgba(64, 158, 255, 0.1);
}

.settings-upload__placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.settings-upload__placeholder :deep(.el-icon) {
  font-size: 28px;
  color: var(--el-color-primary);
  width: 52px;
  height: 52px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 18px;
  background: color-mix(in srgb, var(--el-color-primary) 10%, white);
}

.settings-upload__preview {
  width: 100%;
  height: 100%;
  display: flex;
}

.settings-upload__error {
  width: 100%;
  height: 100%;
  padding: 14px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  text-align: center;
  color: var(--el-text-color-secondary);
}

.settings-upload__error small {
  max-width: 100%;
  word-break: break-all;
  font-size: 12px;
}

@media (max-width: 992px) {
  .group-card__header,
  .settings-card__header {
    flex-direction: column;
    align-items: stretch;
  }

  .settings-actions {
    justify-content: flex-start;
  }

  .settings-page {
    padding: 0;
  }

  .settings-upload {
    width: 100%;
    max-width: 260px;
  }
}
</style>
