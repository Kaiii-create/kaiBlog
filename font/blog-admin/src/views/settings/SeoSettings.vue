<template>
  <div class="seo-page">
    <el-card shadow="never" class="seo-card">
      <el-tabs v-model="activeTab" class="seo-tabs">
        <el-tab-pane label="SEO 配置" name="seo" />
      </el-tabs>

      <div v-loading="loading" class="seo-form">
        <div v-for="item in items" :key="item.key" class="seo-row">
          <div class="seo-label" :title="item.description || item.key">
            {{ item.description || item.key }}
          </div>

          <div class="seo-field">
            <template v-if="item.type === 'switch'">
              <el-switch
                :model-value="item.value === true || item.value === '1' || item.value === 1"
                @change="(value) => changeItem(item, value ? '1' : '0')"
              />
            </template>

            <template v-else-if="item.type === 'number'">
              <el-input-number
                :model-value="Number(item.value) || 0"
                controls-position="right"
                @change="(value) => changeItem(item, String(value ?? 0))"
              />
            </template>

            <template v-else-if="item.type === 'textarea'">
              <el-input
                :model-value="item.value"
                type="textarea"
                :rows="3"
                class="field-textarea"
                @blur="(event) => changeItem(item, event.target.value)"
              />
            </template>

            <template v-else-if="item.type === 'image'">
              <AssetPicker
                v-model="item.value"
                accept="image/*,.svg"
                empty-text="未选择图片"
                @change="(value) => changeItem(item, value)"
              />
            </template>

            <template v-else>
              <el-input
                :model-value="item.value"
                class="field-input"
                @blur="(event) => changeItem(item, event.target.value)"
              />
            </template>
          </div>

          <div class="seo-key" :title="item.key">{{ item.key }}</div>
        </div>

        <el-empty v-if="!items.length && !loading" description="暂无 SEO 配置项" :image-size="60" />
      </div>

      <div class="seo-footer">
        <el-button @click="handleReset">重置</el-button>
        <el-button type="primary" :loading="saving" @click="batchSave">保存配置</el-button>
      </div>
    </el-card>

  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import AssetPicker from '../../components/AssetPicker.vue'
import { adminApi } from '../../api'

const activeTab = ref('seo')
const loading = ref(false)
const saving = ref(false)
const allConfigs = ref({})
const changedKeys = reactive(new Set())

const items = computed(() => allConfigs.value.seo || [])

onMounted(() => {
  fetchConfig()
})

async function fetchConfig() {
  loading.value = true
  try {
    const res = await adminApi.getConfig()
    if (res.code === 0) {
      allConfigs.value = res.data.configs || res.data || {}
      changedKeys.clear()
    }
  } catch {
    ElMessage.error('加载 SEO 配置失败')
  } finally {
    loading.value = false
  }
}

function changeItem(item, value) {
  item.value = value
  changedKeys.add(item.key)
}

function handleReset() {
  fetchConfig()
}

async function batchSave() {
  if (changedKeys.size === 0) {
    ElMessage.info('没有需要保存的修改')
    return
  }

  saving.value = true
  try {
    const configs = []
    for (const group of Object.keys(allConfigs.value)) {
      for (const item of allConfigs.value[group]) {
        if (changedKeys.has(item.key)) {
          configs.push({ key: item.key, value: item.value })
        }
      }
    }

    const res = await adminApi.updateConfig({ configs })
    if (res.code === 0) {
      ElMessage.success(`已保存 ${configs.length} 项配置`)
      changedKeys.clear()
      fetchConfig()
    } else {
      ElMessage.error(res.message || '保存失败')
    }
  } catch {
    ElMessage.error('保存失败')
  } finally {
    saving.value = false
  }
}
</script>

<style scoped lang="scss">
.seo-page {
  padding: 0;
  box-sizing: border-box;
}

.seo-card {
  border-radius: 10px;
  box-sizing: border-box;
}

.seo-card :deep(.el-card__body) {
  padding: 0;
}

.seo-tabs {
  padding: 14px 18px 0;
}

.seo-tabs :deep(.el-tabs__header) {
  margin-bottom: 0;
}

.seo-tabs :deep(.el-tabs__item) {
  height: 34px;
  line-height: 34px;
  font-size: 14px;
}

.seo-form {
  padding: 12px 18px 20px;
  box-sizing: border-box;
}

.seo-row {
  display: grid;
  grid-template-columns: 140px minmax(0, 1fr) 240px;
  align-items: center;
  gap: 16px;
  padding: 10px 0;
}

.seo-label {
  font-size: 14px;
  text-align: right;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.seo-field {
  min-width: 0;
}

.seo-key {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  font-family: 'SF Mono', 'Fira Code', monospace;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.field-input,
.field-textarea {
  max-width: 720px;
}

.seo-footer {
  display: flex;
  justify-content: flex-start;
  gap: 12px;
  padding: 0 18px 18px;
  box-sizing: border-box;
}

.img-wrap {
  display: flex;
  align-items: center;
  gap: 8px;
}

.img-preview {
  width: 60px;
  height: 60px;
  object-fit: cover;
  border-radius: 6px;
  border: 1px solid var(--el-border-color);
  cursor: pointer;
}

.img-placeholder {
  width: 60px;
  height: 60px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  border: 2px dashed var(--el-border-color);
  border-radius: 6px;
  cursor: pointer;
  color: var(--el-text-color-secondary);
  font-size: 11px;
}

@media (max-width: 992px) {
  .seo-tabs,
  .seo-form,
  .seo-footer {
    padding-left: 14px;
    padding-right: 14px;
  }

  .seo-row {
    grid-template-columns: 1fr;
    gap: 8px;
  }

  .seo-label {
    text-align: left;
  }

  .seo-key {
    white-space: normal;
  }
}
</style>
