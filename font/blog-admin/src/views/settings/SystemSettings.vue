<template>
  <div class="settings-page">
    <div class="settings-layout">
      <!-- 左侧紧凑分组导航 -->
      <aside class="group-panel">
        <div class="group-panel__header">
          <span class="panel-title">配置分组</span>
          <el-button link type="primary" size="small" @click="openAddGroupDialog">
            <el-icon><FolderAdd /></el-icon>
            新增
          </el-button>
        </div>

        <el-scrollbar class="group-panel__scroll">
          <div class="group-list">
            <button
              v-for="group in groupEntries"
              :key="group.name"
              type="button"
              class="group-item"
              :class="{ 'is-active': activeGroup === group.name }"
              @click="activeGroup = group.name"
            >
              <span class="group-item__title">{{ group.label }}</span>
              <span class="group-item__count">{{ (configMap[group.name] || []).length }}</span>
            </button>
          </div>
        </el-scrollbar>
      </aside>

      <!-- 右侧配置表单主区 -->
      <section class="settings-panel">
        <div class="settings-panel__header">
          <div class="settings-panel__heading">
            <h2 class="panel-title">{{ activeGroupMeta?.label || activeGroup }}</h2>
            <p v-if="activeGroupMeta?.description" class="panel-desc">{{ activeGroupMeta.description }}</p>
          </div>

          <div class="settings-actions">
            <el-button
              v-if="activeGroup === 'storage'"
              size="small"
              plain
              type="success"
              :loading="testingCos"
              @click="handleTestCos"
            >
              测试 COS 连接
            </el-button>
            <el-button size="small" plain @click="openAddConfigDialog">
              <el-icon><Plus /></el-icon>
              新增配置项
            </el-button>
            <el-button size="small" type="primary" :loading="saving" @click="batchSave">
              保存修改<span v-if="changedKeys.size"> ({{ changedKeys.size }})</span>
            </el-button>
          </div>
        </div>

        <div v-loading="loading" class="settings-body">
          <template v-if="currentSections.length">
            <el-form label-position="top" class="settings-form">
              <div
                v-for="section in currentSections"
                :key="section.key"
                class="settings-section"
                :class="{ 'is-multi': currentSections.length > 1 }"
              >
                <div v-if="currentSections.length > 1" class="settings-section__header">
                  <div class="settings-section__title">{{ section.title }}</div>
                  <div v-if="section.description" class="settings-section__desc">{{ section.description }}</div>
                </div>

                <el-row :gutter="16">
                  <el-col
                    v-for="item in section.items"
                    :key="item.key"
                    :xl="item.type === 'textarea' ? 24 : 12"
                    :lg="item.type === 'textarea' ? 24 : 12"
                    :md="24"
                    :sm="24"
                    :xs="24"
                  >
                    <el-form-item class="settings-form-item">
                      <template #label>
                        <div class="field-label">
                          <div class="field-label__main">
                            <span class="field-name">{{ item.description || item.key }}</span>
                            <code class="field-key">{{ item.key }}</code>
                          </div>
                          <button
                            type="button"
                            class="field-delete-btn"
                            title="删除此配置项"
                            @click.stop="deleteItem(item)"
                          >
                            ×
                          </button>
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
                        :rows="item.key === 'article_cover_backgrounds' ? 4 : 2"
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

                      <div v-if="item.key === 'article_cover_backgrounds'" class="cover-pool-box">
                        <div class="cover-pool-toolbar">
                          <el-upload
                            :show-file-list="false"
                            :http-request="(opt) => handleUploadCoverBackground(opt, item)"
                            accept="image/*"
                            multiple
                          >
                            <el-button size="small" plain :loading="uploadingCoverBg">
                              上传背景图并追加
                            </el-button>
                          </el-upload>
                          <span class="cover-pool-count">当前已配置 {{ parseCoverUrls(item.value).length }} 张</span>
                        </div>
                        <div v-if="parseCoverUrls(item.value).length" class="cover-pool-grid">
                          <div
                            v-for="(url, idx) in parseCoverUrls(item.value)"
                            :key="`${url}-${idx}`"
                            class="cover-pool-card"
                          >
                            <el-image
                              :src="resolveAssetUrl(url)"
                              :preview-src-list="parseCoverUrls(item.value).map(resolveAssetUrl)"
                              :initial-index="idx"
                              fit="cover"
                              class="cover-pool-thumb"
                              preview-teleported
                            />
                            <button
                              type="button"
                              class="cover-pool-remove"
                              title="移除此背景图"
                              @click="removeCoverBackground(item, idx)"
                            >
                              ×
                            </button>
                          </div>
                        </div>
                      </div>

                      <div v-if="fieldTips[item.key]" class="field-tip">{{ fieldTips[item.key] }}</div>
                    </el-form-item>
                  </el-col>
                </el-row>
              </div>
            </el-form>
          </template>

          <el-empty v-else description="当前分组暂无配置项" :image-size="64" />
        </div>
      </section>
    </div>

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
import { adminApi, resolveAssetUrl } from '../../api'
import { applySiteBranding } from '../../utils/siteBranding'

