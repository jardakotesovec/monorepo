import {http, HttpResponse, delay} from 'msw';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import ExamplePage from './ExamplePage.vue';

export default {
	title: 'Pages/Example',
	component: ExamplePage,
	parameters: {
		msw: {
			handlers: [
				http.get('*/submissions', async () => {
					await delay(500);

					return HttpResponse.json({
						data: [getSubmissionMock(), getSubmissionMock({id: 20})],
						meta: {total: 2},
					});
				}),
			],
		},
	},
};

export const Default = {args: {view: 'active'}};
