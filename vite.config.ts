import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import { VitePWA } from 'vite-plugin-pwa'


export default defineConfig({
  plugins: [react(),
    VitePWA({
      registerType: 'autoUpdate',
      injectRegister: 'auto',
      workbox: {
        globPatterns: ['**/*.{js,css,html,ico,png,svg}']
      },
      manifest: {
        name: 'Śpiewnik Św. Pawła',
        short_name: 'Śpiewnik',
        description: 'Zbiór pieśni bractwa Św Pawła',
        theme_color: '#ffffff',
        icons: [
          {
            src: 'small_logo.png',
            sizes: '192x192',
            type: 'image/png'
          },
          {
            src: 'small_logo.png',
            sizes: '512x512',
            type: 'image/png'
          }
        ]
      }
    })
  ],
})
