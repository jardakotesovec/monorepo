import {useLocalize} from '@/composables/useLocalize';

/**
 * Whether the reviewer has competing interests, and which. The API has one
 * text, which is empty if there are none.
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} competingInterests - From the API: `isAnswered`, `text`, and for reviewers `policy`
 * @param {Object} [options]
 * @param {string} [options.unanswered] - What is chosen as long as there is no answer; if nothing, the answer can stay out
 */
export function addCompetingInterestsFields(
	form,
	{isAnswered, text, policy = ''},
	{unanswered = ''} = {},
) {
	const {t} = useLocalize();

	form.addGroup('competingInterests', {
		label: t('reviewer.submission.competingInterests'),
		description: policy,
	});
	form.addFieldOptions('hasCompetingInterests', 'radio', {
		groupId: 'competingInterests',
		label: t('editor.review.competingInterests.declaration'),
		options: [
			{value: 'no', label: t('reviewer.submission.noCompetingInterests')},
			{value: 'yes', label: t('reviewer.submission.hasCompetingInterests')},
		],
		isRequired: isAnswered || !!unanswered,
		value: isAnswered ? (text ? 'yes' : 'no') : unanswered,
	});
	form.addFieldRichTextArea('competingInterests', {
		groupId: 'competingInterests',
		label: t('reviewer.submission.competingInterests'),
		showWhen: ['hasCompetingInterests', 'yes'],
		isRequired: true,
		value: text ?? '',
	});
}

/** The values of the form as the API takes them. What nobody answered is left out. */
export function toCompetingInterests({
	hasCompetingInterests,
	competingInterests,
	...values
}) {
	return !hasCompetingInterests
		? values
		: {
				...values,
				competingInterests:
					hasCompetingInterests === 'yes' ? competingInterests : null,
			};
}
