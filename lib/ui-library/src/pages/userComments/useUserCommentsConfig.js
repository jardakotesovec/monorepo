import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {stripHtml} from '@/utils/html';

/** What plugins can change with useExtender(): the tabs, and the columns and actions of the tables. */
export function useUserCommentsConfig() {
	const {t} = useLocalize();
	const {formatShortDate} = useDate();

	/** The `query` is for the API. */
	function getCommentTabs() {
		return [
			{id: 'all', label: t('manager.userComment.all'), query: {}},
			{
				id: 'approved',
				label: t('manager.userComment.approved'),
				query: {isApproved: 1},
			},
			{
				id: 'needsApproval',
				label: t('manager.userComment.hiddenOrNeedsApproval'),
				query: {isApproved: 0},
			},
			{
				id: 'reported',
				label: t('manager.userComment.reported'),
				query: {isReported: 1},
			},
		];
	}

	function getStatus({status, reportCount}) {
		return [
			status === 'approved'
				? t('manager.userComment.approved')
				: t('manager.userComment.hiddenOrNeedsApproval'),
			reportCount && t('manager.userComment.reported'),
		]
			.filter(Boolean)
			.join(t('common.commaListSeparator'));
	}

	function getCommentColumns() {
		return [
			{
				header: t('submission.submission'),
				component: 'UserCommentCellSubmission',
			},
			{
				header: t('manager.userComment.comment'),
				props: {
					getText: ({text}) => stripHtml(text),
					class: 'max-w-[25em] truncate',
				},
			},
			{header: t('common.user'), props: {getText: ({author}) => author.name}},
			{header: t('common.status'), props: {getText: getStatus}},
		];
	}

	function getCommentItemActions({can}) {
		return [
			{
				label: t('manager.userComment.viewComment'),
				icon: 'View',
				name: 'commentView',
			},
			can.delete && {
				label: t('manager.userComment.deleteComment'),
				icon: 'Cancel',
				name: 'commentDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	function getReportColumns() {
		return [
			{
				header: t('manager.userComment.reportedBy'),
				props: {getText: ({user}) => user.name},
			},
			{
				header: t('manager.userComment.report.reason'),
				props: {
					getText: ({note}) => stripHtml(note),
					class: 'max-w-[25em] truncate',
				},
			},
			{
				header: t('manager.userComment.dateReported'),
				props: {getText: ({createdAt}) => formatShortDate(createdAt)},
			},
		];
	}

	function getReportItemActions() {
		return [
			{
				label: t('manager.userComment.viewReport'),
				icon: 'View',
				name: 'reportView',
			},
			{
				label: t('manager.userComment.deleteReport'),
				icon: 'Cancel',
				name: 'reportDelete',
				isWarnable: true,
			},
		];
	}

	return {
		getCommentTabs,
		getCommentColumns,
		getCommentItemActions,
		getReportColumns,
		getReportItemActions,
	};
}
