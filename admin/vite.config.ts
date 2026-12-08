import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// L'admin est servie par Symfony sur /admin ; les fichiers compilés vont dans public/admin-app.
export default defineConfig({
  plugins: [react()],
  base: '/admin-app/',
  build: { outDir: '../public/admin-app', emptyOutDir: true, manifest: true, sourcemap: false },
  // La police et le logo sont pris dans assets/ (partagés avec le site public), hors du dossier admin.
  server: { proxy: { '/api': 'http://127.0.0.1:8765' }, fs: { allow: ['..'] } },
  test: { environment: 'node' },
});
