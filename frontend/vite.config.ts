import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// Saat pengembangan, permintaan /api diteruskan ke server Laravel (php artisan serve).
export default defineConfig({
  plugins: [react()],
  server: {
    proxy: {
      '/api': { target: 'http://localhost:8000', changeOrigin: true },
    },
  },
})
