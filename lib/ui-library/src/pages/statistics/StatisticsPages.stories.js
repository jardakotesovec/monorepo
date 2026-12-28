import {getOfficeHandlers} from '@/mockFactories/officeMock';
import PublicationStatisticsPage from './PublicationStatisticsPage.vue';
import UserStatisticsPage from './UserStatisticsPage.vue';

export default {
	title: 'Pages/Statistics',
	parameters: {
		msw: {
			handlers: getOfficeHandlers(
				'timeline',
				'publicationStatistics',
				'submissionFilters',
				'userStatistics',
				'reports',
			),
		},
	},
};

const page = (component) => ({
	render: () => ({components: {Page: component}, template: '<Page />'}),
});

export const Publications = page(PublicationStatisticsPage);

export const Users = page(UserStatisticsPage);
