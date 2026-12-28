import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {getStatusOptions} from './subscriptionStatuses.js';

/** What plugins can change with useExtender(): the filters, columns and actions of the table. */
export function useSubscriptionManagerConfig() {
	const {t, localize} = useLocalize();
	const {formatShortDate} = useDate();

	/** See useSelectFilters() */
	function getFilters({subscriptionTypes}) {
		return [
			{
				name: 'status',
				label: t('manager.subscriptions.withStatus'),
				allLabel: t('manager.subscriptions.allStatus'),
				options: getStatusOptions(),
			},
			{
				name: 'typeIds',
				isList: true,
				label: t('manager.subscriptions.subscriptionType'),
				allLabel: t('manager.subscriptions.allStatus'),
				options: subscriptionTypes.map(({id, name}) => ({
					value: id,
					label: localize(name),
				})),
			},
		];
	}

	function getColumns({institutional}) {
		return [
			institutional && {
				header: t('manager.subscriptions.institutionName'),
				props: {getText: ({institution}) => localize(institution?.name) ?? ''},
			},
			{
				header: institutional
					? t('manager.subscriptions.contact')
					: t('manager.subscriptions.user'),
				props: {getText: ({user}) => user?.name ?? ''},
			},
			!institutional && {
				header: t('email.email'),
				props: {getText: ({user}) => user?.email ?? ''},
			},
			{
				header: t('manager.subscriptions.subscriptionType'),
				props: {getText: ({type}) => localize(type.name)},
			},
			{
				header: t('subscriptions.status'),
				component: 'SubscriptionManagerCellStatus',
			},
			{
				header: t('manager.subscriptions.dateStart'),
				props: {getText: ({startDate}) => toText(startDate), noWrap: true},
			},
			{
				header: t('manager.subscriptions.dateEnd'),
				props: {getText: ({endDate}) => toText(endDate), noWrap: true},
			},
			{
				header: t('manager.subscriptions.form.referenceNumber'),
				props: {getText: ({referenceNumber}) => referenceNumber ?? ''},
			},
		].filter(Boolean);
	}

	const toText = (date) => (date ? formatShortDate(date) : '');

	function getItemActions({can}) {
		return [
			{label: t('common.edit'), icon: 'Edit', name: 'subscriptionEdit'},
			can.renew && {
				label: t('manager.subscriptions.renew'),
				icon: 'History',
				name: 'subscriptionRenew',
			},
			{
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'subscriptionDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getFilters, getColumns, getItemActions};
}
