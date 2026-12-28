import path from 'node:path';
import vue from '@vitejs/plugin-vue';
import {defineConfig} from 'vite';
import {viteStaticCopy} from 'vite-plugin-static-copy';
import {translations} from './resources/js/build/translations.js';

const root = import.meta.dirname;

/** Builds the editorial interface into public/build, where Laravel's @vite finds it. */
export default defineConfig(({mode}) => ({
	base: './',
	publicDir: false,
	plugins: [
		translations({
			sources: [
				path.join(root, 'lib/ui-library/src'),
				path.join(root, 'resources/js/editorial'),
			],
			lang: path.join(root, 'lang'),
		}),
		vue({
			template: {
				compilerOptions: {
					isCustomElement: (tag) => tag.startsWith('sciflow-'),
				},
			},
		}),
		// What MathJax and the PDF of an article's text fetch themselves, by names that must stay as they are.
		viteStaticCopy({
			targets: [
				{src: 'node_modules/mathjax/**/*', dest: 'mathjax'},
				{
					src: 'node_modules/@mathjax/mathjax-newcm-font/svg/dynamic/*.js',
					dest: 'mathjax-fonts/mathjax-newcm-font/svg/dynamic',
				},
				{
					src: 'node_modules/vivliostyle-pdf/public/fonts/*',
					dest: 'vivliostyle-pdf/fonts',
				},
				{
					src: 'node_modules/vivliostyle-pdf/public/woff2/*',
					dest: 'vivliostyle-pdf/woff2',
				},
			],
		}),
	],
	assetsInclude: ['**/*.wasm'],
	resolve: {
		alias: {
			'@': path.join(root, 'lib/ui-library/src'),
			'pandoc-core': path.join(root, 'node_modules/pandoc-wasm/src'),
		},
		dedupe: ['vue', 'pinia', 'vue-router'],
	},
	build: {
		outDir: path.join(root, 'public/build'),
		emptyOutDir: true,
		manifest: 'manifest.json',
		sourcemap: mode === 'development',
		rolldownOptions: {
			input: path.join(root, 'resources/js/editorial/main.js'),
		},
	},
}));
