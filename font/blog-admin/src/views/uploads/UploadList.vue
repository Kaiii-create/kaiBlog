<template>
  <div class="upload-page">
    <el-card shadow="never" class="upload-card">
      <div class="toolbar">
        <div class="toolbar-left">
          <el-button class="icon-button" @click="fetchList">
            <el-icon><Refresh /></el-icon>
          </el-button>
        </div>

        <div class="toolbar-right">
          <el-input
            v-model.trim="filters.keyword"
            class="keyword-input"
            placeholder="请输入文件名"
            clearable
            @keyup.enter="handleSearch"
          />
          <el-select
            v-model="filters.type"
            clearable
            placeholder="全部类型"
            style="width: 150px"
          >
            <el-option label="图片" value="image" />
            <el-option label="视频" value="video" />
            <el-option label="音频" value="audio" />
            <el-option label="文档" value="document" />
            <el-option label="压缩包" value="archive" />
            <el-option label="其他" value="other" />
          </el-select>
          <el-button type="primary" class="icon-button" @click="handleSearch">
            <el-icon><Search /></el-icon>
          </el-button>
          <el-button @click="handleReset">重置</el-button>
        </div>
      </div>

      <div class="table-wrapper">
        <el-table
          v-loading="loading"
          :data="list"
          border
          height="100%"
          empty-text="暂无上传文件"
        >
          <el-table-column prop="id" label="ID" width="80" align="center" />

          <el-table-column label="预览" width="90" align="center">
            <template #default="{ row }">
              <el-image
                v-if="isImage(row)"
                :src="resolveAssetUrl(row.file_url)"
                :preview-src-list="[resolveAssetUrl(row.file_url)]"
                fit="cover"
                class="file-thumb"
                preview-teleported
              >
                <template #error>
                  <div class="file-icon fallback-icon">
                    <el-icon><Picture /></el-icon>
                  </div>
                </template>
              </el-image>
              <div v-else class="file-icon">
                <el-icon v-if="isVideo(row.mime_type)"><VideoPlay /></el-icon>
                <el-icon v-else-if="isAudio(row.mime_type)"><Headset /></el-icon>
                <el-icon v-else><Document /></el-icon>
              </div>
            </template>
          </el-table-column>

          <el-table-column label="文件信息" min-width="320">
            <template #default="{ row }">
              <div class="file-meta">
                <div class="file-name" :title="row.original_name">{{ row.original_name }}</div>
                <div class="file-sub">
                  <el-tag size="small" effect="plain" :type="row.storage === 'cos' ? 'success' : 'info'">
                    {{ row.storage === 'cos' ? 'COS' : '本地' }}
                  </el-tag>
                  <el-tag size="small" effect="plain" :type="fileTagType(row.mime_type)">
                    {{ fileTypeLabel(row.mime_type) }}
                  </el-tag>
                  <span>{{ row.extension ? `.${row.extension}` : '-' }}</span>
                  <span>{{ formatSize(row.file_size) }}</span>
                </div>
              </div>
            </template>
          </el-table-column>

          <el-table-column label="访问地址" min-width="260" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.file_url || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="MIME 类型" width="180" align="center" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.mime_type || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="上传时间" width="180" align="center">
            <template #default="{ row }">
              {{ row.created_at || '-' }}
            </template>
          </el-table-column>

          <el-table-column label="操作" width="110" fixed="right" align="center">
            <template #default="{ row }">
              <el-button type="danger" size="small" @click="handleDelete(row)">删除</el-button>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <div class="pagination-bar">
        <div class="pagination-total">共 {{ pagination.total }} 条</div>
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.page_size"
          background
          layout="sizes, prev, pager, next, jumper"
          :total="pagination.total"
          :page-sizes="[10, 20, 50, 100]"
          @size-change="handleSizeChange"
          @current-change="fetchList"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Document, Headset, Picture, Refresh, Search, VideoPlay } from '@element-plus/icons-vue'
import { adminApi, resolveAssetUrl } from '../../api'

const loading = ref(false)
const list = ref([])

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const filters = reactive({
  keyword: '',
  type: undefined,
})

onMounted(() => {
  fetchList()
})

