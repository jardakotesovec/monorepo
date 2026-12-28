import {useLocalize} from '@/composables/useLocalize';
import {
	getDurationLabel,
	getFormatLabel,
	getPriceLabel,
} from './subscriptionTypes.js';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useSubscriptionTypeManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('manager.subscriptionTypes.name'),
				props: {getText: ({name}) => localize(name)},
			},
			{
				header: t('manager.subscriptionTypes.subscriptions'),
				props: {
					getText: ({isInstitutional, subscriptionCount}) =>
						`${isInstitutional ? t('manager.subscriptionTypes.institutional') : t('manager.subscriptionTypes.individual')} (${subscriptionCount})`,
				},
			},
			{
				header: t('subscriptionTypes.format'),
				props: {getText: ({format}) => getFormatLabel(format)},
			},
			{
				header: t('manager.subscriptionTypes.duration'),
				props: {getText: ({duration}) => getDurationLabel(duration)},
			},
			{
				header: t('manager.subscriptionTypes.cost'),
				props: {getText: getPriceLabel},
			},
		];
	}

	function getItemActions() {
		return [
			{label: t('common.edit'), icon: 'Edit', name: 'subscriptionTypeEdit'},
			{
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'subscriptionTypeDelete',
				isWarnable: true,
			},
		];
	}

	return {getColumns, getItemActions};
}
