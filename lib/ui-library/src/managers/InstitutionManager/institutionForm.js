import {toLines} from '@/utils/toLines';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** The form to add an institution, or to edit the given one */
export function buildInstitutionForm(form, institution) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(
		institution ? `institutions/${institution.id}` : 'institutions',
	);
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldTextArea,
	} = form;

	initEmptyForm('institution', {
		action: apiUrl.value,
		method: institution ? 'PATCH' : 'POST',
		toRequest: ({ipRanges, ...values}) => ({
			...values,
			ipRanges: toLines(ipRanges),
		}),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('name', {
		label: t('common.name'),
		size: 'large',
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldTextArea('ipRanges', {
		label: t('manager.institutions.form.ipRanges'),
		description: t('manager.institutions.form.ipRangesInstructions'),
		value: '',
	});
	addFieldText('ror', {
		label: t('manager.institutions.form.ror'),
		description: t('manager.institutions.form.ror.description'),
		value: '',
	});

	if (institution) {
		setValues({...institution, ipRanges: institution.ipRanges.join('\n')});
	}
}
