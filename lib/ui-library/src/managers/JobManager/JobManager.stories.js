import {getSiteHandlers} from '@/mockFactories/siteMock';
import JobManager from './JobManager.vue';

export default {
	title: 'Managers/JobManager',
	component: JobManager,
	parameters: {msw: {handlers: getSiteHandlers('jobs')}},
};

export const Default = {};
