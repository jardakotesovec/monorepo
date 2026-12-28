import {within, userEvent} from 'storybook/test';
import {getJournalSettingsHandlers} from '@/mockFactories/journalSettingsMock';
import SectionManager from './SectionManager.vue';

export default {
	title: 'Managers/SectionManager',
	component: SectionManager,
	parameters: {
		msw: {
			handlers: getJournalSettingsHandlers(
				'sections',
				'assignableEditors',
				'reviewForms',
			),
		},
	},
};

export const Default = {};

export const AddSection = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Create Section'));
	},
};

export const Order = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Order'));
	},
};
