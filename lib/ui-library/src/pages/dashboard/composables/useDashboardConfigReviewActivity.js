import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

const {tk, t, localize} = useLocalize();
const {calculateDaysBetweenDates, formatShortDate} = useDate();

/** The names of the actions are those of the reviewer manager, see submissionActions.js */
const Buttons = {
	resendRequest: {
		labelKey: tk('dashboard.reviewAssignment.action.resendReviewRequest'),
		action: 'reviewerResendRequest',
	},
	reinstateReviewer: {
		labelKey: tk('editor.review.reinstateReviewer'),
		action: 'reviewerReinstateReviewer',
	},
	editDueDate: {
		labelKey: tk('dashboard.reviewAssignment.action.editDueDate'),
		action: 'reviewerEditReview',
	},
	viewDetails: {
		labelKey: tk('dashboard.reviewAssignment.action.viewDetails'),
		action: 'reviewerReviewDetails',
	},
	cancelReviewer: {
		labelKey: tk('dashboard.reviewAssignment.action.cancelReviewer'),
		action: 'reviewerCancelReviewer',
	},
	unassignReviewer: {
		labelKey: tk('dashboard.reviewAssignment.action.unassignReviewer'),
		action: 'reviewerUnassignReviewer',
	},
	viewRecommendation: {
		labelKey: tk('dashboard.reviewAssignment.action.viewRecommendation'),
		action: 'reviewerReviewDetails',
	},
	viewUnreadRecommendation: {
		labelKey: tk('dashboard.reviewAssignment.action.viewUnreadRecommendation'),
		action: 'reviewerReviewDetails',
	},
};

/** How a review looks in the list, what the bubble says about it and which buttons it has. */
const Statuses = {
	awaitingResponse: {
		indicator: {
			colorVariant: 'stage-in-review',
			displayVariant: 'progress',
		},
		badge: {
			icon: 'ReviewSent',
			colorVariant: 'stage-in-review-bg',
		},
		titleKey: tk('dashboard.reviewAssignment.statusAwaitingResponse.title'),
		descriptionKey: tk(
			'dashboard.reviewAssignment.statusAwaitingResponse.description',
		),
		textAction: 'editDueDate',
		primaryAction: 'viewDetails',
		negativeAction: 'unassignReviewer',
		date: 'responseDueDate',
	},
	declined: {
		indicator: {
			colorVariant: 'negative',
			displayVariant: 'fill',
			icon: 'ReviewRequestDeclined',
		},
		badge: {
			colorVariant: 'negative-bg',
			icon: 'ReviewRequestDeclined',
		},
		titleKey: tk('dashboard.reviewAssignment.statusDeclined.title'),
		descriptionKey: tk('dashboard.reviewAssignment.statusDeclined.description'),
		textAction: 'resendRequest',
		primaryAction: 'viewDetails',
		negativeAction: 'cancelReviewer',
		date: 'answeredAt',
	},
	responseOverdue: {
		indicator: {
			colorVariant: 'attention',
			displayVariant: 'progress',
			// The time is over: a full ring in red, not an empty one.
			progress: 100,
		},
		badge: {
			colorVariant: 'attention-bg',
			icon: 'Overdue',
		},
		titleKey: tk('dashboard.reviewAssignment.statusResponseOverdue.title'),
		descriptionKey: tk(
			'dashboard.reviewAssignment.statusResponseOverdue.description',
		),
		textAction: 'editDueDate',
		primaryAction: 'viewDetails',
		negativeAction: 'unassignReviewer',
		date: 'responseDueDate',
	},
	accepted: {
		indicator: {
			colorVariant: 'primary',
			displayVariant: 'progress',
		},
		badge: {
			colorVariant: 'primary-bg',
			icon: 'InProgress',
		},
		titleKey: tk('dashboard.reviewAssignment.statusAccepted.title'),
		descriptionKey: tk('dashboard.reviewAssignment.statusAccepted.description'),
		textAction: 'editDueDate',
		primaryAction: 'viewDetails',
		negativeAction: 'cancelReviewer',
		date: 'dueDate',
	},
	reviewOverdue: {
		indicator: {
			colorVariant: 'attention',
			displayVariant: 'fill',
		},
		badge: {
			colorVariant: 'attention-bg',
			icon: 'Overdue',
		},
		titleKey: tk('dashboard.reviewAssignment.statusReviewOverdue.title'),
		descriptionKey: tk(
			'dashboard.reviewAssignment.statusReviewOverdue.description',
		),
		textAction: 'editDueDate',
		primaryAction: 'viewDetails',
		negativeAction: 'cancelReviewer',
		date: 'dueDate',
	},
	received: {
		indicator: {
			colorVariant: 'success',
			displayVariant: 'fill',
			icon: 'Email',
		},
		badge: {
			colorVariant: 'success-bg',
			icon: 'Complete',
		},
		titleKey: tk('dashboard.reviewAssignment.statusReceived.title'),
		descriptionKey: tk('dashboard.reviewAssignment.statusReceived.description'),
		descriptionWithoutRecommendationKey: tk(
			'dashboard.reviewAssignment.statusReceived.withoutRecommendation.description',
		),
		primaryAction: 'viewUnreadRecommendation',
		date: 'submittedAt',
	},
	viewed: {
		indicator: {
			colorVariant: 'success',
			displayVariant: 'fill',
			icon: 'EmailOpened',
		},
		badge: {
			colorVariant: 'success-bg',
			icon: 'Complete',
		},
		titleKey: tk('dashboard.reviewAssignment.statusReceived.title'),
		descriptionKey: tk('dashboard.reviewAssignment.statusReceived.description'),
		descriptionWithoutRecommendationKey: tk(
			'dashboard.reviewAssignment.statusReceived.withoutRecommendation.description',
		),
		primaryAction: 'viewRecommendation',
		date: 'submittedAt',
	},

	complete: {
		indicator: {
			colorVariant: 'success',
			displayVariant: 'fill',
			icon: 'Complete',
		},
		badge: {
			colorVariant: 'success-bg',
			icon: 'Complete',
		},
		titleKey: tk('dashboard.reviewAssignment.statusComplete.title'),
		descriptionKey: tk('dashboard.reviewAssignment.statusComplete.description'),
		primaryAction: 'viewRecommendation',
		date: 'confirmedAt',
	},
	thanked: {
		indicator: {
			colorVariant: 'success',
			displayVariant: 'fill',
			icon: 'Complete',
		},
		badge: {
			colorVariant: 'success-bg',
			icon: 'Complete',
		},
		titleKey: tk('dashboard.reviewAssignment.statusComplete.title'),
		descriptionKey: tk('dashboard.reviewAssignment.statusComplete.description'),
		primaryAction: 'viewRecommendation',
		date: 'confirmedAt',
	},

	cancelled: {
		indicator: {
			colorVariant: 'negative',
			displayVariant: 'fill',
			icon: 'Cancel',
		},
		badge: {
			colorVariant: 'negative-bg',
			icon: 'Cancel',
		},
		titleKey: tk('dashboard.reviewAssignment.statusCancelled.title'),
		descriptionKey: tk(
			'dashboard.reviewAssignment.statusCancelled.description',
		),
		textAction: 'reinstateReviewer',
		date: 'cancelledAt',
	},
	requestResent: {
		indicator: {
			colorVariant: 'stage-in-review',
			displayVariant: 'progress',
		},
		badge: {
			colorVariant: 'stage-in-review-bg',
			icon: 'ReviewSent',
		},
		titleKey: tk('dashboard.reviewAssignment.statusRequestResend.title'),
		descriptionKey: tk(
			'dashboard.reviewAssignment.statusRequestResend.description',
		),
		textAction: 'editDueDate',
		primaryAction: 'viewDetails',
		negativeAction: 'unassignReviewer',
		date: 'responseDueDate',
	},
};

