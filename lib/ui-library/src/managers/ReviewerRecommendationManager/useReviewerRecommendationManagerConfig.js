import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useReviewerRecommendationManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('manager.reviewerRecommendations.list.name.title'),
				props: {getText: ({title}) => localize(title)},
			},
			{
				header: t('common.active'),
				component: 'ItemTableCellSwitch',
				props: {
					isOn: ({isActive}) => isActive,
					isDisabled: ({can}) => !can.activate,
					getLabel: ({title}) => `${t('common.active')}: ${localize(title)}`,
					action: 'recommendationToggle',
				},
			},
		];
	}

	function getItemActions({can}) {
		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'recommendationEdit',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'recommendationDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
