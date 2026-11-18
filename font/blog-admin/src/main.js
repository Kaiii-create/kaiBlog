import { createApp } from 'vue'
import { createPinia } from 'pinia'
import ElementPlus from 'element-plus'
import zhCn from 'element-plus/es/locale/lang/zh-cn'
import 'element-plus/dist/index.css'
import 'element-plus/theme-chalk/dark/css-vars.css'
import * as ElementPlusIconsVue from '@element-plus/icons-vue'
import App from './App.vue'
import router from './router'
import { useThemeStore } from './stores/theme'
import { useAdminStore } from './stores/admin'
import { adminApi } from './api'
import { applySiteBranding } from './utils/siteBranding'
import './assets/styles/main.scss'

const appBase = (import.meta.env.BASE_URL || '/').replace(/\/+$/, '/')
const loginUrl = `${appBase}login`

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)
app.use(ElementPlus, {
  locale: zhCn,
})

const themeStore = useThemeStore()
themeStore.init()

adminApi.getSiteConfig()
  .then((res) => {
    if (res.code === 0) {
      applySiteBranding(res.data || {})
    }
  })
  .catch(() => {})

for (const [key, component] of Object.entries(ElementPlusIconsVue)) {
  app.component(key, component)
}

const adminStore = useAdminStore()
if (adminStore.isLoggedIn) {
  adminApi.getProfile()
    .then((res) => {
      if (res.code === 0) adminStore.setProfile(res.data)
    })
    .catch(() => {
      if (!window.location.pathname.includes('/login')) {
        window.location.href = loginUrl
      }
    })
}

app.mount('#app')
