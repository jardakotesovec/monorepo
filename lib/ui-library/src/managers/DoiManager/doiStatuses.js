import {t} from '@/utils/i18n';
import {hasReviews} from '@/utils/stages';

/** What the list can be limited to, one at a time. The names are those of `filter` in the API. */
export function getDoiFilters(of) {
	return [
		{
			heading: t('common.status'),
			filters: [
				{
					value: 'needsDoi',
					title: t('manager.dois.status.needsDoi'),
					description: t('manager.dois.status.needsDoi.description'),
				},
				{
					value: 'hasDoi',
					title: t('manager.dois.filters.doiAssigned'),
					description: t('manager.dois.filters.doiAssigned.description'),
				},
			],
		},
		{
			heading: t('manager.setup.dois.registration'),
			filters: [
				{
					value: 'unregistered',
					title: t('manager.dois.status.unregistered'),
					description: t('manager.dois.status.unregistered.description'),
				},
				{
					value: 'submitted',
					title: t('manager.dois.status.submitted'),
					description: t('manager.dois.status.submitted.description'),
				},
				{
					value: 'registered',
					title: t('manager.dois.status.registered'),
					description: t('manager.dois.status.registered.description'),
				},
				{
					value: 'error',
					title: t('manager.dois.status.error.filterTitle'),
					description: t('manager.dois.status.error.description'),
				},
				{
					value: 'stale',
					title: t('manager.dois.status.stale'),
					description: t('manager.dois.status.stale.description'),
				},
			],
		},
		of === 'submissions' && getSubmissionFilters(),
	].filter(Boolean);
}

/** Without a review nothing waits for being accepted, so a preprint server asks what is online. */
function getSubmissionFilters() {
	return hasReviews()
		? {
				heading: t('manager.dois.filters.workflow'),
				filters: [
					{
						value: 'notAccepted',
						title: t('manager.dois.filters.notAccepted'),
						description: t('manager.dois.filters.notAccepted.description'),
					},
				],
			}
		: {
				heading: t('manager.dois.publicationStatus'),
				filters: [
					{
						value: 'published',
						title: t('publication.status.published'),
						description: t('manager.dois.filters.published.description'),
					},
					{
						value: 'unpublished',
						title: t('publication.status.unpublished'),
						description: t('manager.dois.filters.unpublished.description'),
					},
				],
			};
}

export function getStatusLabel(status) {
	return {
		unpublished: t('publication.status.unpublished'),
		needsDoi: t('manager.dois.status.needsDoi'),
		unregistered: t('manager.dois.status.unregistered'),
		submitted: t('manager.dois.status.submitted'),
		registered: t('manager.dois.status.registered'),
		error: t('manager.dois.status.error'),
		stale: t('manager.dois.status.stale'),
	}[status];
}
