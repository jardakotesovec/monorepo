import {escapeHtml} from '@/utils/html';
import {t} from '@/utils/i18n';

/** Whether there is an article of the preprint, and where */
export function addRelationFields(form, {submission, publication}) {
	form.addFieldOptions('relationStatus', 'radio', {
		label: t('publication.relation.label'),
		description: t('publication.relation.description'),
		// Whoever submits has to say it. Older preprints can be without an answer.
		isRequired: submission.isDraft,
		options: [
			!submission.isDraft && {
				value: 'unknown',
				label: t('publication.relation.unknown'),
			},
			{value: 'notPublished', label: t('publication.relation.none')},
			{value: 'published', label: t('publication.relation.published')},
		].filter(Boolean),
		value: publication.relationStatus,
	});
	form.addFieldText('vorDoi', {
		label: t('publication.relation.vorDoi'),
		size: 'large',
		value: publication.vorDoi,
		showWhen: ['relationStatus', 'published'],
	});
}

/** What authors read again before they submit. The answer and the address are one sentence, as when it is posted. */
export function reviewRelation({publication: {relationStatus, vorDoi}}) {
	switch (relationStatus) {
		case 'published':
			return vorDoi
				? {
						html: t('publication.publish.relationStatus.published', {
							// It is within quotation marks there.
							vorDoi: escapeHtml(vorDoi).replaceAll("'", '%27'),
						}),
					}
				: {lines: [t('publication.relation.published')]};
		case 'notPublished':
			return {lines: [t('publication.relation.none')]};
		default:
			return {};
	}
}
