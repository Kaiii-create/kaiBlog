import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import { fileURLToPath, URL } from 'node:url'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const base = env.VITE_ADMIN_BASE || '/kaiii/'

  return {
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    }
  },
  css: {
    preprocessorOptions: {
      scss: {
        api: 'modern-compiler',
      }
    }
  },
  base,
  server: {
    port: 5174,
    host: true,
    proxy: {
      '/admin': {
        target: env.VITE_DEV_PROXY_TARGET || 'http://127.0.0.1:8000',
        changeOrigin: true,
        bypass(req) {
          // POST/PUT/DELETE = API 调用，直接代理
          if (req.method !== 'GET') return null
          // GET 请求：只有 Accept 要 JSON 的才走代理（API 调用）
          const accept = req.headers.accept || ''
          if (accept.includes('application/json')) return null
          // 其他 GET 请求（页面导航、静态资源）走本地 SPA
          return req.url
        }
      },
      '/api': {
        target: env.VITE_DEV_PROXY_TARGET || 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
      '/uploads': {
        target: env.VITE_DEV_PROXY_TARGET || 'http://127.0.0.1:8000',
        changeOrigin: true,
      }
    }
  },
  build: {
    outDir: 'dist',
    assetsDir: 'assets',
  }
}
})
