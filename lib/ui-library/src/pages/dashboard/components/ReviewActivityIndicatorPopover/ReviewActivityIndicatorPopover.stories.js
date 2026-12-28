import PkpPopover from '@/components/Popover/Popover.vue';
import {getListedReviewMock} from '@/mockFactories/reviewAssignmentsMock';
import {useDashboardConfigReviewActivity} from '@/pages/dashboard/composables/useDashboardConfigReviewActivity';
import ReviewActivityIndicator from './ReviewActivityIndicator.vue';
import ReviewActivityIndicatorPopover from './ReviewActivityIndicatorPopover.vue';

export default {
	title: 'Components/ReviewActivityIndicatorPopup',
	component: ReviewActivityIndicatorPopover,
	render: ({reviewAssignment}) => ({
		components: {
			ReviewActivityIndicatorPopover,
			PkpPopover,
			ReviewActivityIndicator,
		},
		setup() {
			const {getReviewIndicatorProps, getReviewPopoverProps} =
				useDashboardConfigReviewActivity();

			return {
				indicator: getReviewIndicatorProps({reviewAssignment}),
				popover: getReviewPopoverProps({reviewAssignment}),
			};
		},
		template: `
			<PkpPopover>
				<template #button>
					<ReviewActivityIndicator v-bind="indicator" />
				</template>
				<ReviewActivityIndicatorPopover v-bind="popover" />
			</PkpPopover>
		`,
	}),
	decorators: [
		() => ({
			template:
				'<div style="text-align:center; width: 400px; height: 300px"><story/></div>',
		}),
	],
	parameters: {date: new Date('February 20, 2024 10:00:00')},
};

const story = (status) => ({
	args: {reviewAssignment: getListedReviewMock(status)},
});

export const AwaitingResponse = story('awaitingResponse');
export const Declined = story('declined');
export const ResponseOverdue = story('responseOverdue');
export const Accepted = story('accepted');
export const ReviewOverdue = story('reviewOverdue');
export const Received = story('received');
export const Viewed = story('viewed');
export const Complete = story('complete');
export const Thanked = story('thanked');
export const Cancelled = story('cancelled');
export const RequestResent = story('requestResent');
