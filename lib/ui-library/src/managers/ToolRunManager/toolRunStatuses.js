import {t} from '@/utils/i18n';

export function getStatusLabel(status) {
	return {
		waiting: t('manager.importExport.status.waiting'),
		running: t('manager.importExport.status.running'),
		done: t('manager.importExport.status.done'),
		failed: t('manager.importExport.status.failed'),
	}[status];
}

export const isFinished = ({status}) => ['done', 'failed'].includes(status);

/**
 * What a run brought in or out, under the heading of each kind
 *
 * @returns {Array} `[{kind, count, titles}]`; there can be more than the titles that the API tells
 */
export function groupItems({counts, items}) {
	return Object.entries(counts).map(([kind, count]) => ({
		kind,
		count,
		titles: items.filter((item) => item.kind === kind).map(({title}) => title),
	}));
}
