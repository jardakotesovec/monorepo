import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useReviewFormManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('manager.reviewForms.title'),
				props: {getText: ({title}) => localize(title)},
			},
			{
				header: t('manager.reviewForms.inReview'),
				props: {getText: ({reviews}) => reviews.open},
			},
			{
				header: t('manager.reviewForms.completed'),
				props: {getText: ({reviews}) => reviews.completed},
			},
			{
				header: t('common.active'),
				component: 'ItemTableCellSwitch',
				props: {
					isOn: ({isActive}) => isActive,
					isDisabled: ({can}) => !can.activate,
					getLabel: ({title}) => `${t('common.active')}: ${localize(title)}`,
					action: 'reviewFormToggle',
				},
			},
		];
	}

	function getItemActions({can}) {
		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'reviewFormEdit',
			},
			can.copy && {
				label: t('grid.action.copy'),
				icon: 'Copy',
				name: 'reviewFormCopy',
			},
			{
				label: t('grid.action.preview'),
				icon: 'View',
				name: 'reviewFormPreview',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'reviewFormDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
