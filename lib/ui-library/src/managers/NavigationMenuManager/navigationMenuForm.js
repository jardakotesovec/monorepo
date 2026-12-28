import {markRaw} from 'vue';
import NavigationMenuEditor from '@/components/NavigationMenuEditor/NavigationMenuEditor.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {getAreaOptions, toEditorItems, toMenuEntries} from './menuItems.js';

/**
 * The form to add or edit a menu
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {Object|undefined} options.menu - The menu to edit; none adds a new one
 * @param {Object} options.areas - Where the theme shows menus, from the API
 * @param {Array} options.menuItems - All items that can be in a menu
 */
export function buildNavigationMenuForm(form, {menu, areas, menuItems}) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(
		menu ? `navigationMenus/${menu.id}` : 'navigationMenus',
	);
	const present = toEditorItems(menu, menuItems);

	const {
		getValue,
		setValue,
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldSelect,
		addField,
	} = form;

	initEmptyForm('navigationMenu', {
		action: apiUrl.value,
		method: menu ? 'PATCH' : 'POST',
		toRequest: (values) => ({
			...values,
			items: toMenuEntries(getValue('editor')),
		}),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('title', {
		label: t('manager.navigationMenus.form.title'),
		size: 'large',
		isRequired: true,
		value: '',
	});
	addFieldSelect('area', {
		label: t('manager.navigationMenus.form.navigationMenuArea'),
		description: t('manager.navigationMenus.form.navigationMenuAreaMessage'),
		options: [
			{value: null, label: t('common.none')},
			...getAreaOptions(areas, menu?.area),
		],
		value: null,
	});
	addField('editor', {
		component: markRaw(NavigationMenuEditor),
		isInert: true,
		value: present.assignedItems,
		componentProps: {
			class: 'mt-6',
			...present,
			assignedTitle: t('manager.navigationMenus.assignedMenuItems'),
			unassignedTitle: t('manager.navigationMenus.unassignedMenuItems'),
			// Without any item there is nothing to drag, and nothing is assigned.
			...(menuItems.length
				? {}
				: {
						assignedEmptyMessage: t('common.noItemsFound'),
						unassignedEmptyMessage: t('common.noItemsFound'),
					}),
			'onUpdate:assignedItems': (items) => setValue('editor', items),
		},
	});

	if (menu) {
		setValues(menu);
	}
}
