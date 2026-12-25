// ==========================================
// blog-admin 真实 API 层
// ==========================================
import axios from 'axios'

const assetBaseUrl = (import.meta.env.VITE_ASSET_BASE_URL || window.location.origin).replace(/\/$/, '')
const appBase = (import.meta.env.BASE_URL || '/').replace(/\/+$/, '/')
const loginUrl = `${appBase}login`

const api = axios.create({
  baseURL: '',
  timeout: 15000,
})

function redirectToLogin() {
  localStorage.removeItem('admin_token')
  localStorage.removeItem('admin_info')
  localStorage.removeItem('admin_super')
  localStorage.removeItem('admin_menus')
  localStorage.removeItem('admin_btns')
  setTimeout(() => {
    window.location.replace(loginUrl)
  }, 50)
}

api.interceptors.request.use(config => {
  const token = localStorage.getItem('admin_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

api.interceptors.response.use(
  res => res.data,
  err => {
    // 兼容各种返回格式
    let data = err.response?.data
    if (typeof data === 'string') {
      try { data = JSON.parse(data) } catch (e) { data = { code: 500, message: data } }
    }
    if (!data) data = { code: 500, message: '网络错误' }

    // 401 → Token 失效/未登录/被踢下线，跳转登录页
    if (data.code === 401 || data.code === '401' || err.response?.status === 401) {
      localStorage.removeItem('admin_token')
      localStorage.removeItem('admin_info')
      localStorage.removeItem('admin_super')
      localStorage.removeItem('admin_menus')
      localStorage.removeItem('admin_btns')
      // 延时跳转登录（确保清理完成后再跳）
      setTimeout(() => {
        window.location.replace(loginUrl)
      }, 50)
    }
    return Promise.reject(data)
  }
)

api.interceptors.response.use(data => {
  if (data && (data.code === 401 || data.code === '401')) {
    redirectToLogin()
    return Promise.reject(data)
  }
  return data
})

function p(obj = {}) {
  const r = {}
  Object.keys(obj).forEach(k => { if (obj[k] !== undefined && obj[k] !== null && obj[k] !== '') r[k] = obj[k] })
  return r
}

export function resolveAssetUrl(url) {
  if (!url || typeof url !== 'string') return ''
  if (/^https?:\/\//i.test(url) || url.startsWith('//') || url.startsWith('data:') || url.startsWith('blob:')) {
    return url
  }
  if (url.startsWith('/')) {
    return `${assetBaseUrl}${url}`
  }
  return `${assetBaseUrl}/${url.replace(/^\/+/, '')}`
}

export const adminApi = {
  // ---- 认证 ----
  async login(data) { return api.post('/admin/auth/login', data) },
  async getCaptcha() { return api.get('/api/captcha') },
  async getSiteConfig() { return api.get('/api/config') },
  async getProfile() { return api.get('/admin/auth/profile') },

  // ---- 控制台 ----
  async getDashboard() { return api.get('/admin/dashboard') },

  // ---- 管理员管理 ----
  async getAdmins(params) { return api.get('/admin/admins', { params: p(params) }) },
  async getAdminDetail(id) { return api.get(`/admin/admins/${id}`) },
  async createAdmin(data) { return api.post('/admin/admins', data) },
  async updateAdmin(id, data) { return api.put(`/admin/admins/${id}`, data) },
  async deleteAdmin(id) { return api.delete(`/admin/admins/${id}`) },

  // ---- 角色管理 ----
  async getRoles(params) { return api.get('/admin/roles', { params: p(params) }) },
  async getRoleDetail(id) { return api.get(`/admin/roles/${id}`) },
  async createRole(data) { return api.post('/admin/roles', data) },
  async updateRole(id, data) { return api.put(`/admin/roles/${id}`, data) },
  async deleteRole(id) { return api.delete(`/admin/roles/${id}`) },
  async assignRolePermissions(id, data) { return api.put(`/admin/roles/${id}/permissions`, data) },

  // ---- 权限管理 ----
  async getPermissions() { return api.get('/admin/permissions') },
  async getPermissionDetail(id) { return api.get(`/admin/permissions/${id}`) },
  async createPermission(data) { return api.post('/admin/permissions', data) },
  async updatePermission(id, data) { return api.put(`/admin/permissions/${id}`, data) },
  async deletePermission(id) { return api.delete(`/admin/permissions/${id}`) },

  // ---- 栏目管理 ----
  async getCategories(params) { return api.get('/admin/categories', { params: p(params) }) },
  async getAllCategories(params) { return api.get('/admin/categories', { params: p(params || {}) }) },
  async createCategory(data) { return api.post('/admin/categories', data) },
  async updateCategory(id, data) { return api.put(`/admin/categories/${id}`, data) },
  async deleteCategory(id) { return api.delete(`/admin/categories/${id}`) },

  // ---- 文章管理 ----
  async getArticles(params) { return api.get('/admin/articles', { params: p(params) }) },
  async getArticleDetail(id) { return api.get(`/admin/articles/${id}`) },
  async createArticle(data) { return api.post('/admin/articles', data) },
  async updateArticle(id, data) { return api.put(`/admin/articles/${id}`, data) },
  async deleteArticle(id) { return api.delete(`/admin/articles/${id}`) },
  async batchDeleteArticles(ids) { return api.delete('/admin/articles/batch', { data: { ids } }) },
  async getArticleUnlockLogs(id, params) { return api.get(`/admin/articles/${id}/unlock-logs`, { params: p(params || {}) }) },

  // ---- 标签管理 ----
  async getTags(params) { return api.get('/admin/tags', { params: p(params || {}) }) },
  async createTag(data) { return api.post('/admin/tags', data) },
  async updateTag(id, data) { return api.put(`/admin/tags/${id}`, data) },
  async deleteTag(id) { return api.delete(`/admin/tags/${id}`) },

  async getFriendLinks(params) { return api.get('/admin/friend-links', { params: p(params || {}) }) },
  async getFriendLinkDetail(id) { return api.get(`/admin/friend-links/${id}`) },
  async createFriendLink(data) { return api.post('/admin/friend-links', data) },
  async updateFriendLink(id, data) { return api.put(`/admin/friend-links/${id}`, data) },
  async deleteFriendLink(id) { return api.delete(`/admin/friend-links/${id}`) },
  async getAdSlots(params) { return api.get('/admin/ad-slots', { params: p(params || {}) }) },
  async getAdSlotDetail(id) { return api.get(`/admin/ad-slots/${id}`) },
  async createAdSlot(data) { return api.post('/admin/ad-slots', data) },
  async updateAdSlot(id, data) { return api.put(`/admin/ad-slots/${id}`, data) },
  async deleteAdSlot(id) { return api.delete(`/admin/ad-slots/${id}`) },
  async getAds(params) { return api.get('/admin/ads', { params: p(params || {}) }) },
  async getAdDetail(id) { return api.get(`/admin/ads/${id}`) },
  async createAd(data) { return api.post('/admin/ads', data) },
  async updateAd(id, data) { return api.put(`/admin/ads/${id}`, data) },
  async deleteAd(id) { return api.delete(`/admin/ads/${id}`) },

  // ---- 教程管理 ----
  async getTutorials(params) { return api.get('/admin/tutorials', { params: p(params) }) },
  async getTutorialDetail(id) { return api.get(`/admin/tutorials/${id}`) },
  async createTutorial(data) { return api.post('/admin/tutorials', data) },
  async updateTutorial(id, data) { return api.put(`/admin/tutorials/${id}`, data) },
  async deleteTutorial(id) { return api.delete(`/admin/tutorials/${id}`) },
  async getTutorialUnlockLogs(id, params) { return api.get(`/admin/tutorials/${id}/unlock-logs`, { params: p(params || {}) }) },

  // ---- 章节管理 ----
  async getChapters(tutorialId) { return api.get('/admin/chapters', { params: { tutorial_id: tutorialId } }) },
  async createChapter(data) { return api.post('/admin/chapters', data) },
  async updateChapter(id, data) { return api.put(`/admin/chapters/${id}`, data) },
  async deleteChapter(id) { return api.delete(`/admin/chapters/${id}`) },
  async sortChapters(data) { return api.put('/admin/chapters/sort', data) },

  // ---- 评论管理 ----
  async getComments(params) { return api.get('/admin/comments', { params: p(params) }) },
  async auditComment(id, status) { return api.put(`/admin/comments/${id}/audit`, { status }) },
  async deleteComment(id) { return api.delete(`/admin/comments/${id}`) },

  // ---- 消息通知 ----
  async getMessages(params) { return api.get('/admin/messages', { params: p(params) }) },
  async getUnreadCount() { return api.get('/admin/messages/unread-count') },
  async markMessageRead(id) { return api.put(`/admin/messages/${id}/read`) },
  async markAllRead() { return api.put('/admin/messages/read-all') },
  async deleteMessage(id) { return api.delete(`/admin/messages/${id}`) },

  // ---- 用户管理 ----
  async getUsers(params) { return api.get('/admin/users', { params: p(params) }) },
  async updateUserStatus(id, status) { return api.put(`/admin/users/${id}/status`, { status }) },
  async updateUserPoints(id, data) { return api.put(`/admin/users/${id}/points`, data) },
  async getUserPointsLogs(id, params) { return api.get(`/admin/users/${id}/points-logs`, { params: p(params || {}) }) },

  // ---- 文件管理 ----
  async getUploads(params) { return api.get('/admin/upload', { params: p(params) }) },
  async uploadFile(file) {
    const form = new FormData()
    form.append('file', file)
    return api.post('/admin/upload', form)
  },
  async deleteUpload(id) { return api.delete(`/admin/upload/${id}`) },

  // ---- 系统配置 ----
  async getConfig() { return api.get('/admin/config') },
  async updateConfig(data) { return api.put('/admin/config', data) },
  async testCosConfig(data) { return api.post('/admin/config/test-cos', data) },
  async createConfig(data) { return api.post('/admin/config', data) },
  async deleteConfig(id) { return api.delete(`/admin/config/${id}`) },
  async getConfigGroups() { return api.get('/admin/configGroups') },
  async getConfigGroupDetail(id) { return api.get(`/admin/configGroups/${id}`) },
  async createConfigGroup(data) { return api.post('/admin/configGroups', data) },
  async updateConfigGroup(id, data) { return api.put(`/admin/configGroups/${id}`, data) },
  async deleteConfigGroup(id) { return api.delete(`/admin/configGroups/${id}`) },
  async getSystemLogs(params) { return api.get('/admin/system-logs', { params: p(params) }) },
  async getCrawlerLogs(params) { return api.get('/admin/crawlers', { params: p(params || {}) }) },
  async getCrawlerStats(params) { return api.get('/admin/crawlers/stats', { params: p(params || {}) }) },
  async getCrawlerBotTypes() { return api.get('/admin/crawlers/bot-types') },
  async cleanupCrawlerLogs(params) { return api.delete('/admin/crawlers/cleanup', { params: p(params || {}) }) },

  // ---- AI 渠道管理 ----
  async getAiChannels(params) { return api.get('/admin/ai-channels', { params: p(params) }) },
  async getAiChannelDetail(id) { return api.get(`/admin/ai-channels/${id}`) },
  async createAiChannel(data) { return api.post('/admin/ai-channels', data) },
  async updateAiChannel(id, data) { return api.put(`/admin/ai-channels/${id}`, data) },
  async deleteAiChannel(id) { return api.delete(`/admin/ai-channels/${id}`) },
  async testAiChannel(id) { return api.post(`/admin/ai-channels/${id}/test`) },

  // ---- AI 提示词模板 ----
  async getAiTemplates(params) { return api.get('/admin/ai-templates', { params: p(params || {}) }) },
  async getAiTemplateDetail(id) { return api.get(`/admin/ai-templates/${id}`) },
  async createAiTemplate(data) { return api.post('/admin/ai-templates', data) },
  async updateAiTemplate(id, data) { return api.put(`/admin/ai-templates/${id}`, data) },
  async deleteAiTemplate(id) { return api.delete(`/admin/ai-templates/${id}`) },

  // ---- AI 关键词管理 ----
  async getAiKeywords(params) { return api.get('/admin/ai-keywords', { params: p(params) }) },
  async getAiKeywordDetail(id) { return api.get(`/admin/ai-keywords/${id}`) },
  async createAiKeyword(data) { return api.post('/admin/ai-keywords', data) },
  async updateAiKeyword(id, data) { return api.put(`/admin/ai-keywords/${id}`, data) },
  async deleteAiKeyword(id) { return api.delete(`/admin/ai-keywords/${id}`) },
  async generateAiArticle(id, count) { return api.post(`/admin/ai-keywords/${id}/generate`, { count }) },
  async batchGenerateAi(params) { return api.post('/admin/ai-keywords/batch-generate', params) },

  // ---- AI 生成任务 ----
  async getAiTasks(params) { return api.get('/admin/ai-tasks', { params: p(params) }) },
  async getAiTaskDetail(id) { return api.get(`/admin/ai-tasks/${id}`) },
  async deleteAiTask(id) { return api.delete(`/admin/ai-tasks/${id}`) },
  async retryAiTask(id) { return api.post(`/admin/ai-tasks/${id}/run`) },
  async batchRetryAiTasks(batch = 5) { return api.post('/admin/ai-tasks/consume', { batch }, { timeout: 120000 }) },
  async publishAiTask(id) { return api.post(`/admin/ai-tasks/${id}/publish`, {}, { timeout: 60000 }) },
  async batchPublishAiTasks(batch = 3) { return api.post('/admin/ai-tasks/batch-publish', { batch }, { timeout: 120000 }) },
  async cleanupAiTasks() { return api.delete('/admin/ai-tasks/cleanup') },
  async getAiTaskStats() { return api.get('/admin/ai-tasks/stats') },

  // ---- AI 调用日志 ----
  async getAiLogs(params) { return api.get('/admin/ai-logs', { params: p(params) }) },
  async getAiLogStats() { return api.get('/admin/ai-logs/stats') },
  async getAiSchedules(params) { return api.get('/admin/ai-schedules', { params: p(params || {}) }) },
  async getAiScheduleDetail(id) { return api.get(`/admin/ai-schedules/${id}`) },
  async createAiSchedule(data) { return api.post('/admin/ai-schedules', data) },
  async updateAiSchedule(id, data) { return api.put(`/admin/ai-schedules/${id}`, data) },
  async deleteAiSchedule(id) { return api.delete(`/admin/ai-schedules/${id}`) },
  async planAiSchedule(id, date) { return api.post(`/admin/ai-schedules/${id}/plan`, date ? { date } : {}) },
  async getAiScheduleSlots(id, params) { return api.get(`/admin/ai-schedules/${id}/slots`, { params: p(params || {}) }) },
}

export default { adminApi }
