import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** One field in the form, two in the API */
const KINDS = ['isDependent', 'isSupplementary'];

/** The form to add a component of submissions, or to edit the given one */
export function buildGenreForm(form, genre) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(genre ? `genres/${genre.id}` : 'genres');
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldSelect,
		addFieldOptions,
	} = form;

	initEmptyForm('genre', {
		action: apiUrl.value,
		method: genre ? 'PATCH' : 'POST',
		toRequest: ({kinds, ...values}) => ({
			...values,
			...Object.fromEntries(KINDS.map((kind) => [kind, kinds.includes(kind)])),
		}),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('name', {
		label: t('common.name'),
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldOptions('kinds', 'checkbox', {
		label: t('manager.setup.genres.label'),
		options: [
			{value: 'isDependent', label: t('manager.setup.genres.dependent')},
			{
				value: 'isSupplementary',
				label: t('manager.setup.genres.supplementary'),
			},
		],
		value: KINDS.filter((kind) => genre?.[kind]),
	});
	addFieldOptions('supportsFileVariants', 'checkbox', {
		label: t('manager.setup.genres.supportsFileVariants.title'),
		options: [
			{
				value: true,
				label: t('manager.setup.genres.supportsFileVariants.label'),
			},
		],
		value: false,
	});
	addFieldSelect('category', {
		label: t('manager.setup.genres.metatadata'),
		description: t('manager.setup.genres.metatadata.description'),
		options: [
			{value: 'document', label: t('submission.document')},
			{value: 'artwork', label: t('submission.art')},
			{value: 'supplementary', label: t('submission.supplementary')},
		],
		value: 'document',
	});
	addFieldOptions('isRequired', 'radio', {
		label: t('manager.setup.genres.submitRequired.label'),
		description: t('manager.setup.genres.submitRequired.description'),
		options: [
			{value: true, label: t('manager.setup.genres.submitRequired.yes')},
			{value: false, label: t('manager.setup.genres.submitRequired.no')},
		],
		value: false,
	});
	addFieldText('key', {
		label: t('manager.setup.genres.key'),
		description: t('manager.setup.genres.key.description'),
		size: 'small',
		value: '',
		// The application refers to the ones it brings by their keys.
		disabled: !!genre?.isDefault,
		isInert: !!genre?.isDefault,
	});

	if (genre) {
		setValues(genre);
	}
}
