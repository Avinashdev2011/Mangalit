import { defineConfig } from 'vite';

export default defineConfig({
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    rollupOptions: {
      input: 'src/input.css',
      output: {
        assetFileNames: 'style.[ext]',
      },
    },
  },
}); 