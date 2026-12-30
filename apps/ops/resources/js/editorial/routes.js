import {doiRoutes} from '~core/editorial/doiRoutes.js';
import {managementRoutes} from '~core/editorial/managementRoutes.js';
import {workRoutes} from '~core/editorial/routes.js';
import {statisticsRoutes} from '~core/editorial/statisticsRoutes.js';

/** The pages of the editorial interface, below the address of the server. */
export const routes = [
	...workRoutes,
	...managementRoutes,
	...doiRoutes,
	...statisticsRoutes,
];
