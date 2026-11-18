import { createRouter, createWebHistory } from 'vue-router'

const routes = [
  {
    path: '/login',
    alias: '/admin/login',
    name: 'AdminLogin',
    component: () => import('../views/auth/AdminLogin.vue'),
    meta: { title: '后台登录' },
  },
  {
    path: '/',
    alias: '/admin',
    component: () => import('../layouts/AdminLayout.vue'),
    redirect: '/dashboard',
    children: [
      { path: 'dashboard', name: 'Dashboard', component: () => import('../views/dashboard/Dashboard.vue'), meta: { title: '控制台' } },
      { path: 'categories', name: 'AdminCategories', component: () => import('../views/categories/CategoryList.vue'), meta: { title: '栏目管理' } },
      { path: 'tags', name: 'AdminTags', component: () => import('../views/tags/TagList.vue'), meta: { title: '标签管理' } },
      { path: 'friend-links', name: 'AdminFriendLinks', component: () => import('../views/settings/FriendLinkList.vue'), meta: { title: '友情链接' } },
      { path: 'ad-slots', name: 'AdminAdSlots', component: () => import('../views/settings/AdSlotList.vue'), meta: { title: '广告位管理' } },
      { path: 'ads', name: 'AdminAds', component: () => import('../views/settings/AdList.vue'), meta: { title: '广告内容' } },
      { path: 'articles', name: 'AdminArticles', component: () => import('../views/articles/ArticleList.vue'), meta: { title: '文章管理' } },
      { path: 'articles/create', name: 'ArticleCreate', component: () => import('../views/articles/ArticleForm.vue'), meta: { title: '发布文章' } },
      { path: 'articles/edit/:id', name: 'ArticleEdit', component: () => import('../views/articles/ArticleForm.vue'), meta: { title: '编辑文章' } },
      { path: 'tutorials', name: 'AdminTutorials', component: () => import('../views/tutorials/TutorialList.vue'), meta: { title: '教程管理' } },
      { path: 'tutorials/create', name: 'TutorialCreate', component: () => import('../views/tutorials/TutorialForm.vue'), meta: { title: '新建教程' } },
      { path: 'tutorials/edit/:id', name: 'TutorialEdit', component: () => import('../views/tutorials/TutorialForm.vue'), meta: { title: '编辑教程' } },
      { path: 'tutorials/:id/chapters', name: 'TutorialChapters', component: () => import('../views/tutorials/TutorialChapters.vue'), meta: { title: '章节管理' } },
      { path: 'users', name: 'AdminUsers', component: () => import('../views/users/UserList.vue'), meta: { title: '用户管理' } },
      { path: 'comments', name: 'AdminComments', component: () => import('../views/comments/CommentList.vue'), meta: { title: '评论管理' } },
      { path: 'messages', name: 'AdminMessages', component: () => import('../views/messages/MessageList.vue'), meta: { title: '消息管理' } },
      { path: 'uploads', name: 'AdminUploads', component: () => import('../views/uploads/UploadList.vue'), meta: { title: '文件管理' } },
      { path: 'settings', name: 'AdminSettings', component: () => import('../views/settings/SystemSettings.vue'), meta: { title: '系统配置' } },
      { path: 'config-groups', name: 'AdminConfigGroups', component: () => import('../views/settings/ConfigGroupList.vue'), meta: { title: '参数分类' } },
      { path: 'system-logs', name: 'AdminSystemLogs', component: () => import('../views/settings/SystemLogList.vue'), meta: { title: '系统日志' } },
      { path: 'crawlers', name: 'AdminCrawlers', component: () => import('../views/settings/CrawlerLogList.vue'), meta: { title: '蜘蛛日志' } },
      { path: 'admins', name: 'AdminAdmins', component: () => import('../views/admins/AdminList.vue'), meta: { title: '管理员管理' } },
      { path: 'roles', name: 'AdminRoles', component: () => import('../views/roles/RoleList.vue'), meta: { title: '角色管理' } },
      { path: 'permissions', name: 'AdminPermissions', component: () => import('../views/permissions/PermissionList.vue'), meta: { title: '权限管理' } },
      { path: 'ai/channels', name: 'AiChannels', component: () => import('../views/ai/channels/ChannelList.vue'), meta: { title: 'AI 渠道管理', menuGroup: 'ai' } },
      { path: 'ai/schedules', name: 'AiSchedules', component: () => import('../views/ai/schedules/ScheduleList.vue'), meta: { title: 'AI 发文调度', menuGroup: 'ai' } },
      { path: 'ai/keywords', name: 'AiKeywords', component: () => import('../views/ai/keywords/KeywordList.vue'), meta: { title: 'AI 关键词', menuGroup: 'ai' } },
      { path: 'ai/templates', name: 'AiTemplates', component: () => import('../views/ai/templates/TemplateList.vue'), meta: { title: 'AI 提示词模板', menuGroup: 'ai' } },
      { path: 'ai/tasks', name: 'AiTasks', component: () => import('../views/ai/tasks/TaskList.vue'), meta: { title: 'AI 生成任务', menuGroup: 'ai' } },
      { path: 'ai/logs', name: 'AiLogs', component: () => import('../views/ai/logs/LogList.vue'), meta: { title: 'AI 调用日志', menuGroup: 'ai' } },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
})

router.beforeEach((to, from, next) => {
  document.title = to.meta.title ? `${to.meta.title} - 后台管理` : '后台管理'
  const token = localStorage.getItem('admin_token')
  if (to.name !== 'AdminLogin' && !token) {
    return next('/login')
  }
  next()
})

export default router
