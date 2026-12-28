import {useLocalize} from '@/composables/useLocalize';
import {stripHtml} from '@/utils/html';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useReviewFormElementManagerConfig() {
	const {t, localize} = useLocalize();

	/** As plain text: questions are written in an editor. */
	function getQuestion({question}) {
		return stripHtml(localize(question));
	}

	function getColumns() {
		return [
			{
				header: t('manager.reviewFormElements.question'),
				props: {getText: getQuestion},
			},
		];
	}

	/** Forms that reviewers use cannot be opened for editing, so all others can be changed. */
	function getItemActions() {
		return [
			{label: t('common.edit'), icon: 'Edit', name: 'elementEdit'},
			{
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'elementDelete',
				isWarnable: true,
			},
		];
	}

	return {getQuestion, getColumns, getItemActions};
}
