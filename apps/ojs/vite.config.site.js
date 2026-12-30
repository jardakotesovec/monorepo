import {siteConfig} from '../../packages/core/resources/js/build/siteConfig.js';

export default siteConfig(import.meta.dirname, [
	'packages/eidos/resources/js/main.js',
	'packages/eidos/resources/js/system.js',
	'packages/default-theme/resources/less/ojs.less',
	'packages/default-theme/resources/js/main.js',
	'packages/default-theme/resources/js/citation.js',
	'packages/default-theme/resources/js/comments.js',
	'packages/default-theme/resources/js/highlights.js',
	'packages/default-theme/resources/js/usage-chart.js',
]);
