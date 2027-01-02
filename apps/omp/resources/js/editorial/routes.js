import {useLocalize} from '@/composables/useLocalize';
import {doiRoutes} from '~core/editorial/doiRoutes.js';
import {managementRoutes} from '~core/editorial/managementRoutes.js';
import {workRoutes} from '~core/editorial/routes.js';
import {statisticsRoutes} from '~core/editorial/statisticsRoutes.js';

const {tk} = useLocalize();

/** The pages of the editorial interface, below the address of the press. */
export const routes = [
	...workRoutes,
	{
		path: '/manageCatalog',
		name: 'catalog',
		component: () => import('./catalog/CatalogPage.vue'),
		meta: {
			title: tk('navigation.catalog'),
			requires: {permission: 'manageCatalog'},
		},
	},
	{
		path: '/payments',
		name: 'payments',
		component: () => import('./sales/SalesPage.vue'),
		meta: {
			title: tk('common.payments'),
			requires: {permission: 'manageSales'},
		},
	},
	...managementRoutes,
	...doiRoutes,
	...statisticsRoutes,
];
