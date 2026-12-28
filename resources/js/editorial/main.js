import {createApp, watch} from 'vue';
import {createPinia} from 'pinia';
import PrimeVue from 'primevue/config';
import FloatingVue from 'floating-vue';
import {ofetch} from 'ofetch';
import translations from 'virtual:translations';
import stripUnsafeHtml from '@/directives/stripUnsafeHtml.js';
import {useSessionStore} from '@/stores/sessionStore';
import {loadPlugins} from './plugins/loadPlugins.js';
import {createEditorialRouter, routes} from './router.js';
import {setUpRuntime, updateRuntime} from './runtime.js';
import {siteRoutes} from './siteRoutes.js';
import '@/styles/fonts.css';
import '@/styles/_global.less';
import '@/styles/app.less';

const config = JSON.parse(
	document.getElementById('editorial-config').textContent,
);

async function start() {
	const [{data: me}, {default: messages}] = await Promise.all([
		ofetch(`${config.apiUrl}/me`, {headers: {Accept: 'application/json'}}),
		(translations[config.locale] ?? translations.en)(),
	]);

	setUpRuntime({config, me, messages});

	// Only now: many modules of the library read window.pkp when they are loaded.
	const [{default: EditorialApp}, {loadEditorLanguage}] = await Promise.all([
		import('./EditorialApp.vue'),
		import('@/components/Form/fields/richText/languages.js'),
	]);
	await loadEditorLanguage(config.locale);
	const pinia = createPinia();
	const plugins = await loadPlugins(config.plugins, {
		pinia,
		basePath: me.journal ? '/plugins' : '/admin/plugins',
	});
	const pluginPages = plugins.registry?.pages ?? [];
	const app = createApp(EditorialApp, {
		config,
		pluginPages,
		failedPlugins: plugins.failed,
	});

	app.use(pinia);
	plugins.registry?.install(app);
	const session = useSessionStore();
	session.start(me);
	watch(() => session.owner, updateRuntime, {flush: 'sync'});
	app.use(
		createEditorialRouter(config.baseUrl, [
			...(me.journal ? routes : siteRoutes),
			...pluginPages.map(({route}) => route),
		]),
	);
	app.use(PrimeVue, {unstyled: true});
	app.use(FloatingVue, {
		themes: {
			'pkp-tooltip': {
				$extend: 'tooltip',
				triggers: ['hover', 'focus'],
				delay: {show: 0, hide: 0},
			},
		},
	});
	app.directive('strip-unsafe-html', stripUnsafeHtml);
	app.mount('#app');
}

const RELOADED_AT = 'editorialReloadedAt';

/** Once. If the server shows the page again and the API still knows nobody, loading it over and over does not help. */
function mayReload() {
	try {
		const last = Number(sessionStorage.getItem(RELOADED_AT));
		sessionStorage.setItem(RELOADED_AT, Date.now());
		return Date.now() - last > 10_000;
	} catch {
		return false; // no storage, so nobody would know that it was done already
	}
}

start().catch((error) => {
	if (error.status === 401 && mayReload()) {
		window.location.reload(); // the server leads to the login page
		return;
	}

	// The messages may be what could not be loaded, so the page brings this one itself.
	document.getElementById('app').textContent = config.startError;
	throw error;
});
