// vite.config.js
import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'
import fs from 'node:fs'

// Serve admin.html for /admin/** in dev so pretty URLs work
function adminHtmlRewrite() {
  return {
    name: 'admin-html-rewrite',
    configureServer(server) {
      server.middlewares.use((req, res, next) => {
        const url = req.url || ''
        const isHtmlNav =
          url.startsWith('/admin') &&
          !url.includes('.') &&       // not a file (no dot)
          !url.startsWith('/admin.html')
        if (!isHtmlNav) return next()

        const html = fs.readFileSync(
          fileURLToPath(new URL('./admin.html', import.meta.url)),
          'utf-8'
        )
        res.statusCode = 200
        res.setHeader('Content-Type', 'text/html')
        res.end(html)
      })
    },
  }
}

export default defineConfig({
  plugins: [
    vue(),
    vueDevTools(),
    adminHtmlRewrite(),
  ],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  build: {
    rollupOptions: {
      input: {
        main: fileURLToPath(new URL('./index.html', import.meta.url)),
        admin: fileURLToPath(new URL('./admin.html', import.meta.url)),
      },
    },
  },
  server: {
    https: {
      key: fs.readFileSync('./certs/localhost.key'),
      cert: fs.readFileSync('./certs/localhost.crt'),
    },
    host: 'localhost',
    port: 5173,
    proxy: { '/api': 'http://localhost:8000' },
  },
})
