/**
 * The items of a menu for NavigationMenuEditor: what is in the menu as a tree, and the rest
 *
 * @param {Object|undefined} menu - From the API
 * @param {Array} items - All items from the API
 */
export function toEditorItems(menu, items) {
	const byId = new Map(items.map((item) => [item.id, item]));
	const inMenu = new Set();

	const toItem = ({itemId, children = []}) => {
		const {id, name, condition} = byId.get(itemId);
		inMenu.add(id);

		return {
			id,
			title: name,
			conditionalWarning: condition,
			children: children.map(toItem),
		};
	};
	const assignedItems = (menu?.items ?? []).map(toItem);

	return {
		assignedItems,
		unassignedItems: items
			.filter(({id}) => !inMenu.has(id))
			.map(({id}) => toItem({itemId: id})),
	};
}

/** The tree of the editor as `items` of the API */
export function toMenuEntries(assignedItems) {
	return assignedItems.map(({id, children = []}) => ({
		itemId: id,
		children: children.map((child) => ({itemId: child.id})),
	}));
}

/**
 * The options for the area of a menu
 *
 * @param {Object} areas - Those of the theme from the API: `{primary: 'Primary Menu'}`
 * @param {string|null|undefined} present - Of the menu. It may be from another theme
 */
export function getAreaOptions(areas, present) {
	return Object.entries({...(present && {[present]: present}), ...areas}).map(
		([value, label]) => ({value, label}),
	);
}
