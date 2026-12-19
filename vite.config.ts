import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import laravel from 'laravel-vite-plugin'
import tailwind from '@tailwindcss/vite'
import AutoImport from 'unplugin-auto-import/vite'
import Components from 'unplugin-vue-components/vite'
import Icons from 'unplugin-icons/vite'
import IconsResolver from 'unplugin-icons/resolver'
import { FileSystemIconLoader } from 'unplugin-icons/loaders'
import { fileURLToPath } from 'node:url'

export default defineConfig({
  resolve: { alias: { '@': fileURLToPath(new URL('./resources', import.meta.url)) } },
  plugins: [
    laravel({ input: ['resources/application/main.ts', 'resources/css/admin.css'], refresh: true }),
    vue(), tailwind(),
    AutoImport({
      imports: ['vue', { '@vueuse/core': ['useScroll'], '@inertiajs/vue3': ['usePage','useForm','router'] }],
      dirs: ['resources/utils'], dts: 'resources/auto-imports.d.ts',
    }),
    Components({
      dirs: ['resources/components'], dts: 'resources/components.d.ts',
      resolvers: [
        IconsResolver({ customCollections: ['custom'] }),
        name => name.startsWith('Headless') ? { name: name.slice(8), from: '@headlessui/vue' } : undefined,
      ],
    }),
    Icons({ compiler: 'vue3', customCollections: { custom: FileSystemIconLoader('./resources/icons/custom') } }),
  ],
})
