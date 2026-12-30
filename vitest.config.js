import path from 'node:path';
import vue from '@vitejs/plugin-vue';
import {defineConfig} from 'vitest/config';

/** Tests of the scripts of the packages, the applications and the plugins. Those of lib/ui-library run there. */
export default defineConfig({
	plugins: [vue()],
	resolve: {
		alias: {
			'@': path.resolve(import.meta.dirname, 'lib/ui-library/src'),
			'~core': path.resolve(import.meta.dirname, 'packages/core/resources/js'),
		},
	},
	test: {include: ['{packages/**/,apps/*/,apps/*/plugins/*/}resources/js/**/*.test.js']},
});
