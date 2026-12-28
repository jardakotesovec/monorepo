import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** The form to add a type of announcements, or to edit the given one */
export function buildAnnouncementTypeForm(form, type) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(
		type ? `announcementTypes/${type.id}` : 'announcementTypes',
	);
	const {setValues, initEmptyForm, addPage, addGroup, addFieldText} = form;

	initEmptyForm('announcementType', {
		action: apiUrl.value,
		method: type ? 'PATCH' : 'POST',
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');
	addFieldText('name', {
		label: t('manager.announcementTypes.form.typeName'),
		isMultilingual: true,
		isRequired: true,
		value: {},
	});

	if (type) {
		setValues(type);
	}
}
