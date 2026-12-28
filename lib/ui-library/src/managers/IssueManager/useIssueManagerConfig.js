import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useIssueManagerConfig() {
	const {t} = useLocalize();
	const {formatShortDate} = useDate();

	function getColumns({isPublished}) {
		return [
			{header: t('issue.issue'), component: 'IssueManagerCellName'},
			isPublished && {
				header: t('editor.issues.published'),
				props: {
					getText: ({publicationDate}) =>
						publicationDate ? formatShortDate(publicationDate) : '',
				},
			},
			{
				header: t('editor.issues.numArticles'),
				props: {getText: ({articleCount}) => articleCount},
			},
		].filter(Boolean);
	}

	function getItemActions({can, isPublished}) {
		return [
			can.update && {label: t('common.edit'), icon: 'Edit', name: 'issueEdit'},
			{
				label: isPublished
					? t('grid.action.viewIssue')
					: t('grid.action.previewIssue'),
				icon: 'View',
				name: 'issueView',
			},
			can.publish && {
				label: t('grid.action.publish'),
				icon: 'Complete',
				name: 'issuePublish',
			},
			can.makeCurrent && {
				label: t('editor.issues.currentIssue'),
				icon: 'Complete',
				name: 'issueMakeCurrent',
			},
			can.unpublish && {
				label: t('editor.issues.unpublishIssue'),
				icon: 'Cancel',
				name: 'issueUnpublish',
				isWarnable: true,
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'issueDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
