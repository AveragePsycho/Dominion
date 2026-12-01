// vite.config.js
import { defineConfig } from 'vite';
import path from 'path';

export default defineConfig({
  root: path.resolve(__dirname, 'public'), // wherever index.html lives
  base: '/',
  publicDir: path.resolve(__dirname, 'public/assets'),
  build: {
    outDir: path.resolve(__dirname, 'dist'), // prod build goes here
    emptyOutDir: true, // wipe it each build
    rollupOptions: {
        input: {
            main: path.resolve(__dirname, 'public/index.html'),
        }
    },
  },
  server: {
    port: 8080, // Dev server port
    hmr: {
      overlay: true, // errors show up in the page
    },
  },
  optimizeDeps: {
    include: [],
  },
});
