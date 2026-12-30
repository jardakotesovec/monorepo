import {markRaw, watch} from 'vue';
import {PAGE_EDITOR} from '@/components/Form/editors';
import {toPreparedContent} from '@/utils/preparedContent';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import NavigationMenuItemPreview from './NavigationMenuItemPreview.vue';

/** The types for which more is asked than parameters for the address. */
const FIELDS_OF_TYPE = {
	custom: ['path', 'content'],
	remoteUrl: ['remoteUrl'],
};

/**
 * Leaves out what belongs to another type: it is not to be seen in the form.
 * What was chosen for a type that has choices is the path of the item.
 */
export function onlyFieldsOfType({title, type, choice, ...values}, types = []) {
	const names = FIELDS_OF_TYPE[type] ?? ['queryParams'];

	return {
		title,
		type,
		...(getChoices(types, type).length ? {path: choice} : {}),
		...Object.fromEntries(
			Object.entries(values).filter(([name]) => names.includes(name)),
		),
	};
}

/** What an item of this type can lead to, if whoever makes it has to say it, e.g. which series */
function getChoices(types, chosen) {
	return types.find(({type}) => type === chosen)?.choices ?? [];
}

/**
 * The placeholders stay in the text, so that a page always has the present
 * contact. Beside each is what readers would see now. What the journal has not
 * entered is not offered.
 */
export function toContactContent(contact, variables) {
	return toPreparedContent(
		variables
			.filter(({name}) => contact[name])
			.map(({name, description}) => ({
				name,
				description: `${description} ("${contact[name]}")`,
			})),
	);
}

/**
 * The form to add or edit an item of menus
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {Object|undefined} options.item - The item to edit; none adds a new one
 * @param {Array} options.types - From the API, `navigationMenuItems/types`
 * @param {Object} options.contact - From the API, `settings/contact`
 */
export function buildNavigationMenuItemForm(form, {item, types, contact}) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(
		item ? `navigationMenuItems/${item.id}` : 'navigationMenuItems',
	);
	const {
		setValues,
		getField,
		getValue,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldSelect,
		addFieldPreparedContent,
		addField,
	} = form;

	initEmptyForm('navigationMenuItem', {
		action: apiUrl.value,
		method: item ? 'PATCH' : 'POST',
		toRequest: (values) => onlyFieldsOfType(values, types),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	const ownTypes = Object.keys(FIELDS_OF_TYPE);
	addFieldSelect('type', {
		label: t('manager.navigationMenus.form.navigationMenuItemType'),
		options: [
			{
				value: null,
				label: t('grid.navigationMenus.navigationMenu.selectType'),
			},
			...types.map(({type, title}) => ({value: type, label: title})),
		],
		isRequired: true,
		value: null,
	});
	addFieldText('title', {
		label: t('manager.navigationMenus.form.title'),
		size: 'large',
		isMultilingual: true,
		isRequired: ['type', ownTypes],
		value: {},
	});

	addFieldSelect('choice', {
		label: '',
		options: [],
		isRequired: true,
		showWhen: [
			'type',
			types.filter(({choices}) => choices?.length).map(({type}) => type),
		],
		value: null,
	});

	const isCustomPage = ['type', 'custom'];
	addFieldText('path', {
		label: t('manager.navigationMenus.form.path'),
		description: t('manager.navigationMenus.form.viewInstructions', {
			pagesPath: useUrl('%PATH%').pageUrl.value,
		}),
		isRequired: true,
		showWhen: isCustomPage,
		value: '',
	});
	const principal = t('manager.setup.principalContact');
	const technical = t('manager.setup.technicalSupportContact');
	addFieldPreparedContent('content', {
		label: t('manager.navigationMenus.form.content'),
		...PAGE_EDITOR,
		preparedContent: toContactContent(contact, [
			{name: 'contactName', description: `${principal}: ${t('common.name')}`},
			{name: 'contactEmail', description: `${principal}: ${t('user.email')}`},
			{name: 'supportName', description: `${technical}: ${t('common.name')}`},
			{name: 'supportPhone', description: `${technical}: ${t('user.phone')}`},
			{name: 'supportEmail', description: `${technical}: ${t('user.email')}`},
		]),
		showWhen: isCustomPage,
		value: {},
	});
	addField('preview', {
		component: markRaw(NavigationMenuItemPreview),
		isInert: true,
		showWhen: isCustomPage,
		value: null,
		componentProps: {
			contact,
			getPage: () => ({
				title: getValue('title'),
				content: getValue('content'),
			}),
		},
	});

	addFieldText('remoteUrl', {
		label: t('manager.navigationMenus.form.url'),
		isMultilingual: true,
		isRequired: true,
		showWhen: ['type', 'remoteUrl'],
		value: {},
	});
	addFieldText('queryParams', {
		label: t('manager.navigationMenus.form.queryParams'),
		description: t('manager.navigationMenus.form.queryParams.description'),
		isMultilingual: true,
		showWhen: [
			'type',
			types.map(({type}) => type).filter((type) => !ownTypes.includes(type)),
		],
		value: {},
	});

	if (item) {
		setValues({...item, choice: item.path});
	}

	/** Explains the chosen type, and when readers see the item. */
	watch(
		() => getValue('type'),
		(chosen) => {
			const type = types.find(({type}) => type === chosen);
			getField('type').description = type
				? [type.description, type.condition].filter(Boolean).join(' ')
				: t('manager.navigationMenus.form.navigationMenuItemTypeMessage');
			getField('title').description =
				!type || ownTypes.includes(chosen)
					? ''
					: t('manager.navigationMenus.form.standardTitle');

			const choices = getChoices(types, chosen);
			Object.assign(getField('choice'), {
				label: type?.title ?? '',
				options: [
					{value: null, label: t('common.chooseOne')},
					...choices.map(({value, title}) => ({value, label: title})),
				],
			});
			// That of another type, or of something that was deleted.
			if (!choices.some(({value}) => value === getValue('choice'))) {
				setValues({choice: null});
			}
		},
		{immediate: true},
	);
}