const loading = ref(false)
const saving = ref(false)
const testingCos = ref(false)
const uploadingCoverBg = ref(false)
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
  storage_driver: '选择「腾讯云 COS」并保存后，所有新上传的图片/文件将自动存入 COS 并返回 COS 访问链接。',
  cos_region: '例如 ap-guangzhou、ap-shanghai、ap-beijing（可在腾讯云 COS 存储桶概览中查看）。',
  cos_bucket: '填写完整存储桶名称（含 AppId），例如 mybucket-1250000000。',
  cos_domain: '选填。如绑定了自定义加速域名或 CDN，填 https://cdn.example.com；留空则使用 COS 默认域名。',
  cos_prefix: '上传到存储桶内的目录前缀，例如 uploads（留空则直接存到根目录按年月分目录）。',
  article_cover_backgrounds: '每行填写一个图片 URL（建议先配置并保存 COS 后点击下方按钮直接上传）。AI 生成文章时将从这里随机抽取一张作为封面，不再合成带文字的图片。',
}

const storageSectionRules = [
  {
    key: 'storage_driver',
    title: '存储方式',
    description: '切换系统文件上传的目标存储引擎。',
    matcher: (item) => item.key === 'storage_driver',
  },
  {
    key: 'cos',
    title: '腾讯云 COS 配置',
    description: '填写后可点击右上角「测试 COS 连接」验证密钥与存储桶连通性。',
    matcher: (item) => item.key.startsWith('cos_'),
  },
  {
    key: 'article_cover',
    title: '文章随机封面背景图',
    description: 'AI 生成文章后直接随机选用此处的背景图作为封面，不再服务端合成图片。',
    matcher: (item) => item.key === 'article_cover_backgrounds',
  },
]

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

  if (activeGroup.value === 'login_auth' || activeGroup.value === 'storage') {
    const rules = activeGroup.value === 'login_auth' ? loginSectionRules : storageSectionRules
    const sections = rules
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
        description: '未归类的配置项。',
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

function parseCoverUrls(raw) {
  if (!raw || typeof raw !== 'string') return []
  return raw
    .split(/[\r\n,]+/)
    .map((line) => line.trim())
    .filter(Boolean)
}

async function handleUploadCoverBackground(option, item) {
  uploadingCoverBg.value = true
  try {
    const res = await adminApi.uploadFile(option.file)
    if (res.code === 0 && res.data?.file_url) {
      const list = parseCoverUrls(item.value)
      if (!list.includes(res.data.file_url)) {
        list.push(res.data.file_url)
      }
      item.value = list.join('\n')
      markChanged(item)
      ElMessage.success('背景图上传成功，记得点击右上角「保存修改」')
    } else {
      ElMessage.error(res.message || '上传失败')
    }
  } catch (error) {
    ElMessage.error(error?.message || '上传失败')
  } finally {
    uploadingCoverBg.value = false
  }
}

function removeCoverBackground(item, index) {
  const list = parseCoverUrls(item.value)
  list.splice(index, 1)
  item.value = list.join('\n')
  markChanged(item)
}

async function handleTestCos() {
  const storageItems = configMap.value.storage || []
  const payload = {}
  for (const item of storageItems) {
    if (item.key.startsWith('cos_')) {
      payload[item.key] = item.value
    }
  }

  testingCos.value = true
  try {
    const res = await adminApi.testCosConfig(payload)
    if (res.code === 0) {
      ElMessage.success(res.message || 'COS 存储桶连接成功')
    } else {
      ElMessage.error(res.message || 'COS 连接失败')
    }
  } catch (error) {
    ElMessage.error(error?.message || 'COS 连接失败')
  } finally {
    testingCos.value = false
  }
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
  height: 100%;
  min-height: 0;
}

.settings-layout {
  display: grid;
  grid-template-columns: 204px minmax(0, 1fr);
  gap: var(--layout-gap, 12px);
  height: 100%;
  min-height: 0;
  align-items: start;
}

.group-panel,
.settings-panel {
  background: var(--color-bg-card);
  border: 1px solid var(--shell-border);
  border-radius: var(--layout-radius);
  box-shadow: var(--shadow-card);
  overflow: hidden;
}

.group-panel {
  position: sticky;
  top: 0;
}

.group-panel__header,
.settings-panel__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 16px;
  border-bottom: 1px solid var(--color-border-light);
}

