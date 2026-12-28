import {within, userEvent} from 'storybook/test';
import {getJournalSettingsHandlers} from '@/mockFactories/journalSettingsMock';
import InstitutionManager from './InstitutionManager.vue';

export default {
	title: 'Managers/InstitutionManager',
	component: InstitutionManager,
	parameters: {msw: {handlers: getJournalSettingsHandlers('institutions')}},
};

export const Default = {};

export const AddInstitution = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Add Institution'));
	},
};
