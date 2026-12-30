import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useChapterManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('common.title'),
				props: {getText: ({fullTitle}) => localize(fullTitle)},
			},
			{
				header: t('submission.authors'),
				props: {
					getText: ({authors}) =>
						authors.map(({name}) => name).join(t('common.commaListSeparator')),
				},
			},
			{
				header: t('submission.chapter.pages'),
				props: {getText: ({pages}) => pages},
			},
		];
	}

	function getItemActions({chapter: {can}}) {
		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'chapterEdit',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'chapterDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
