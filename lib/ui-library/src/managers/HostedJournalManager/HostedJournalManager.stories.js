import {userEvent, within} from 'storybook/test';
import {getSiteHandlers} from '@/mockFactories/siteMock';
import HostedJournalManager from './HostedJournalManager.vue';

export default {
	title: 'Managers/HostedJournalManager',
	component: HostedJournalManager,
	parameters: {msw: {handlers: getSiteHandlers('journals', 'countries')}},
};

export const Default = {};

export const CreateJournal = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Create Journal'));
	},
};
