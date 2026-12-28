import {getSiteHandlers} from '@/mockFactories/siteMock';
import FailedJobManager from './FailedJobManager.vue';

export default {
	title: 'Managers/FailedJobManager',
	component: FailedJobManager,
	parameters: {msw: {handlers: getSiteHandlers('failedJobs')}},
};

export const Default = {};
