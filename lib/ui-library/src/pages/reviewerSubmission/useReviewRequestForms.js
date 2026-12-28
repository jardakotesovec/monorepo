import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLetterFields} from '@/composables/useLetterFields';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {
	addCompetingInterestsFields,
	toCompetingInterests,
} from '@/managers/ReviewerManager/competingInterestsFields';

/** Accepting and declining the request for a review */
export function useReviewRequestForms() {
	const {t, localize} = useLocalize();
	const {openForm} = useFormModal();
	const {addLetterFields, toLetterRequest} = useLetterFields();

	/**
	 * What is asked before the review begins. It can still be changed until the
	 * review is submitted.
	 *
	 * @param {Object} form - The functions of useForm()
	 * @param {Object} options
	 * @param {Object} options.review - From `me/reviewAssignments/{id}`
	 * @param {string} options.path - Of the review in the API
	 * @param {Function} options.save - Saves something of an accepted review
	 */
	function buildAnswerForm(form, {review, path, save}) {
		const isRequest = review.can.respond;

		form.initEmptyForm('reviewRequest', {
			toRequest: toCompetingInterests,
			...(isRequest
				? {action: useUrl(`${path}/accept`).apiUrl.value, method: 'POST'}
				: {customSubmit: (values) => save({...values, step: 2})}),
		});
		form.addPage('default', {
			submitButton: {
				label: isRequest
					? t('reviewer.submission.acceptReview')
					: t('common.saveAndContinue'),
				isPrimary: true,
			},
			...(isRequest && {
				cancelButton: {label: t('reviewer.submission.declineReview')},
			}),
		});

		const {policy} = review.competingInterests;
		if (localize(policy)) {
			addCompetingInterestsFields(
				form,
				{...review.competingInterests, policy: localize(policy)},
				{unanswered: 'no'},
			);
		}
		if (review.needsPrivacyConsent) {
			form.addGroup('privacyConsent');
			form.addFieldOptions('privacyConsent', 'checkbox', {
				groupId: 'privacyConsent',
				label: t('user.register.form.privacyConsentLabel'),
				options: [
					{
						value: true,
						label: t('user.register.form.privacyConsent', {
							privacyUrl: useUrl('about/privacy').pageUrl.value,
						}),
					},
				],
				isRequired: true,
				value: false,
			});
		}
	}

	/**
	 * @param {Object} args
	 * @param {string} args.path - Of the review in the API
	 * @param {Object} args.values - What was already said about competing interests
	 * @param {Function} onDeclined
	 */
	async function openDeclineForm({path, values}, onDeclined) {
		const {data, fetch} = useFetch(useUrl(`${path}/declineLetter`).apiUrl);
		await fetch();
		if (!data.value) {
			return;
		}

		openForm({
			id: 'reviewDecline',
			title: t('reviewer.submission.declineReview'),
			description: t('reviewer.submission.declineReviewMessage'),
			message: t('editor.review.requestDeclined'),
			build: (form) => {
				form.initEmptyForm('reviewDecline', {
					action: useUrl(`${path}/decline`).apiUrl.value,
					method: 'POST',
					toRequest: (letter) => ({
						...toLetterRequest(letter),
						...(values.competingInterests && {
							competingInterests: values.competingInterests,
						}),
					}),
				});
				form.addPage('default', {
					submitButton: {
						label: t('reviewer.submission.declineReview'),
						isWarnable: true,
					},
				});
				form.addGroup('default');
				addLetterFields(form, {letter: data.value.data, groupId: 'default'});
			},
			onSaved: onDeclined,
		});
	}

	return {buildAnswerForm, openDeclineForm};
}
