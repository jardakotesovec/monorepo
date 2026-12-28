import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useAnnouncementManagerConfig() {
	const {t, localize} = useLocalize();
	const {formatShortDate} = useDate();

	/** @param {Array} types - The types of announcements, from the API */
	function getColumns(types) {
		const nameOfType = new Map(types.map(({id, name}) => [id, name]));

		return [
			{
				header: t('common.title'),
				props: {getText: ({title}) => localize(title)},
			},
			types.length && {
				header: t('manager.announcements.type'),
				props: {
					getText: ({typeId}) => localize(nameOfType.get(typeId) ?? ''),
				},
			},
			{
				header: t('manager.announcements.datePublish'),
				props: {
					getText: ({postedAt}) => formatShortDate(postedAt),
					noWrap: true,
				},
			},
			{
				header: t('manager.announcements.dateExpire'),
				props: {
					getText: ({expiryDate}) =>
						expiryDate ? formatShortDate(expiryDate) : '',
					noWrap: true,
				},
			},
		].filter(Boolean);
	}

	function getItemActions({can}) {
		return [
			{label: t('common.view'), icon: 'View', name: 'announcementView'},
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'announcementEdit',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'announcementDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
