import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {escapeHtml} from '@/utils/html';
import {t} from '@/utils/i18n';

/** The blocks of the sidebar and their order, for a context or the site */
export async function addSidebarField({addFieldOptions}, {sidebar}) {
	const {data, fetch} = useFetch(useUrl('sidebarBlocks').apiUrl);
	await fetch();

	addFieldOptions('sidebar', 'checkbox', {
		label: t('manager.setup.layout.sidebar'),
		options: getSidebarOptions(data.value?.data ?? [], sidebar),
		isOrderable: true,
	});
}

/**
 * The chosen blocks come first, in their order. One that is not there now, e.g.
 * because its plugin is switched off, stays until somebody takes it out.
 *
 * @param {Array} blocks - From the API, `{key, title}`
 * @param {Array<string>} chosen
 */
export function getSidebarOptions(blocks, chosen) {
	const options = blocks.map(({key, title}) => ({
		value: key,
		label: escapeHtml(title),
	}));

	return [
		...chosen.map(
			(key) =>
				options.find(({value}) => value === key) ?? {
					value: key,
					label: t('manager.setup.layout.sidebar.invalidBlock', {
						name: escapeHtml(key),
					}),
				},
		),
		...options.filter(({value}) => !chosen.includes(value)),
	];
}
