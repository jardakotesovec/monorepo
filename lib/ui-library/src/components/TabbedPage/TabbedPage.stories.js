import TabbedPage from './TabbedPage.vue';

const list = (text) => ({template: `<p>${text}</p>`});

export default {
	title: 'Components/TabbedPage',
	component: TabbedPage,
	args: {
		name: 'example',
		title: 'Subscriptions',
		getTabs: () => [
			{id: 'readers', label: 'Readers', component: list('A list of readers')},
			{
				id: 'policies',
				label: 'Policies',
				component: {template: '<input aria-label="Stays as it is" />'},
				isKept: true,
			},
		],
	},
};

export const Default = {};
