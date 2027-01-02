import {t} from '@/utils/i18n';
import {sendForm} from '@/utils/sendForm.js';
import {afterChange} from '@/pages/workflow/publication/formReactions.js';
import {toOptions} from '../onix/codeLists.js';

/** Global Location Number, which the trade recommends */
const GLN = '06';

/** The form to add an agent or a supplier, or to edit the given one */
export function buildRepresentativeForm(form, {path, codes, representative}) {
	const present = representative ?? {
		isSupplier: true,
		representativeIdType: GLN,
	};
	const getRoles = (isSupplier) =>
		toOptions(isSupplier ? codes.supplierRoles : codes.agentRoles);

	form.initEmptyForm('representative', {
		customSubmit: (values) =>
			representative
				? sendForm(`${path}/${representative.id}`, 'PATCH', values)
				: sendForm(path, 'POST', values),
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');

	form.addFieldOptions('isSupplier', 'radio', {
		label: t('grid.catalogEntry.representativeType'),
		options: [
			{value: false, label: t('grid.catalogEntry.agent')},
			{value: true, label: t('grid.catalogEntry.supplier')},
		],
		value: present.isSupplier,
	});
	form.addFieldSelect('role', {
		label: t('grid.catalogEntry.representativeRole'),
		options: getRoles(present.isSupplier),
		size: 'large',
		isRequired: true,
		value: present.role ?? '',
	});
	form.addFieldText('name', {
		label: t('grid.catalogEntry.representativeName'),
		size: 'large',
		isRequired: true,
		value: present.name ?? '',
	});
	form.addFieldSelect('representativeIdType', {
		label: t('grid.catalogEntry.representativeIdType'),
		options: toOptions(codes.representativeIdTypes, {isOptional: true}),
		size: 'large',
		value: present.representativeIdType,
	});
	const addText = (name, label, inputType) =>
		form.addFieldText(name, {label, inputType, value: present[name] ?? ''});
	addText(
		'representativeIdValue',
		t('grid.catalogEntry.representativeIdValue'),
	);
	addText('phone', t('grid.catalogEntry.representativePhone'));
	addText('email', t('grid.catalogEntry.representativeEmail'), 'email');
	addText('url', t('grid.catalogEntry.representativeWebsite'), 'url');

	let shown = present.isSupplier;
	const chosenRoles = {};
	afterChange(form, () => {
		const isSupplier = form.getValue('isSupplier');
		if (isSupplier === shown) {
			return;
		}
		const role = form.getField('role');
		chosenRoles[shown] = role.value;
		role.options = getRoles(isSupplier);
		role.value = chosenRoles[isSupplier] ?? '';
		shown = isSupplier;
	});
}
