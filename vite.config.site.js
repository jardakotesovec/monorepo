import {createRequire} from 'node:module';
import {defineConfig} from 'vite';
import Vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/postcss';

// The version that belongs to the plugin. The editorial interface uses an older one.
const from = createRequire(import.meta.url);
const tailwind = createRequire(from.resolve('@tailwindcss/postcss')).resolve('tailwindcss/index.css');

/** Scripts and styles of the public website. `npm run build:site` writes them to public/build-site. */
export default defineConfig({
	plugins: [Vue()],
	publicDir: false,
	base: './',
	resolve: {alias: {tailwindcss: tailwind}},
	css: {
		// The settings in package.json are for the editorial interface.
		postcss: {plugins: [tailwindcss()]},
	},
	build: {
		outDir: 'public/build-site',
		emptyOutDir: true,
		manifest: 'manifest.json',
		// Fonts and pictures stay files, so that pages load only those they need.
		assetsInlineLimit: 0,
		rollupOptions: {
			input: ['plugins/eidos/resources/js/main.js', 'plugins/eidos/resources/js/system.js'],
		},
	},
});
