import {formatShortDate} from '@/utils/dateUtils';
import {t} from '@/utils/i18n';
import {loadData} from '@/utils/loadData.js';

/**
 * The review rounds a version follows from. One that belongs to another version
 * cannot be chosen. There are none for somebody who may not see the reviews.
 */
export async function addReviewRoundsField(
	form,
	submission,
	publication,
	options = {},
) {
	if (!submission.reviewRound) {
		return;
	}
	const rounds =
		(await loadData(`submissions/${publication.submissionId}/reviewRounds`)) ??
		[];
	if (!rounds.length) {
		return;
	}
	form.addFieldMultiSelect('reviewRoundIds', {
		label: t('publication.reviewRound.field.label'),
		description: t('publication.reviewRound.field.description'),
		placeholder: t('publication.reviewRound.field.placeholder'),
		options: rounds.map(({id, round, openedAt, publicationId}) => ({
			value: id,
			label: openedAt
				? t('publication.reviewRound.option', {
						round,
						date: formatShortDate(openedAt),
					})
				: t('publication.reviewRound.optionNoDate', {round}),
			disabled: !!publicationId && publicationId !== publication.id,
		})),
		value: publication.reviewRoundIds,
		...options,
	});
}
