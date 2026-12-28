import {http, HttpResponse} from 'msw';
import SettingsForm from './SettingsForm.vue';
import {addReviewSetupFields} from './workflow/reviewForms.js';

export default {
	title: 'Pages/Settings/SettingsForm',
	component: SettingsForm,
	parameters: {
		msw: {
			handlers: [
				http.get('*/settings/review', () =>
					HttpResponse.json({
						data: {
							defaultReviewMode: 'doubleAnonymous',
							restrictReviewerFileAccess: true,
							numWeeksPerResponse: 4,
							numWeeksPerReview: 6,
							numReviewsPerSubmission: 2,
							numDaysBeforeReviewResponseReminderDue: 3,
						},
					}),
				),
			],
		},
	},
};

/** The fields come from a function, and their values from the settings of the same name. */
export const ReviewSetup = {
	args: {
		id: 'reviewSetup',
		group: 'review',
		addFields: addReviewSetupFields,
	},
};
