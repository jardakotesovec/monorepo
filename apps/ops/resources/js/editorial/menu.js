import {
	getAdministrationItem,
	getAnnouncementsItem,
	getContentGroup,
	getDoisItem,
	getInstitutionsItem,
	getSettingsGroup,
	getStatisticsGroup,
	getToolsItem,
} from '~core/editorial/managementMenu.js';
import {getWorkItems, keepShown} from '~core/editorial/menu.js';

/** The main menu of a server, see the one in the core for what an entry has. */
export const getMenuItems = (args) =>
	keepShown([
		...getWorkItems(args),
		getAnnouncementsItem(args),
		getDoisItem(args),
		getInstitutionsItem(args),
		getSettingsGroup(args),
		getContentGroup(args),
		getStatisticsGroup(args),
		getToolsItem(args),
		getAdministrationItem(args),
	]);
