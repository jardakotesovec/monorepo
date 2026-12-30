import {useUrl} from '@/composables/useUrl';
import {localize, t} from '@/utils/i18n';
import {loadData} from '@/utils/loadData.js';
import {sendForm} from '@/utils/sendForm.js';

/** The form to put books into the catalog, which is to publish their present version. */
export function buildEntriesForm(form) {
	form.initEmptyForm('catalogEntries', {customSubmit: publishBooks});
	form.addPage('default', {
		submitButton: {label: t('submission.catalogEntry.add')},
	});
	form.addGroup('default');
	form.addField('submissionIds', {
		component: 'field-select-submissions',
		label: t('submission.catalogEntry.select'),
		apiUrl: useUrl('submissions').apiUrl.value,
		// Not those that are still reviewed or copyedited
		getParams: {view: 'production'},
		isRequired: true,
		value: [],
		selected: [],
	});
}

/** One after the other. Those that are not ready stay out, and the form says why. */
export async function publishBooks({submissionIds}) {
	const problems = [];

	for (const id of submissionIds) {
		const {title, currentPublication} =
			(await loadData(`submissions/${id}`)) ?? {};
		if (!currentPublication) {
			return {data: null};
		}
		if (currentPublication.status === 'published') {
			continue;
		}
		const {data, validationError} = await sendForm(
			`submissions/${id}/publications/${currentPublication.id}/publish`,
			'POST',
		);
		if (validationError) {
			const reasons = Object.values(validationError.errors).flat().join(' ');
			problems.push(`${t('semicolon', {label: localize(title)})} ${reasons}`);
		} else if (!data) {
			return {data: null};
		}
	}

	return problems.length
		? {data: null, validationError: {errors: {submissionIds: problems}}}
		: {data: {}};
}
