import {t} from '@/utils/i18n';

/**
 * The menu with the entries of the plugins' pages. An entry goes to the end of
 * its `parent`, or into the main menu if there is none.
 */
export function addPluginPages(items, pages, isAllowed) {
	const entries = pages
		.filter(({menu}) => menu && isAllowed(menu.requires))
		.map(({menu: {label, requires, ...menu}}) => ({...menu, label: t(label)}));

	const parentKeys = items.filter((item) => item.items).map(({key}) => key);
	const isBelow = ({parent}) => parentKeys.includes(parent);

	return [
		...items.map((item) => {
			const own = entries.filter(({parent}) => parent && parent === item.key);
			return item.items && own.length
				? {...item, items: [...item.items, ...own.map(withoutParent)]}
				: item;
		}),
		...entries.filter((entry) => !isBelow(entry)).map(withoutParent),
	];
}

function withoutParent({parent, ...entry}) {
	return entry;
}
