import {t} from '@/utils/i18n';
import {TEXT_EDITOR} from '@/components/Form/editors';

const MAX_REMINDER_DAYS = 14;

export function addReviewSetupFields({
	addGroup,
	addFieldOptions,
	addFieldText,
	addFieldHtml,
	addField,
}) {
	const settings = {groupId: 'reviewSettings'};
	addGroup('reviewSettings');
	addFieldOptions('defaultReviewMode', 'radio', {
		...settings,
		label: t('manager.setup.reviewOptions.reviewMode'),
		options: [
			{
				value: 'doubleAnonymous',
				label: t('editor.submissionReview.doubleAnonymous'),
			},
			{value: 'anonymous', label: t('editor.submissionReview.anonymous')},
			{value: 'open', label: t('editor.submissionReview.open')},
		],
	});
	addFieldOptions('defaultReviewPublicVisibility', 'checkbox', {
		...settings,
		label: t('manager.setup.reviewOptions.publicReviewerComments.show'),
		description: t(
			'manager.setup.reviewOptions.publicReviewerComments.description',
		),
		options: [
			{
				value: true,
				label: t('manager.setup.reviewOptions.publicReviewerComments.label'),
			},
		],
	});
	addFieldOptions('restrictReviewerFileAccess', 'checkbox', {
		...settings,
		label: t('manager.setup.reviewOptions.restrictReviewerFileAccess'),
		options: [
			{
				value: true,
				label: t(
					'manager.setup.reviewOptions.restrictReviewerFileAccess.description',
				),
			},
		],
	});
	addFieldOptions('reviewerAccessKeysEnabled', 'checkbox', {
		...settings,
		label: t('manager.setup.reviewOptions.reviewerAccessKeysEnabled'),
		description: t(
			'manager.setup.reviewOptions.reviewerAccessKeysEnabled.description',
		),
		options: [
			{
				value: true,
				label: t('manager.setup.reviewOptions.reviewerAccessKeysEnabled.label'),
			},
		],
	});
	addFieldOptions('reviewerSuggestionEnabled', 'checkbox', {
		...settings,
		label: t('manager.setup.reviewOptions.reviewerSuggestionEnabled'),
		description: t(
			'manager.setup.reviewOptions.reviewerSuggestionEnabled.description',
		),
		options: [
			{
				value: true,
				label: t('manager.setup.reviewOptions.reviewerSuggestionEnabled.label'),
			},
		],
	});

	const addNumber = (name, label, description) =>
		addFieldText(name, {
			...settings,
			label,
			description,
			inputType: 'number',
			size: 'small',
		});
	addNumber(
		'numWeeksPerResponse',
		t('manager.setup.reviewOptions.defaultReviewResponseTime'),
		t('manager.setup.reviewOptions.numWeeksPerResponse'),
	);
	addNumber(
		'numWeeksPerReview',
		t('manager.setup.reviewOptions.defaultReviewCompletionTime'),
		t('manager.setup.reviewOptions.numWeeksPerReview'),
	);
	addNumber(
		'numReviewsPerSubmission',
		t('manager.setup.reviewOptions.numReviewsPerSubmission'),
		t('manager.setup.reviewOptions.numReviewsPerSubmission.description'),
	);

	addGroup('reviewReminders');
	addFieldHtml('reminderForReview', {
		groupId: 'reviewReminders',
		label: t('manager.setup.reviewOptions.reminders'),
		description: t('manager.setup.reviewOptions.reminders.description'),
		isInert: true,
	});

	const addReminder = (name, label, valueLabel) =>
		addField(name, {
			component: 'field-slider',
			groupId: 'reviewReminders',
			label,
			min: 0,
			max: MAX_REMINDER_DAYS,
			minLabel: t('manager.setup.reviewOptions.reminders.min.label'),
			valueLabel,
			valueLabelMin: t('manager.setup.reviewOptions.reminders.disbale.label'),
		});
	const before = t('manager.setup.reviewOptions.reminders.label.before.days');
	const after = t('manager.setup.reviewOptions.reminders.label.after.days');
	addReminder(
		'numDaysBeforeReviewResponseReminderDue',
		t('manager.setup.reviewOptions.reminders.response.before'),
		before,
	);
	addReminder(
		'numDaysAfterReviewResponseReminderDue',
		t('manager.setup.reviewOptions.reminders.response.after'),
		after,
	);
	addReminder(
		'numDaysBeforeReviewSubmitReminderDue',
		t('manager.setup.reviewOptions.reminders.submit.before'),
		before,
	);
	addReminder(
		'numDaysAfterReviewSubmitReminderDue',
		t('manager.setup.reviewOptions.reminders.submit.after'),
		after,
	);
}

export function addReviewerGuidanceFields({addFieldRichTextArea, addField}) {
	addFieldRichTextArea('reviewGuidelines', {
		...TEXT_EDITOR,
		label: t('manager.setup.reviewGuidelines'),
	});
	addFieldRichTextArea('competingInterests', {
		...TEXT_EDITOR,
		label: t('manager.setup.competingInterests'),
	});
	addField('showEnsuringLink', {
		component: 'field-show-ensuring-link',
		label: t('review.anonymousPeerReview.title'),
		options: [
			{
				value: true,
				label: t('manager.setup.reviewOptions.showAnonymousReviewLink'),
			},
		],
		value: false,
	});
}
