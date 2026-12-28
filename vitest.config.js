import path from 'node:path';
import {defineConfig} from 'vitest/config';

/** Tests of the application's own scripts. Those of lib/ui-library run there. */
export default defineConfig({
	resolve: {
		alias: {'@': path.resolve(import.meta.dirname, 'lib/ui-library/src')},
	},
	test: {include: ['resources/js/**/*.test.js']},
});
