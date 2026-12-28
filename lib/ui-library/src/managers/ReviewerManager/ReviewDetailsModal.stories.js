import {http, HttpResponse} from 'msw';
import {userEvent, within} from 'storybook/test';
import PkpButton from '@/components/Button/Button.vue';
import {useModal} from '@/composables/useModal';
import {
	getReviewAssignmentMock,
	getReviewMock,
	reviewFormMock,
} from '@/mockFactories/reviewAssignmentsMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import {allModes} from '../../../.storybook/modes.js';
import ReviewDetailsModal from './ReviewDetailsModal.vue';

const answer = (path, data) =>
	http.get(`*/submissions/19${path}`, () => HttpResponse.json({data}));

const getHandlers = (assignment, review) => [
	answer('/reviewAssignments/1', assignment),
	answer('/reviewAssignments/1/review', review),
	http.get('*/submissions/19/files', () =>
		HttpResponse.json({
			data: [],
			meta: {canAddTo: ['reviewAttachment'], languages: ['en']},
		}),
	),
	http.post('*/submissions/19/reviewAssignments/1/view', () =>
		HttpResponse.json({data: {...assignment, status: 'viewed'}}),
	),
	answer('', getSubmissionMock({stage: 'review'})),
];

export default {
	title: 'Managers/ReviewerManager/ReviewDetails',
	component: ReviewDetailsModal,
	render: () => ({
		components: {PkpButton},
		setup() {
			const {openSideModal} = useModal();
			const open = () =>
				openSideModal(ReviewDetailsModal, {
					submissionId: 19,
					reviewAssignmentId: 1,
					onChange: () => {},
				});
			return {open};
		},
		template: '<PkpButton @click="open">Read Review</PkpButton>',
	}),
	play: async ({canvasElement}) => {
		await userEvent
			.setup()
			.click(within(canvasElement).getByText('Read Review'));
	},
	decorators: [
		() => ({template: '<div style="height: 1600px"><story/></div>'}),
	],
	parameters: {
		chromatic: {
			modes: {
				desktop: {disable: true},
				'desktop rtl': {disable: true},
				desktopLargeHeight: allModes['desktopLargeHeight'],
				'desktopLargeHeight rtl': allModes['desktopLargeHeight rtl'],
			},
		},
	},
};

export const WithComments = {
	parameters: {
		msw: {
			handlers: getHandlers(
				getReviewAssignmentMock('received'),
				getReviewMock({
					competingInterests: {
						isAnswered: true,
						text: '<p>I wrote a paper with one of the authors in 2023.</p>',
					},
				}),
			),
		},
	},
};

export const WithReviewForm = {
	parameters: {
		msw: {
			handlers: getHandlers(
				getReviewAssignmentMock('received', {reviewFormId: 3}),
				getReviewMock({form: reviewFormMock, comments: []}),
			),
		},
	},
};

export const Confirmed = {
	parameters: {
		msw: {
			handlers: getHandlers(
				getReviewAssignmentMock('complete', {rating: 4}),
				getReviewMock(),
			),
		},
	},
};