.settings-panel__heading {
  min-width: 0;
}

.panel-title {
  margin: 0;
  font-size: 14.5px;
  font-weight: 700;
  color: var(--color-text);
  line-height: 1.3;
}

.panel-desc {
  margin: 2px 0 0;
  font-size: 12px;
  color: var(--color-text-muted);
}

.group-panel__scroll {
  max-height: calc(100vh - 140px);
}

.group-list {
  display: flex;
  flex-direction: column;
  gap: 3px;
  padding: 8px;
}

.group-item {
  position: relative;
  width: 100%;
  border: 1px solid transparent;
  border-radius: 8px;
  background: transparent;
  padding: 8px 10px 8px 12px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  text-align: left;
  cursor: pointer;
  color: var(--color-text-secondary);
  transition: background-color 0.14s ease, color 0.14s ease;

  &:hover {
    background: var(--el-fill-color-light);
    color: var(--color-text);
  }

  &.is-active {
    background: var(--color-primary-bg);
    color: var(--color-primary);
    font-weight: 600;

    &::before {
      content: '';
      position: absolute;
      left: 0;
      top: 7px;
      bottom: 7px;
      width: 3px;
      border-radius: 0 3px 3px 0;
      background: var(--color-primary);
    }

    .group-item__count {
      background: var(--color-primary);
      color: #ffffff;
    }
  }
}

.group-item__title {
  font-size: 13.5px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.group-item__count {
  font-size: 11px;
  min-width: 20px;
  height: 18px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--color-bg-soft);
  color: var(--color-text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-variant-numeric: tabular-nums;
  flex-shrink: 0;
}

.settings-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.settings-body {
  padding: 16px 18px 8px;
}

.settings-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.settings-section.is-multi {
  padding-bottom: 8px;
  border-bottom: 1px dashed var(--color-border-light);

  &:last-child {
    border-bottom: none;
    padding-bottom: 0;
  }
}

.settings-section__header {
  display: flex;
  align-items: baseline;
  gap: 8px;
  margin-bottom: 12px;
}

.settings-section__title {
  font-size: 13.5px;
  font-weight: 700;
  color: var(--color-text);
}

.settings-section__desc {
  font-size: 12px;
  color: var(--color-text-muted);
}

.settings-form-item {
  margin-bottom: 14px;

  :deep(.el-form-item__label) {
    width: 100%;
    padding-right: 0;
    margin-bottom: 5px;
    line-height: 1.4;
  }

  &:hover .field-delete-btn {
    opacity: 1;
  }
}

.field-label {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.field-label__main {
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.field-name {
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text);
}

.field-key {
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 11px;
  padding: 1px 6px;
  border-radius: 5px;
  background: var(--color-bg-soft);
  border: 1px solid var(--color-border-light);
  color: var(--color-text-muted);
}

.field-delete-btn {
  width: 22px;
  height: 22px;
  border: none;
  border-radius: 6px;
  background: transparent;
  color: var(--color-text-muted);
  font-size: 15px;
  line-height: 1;
  cursor: pointer;
  opacity: 0;
  transition: opacity 0.15s ease, background-color 0.15s ease, color 0.15s ease;

  &:hover {
    background: var(--color-danger-bg);
    color: var(--color-danger);
    opacity: 1;
  }
}

.field-tip {
  margin-top: 5px;
  font-size: 12px;
  line-height: 1.5;
  color: var(--color-text-muted);
}

.cover-pool-box {
  width: 100%;
  margin-top: 8px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.cover-pool-toolbar {
  display: flex;
  align-items: center;
  gap: 12px;
}

.cover-pool-count {
  font-size: 12px;
  color: var(--color-text-muted);
}

.cover-pool-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
  gap: 10px;
}

.cover-pool-card {
  position: relative;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid var(--color-border-light);
  background: var(--color-bg-soft);
  aspect-ratio: 16 / 9;
}

.cover-pool-thumb {
  width: 100%;
  height: 100%;
  display: block;
}

.cover-pool-remove {
  position: absolute;
  top: 4px;
  right: 4px;
  width: 20px;
  height: 20px;
  border: none;
  border-radius: 50%;
  background: rgba(15, 23, 42, 0.72);
  color: #fff;
  font-size: 13px;
  line-height: 1;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;

  &:hover {
    background: var(--color-danger);
  }
}

@media (max-width: 960px) {
  .settings-layout {
    grid-template-columns: 1fr;
  }

  .group-panel {
    position: static;
  }

  .group-list {
    flex-direction: row;
    flex-wrap: wrap;
  }

  .group-item {
    width: auto;
  }
}
</style>
