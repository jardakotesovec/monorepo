import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {buildNavigationMenuForm} from './navigationMenuForm.js';
import {buildNavigationMenuItemForm} from './navigationMenuItemForm.js';
import {useNavigationMenuManagerConfig} from './useNavigationMenuManagerConfig.js';

/** The menus of the website, and the items that can be in them. */
export const useNavigationMenuManagerStore = defineComponentStore(
	'navigationMenuManager',
	() => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const session = useSessionStore();
		const extender = useExtender();
		const fns = extender.addFns(useNavigationMenuManagerConfig());

		const {
			data: menusData,
			isLoading: isLoadingMenus,
			fetch: fetchMenus,
		} = useFetch(useUrl('navigationMenus').apiUrl);
		const {
			data: menuItemsData,
			isLoading: isLoadingItems,
			fetch: fetchMenuItems,
		} = useFetch(useUrl('navigationMenuItems').apiUrl);
		const {data: types, fetch: fetchTypes} = useFetch(
			useUrl('navigationMenuItems/types').apiUrl,
		);
		const {data: contact, fetch: fetchContact} = useFetch(
			useUrl('settings/contact').apiUrl,
		);

		let listsLoaded;
		function fetchLists() {
			listsLoaded = Promise.all([fetchMenus(), fetchMenuItems()]);
			return listsLoaded;
		}
		fetchLists();
		const optionsLoaded = Promise.all([
			fetchTypes(),
			// The contacts in the preview of a page are those of a journal. The site has none.
			session.journal && fetchContact(),
		]);

		const menus = computed(() => menusData.value?.data ?? []);
		const menuItems = computed(() => menuItemsData.value?.data ?? []);
		const isLoading = computed(
			() => isLoadingMenus.value || isLoadingItems.value,
		);
		const names = computed(
			() => new Map(menuItems.value.map(({id, name}) => [id, name])),
		);
		const menuColumns = computed(() =>
			fns.getMenuColumns((id) => names.value.get(id) ?? ''),
		);
		const menuItemColumns = computed(() => fns.getMenuItemColumns());

		function changed(message) {
			notify(message, 'success');
			return fetchLists();
		}

		async function openMenuForm({title, menu, message}) {
			await listsLoaded;
			openForm({
				id: 'navigationMenu',
				title,
				build: (form) =>
					buildNavigationMenuForm(form, {
						menu,
						areas: menusData.value?.meta.areas ?? {},
						menuItems: menuItems.value,
					}),
				message,
				onSaved: fetchLists,
			});
		}

		function menuAdd() {
			openMenuForm({
				title: t('grid.action.addNavigationMenu'),
				message: t('notification.addedNavigationMenu'),
			});
		}

		function menuEdit(menu) {
			openMenuForm({
				title: t('common.edit'),
				menu,
				message: t('notification.editedNavigationMenu'),
			});
		}

		function menuDelete(menu) {
			confirmRequest({
				title: t('common.delete'),
				message: t('common.confirmDelete'),
				path: `navigationMenus/${menu.id}`,
				onDone: () => changed(t('notification.removedNavigationMenu')),
			});
		}

		async function openMenuItemForm({title, item, message}) {
			await optionsLoaded;
			openForm({
				id: 'navigationMenuItem',
				title,
				build: (form) =>
					buildNavigationMenuItemForm(form, {
						item,
						types: types.value?.data ?? [],
						contact: contact.value?.data ?? {},
					}),
				message,
				onSaved: fetchLists,
			});
		}

		function menuItemAdd() {
			openMenuItemForm({
				title: t('grid.action.addNavigationMenuItem'),
				message: t('notification.addedNavigationMenuItem'),
			});
		}

		function menuItemEdit(item) {
			openMenuItemForm({
				title: t('common.edit'),
				item,
				message: t('notification.editedNavigationMenuItem'),
			});
		}

		function menuItemDelete(item) {
			confirmRequest({
				title: t('common.delete'),
				message: t('common.confirmDelete'),
				path: `navigationMenuItems/${item.id}`,
				onDone: () => changed(t('notification.removedNavigationMenuItem')),
			});
		}

		return {
			menus,
			menuItems,
			menuColumns,
			menuItemColumns,
			isLoading,
			extender,
			getMenuActions: (menu) => fns.getMenuActions(menu),
			getMenuItemActions: (item) => fns.getMenuItemActions(item),
			menuAdd,
			menuEdit,
			menuDelete,
			menuItemAdd,
			menuItemEdit,
			menuItemDelete,
		};
	},
);
