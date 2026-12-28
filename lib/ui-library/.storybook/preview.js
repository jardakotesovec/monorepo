/** @type { import('@storybook/vue3-vite').Preview } */

import {withThemeByDataAttribute} from '@storybook/addon-themes';
import {mockDateDecorator} from 'storybook-mock-date-decorator';
import PrimeVue from 'primevue/config';

import {setup} from '@storybook/vue3-vite';

import stripUnsafeHtml from '@/directives/stripUnsafeHtml.js';

import FloatingVue from 'floating-vue';

import ModalManager from '@/components/Modal/ModalManager.vue';

import '../src/styles/fonts.css';
import '../src/styles/_import.less';
import '../src/styles/_global.less';
import {allModes} from './modes';
import {initialize, mswLoader} from 'msw-storybook-addon';

import {createPinia, setActivePinia} from 'pinia';
import {createMemoryHistory, createRouter} from 'vue-router';
import {http, HttpResponse} from 'msw';
import {useSessionStore} from '@/stores/sessionStore';
import {sessionMock} from '@/mockFactories/sessionMock';

// Initialize MSW
initialize(
	{
		onUnhandledRequest: (request) => {
			if (request.url.includes('://mock/')) {
				console.error(`Unhandled ${request.method} request to ${request.url}.

        This exception has been only logged in the console, however, it's strongly recommended to resolve this error as you don't want unmocked data in Storybook stories.

        If you wish to mock an error response, please refer to this guide: https://mswjs.io/docs/recipes/mocking-error-responses
      `);
			}
		},
	},
	[
		// Every side modal shows it in its header.
		http.get('*/me/notifications/unreadCount', () =>
			HttpResponse.json({data: {unread: 0}}),
		),
	],
);

// Pages read the open tab and the page of a list from the address.
const page = {render: () => null};
/** Links lead to these, which are not there in Storybook. */
const linkedPages = [
	'contexts',
	'dashboard.editorial',
	'failedJobs',
	'jobs',
	'siteSettings',
	'submission',
	'systemInfo',
	'tool',
	'tools',
];
const router = createRouter({
	history: createMemoryHistory(),
	routes: [
		...linkedPages.map((name) => ({name, path: `/${name}`, component: page})),
		{path: '/:page(.*)*', component: page},
	],
});

setup((app) => {
	app.use(router);
	app.use(PrimeVue, {
		unstyled: true,
	});

	app.use(FloatingVue, {
		themes: {
			'pkp-tooltip': {
				$extend: 'tooltip',
				triggers: ['hover', 'focus'],
				delay: {
					show: 0,
					hide: 0,
				},
			},
		},
	});

	app.directive('strip-unsafe-html', stripUnsafeHtml);
});

const preview = {
	loaders: [mswLoader],
	decorators: [
		withThemeByDataAttribute({
			themes: {
				ltr: 'ltr',
				rtl: 'rtl',
			},
			defaultTheme: 'ltr',
		}),
		(story, {globals}) => {
			// withThemeByDataAttribute sets it after rendering, too late for TinyMCE.
			document.body.setAttribute('dir', globals.theme || 'ltr');
			return story();
		},
		(story) => ({
			components: {story},
			template: '<div style="padding: 10px;"><story /></div>',
		}),
		/** Globally Available Dialog */
		(story) => ({
			components: {story, ModalManager},
			template: `<div>
				<ModalManager></ModalManager>
				<story />
			</div>`,
		}),
		mockDateDecorator,
		(story) => {
			setActivePinia(createPinia());
			useSessionStore().start(sessionMock);
			return story();
		},
	],
	parameters: {
		// remove default storybook padding as it likely cuts off modals
		layout: 'fullscreen',
		controls: {
			expanded: true,
			matchers: {
				color: /(background|color)$/i,
				date: /Date$/i,
			},
		},
		direction: 'ltr',
		options: {
			storySort: {
				order: [
					'Guide',
					[
						'Page Architecture',
						'API Interactions',
						'Style',
						['Introduction'],
						'Vue Composition API',
						'Pinia Store',
						'Translation',
					],
					'Composables',
					'Components',
					'Forms',
					'ListPanel',
					'Pages',
				],
			},
		},
		viewport: {
			options: {
				large: {name: 'Large', styles: {width: '1280px', height: '1000px'}},
				/** For scrollable scenarios */
				largeHeight: {
					name: 'Large',
					styles: {width: '1280px', height: '1600px'},
				},
				/** For very long scrollable scenarios, like modals with long forms */
				extraLargeHeight: {
					name: 'Extra Large Height',
					styles: {width: '1280px', height: '2400px'},
				},
			},
		},
		chromatic: {
			modes: {
				desktop: allModes['desktop'],
				'desktop rtl': allModes['desktop rtl'],
			},
		},
	},
};

export default preview;
