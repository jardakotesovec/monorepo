import {siteConfig} from '../../packages/core/resources/js/build/siteConfig.js';

export default siteConfig(import.meta.dirname, [
	'packages/default-theme/resources/less/ops.less',
	'packages/default-theme/resources/js/main.js',
	'packages/default-theme/resources/js/citation.js',
	'packages/default-theme/resources/js/highlights.js',
	'packages/default-theme/resources/js/usage-chart.js',
]);
