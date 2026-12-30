import {startEditorial} from '~core/editorial/start.js';
import {journal} from './definition.js';
import {extendEditorial} from './extend.js';
import {getMenuItems} from './menu.js';
import {routes} from './routes.js';

startEditorial({
	definition: journal,
	routes,
	getMenuItems,
	helpUrl: 'https://docs.pkp.sfu.ca/learning-ojs/',
	extend: extendEditorial,
});
