import {markRaw} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import DiscussionManager from '@/managers/DiscussionManager/DiscussionManager.vue';
import FileManager from '@/managers/FileManager/FileManager.vue';
import {
	addReviewFields,
	toReviewFieldErrors,
	toReviewRequest,
} from '@/managers/ReviewerManager/reviewFields';

/** The form in which a reviewer writes the review */
export function useReviewForm() {
	const {t, localize} = useLocalize();
	const {openDialog} = useModal();
	const {notify} = useNotify();

	/**
	 * @param {Object} form - The functions of useForm()
	 * @param {Object} options
	 * @param {Object} options.review - From `me/reviewAssignments/{id}`
	 * @param {Object} options.submission - From `submissions/{id}`
	 * @param {string} options.path - Of the review in the API
	 * @param {Function} options.save - Saves what is there so far
	 */
	function buildReviewForm(form, {review, submission, path, save}) {
		form.initEmptyForm('review', {
			toRequest: ({recommendationId, ...values}) => ({
				...toReviewRequest(values),
				...(review.recommendations.length && {
					recommendationId: recommendationId || null,
				}),
			}),
			customSubmit: async (body) =>
				(await confirmSubmit()) ? submit(path, body) : {},
		});
		form.addPage('default', {
			cancelButton: {label: t('navigation.goBack')},
			draftButton: {
				label: t('reviewer.submission.saveReviewForLater'),
				save: (body) => saveDraft(save, body),
			},
			submitButton: {
				label: t('reviewer.submission.submitReview'),
				isPrimary: true,
			},
		});

		form.addGroup('review', {
			label: localize(review.form?.title) || t('submission.review'),
			description: review.form
				? localize(review.form.description)
				: t('reviewer.submission.reviewDescription'),
		});
		addReviewFields(form, review, {groupId: 'review'});

		form.addGroup('files', {
			label: t('common.upload'),
			description: t('reviewer.submission.uploadDescription'),
		});
		form.addField('files', {
			component: markRaw(FileManager),
			componentProps: {
				namespace: 'REVIEWER_ATTACHMENT_FILES',
				stage: review.stage,
				submission,
				reviewAssignmentId: review.id,
			},
			groupId: 'files',
			isInert: true,
		});
		form.addGroup('discussions');
		form.addField('discussions', {
			component: markRaw(DiscussionManager),
			componentProps: {submission, stage: review.stage},
			groupId: 'discussions',
			isInert: true,
		});

		if (review.recommendations.length) {
			form.addGroup('recommendation', {
				label: t('reviewer.article.recommendation'),
				description: t('reviewer.article.selectRecommendation'),
			});
			form.addFieldSelect('recommendationId', {
				groupId: 'recommendation',
				label: t('reviewer.article.recommendation'),
				options: [
					{value: '', label: t('common.chooseOne')},
					...review.recommendations.map(({id, title}) => ({
						value: id,
						label: localize(title),
					})),
				],
				isRequired: true,
				value: review.recommendation?.id ?? '',
			});
		}
	}

	async function saveDraft(save, body) {
		const {data, validationError} = await save({...body, step: 3});
		if (data) {
			notify(t('common.changesSaved'), 'success');
		}
		return {data, validationError: toReviewFieldErrors(validationError)};
	}

	async function submit(path, body) {
		const {data, validationError, fetch} = useFetch(
			useUrl(`${path}/submit`).apiUrl,
			{method: 'POST', body, expectValidationError: true},
		);
		await fetch();
		return {
			data: data.value?.data,
			validationError: toReviewFieldErrors(validationError.value),
		};
	}

	/** Afterwards only an editor can change it. */
	function confirmSubmit() {
		return new Promise((resolve) => {
			const answerWith = (answer) => (close) => {
				resolve(answer);
				close();
			};
			openDialog({
				title: t('reviewer.submission.submitReview'),
				message: t('reviewer.confirmSubmit'),
				modalStyle: 'primary',
				close: () => resolve(false),
				actions: [
					{
						label: t('reviewer.submission.submitReview'),
						isPrimary: true,
						callback: answerWith(true),
					},
					{
						label: t('common.cancel'),
						isWarnable: true,
						callback: answerWith(false),
					},
				],
			});
		});
	}

	return {buildReviewForm};
}
