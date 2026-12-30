import {createRequire} from 'node:module';
import path from 'node:path';
import Vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/postcss';

const root = path.resolve(import.meta.dirname, '../../../../..');
// The version that belongs to the plugin. The editorial interface uses an older one.
const from = createRequire(import.meta.url);
const tailwind = createRequire(from.resolve('@tailwindcss/postcss')).resolve(
	'tailwindcss/index.css',
);

/**
 * Scripts and styles of the public website, for the application in this directory: into its public/build-site.
 * The entries are paths from the root of the repository. A theme names them in its layouts.
 */
export const siteConfig = (application, entries) => ({
	root,
	plugins: [Vue()],
	publicDir: false,
	base: './',
	resolve: {alias: {tailwindcss: tailwind}},
	css: {
		// The settings in package.json are for the editorial interface.
		postcss: {plugins: [tailwindcss()]},
	},
	build: {
		outDir: path.join(application, 'public/build-site'),
		emptyOutDir: true,
		manifest: 'manifest.json',
		// Fonts and pictures stay files, so that pages load only those they need.
		assetsInlineLimit: 0,
		rollupOptions: {
			input: entries.map((name) => path.join(root, name)),
		},
	},
});
