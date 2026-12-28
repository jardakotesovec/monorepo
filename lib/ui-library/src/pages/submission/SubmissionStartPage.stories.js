import {http, HttpResponse} from 'msw';
import {getSubmissionOptionsMock} from '@/mockFactories/wizardMock';
import SubmissionStartPage from './SubmissionStartPage.vue';

const show = (options) => ({
	parameters: {
		msw: {
			handlers: [
				http.get('*/submissionOptions', () =>
					HttpResponse.json({data: getSubmissionOptionsMock(options)}),
				),
			],
		},
	},
});

export default {
	title: 'Pages/SubmissionStart',
	component: SubmissionStartPage,
};

export const Default = show();

/** With one language and one section there is little to ask. */
export const OneSection = show({
	locales: ['en'],
	sections: getSubmissionOptionsMock().sections.slice(1),
	submissionChecklist: {},
	asksForPrivacyConsent: false,
});

export const Closed = show({
	canStart: false,
	sections: [],
	obstacle: {
		code: 'submissions_closed',
		message: '<p>This journal does not accept submissions at this time.</p>',
	},
});
