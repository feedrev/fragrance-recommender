import { cpSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig(({ isPreview }) => {
  if (!isPreview) {
    cpSync(
      fileURLToPath(new URL('../data/', import.meta.url)),
      fileURLToPath(new URL('./public/data/', import.meta.url)),
      { recursive: true },
    );
  }
  return { base: './', plugins: [vue()] };
});
