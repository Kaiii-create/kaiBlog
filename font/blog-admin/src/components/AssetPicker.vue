<template>
  <div class="asset-picker">
    <div class="asset-preview">
      <div class="asset-thumb">
        <el-image
          v-if="modelValue && isImageAsset(modelValue)"
          :src="resolveAssetUrl(modelValue)"
          :preview-src-list="[resolveAssetUrl(modelValue)]"
          fit="contain"
          preview-teleported
          class="asset-thumb__image"
        >
          <template #error>
            <div class="asset-thumb__empty">
              <el-icon><Picture /></el-icon>
              <span>预览失败</span>
            </div>
          </template>
        </el-image>

        <div v-else-if="modelValue" class="asset-thumb__file">
          <el-icon><Document /></el-icon>
          <span>{{ assetExtension || 'FILE' }}</span>
        </div>

        <div v-else class="asset-thumb__empty">
          <el-icon><Picture /></el-icon>
          <span>{{ emptyText }}</span>
        </div>
      </div>

      <div class="asset-meta">
        <div class="asset-path" :title="modelValue || emptyText">
          {{ modelValue || emptyText }}
        </div>

        <div class="asset-actions">
          <el-button type="primary" size="small" @click="openLibrary">附件库</el-button>
          <el-button plain size="small" :loading="uploading" @click="triggerUpload">上传</el-button>
          <el-button v-if="modelValue" link type="danger" size="small" @click="clearValue">清空</el-button>
        </div>
      </div>
    </div>

    <input
      ref="fileInput"
      :accept="accept"
      type="file"
      style="display: none"
      @change="onFileSelected"
    />

    <el-dialog
      v-model="dialogVisible"
      title="选择附件"
      width="980px"
      destroy-on-close
    >
      <div class="picker-toolbar">
        <div class="picker-toolbar__left">
          <el-button :loading="uploading" @click="triggerUpload">
            <el-icon><UploadFilled /></el-icon>
            上传新文件
          </el-button>
          <el-button plain @click="fetchList">
            <el-icon><Refresh /></el-icon>
            刷新
          </el-button>
        </div>

        <div class="picker-toolbar__right">
          <el-input
            v-model.trim="filters.keyword"
            clearable
            placeholder="搜索文件名"
            @keyup.enter="handleSearch"
          />
          <el-button type="primary" @click="handleSearch">搜索</el-button>
        </div>
      </div>

      <el-scrollbar v-loading="loading" class="asset-scroll">
        <div class="asset-grid">
          <button
            v-for="item in list"
            :key="item.id"
            type="button"
            class="asset-card"
            :class="{ 'is-active': pendingValue === item.file_url }"
            @click="pendingValue = item.file_url"
          >
            <div class="asset-card__media">
              <el-image
                v-if="isImageRecord(item)"
                :src="resolveAssetUrl(item.file_url)"
                :preview-src-list="[resolveAssetUrl(item.file_url)]"
                fit="contain"
                preview-teleported
                class="asset-card__image"
              >
                <template #error>
                  <div class="asset-card__icon">
                    <el-icon><Picture /></el-icon>
                  </div>
                </template>
              </el-image>

              <div v-else class="asset-card__icon">
                <el-icon><Document /></el-icon>
              </div>
            </div>

            <div class="asset-card__name" :title="item.original_name">{{ item.original_name }}</div>
            <div class="asset-card__path" :title="item.file_url">{{ item.file_url }}</div>
          </button>
        </div>

        <el-empty
          v-if="!loading && !list.length"
          description="附件库里还没有可选文件"
          :image-size="68"
        />
      </el-scrollbar>

      <div class="picker-pagination">
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.page_size"
          background
          layout="total, sizes, prev, pager, next"
          :page-sizes="[12, 24, 48]"
          :total="pagination.total"
          @current-change="fetchList"
          @size-change="handleSizeChange"
        />
      </div>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :disabled="!pendingValue" @click="confirmPick">使用所选附件</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { Document, Picture, Refresh, UploadFilled } from '@element-plus/icons-vue'
import { adminApi, resolveAssetUrl } from '../api'

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  accept: {
    type: String,
    default: 'image/*,.ico,.svg',
  },
  type: {
    type: String,
    default: 'image',
  },
  emptyText: {
    type: String,
    default: '未选择文件',
  },
})

const emit = defineEmits(['update:modelValue', 'change'])

const dialogVisible = ref(false)
const fileInput = ref(null)
const loading = ref(false)
const uploading = ref(false)
const pendingValue = ref('')
const list = ref([])

const pagination = reactive({
  page: 1,
  page_size: 12,
  total: 0,
})

const filters = reactive({
  keyword: '',
})

const imageExtensions = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'bmp', 'avif']

