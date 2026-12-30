import {t} from '@/utils/i18n';
import {toFormLocales} from '@/utils/languages';
import {sendForm} from '@/utils/sendForm.js';

/** The form to add a funder to a submission, or to edit the given one */
export function buildFunderForm(form, {path, publication, funder}) {
	const {initEmptyForm, addPage, addGroup, addField} = form;

	initEmptyForm('funder', {
		spacingVariant: 'fullWidth',
		customSubmit: submit,
	});
	form.form.value.primaryLocale = publication.locale;
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addField('name', {
		component: 'field-funder',
		label: t('submission.funders.funder'),
		supportedFormLocales: toFormLocales(publication.languages),
		value: funder && {
			ror: funder.ror,
			name: funder.ror
				? {[publication.locale]: funder.displayName}
				: {...funder.name},
		},
	});
	addField('grants', {
		component: 'field-funder-grants',
		label: t('submission.funders.funder.grants.label.name'),
		description: t('submission.funders.funder.grants.label.description'),
		value: funder?.grants ?? [],
	});

	function submit({name: organization, grants}) {
		return sendForm(
			funder ? `${path}/${funder.id}` : path,
			funder ? 'PATCH' : 'POST',
			{
				ror: organization?.ror ?? null,
				// The registry knows the name.
				name: organization?.ror ? null : (organization?.name ?? {}),
				grants: grants.map(({grantName, grantNumber, grantDoi}) => ({
					grantName,
					grantNumber,
					grantDoi,
				})),
			},
		);
	}
}
