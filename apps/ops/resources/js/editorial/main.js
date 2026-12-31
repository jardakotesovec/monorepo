import {startEditorial} from '~core/editorial/start.js';
import {server} from './definition.js';
import {extendEditorial} from './extend.js';
import {getMenuItems} from './menu.js';
import {routes} from './routes.js';

startEditorial({
	definition: server,
	routes,
	getMenuItems,
	helpUrl: 'https://docs.pkp.sfu.ca/learning-ops/en/',
	extend: extendEditorial,
});
