import {t} from '@/utils/i18n';

const getPages = () => [
	{
		tab: 'audience',
		label: t('monograph.audience'),
		component: 'AudienceForm',
	},
	{
		tab: 'representatives',
		label: t('grid.catalogEntry.representatives'),
		component: 'RepresentativeManager',
	},
];

/** What is about a book in all its versions, for the book trade: a group of the menu, after the stages. */
export function addMarketingMenu(items, {isEditorial}) {
	if (!isEditorial) {
		return items;
	}
	const label = t('settings.libraryFiles.category.marketing');

	return items.toSpliced(1, 0, {
		key: 'marketing',
		label,
		icon: 'Dashboard',
		items: getPages().map((page) => ({
			key: `marketing_${page.tab}`,
			label: page.label,
			state: {
				page: 'marketing',
				tab: page.tab,
				title: `${t('semicolon', {label})}${page.label}`,
			},
		})),
	});
}

/** Its pages do not belong to a stage, so nothing of those of the workflow is there. */
export function addMarketingItems(items, {submission, selection}) {
	if (selection.page !== 'marketing') {
		return items;
	}
	const {component} = getPages().find(({tab}) => tab === selection.tab);

	return [{component, props: {submission}}];
}
