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
import {t} from '@/utils/i18n';
import {getWorkItems, keepShown} from '~core/editorial/menu.js';

/** The main menu of a press, see the one in the core for what an entry has. */
export const getMenuItems = (args) =>
	keepShown([
		...getWorkItems(args),
		getAnnouncementsItem(args),
		getDoisItem(args),
		getInstitutionsItem(args),
		{
			key: 'payments',
			label: t('common.payments'),
			icon: 'Payment',
			route: 'payments',
			isShown: args.user.context.features.payments && args.can('manageSales'),
		},
		getSettingsGroup(args),
		getContentGroup(args, [
			{
				key: 'catalog',
				label: t('navigation.catalog'),
				route: 'catalog',
				isShown: args.can('manageCatalog'),
			},
		]),
		getStatisticsGroup(args),
		getToolsItem(args),
		getAdministrationItem(args),
	]);
