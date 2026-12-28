import path from 'path';
import vue from '@vitejs/plugin-vue';
import {packageDir} from './.storybook/packageDir.js';

export default {
	base: process.env.PKP_DOCS_VERSION
		? '/dev/ui-library/' + process.env.PKP_DOCS_VERSION
		: '/',
	plugins: [
		vue({
			template: {
				compilerOptions: {
					isCustomElement: (tag) => tag.startsWith('sciflow-'),
				},
			},
		}),
	],
	resolve: {
		alias: {
			'@': path.resolve(__dirname, './src'),
			'pandoc-core': path.resolve(packageDir('pandoc-wasm'), 'src'),
		},
	},
};
