import path from 'node:path';
import {packageDir} from './packageDir.js';

/** @type { import('@storybook/vue3-vite').StorybookConfig } */
const config = {
	stories: ['../src/**/*.mdx', '../src/**/*.stories.@(js|jsx|mjs|ts|tsx)'],
	addons: [
		'@storybook/addon-themes',
		'@storybook/addon-a11y',
		'@chromatic-com/storybook',
		'@storybook/addon-docs',
	],
	core: {
		disableTelemetry: true,
	},
	framework: {
		name: '@storybook/vue3-vite',
		options: {
			docgen: 'vue-component-meta',
		},
	},
	staticDirs: [
		'../public',
		'./public',
		'../src/docs',
		// What the application has in public/build, see vite.config.editorial.js
		{from: packageDir('mathjax'), to: '/build/mathjax'},
		{
			from: path.join(packageDir('@mathjax/mathjax-newcm-font'), 'svg/dynamic'),
			to: '/build/mathjax-fonts/mathjax-newcm-font/svg/dynamic',
		},
		...['fonts', 'woff2'].map((name) => ({
			from: path.join(packageDir('vivliostyle-pdf'), 'public', name),
			to: `/build/vivliostyle-pdf/${name}`,
		})),
	],
};
export default config;
