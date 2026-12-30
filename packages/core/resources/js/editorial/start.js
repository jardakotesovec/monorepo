import {createApp, watch} from 'vue';
import {createPinia} from 'pinia';
import PrimeVue from 'primevue/config';
import FloatingVue from 'floating-vue';
import {ofetch} from 'ofetch';
import translations from 'virtual:translations';
import {defineApp} from '@/app/app.js';
import stripUnsafeHtml from '@/directives/stripUnsafeHtml.js';
import {useSessionStore} from '@/stores/sessionStore';
import {loadPlugins} from './plugins/loadPlugins.js';
import {createEditorialRouter} from './routes.js';
import {setUpRuntime, updateRuntime} from './runtime.js';
import {getSiteMenuItems} from './siteMenu.js';
import {siteRoutes} from './siteRoutes.js';
import '@/styles/fonts.css';
import '@/styles/_global.less';
import '@/styles/app.less';

const config = JSON.parse(
	document.getElementById('editorial-config').textContent,
);

async function start({definition = {}, routes, getMenuItems, helpUrl, extend}) {
	defineApp(definition);
	const [{data: me}, {default: messages}] = await Promise.all([
		ofetch(`${config.apiUrl}/me`, {headers: {Accept: 'application/json'}}),
		(translations[config.locale] ?? translations.en)(),
	]);

	setUpRuntime({config, me, messages, helpUrl});

	// Only now: many modules of the library read window.pkp when they are loaded.
	const [{default: EditorialApp}, {loadEditorLanguage}] = await Promise.all([
		import('./EditorialApp.vue'),
		import('@/components/Form/fields/richText/languages.js'),
	]);
	await loadEditorLanguage(config.locale);
	const pinia = createPinia();
	const plugins = await loadPlugins(config.plugins, {
		pinia,
		extend,
		basePath: me.context ? '/plugins' : '/admin/plugins',
	});
	const pluginPages = plugins.registry?.pages ?? [];
	const app = createApp(EditorialApp, {
		config,
		menus: {getMenuItems, getSiteMenuItems},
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
			...(me.context ? routes : siteRoutes),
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

/**
 * Starts the editorial interface with what the application puts into it:
 *
 * - `definition`: what it has differently on the pages that all have, see app/app.js of the library
 * - `routes`, `getMenuItems`: its pages and its menu, both with those of the core in them. The administration is the same everywhere
 * - `helpUrl`: its manual
 * - `extend(registry)`: changes pages of the core as a plugin does, see plugins/registry.js
 */
export function startEditorial(application) {
	start(application).catch((error) => {
		if (error.status === 401 && mayReload()) {
			window.location.reload(); // the server leads to the login page
			return;
		}

		// The messages may be what could not be loaded, so the page brings this one itself.
		document.getElementById('app').textContent = config.startError;
		throw error;
	});
}
