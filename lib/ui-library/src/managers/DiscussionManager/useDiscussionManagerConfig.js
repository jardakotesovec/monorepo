import {useLocalize} from '@/composables/useLocalize';
import {isTask} from './discussions.js';

/**
 * What the list of tasks and discussions offers. Plugins change it with
 * `storeExtend('discussionManager', ({store}) => store.extender.extendFn('getColumns', …))`.
 */
export function useDiscussionManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{header: t('common.name'), component: 'DiscussionManagerCellName'},
			{
				header: t('submission.query.activityName'),
				component: 'DiscussionManagerCellActivity',
			},
			{header: t('common.dueDate'), component: 'DiscussionManagerCellDueDate'},
			{
				header: t('submission.query.started'),
				component: 'DiscussionManagerCellStarted',
			},
			{
				header: t('submission.query.closed'),
				component: 'DiscussionManagerCellClosed',
			},
			{
				header: t('common.moreActions'),
				headerSrOnly: true,
				component: 'DiscussionManagerCellActions',
			},
		];
	}

	/** Whoever sees the list can begin something. */
	function getTopItems() {
		return [
			{
				component: 'DiscussionManagerActionButton',
				props: {label: t('common.add'), action: 'discussionAdd'},
			},
		];
	}

	function getBottomItems() {
		return [];
	}

	function getItemActions({task}) {
		const {can} = task;

		return [
			// To see the history one needs the right to change it.
			can.viewHistory && {
				label: t('common.edit'),
				name: 'discussionEdit',
				icon: 'Edit',
				disabled: !can.update,
			},
			can.update &&
				!isTask(task) && {
					label: t('discussion.addTaskDetails'),
					name: 'discussionAddTaskDetails',
					icon: 'TaskDetails',
				},
			can.viewHistory && {
				label: t('common.history'),
				name: 'discussionHistory',
				icon: 'History',
			},
			can.delete && {
				label: t('common.delete'),
				name: 'discussionDelete',
				icon: 'Cancel',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getTopItems, getBottomItems, getItemActions};
}
