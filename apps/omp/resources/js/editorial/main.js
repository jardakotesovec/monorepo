import {startEditorial} from '~core/editorial/start.js';
import {press} from './definition.js';
import {extendEditorial} from './extend.js';
import {getMenuItems} from './menu.js';
import {routes} from './routes.js';

startEditorial({
	definition: press,
	routes,
	getMenuItems,
	helpUrl: 'https://docs.pkp.sfu.ca/learning-omp/en/',
	extend: extendEditorial,
});
