import {t} from '@/utils/i18n';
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

/**
 * The main menu for a user, from what they may do and what the journal uses.
 *
 * `user`, `can` and `hasRole` come from the session store, `views` from the store of
 * the lists of submissions. An entry has a `route` name of the router, maybe with a
 * `query`, or a `link` to another part of the application; a group has `items` and
 * is left out when none is left.
 */
export function getMenuItems(args) {
	const {user, can} = args;

	return keepShown([
		...getWorkItems(args),
		getAnnouncementsItem(args),
		getDoisItem(args),
		getInstitutionsItem(args),
		{
			key: 'payments',
			label: t('common.payments'),
			icon: 'Payment',
			route: 'payments',
			isShown: user.context.features.payments && can('manageSubscriptions'),
		},
		getSettingsGroup(args),
		getContentGroup(args, [
			{
				key: 'issues',
				label: t('editor.navigation.issues'),
				route: 'issues',
				isShown: can('manageIssues'),
			},
		]),
		getStatisticsGroup(args, [['issues', t('editor.navigation.issues')]]),
		getToolsItem(args),
		getAdministrationItem(args),
	]);
}
