import path from 'node:path';
import vue from '@vitejs/plugin-vue';
import {defineConfig} from 'vite';
import {findKeysIn, readMessages} from './translations.js';

const coreMessages = path.resolve(import.meta.dirname, '../../../lang/en');

/**
 * The build of a plugin's scripts for the editorial interface, see
 * buildPlugin.mjs. A plugin that needs more has a `vite.config.js` of its own:
 *
 *   export default mergeConfig(pluginConfig(import.meta.dirname), {…});
 *
 * `resources/js/editorial.js` becomes `dist/editorial.js`, and its styles
 * `dist/editorial.css`. Vue and Pinia are those of the application, the rest of the
 * library is in `pkp.modules`.
 */
export function pluginConfig(
	directory,
	{entry = 'resources/js/editorial.js'} = {},
) {
	return defineConfig({
		root: directory,
		publicDir: false,
		plugins: [vue(), pluginMessages(directory)],
		define: {'process.env.NODE_ENV': JSON.stringify('production')},
		build: {
			outDir: path.join(directory, 'dist'),
			// There may be scripts for the public pages too.
			emptyOutDir: false,
			lib: {
				entry: path.join(directory, entry),
				name: 'plugin',
				formats: ['iife'],
				fileName: () => 'editorial.js',
				cssFileName: 'editorial',
			},
			rolldownOptions: {
				external: ['vue', 'pinia', 'vue-router'],
				output: {
					globals: {
						vue: 'pkp.modules.vue',
						pinia: 'pkp.modules.pinia',
						'vue-router': 'pkp.modules.vueRouter',
					},
				},
			},
		},
	});
}

/**
 * The application sends a plugin's own messages to the browser. This tells it
 * which of the others the plugin uses, and warns of those that do not exist.
 */
function pluginMessages(directory) {
	return {
		name: 'plugin-messages',

		generateBundle() {
			const own = readMessages(
				...['lang', 'lang-ojs', 'lang-omp', 'lang-ops'].map((lang) =>
					path.join(directory, lang, 'en'),
				),
			);
			const shared = [...findKeysIn([path.join(directory, 'resources/js')])]
				.filter((key) => !(key in own))
				.sort();
			// The plugin is in `plugins/{name}` of an application. One of `packages/plugins` finds nothing there, as it
			// can only use messages that every application has: its own and those of the core.
			const known = readMessages(
				coreMessages,
				path.resolve(directory, '../../lang/en'),
			);
			const missing = shared.filter((key) => !(key in known));

			if (missing.length) {
				this.warn(`There is no message for ${missing.join(', ')}`);
			}

			this.emitFile({
				type: 'asset',
				fileName: 'editorial.messages.json',
				source: JSON.stringify(shared.filter((key) => key in known)),
			});
		},
	};
}
