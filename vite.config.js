import { defineConfig } from "vite";
import path from "path";
import tailwindcss from "@tailwindcss/vite";
import fullReload from "vite-plugin-full-reload";

const resolvePath = (relativePath) => path.resolve(__dirname, relativePath);

// https://vitejs.dev/config/
export default defineConfig(({ mode }) => ({
  plugins: [tailwindcss(), fullReload(["./resources/views/**/*.blade.php"])],
  root: resolvePath("./resources/app"),
  server: {
    strictPort: true,
    port: 5173,
  },
  build: {
    outDir: resolvePath("./public/build"),
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: [
        resolvePath("./resources/app/app.js"),
        resolvePath("./resources/app/app.css"),
      ],
    },
  },
  resolve: {
    alias: {
      "@": resolvePath("./resources/app"),
    },
  },
  base: mode === "production" ? "/build/" : "/",
}));
