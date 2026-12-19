import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// في التطوير: أي طلب /api بيتحوّل لسيرفر لارافيل (php artisan serve)
export default defineConfig({
  plugins: [react()],
  server: { proxy: { '/api': 'http://127.0.0.1:8000' } },
});
