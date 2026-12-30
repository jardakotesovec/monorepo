import path from 'node:path';
import vue from '@vitejs/plugin-vue';
import {viteStaticCopy} from 'vite-plugin-static-copy';
import {translations} from './translations.js';

const root = path.resolve(import.meta.dirname, '../../../../..');
const core = path.join(root, 'packages/core');

/**
 * Builds the editorial interface of the application in this directory into its
 * public/build, where Laravel's @vite finds it. All of them share the component
 * library, the core and what npm has installed in the root of the repository.
 */
export const editorialConfig =
	(application) =>
	({mode}) => ({
		root: application,
		base: './',
		publicDir: false,
		plugins: [
			translations({
				sources: [
					path.join(root, 'lib/ui-library/src'),
					path.join(core, 'resources/js/editorial'),
					path.join(application, 'resources/js/editorial'),
				],
				lang: [path.join(core, 'lang'), path.join(application, 'lang')],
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
					{src: `${root}/node_modules/mathjax/**/*`, dest: 'mathjax'},
					{
						src: `${root}/node_modules/@mathjax/mathjax-newcm-font/svg/dynamic/*.js`,
						dest: 'mathjax-fonts/mathjax-newcm-font/svg/dynamic',
					},
					{
						src: `${root}/node_modules/vivliostyle-pdf/public/fonts/*`,
						dest: 'vivliostyle-pdf/fonts',
					},
					{
						src: `${root}/node_modules/vivliostyle-pdf/public/woff2/*`,
						dest: 'vivliostyle-pdf/woff2',
					},
				],
			}),
		],
		assetsInclude: ['**/*.wasm'],
		resolve: {
			alias: {
				'@': path.join(root, 'lib/ui-library/src'),
				'~core': path.join(core, 'resources/js'),
				'pandoc-core': path.join(root, 'node_modules/pandoc-wasm/src'),
			},
			dedupe: ['vue', 'pinia', 'vue-router'],
		},
		build: {
			outDir: path.join(application, 'public/build'),
			emptyOutDir: true,
			manifest: 'manifest.json',
			sourcemap: mode === 'development',
			rolldownOptions: {
				input: path.join(application, 'resources/js/editorial/main.js'),
			},
		},
	});
