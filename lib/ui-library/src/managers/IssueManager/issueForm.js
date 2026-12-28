import {TEXT_EDITOR} from '@/components/Form/editors';
import {afterChange} from '@/pages/workflow/publication/formReactions';
import {useUrl} from '@/composables/useUrl';
import {t} from '@/utils/i18n';
import {sendForm} from '@/utils/sendForm';
import {
	getPartOptions,
	toFormProblem,
	toFormValues,
	getShownParts,
	toIssue,
} from './issueParts.js';

/** The form to add an issue, or to edit what the given one is called and looks like */
export function buildIssueForm(form, issue) {
	const {
		initEmptyForm,
		addPage,
		addGroup,
		addFieldDate,
		addFieldText,
		addFieldOptions,
		addFieldRichTextArea,
		addFieldUploadImage,
		setValues,
	} = form;

	initEmptyForm('issue', {
		customSubmit: async (values) => {
			const {data, validationError} = await sendForm(
				issue ? `issues/${issue.id}` : 'issues',
				issue ? 'PATCH' : 'POST',
				toIssue(values),
			);
			return {
				data: data && toFormValues(data),
				validationError: toFormProblem(validationError),
			};
		},
	});
	addPage('default', {submitButton: {label: t('common.save')}});

	addGroup('identification', {label: t('editor.issues.identification')});
	addFieldText('volume', {
		groupId: 'identification',
		label: t('issue.volume'),
		inputType: 'number',
		size: 'small',
		value: null,
	});
	addFieldText('number', {
		groupId: 'identification',
		label: t('issue.number'),
		size: 'small',
		value: '',
	});
	addFieldText('year', {
		groupId: 'identification',
		label: t('issue.year'),
		inputType: 'number',
		size: 'small',
		value: null,
	});
	addFieldText('title', {
		groupId: 'identification',
		label: t('issue.title'),
		isMultilingual: true,
		size: 'large',
		value: {},
	});
	addFieldOptions('shownParts', 'checkbox', {
		groupId: 'identification',
		label: t('editor.issues.shownParts'),
		description: t('editor.issues.shownParts.description'),
		options: getPartOptions(),
		value: getShownParts(),
	});

	// What is not shown does not have to be filled in any more.
	afterChange(form, () =>
		getPartOptions()
			.filter(({value}) => !form.getValue('shownParts').includes(value))
			.forEach(({value}) => form.removeFieldError(value)),
	);

	addGroup('default', {label: t('editor.issues.issueData')});
	addFieldDate('publicationDate', {
		label: t('editor.issues.datePublished'),
		description: issue?.isPublished
			? undefined
			: t('editor.issues.datePublished.notPublished.description'),
		isRequired: !!issue?.isPublished,
		size: 'small',
		value: null,
	});
	addFieldRichTextArea('description', {
		label: t('editor.issues.description'),
		...TEXT_EDITOR,
		isMultilingual: true,
		value: {},
	});
	addFieldUploadImage('coverImage', {
		label: t('editor.issues.coverPage'),
		isMultilingual: true,
		value: {},
	});
	addFieldText('urlPath', {
		label: t('publication.urlPath'),
		description: t('publication.urlPath.description'),
		value: '',
	});

	if (issue) {
		setValues(toFormValues(issue));
	}
}

/** Who can read the issue, in a journal with subscriptions */
export function buildIssueAccessForm(form, issue) {
	form.initEmptyForm('issueAccess', {
		action: useUrl(`issues/${issue.id}`).apiUrl.value,
		method: 'PATCH',
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');
	form.addFieldSelect('access', {
		label: t('editor.issues.accessStatus'),
		options: [
			{value: 'open', label: t('editor.issues.openAccess')},
			{value: 'subscription', label: t('editor.issues.subscription')},
		],
		isRequired: true,
	});
	form.addFieldDate('openAccessDate', {
		label: t('editor.issues.accessDate'),
		description: t('editor.issues.accessDate.description'),
		size: 'small',
		showWhen: ['access', 'subscription'],
	});
	form.setValues(issue);
}
