import {markRaw} from 'vue';
import {
	toFormField,
	toFormValues,
	toSettings,
} from '@/managers/PluginManager/pluginFields';
import {t} from '@/utils/i18n';
import {sendForm} from '@/utils/sendForm';
import FieldToolChoices from './FieldToolChoices.vue';

/** What the API and the form call differently */
const FIELDS = {uploadId: 'file', ids: 'choice', all: 'choice'};

/** The form to start an import with a file, or an export of what is chosen */
export function buildToolForm(form, {tool, operation}) {
	const {initEmptyForm, addPage, addGroup, addField, setValues} = form;
	const isImport = operation.type === 'import';

	initEmptyForm(`tool_${tool.name}_${operation.name}`, {
		customSubmit: async (values) => {
			const {data, validationError} = await sendForm(
				`tools/${tool.name}/runs`,
				'POST',
				toRun(operation, values),
			);
			return {data, validationError: toFormProblem(validationError)};
		},
	});
	addPage('default', {
		submitButton: {
			label: isImport ? t('common.import') : t('common.export'),
		},
	});
	addGroup('default');

	if (isImport) {
		form.addFieldUpload('file', {
			label: t('manager.importExport.file'),
			acceptedFiles: operation.accepts
				?.map((extension) => `.${extension}`)
				.join(),
			isRequired: true,
		});
	}
	if (operation.selects) {
		form.addField('choice', {
			component: markRaw(FieldToolChoices),
			label: t('manager.importExport.choice'),
			path: `tools/${tool.name}/operations/${operation.name}/choices`,
			selects: operation.selects,
			value: {all: false, ids: []},
		});
	}
	operation.options.forEach((option) => {
		const field = toFormField(option);
		if (field) {
			addField(option.name, field);
		}
	});
	setValues(toFormValues(operation.options, operation.values));
}

/** The values of the form as the API takes them */
export function toRun(
	{name, options, values: stored},
	{file, choice, ...values},
) {
	const chosen = toSettings(options, values, stored);
	return {
		operation: name,
		...(file && {uploadId: file.uploadId}),
		...(choice && (choice.all ? {all: true} : {ids: choice.ids})),
		...(Object.keys(chosen).length && {options: chosen}),
	};
}

/** The messages of the API at the fields of the form: `options.validate` is the field `validate`. */
export function toFormProblem(problem) {
	if (!problem) {
		return problem;
	}
	const errors = {};
	Object.entries(problem.errors ?? {}).forEach(([name, messages]) => {
		const [first] = name.split('.');
		const field = FIELDS[first] ?? name.replace(/^options\./, '');
		errors[field] = [...new Set([...(errors[field] ?? []), ...messages])];
	});
	return {...problem, errors};
}