async function fetchList() {
  loading.value = true
  try {
    const res = await adminApi.getUploads({
      page: pagination.page,
      page_size: pagination.page_size,
      keyword: filters.keyword || undefined,
      type: filters.type || undefined,
    })
    const data = res.data || {}
    list.value = data.list || []
    pagination.total = data.pagination?.total || 0
    pagination.page = data.pagination?.page || 1
    pagination.page_size = data.pagination?.page_size || pagination.page_size
  } catch (error) {
    ElMessage.error(error?.message || '获取文件列表失败')
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  pagination.page = 1
  fetchList()
}

function handleReset() {
  filters.keyword = ''
  filters.type = undefined
  pagination.page = 1
  fetchList()
}

function handleSizeChange() {
  pagination.page = 1
  fetchList()
}

function isImage(file) {
  const mime = typeof file === 'string' ? file : String(file?.mime_type || '')
  const extension = typeof file === 'object' ? String(file?.extension || '').toLowerCase() : ''
  return mime.startsWith('image/') || ['ico', 'svg', 'bmp', 'avif'].includes(extension)
}

function isVideo(mime) {
  return typeof mime === 'string' && mime.startsWith('video/')
}

function isAudio(mime) {
  return typeof mime === 'string' && mime.startsWith('audio/')
}

function fileTagType(mime) {
  if (isImage(mime)) return 'success'
  if (isVideo(mime)) return 'warning'
  if (isAudio(mime)) return 'danger'
  if (typeof mime === 'string' && (mime.startsWith('text/') || mime.includes('pdf') || mime.includes('word'))) {
    return 'primary'
  }
  return 'info'
}

function fileTypeLabel(mime) {
  if (isImage(mime)) return '图片'
  if (isVideo(mime)) return '视频'
  if (isAudio(mime)) return '音频'
  if (!mime) return '未知'
  if (mime.startsWith('text/') || mime.includes('pdf') || mime.includes('word') || mime.includes('sheet')) {
    return '文档'
  }
  if (mime.includes('zip') || mime.includes('rar') || mime.includes('7z')) {
    return '压缩包'
  }
  return '文件'
}

function formatSize(bytes) {
  const size = Number(bytes || 0)
  if (!size) return '-'
  if (size < 1024) return `${size} B`
  if (size < 1024 * 1024) return `${(size / 1024).toFixed(1)} KB`
  if (size < 1024 * 1024 * 1024) return `${(size / 1024 / 1024).toFixed(1)} MB`
  return `${(size / 1024 / 1024 / 1024).toFixed(1)} GB`
}

function handleDelete(row) {
  ElMessageBox.confirm(`确定删除文件“${row.original_name}”吗？删除后将无法恢复。`, '删除确认', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(async () => {
      await adminApi.deleteUpload(row.id)
      ElMessage.success('删除成功')
      if (list.value.length === 1 && pagination.page > 1) {
        pagination.page -= 1
      }
      fetchList()
    })
    .catch((error) => {
      if (error !== 'cancel' && error !== 'close') {
        ElMessage.error('删除失败')
      }
    })
}
</script>

<style scoped lang="scss">
.upload-page {
  height: 100%;
  min-height: 0;
}

.upload-card {
  height: 100%;
  min-height: 0;
  border-radius: 18px;
}

.upload-card :deep(.el-card__body) {
  height: 100%;
  min-height: 0;
  display: flex;
  flex-direction: column;
  padding: 20px;
}

.toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 16px;
}

.toolbar-left,
.toolbar-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.keyword-input {
  width: 260px;
}

.icon-button {
  width: 42px;
  padding: 0;
}

.table-wrapper {
  flex: 1;
  min-height: 0;
}

.table-wrapper :deep(.el-table) {
  height: 100%;
}

.file-thumb,
.file-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
}

.file-thumb {
  display: block;
  border: 1px solid var(--el-border-color);
}

.file-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  background: var(--el-fill-color-light);
  color: var(--el-text-color-regular);
  border: 1px solid var(--el-border-color-light);
}

.fallback-icon {
  width: 100%;
  height: 100%;
}

.file-meta {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.file-name {
  font-weight: 600;
  color: var(--el-text-color-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.file-sub {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--el-text-color-secondary);
  font-size: 13px;
  flex-wrap: wrap;
}

.pagination-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 16px;
}

.pagination-total {
  color: var(--el-text-color-secondary);
  font-size: 14px;
}

@media (max-width: 1200px) {
  .toolbar {
    flex-direction: column;
    align-items: stretch;
  }

  .toolbar-left,
  .toolbar-right {
    justify-content: space-between;
    flex-wrap: wrap;
  }
}

@media (max-width: 768px) {
  .keyword-input {
    width: 100%;
  }

  .pagination-bar {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
