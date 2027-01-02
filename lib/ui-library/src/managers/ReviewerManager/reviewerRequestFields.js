import {watch} from 'vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {escapeHtml} from '@/utils/html';

/** The dates until which a reviewer has to answer and to write the review */
export function addDateFields(form, {responseDueDate, dueDate}) {
	const {t} = useLocalize();

	form.addGroup('dates', {
		label: t('editor.review.importantDates'),
		description: t('editor.review.importantDates.notice'),
	});
	form.addFieldDate('responseDueDate', {
		groupId: 'dates',
		label: t('submission.task.responseDueDate'),
		isRequired: true,
		value: responseDueDate ?? '',
	});
	form.addFieldDate('dueDate', {
		groupId: 'dates',
		label: t('editor.review.reviewDueDate'),
		isRequired: true,
		value: dueDate ?? '',
	});
}

/**
 * How somebody reviews and what: the fields for a new request and for changing it
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} choices - From `newAssignment` of the round: `files` and `reviewForms`
 * @param {Object} values - `fileIds`, `reviewMethod`, `isReviewPubliclyVisible`, `reviewFormId`
 */
export function addConditionFields(form, {files, reviewForms}, values) {
	const {t, localize} = useLocalize();
	const {formatShortDate} = useDate();

	form.addGroup('conditions', {label: t('submission.review')});
	form.addFieldOptions('fileIds', 'checkbox', {
		groupId: 'conditions',
		label: t('editor.submissionReview.restrictFiles'),
		options: files.map(({id, name, genre, url, createdAt}) => ({
			value: id,
			label: `${id} <a href="${url}" target="_blank">${escapeHtml(localize(name))}</a>`,
			subLabelSecondary: [
				genre && localize(genre.name),
				formatShortDate(createdAt),
			]
				.filter(Boolean)
				.join(', '),
		})),
		value: values.fileIds,
	});
	watch(
		() => form.getField('fileIds').value.length,
		(count) => {
			form.getField('fileIds').description = getFilesWarning(
				count,
				files.length,
				t,
			);
		},
		{immediate: true},
	);

	form.addFieldOptions('reviewMethod', 'radio', {
		groupId: 'conditions',
		label: t('editor.submissionReview.reviewType'),
		options: [
			{
				value: 'anonymous',
				label: t('editor.submissionReview.anonymous'),
			},
			{
				value: 'doubleAnonymous',
				label: t('editor.submissionReview.doubleAnonymous'),
			},
			{value: 'open', label: t('editor.submissionReview.open')},
		],
		value: values.reviewMethod,
	});
	form.addFieldOptions('isReviewPubliclyVisible', 'checkbox', {
		groupId: 'conditions',
		label: t('editor.submissionReview.publicVisibility'),
		options: [
			{
				value: true,
				label: t('manager.setup.reviewOptions.publicReviewerComments.show'),
			},
		],
		value: values.isReviewPubliclyVisible,
	});

	if (reviewForms.length) {
		form.addFieldSelect('reviewFormId', {
			groupId: 'conditions',
			label: t('submission.reviewForm'),
			options: [
				{value: null, label: t('manager.reviewForms.noneChosen')},
				...reviewForms.map(({id, title}) => ({
					value: id,
					label: localize(title),
				})),
			],
			value: values.reviewFormId,
		});
	}
}

/** A request without files is possible, but seldom meant. */
function getFilesWarning(chosen, available, t) {
	if (!available) {
		return t('editor.review.noReviewFilesUploaded.details');
	}
	return chosen ? '' : t('editor.submission.noReviewerFilesSelected.details');
}
