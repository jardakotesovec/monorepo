import path from 'node:path';
import {build, mergeConfig} from 'vite';
import {pluginConfig} from './plugin.js';

/**
 * Builds the scripts of a plugin for the editorial interface:
 *
 *   npm run build:plugin apps/ojs/plugins/funding
 *   npm run build:plugin apps/ojs/plugins/funding -- --watch
 */
const [directory, ...options] = process.argv.slice(2);

if (!directory) {
	console.error('Which plugin? npm run build:plugin apps/ojs/plugins/{name}');
	process.exit(1);
}

await build(
	mergeConfig(pluginConfig(path.resolve(directory)), {
		configFile: false,
		build: {watch: options.includes('--watch') ? {} : null},
	}),
);
