import DoajArticles from './DoajArticles.vue';

pkp.registry.addPage({
	path: 'doaj/articles',
	title: 'plugins.importexport.doaj.articles',
	component: DoajArticles,
	requires: {permission: 'importExport'},
	menu: {label: 'plugins.generic.doaj.displayName', parent: 'content'},
});
