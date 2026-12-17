import { wordpressContent } from "./wordpress/content";
import { defineConfig } from "vite";
import react from "@vitejs/plugin-react-swc";
import path from "path";
import { componentTagger } from "lovable-tagger";

// Bundle analyzer (optional - uncomment to analyze bundle size)
// import { visualizer } from 'rollup-plugin-visualizer';

// https://vitejs.dev/config/
export default defineConfig(({ mode }) => ({
  base: mode === "wordpress" ? "/wp-content/themes/deyaa-react/app/" : "/",
  server: {
    host: "::",
    port: 8080,
  },
  plugins: [wordpressContent(mode === "wordpress" ? "/wp-content/themes/deyaa-react/app/" : "/"), react(), mode === "development" && componentTagger()].filter(Boolean),
  resolve: {
    alias: {
      "@": path.resolve(__dirname, "./src"),
    },
  },
  build: {
    manifest: true,
    outDir: mode === "wordpress" ? "wordpress/theme/app" : "dist",
    cssCodeSplit: true,
    assetsInlineLimit: 4096,
    rollupOptions: {
      output: {
        chunkFileNames: "assets/[name]-[hash].js",
        entryFileNames: "assets/[name]-[hash].js",
        assetFileNames: "assets/[name]-[hash].[ext]",
        manualChunks(id) {
          if (!id.includes("node_modules")) return;

          if (id.includes("/node_modules/three/")) return "three";
          if (id.includes("/node_modules/gsap/")) return "gsap";
          if (id.includes("@react-three/") || id.includes("@shadergradient/")) return "shader";

          // Keep the full React ecosystem in one chunk to avoid circular init errors.
          if (
            id.includes("react") ||
            id.includes("scheduler") ||
            id.includes("@radix-ui") ||
            id.includes("@tanstack") ||
            id.includes("lucide-react") ||
            id.includes("recharts") ||
            id.includes("sonner") ||
            id.includes("embla-carousel") ||
            id.includes("cmdk") ||
            id.includes("vaul") ||
            id.includes("react-day-picker") ||
            id.includes("react-resizable-panels") ||
            id.includes("input-otp") ||
            id.includes("next-themes") ||
            id.includes("@hookform") ||
            id.includes("react-hook-form") ||
            id.includes("@react-three") ||
            id.includes("@shadergradient") ||
            id.includes("three") ||
            id.includes("gsap") ||
            id.includes("lenis") ||
            id.includes("@tiptap")
          ) {
            return "react-vendor";
          }

          if (id.includes("date-fns")) return "date-vendor";
          if (id.includes("leaflet")) return "map-vendor";
        },
      },
    },
    chunkSizeWarningLimit: 1600,
    minify: "esbuild",
    sourcemap: false,
  },
}));
