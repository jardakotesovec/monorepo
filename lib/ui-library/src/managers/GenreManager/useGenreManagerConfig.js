import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useGenreManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('common.name'),
				props: {getText: (genre) => localize(genre.name)},
			},
		];
	}

	function getItemActions({can}) {
		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'genreEdit',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'genreDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