const assetExtension = computed(() => {
  if (!props.modelValue) return ''
  const match = props.modelValue.match(/\.([a-z0-9]+)(?:\?|#|$)/i)
  return match?.[1]?.toUpperCase() || ''
})

watch(
  () => props.modelValue,
  (value) => {
    pendingValue.value = value || ''
  },
  { immediate: true }
)

function isImageAsset(url = '') {
  return imageExtensions.some((ext) => url.toLowerCase().includes(`.${ext}`))
}

function isImageRecord(item = {}) {
  const mime = String(item.mime_type || '').toLowerCase()
  const ext = String(item.extension || '').toLowerCase()
  return mime.startsWith('image/') || imageExtensions.includes(ext)
}

function openLibrary() {
  dialogVisible.value = true
  pendingValue.value = props.modelValue || ''
  fetchList()
}

function triggerUpload() {
  fileInput.value?.click()
}

function clearValue() {
  emit('update:modelValue', '')
  emit('change', '')
}

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getUploads({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: filters.keyword || undefined,
      type: props.type || undefined,
    })
    const data = res.data || {}
    list.value = data.list || []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '读取附件库失败')
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  pagination.page = 1
  fetchList()
}

function handleSizeChange() {
  pagination.page = 1
  fetchList()
}

function confirmPick() {
  emit('update:modelValue', pendingValue.value || '')
  emit('change', pendingValue.value || '')
  dialogVisible.value = false
}

async function onFileSelected(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return

  uploading.value = true
  try {
    const res = await adminApi.uploadFile(file)
    const nextValue = res.data?.file_url || res.data?.url || res.data || ''
    if (!nextValue) {
      throw new Error(res.message || '上传结果无效')
    }
    emit('update:modelValue', nextValue)
    emit('change', nextValue)
    pendingValue.value = nextValue
    ElMessage.success('上传成功')
    if (dialogVisible.value) {
      pagination.page = 1
      await fetchList()
    }
  } catch (error) {
    ElMessage.error(error?.message || '上传失败')
  } finally {
    uploading.value = false
  }
}
</script>

<style scoped lang="scss">
.asset-picker {
  width: 100%;
}

.asset-preview {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border: 1px solid var(--color-border-light);
  border-radius: 10px;
  background: var(--color-bg-soft);
  transition: border-color 0.15s ease;

  &:hover {
    border-color: var(--color-border);
  }
}

.asset-thumb {
  width: 64px;
  height: 64px;
  flex-shrink: 0;
  border: 1px solid var(--color-border);
  border-radius: 8px;
  overflow: hidden;
  background: var(--color-bg-card);
}

.asset-thumb__image {
  width: 100%;
  height: 100%;
  display: flex;
}

.asset-thumb__file,
.asset-thumb__empty {
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  font-size: 11px;
  color: var(--color-text-muted);
  background: var(--color-bg-card);
}

.asset-thumb__file :deep(.el-icon),
.asset-thumb__empty :deep(.el-icon) {
  font-size: 18px;
}

.asset-meta {
  min-width: 0;
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.asset-path {
  font-size: 12px;
  line-height: 1.3;
  color: var(--color-text-secondary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.asset-actions {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.picker-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
}

.picker-toolbar__left,
.picker-toolbar__right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.picker-toolbar__right :deep(.el-input) {
  width: 280px;
}

.asset-scroll {
  height: 420px;
  padding-right: 4px;
}

.asset-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(172px, 1fr));
  gap: 14px;
}

.asset-card {
  border: 1px solid var(--el-border-color);
  border-radius: 14px;
  background: var(--el-bg-color);
  padding: 10px;
  text-align: left;
  cursor: pointer;
  transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
}

.asset-card:hover {
  border-color: var(--el-color-primary-light-5);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}

.asset-card.is-active {
  border-color: var(--el-color-primary);
  box-shadow: 0 0 0 1px var(--el-color-primary) inset;
}

.asset-card__media {
  height: 112px;
  border-radius: 10px;
  overflow: hidden;
  background: var(--el-fill-color-light);
  border: 1px solid var(--el-border-color-lighter);
  margin-bottom: 10px;
}

.asset-card__image {
  width: 100%;
  height: 112px;
  display: flex;
}

.asset-card__icon {
  width: 100%;
  height: 112px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--el-text-color-secondary);
  font-size: 24px;
}

.asset-card__name,
.asset-card__path {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.asset-card__name {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.asset-card__path {
  margin-top: 6px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.picker-pagination {
  display: flex;
  justify-content: flex-end;
  margin-top: 18px;
}

@media (max-width: 768px) {
  .picker-toolbar,
  .picker-toolbar__left,
  .picker-toolbar__right {
    flex-direction: column;
    align-items: stretch;
  }

  .picker-toolbar__right :deep(.el-input) {
    width: 100%;
  }

  .asset-thumb {
    width: 100%;
    max-width: 260px;
  }

  .asset-scroll {
    height: 360px;
  }
}
</style>