/** From today until the date, negative if it is over. Without the time of day, because due dates are days. */
function daysUntil(date) {
	return date
		? calculateDaysBetweenDates(new Date(), date, {ignoreTime: true})
		: null;
}

/** How much of the time from the request to the date is left, in percent. */
export function remainingTime(from, until, now = new Date()) {
	const start = new Date(from);
	const end = new Date(until);

	return end > now ? Math.min(100, (100 * (end - now)) / (end - start)) : 0;
}

function describe(config, review) {
	const date = review[config.date];
	const days = Math.abs(daysUntil(date));

	return {date: date ? formatShortDate(date) : '', days};
}

/** What plugins can change with `extender.extendFn()`: the circle for each review and what its bubble shows. */
export function useDashboardConfigReviewActivity() {
	function getReviewIndicatorProps({reviewAssignment}) {
		const config = Statuses[reviewAssignment.status];
		const date = reviewAssignment[config.date];
		const {indicator} = config;

		return {
			...indicator,
			text: indicator.icon ? null : String(daysUntil(date) ?? ''),
			progress:
				indicator.displayVariant === 'progress'
					? (indicator.progress ??
						remainingTime(reviewAssignment.assignedAt, date))
					: null,
			srLabel: t(config.titleKey, describe(config, reviewAssignment)),
		};
	}

	function getReviewPopoverProps({reviewAssignment}) {
		const config = Statuses[reviewAssignment.status];
		const recommendation = localize(reviewAssignment.recommendation?.title);
		const params = {...describe(config, reviewAssignment), recommendation};
		const button = (name) =>
			name && {
				action: Buttons[name].action,
				label: t(Buttons[name].labelKey),
			};

		return {
			titleBadgeProps: config.badge,
			title: t(config.titleKey, params),
			description: t(
				recommendation
					? config.descriptionKey
					: (config.descriptionWithoutRecommendationKey ??
							config.descriptionKey),
				params,
			),
			reviewMethod: reviewAssignment.reviewMethod,
			// Those who may not know the reviewers get none.
			reviewerName: reviewAssignment.reviewer?.name ?? '',
			textButton: button(config.textAction),
			primaryButton: button(config.primaryAction),
			negativeButton: button(config.negativeAction),
		};
	}

	return {getReviewIndicatorProps, getReviewPopoverProps};
}
