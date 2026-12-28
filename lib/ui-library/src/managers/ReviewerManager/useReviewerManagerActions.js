import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLetterFields} from '@/composables/useLetterFields';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {escapeHtml} from '@/utils/html';
import AddReviewerModal from './AddReviewer/AddReviewerModal.vue';
import ReviewDetailsModal from './ReviewDetailsModal.vue';
import ReviewHistoryModal from './ReviewHistoryModal.vue';
import {getReviewerName, withAddress} from './reviewerName';
import {addConditionFields, addDateFields} from './reviewerRequestFields';

/**
 * What can be done with the reviewers of a submission. The manager offers it,
 * and so do the lists of submissions.
 *
 * Each action gets `{submission, reviewRound, reviewAssignment}`, of which it
 * only needs the ids, and calls `onChange()` when something has changed.
 */
export function useReviewerManagerActions() {
	const {t} = useLocalize();
	const {formatShortDate} = useDate();
	const {openSideModal} = useModal();
	const {openForm} = useFormModal();
	const {notify} = useNotify();
	const {confirmRequest} = useConfirmedRequest();
	const {addLetterFields, toLetterRequest} = useLetterFields();

	const getPath = ({submission, reviewAssignment}) =>
		`submissions/${submission.id}/reviewAssignments/${reviewAssignment.id}`;

	/** What an action has to know before its window opens; null if the API refused. */
	async function load(path) {
		const {data, fetch} = useFetch(useUrl(path).apiUrl);
		await fetch();
		return data.value?.data ?? null;
	}

	/** A form in a panel that sends its values to the review */
	function openReviewForm(
		{path, method = 'POST', toRequest, submitLabel, build, ...options},
		onChange,
	) {
		openForm({
			...options,
			build: (form) => {
				form.initEmptyForm(options.id, {
					action: useUrl(path).apiUrl.value,
					method,
					toRequest,
				});
				form.addPage('default', {
					submitButton: {label: submitLabel ?? t('common.save')},
				});
				build(form);
			},
			onSaved: () => onChange(),
		});
	}

	/** Most actions tell the reviewer about it, in words that the editor can change. */
	async function openLetterForm(
		args,
		{action, id, title, message, skippedMessage, skipLabel, addFields},
		onChange,
	) {
		const path = getPath(args);
		const [letter, reviewAssignment] = await Promise.all([
			load(`${path}/letters/${action}`),
			load(path),
		]);
		if (!letter || !reviewAssignment) {
			return;
		}

		let isSkipped = () => false;
		openReviewForm(
			{
				id,
				title,
				description: withAddress(
					getReviewerName(reviewAssignment, t),
					reviewAssignment.reviewer ?? undefined,
					t,
				),
				message: () =>
					skippedMessage && isSkipped() ? skippedMessage : message,
				submitLabel: title,
				path: `${path}/${action}`,
				toRequest: toLetterRequest,
				build: (form) => {
					addFields?.(form, reviewAssignment);
					form.addGroup('letter', {
						label: t('editor.review.personalMessageToReviewer'),
					});
					addLetterFields(form, {letter, skipLabel, groupId: 'letter'});
					isSkipped = () => form.getValue('skipEmail');
				},
			},
			onChange,
		);
	}

	const skipLabel = t('editor.review.skipEmail');

	function reviewerAddReviewer(
		{submission, reviewRound, suggestion = null},
		onChange,
	) {
		openSideModal(AddReviewerModal, {
			submissionId: submission.id,
			reviewRoundId: reviewRound.id,
			suggestion,
			onChange,
		});
	}

	function reviewerReviewDetails({submission, reviewAssignment}, onChange) {
		openSideModal(ReviewDetailsModal, {
			submissionId: submission.id,
			reviewAssignmentId: reviewAssignment.id,
			onChange,
		});
	}

	async function reviewerEditReview(args, onChange) {
		const path = getPath(args);
		const reviewAssignment = await load(path);
		const choices =
			reviewAssignment &&
			(await load(
				`submissions/${args.submission.id}/reviewRounds/${reviewAssignment.reviewRoundId}/newAssignment`,
			));
		if (!choices) {
			return;
		}
		// The answers belong to the questions of the form.
		const reviewForms = reviewAssignment.submittedAt
			? []
			: withPresentForm(choices.reviewForms, reviewAssignment.reviewForm);

		openReviewForm(
			{
				id: 'reviewerRequestEdit',
				title: t('editor.submissionReview.editReview'),
				description: getReviewerName(reviewAssignment, t),
				path,
				method: 'PATCH',
				build: (form) => {
					addDateFields(form, reviewAssignment);
					addConditionFields(form, {...choices, reviewForms}, reviewAssignment);
				},
			},
			onChange,
		);
	}

	/** The form of a review can be one that new reviews do not get any more. */
	function withPresentForm(reviewForms, present) {
		return present && !reviewForms.some(({id}) => id === present.id)
			? [...reviewForms, present]
			: reviewForms;
	}

	function reviewerEmailReviewer(args, onChange) {
		return openLetterForm(
			args,
			{
				action: 'message',
				id: 'reviewerMessage',
				title: t('editor.review.emailReviewer'),
				message: t('userAccess.emailSent', {
					name: getReviewerName(args.reviewAssignment, t),
				}),
			},
			onChange,
		);
	}

	function reviewerSendReminder(args, onChange) {
		return openLetterForm(
			args,
			{
				action: 'remind',
				id: 'reviewerReminder',
				title: t('editor.review.sendReminder'),
				message: t('userAccess.emailSent', {
					name: getReviewerName(args.reviewAssignment, t),
				}),
				addFields: addSchedule,
			},
			onChange,
		);
	}

	/** So that the editor sees what the reviewer is late with */
	function addSchedule(
		form,
		{assignedAt, answeredAt, responseDueDate, dueDate},
	) {
		const lines = [
			[t('reviewer.submission.reviewRequestDate'), assignedAt],
			answeredAt
				? [t('editor.review.dateAccepted'), answeredAt]
				: [t('reviewer.submission.responseDueDate'), responseDueDate],
			[t('reviewer.submission.reviewDueDate'), dueDate],
		];
		form.addGroup('schedule');
		form.addFieldHtml('schedule', {
			groupId: 'schedule',
			label: t('reviewer.submission.reviewSchedule'),
			description: lines
				.map(([label, date]) => t('semicolon', {label}) + formatShortDate(date))
				.join('<br>'),
			isInert: true,
		});
	}

	function reviewerThankReviewer(args, onChange) {
		return openLetterForm(
			args,
			{
				action: 'thank',
				id: 'reviewerThanks',
				title: t('editor.review.thankReviewer'),
				message: t('notification.reviewerThankedEmail'),
				skippedMessage: t('notification.reviewAcknowledged'),
				skipLabel,
			},
			onChange,
		);
	}

	function reviewerUnassignReviewer(args, onChange) {
		return openLetterForm(
			args,
			{
				action: 'unassign',
				id: 'reviewerUnassign',
				title: t('editor.review.unassignReviewer'),
				message: t('notification.removedReviewer'),
				skipLabel,
			},
			onChange,
		);
	}

	function reviewerCancelReviewer(args, onChange) {
		return openLetterForm(
			args,
			{
				action: 'cancel',
				id: 'reviewerCancel',
				title: t('editor.review.cancelReviewer'),
				message: t('notification.cancelledReviewer'),
				skipLabel,
			},
			onChange,
		);
	}

	function reviewerReinstateReviewer(args, onChange) {
		return openLetterForm(
			args,
			{
				action: 'reinstate',
				id: 'reviewerReinstate',
				title: t('editor.review.reinstateReviewer'),
				message: t('notification.reinstatedReviewer'),
				skipLabel,
			},
			onChange,
		);
	}

	async function reviewerResendRequest(args, onChange) {
		const {submission, reviewAssignment} = args;
		// The dates of the first request are over, so it starts with those of a new one.
		const {reviewRoundId} = (await load(getPath(args))) ?? {};
		const defaults =
			reviewRoundId &&
			(await load(
				`submissions/${submission.id}/reviewRounds/${reviewRoundId}/newAssignment`,
			));
		if (!defaults) {
			return;
		}

		return openLetterForm(
			{submission, reviewAssignment},
			{
				action: 'resend',
				id: 'reviewerResend',
				title: t('editor.review.resendRequestReviewer'),
				message: t('notification.reviewerResendRequest'),
				skipLabel,
				addFields: (form) => addDateFields(form, defaults),
			},
			onChange,
		);
	}

	async function reviewerLogResponse(args, onChange) {
		const path = getPath(args);
		openReviewForm(
			{
				id: 'reviewerResponse',
				title: t('editor.review.logResponse'),
				description: getReviewerName(args.reviewAssignment, t),
				path: `${path}/respond`,
				toRequest: ({response}) => ({isAccepted: response === 'accepted'}),
				build: (form) => {
					form.addGroup('default');
					form.addFieldOptions('response', 'radio', {
						label: t('editor.review.logResponse.form.detail'),
						description: t('editor.review.logResponse.form.subDetail'),
						options: [
							{
								value: 'accepted',
								label: t('editor.review.logResponse.form.option.accepted'),
							},
							{
								value: 'declined',
								label: t('editor.review.logResponse.form.option.declined'),
							},
						],
						isRequired: true,
						value: '',
					});
				},
			},
			onChange,
		);
	}

	function reviewerRevertConsider(args, onChange) {
		confirmRequest({
			title: t('editor.review.unconsiderReview'),
			message: t('editor.review.unconsiderReviewText'),
			path: `${getPath(args)}/revertConfirmation`,
			method: 'POST',
			confirmLabel: t('common.ok'),
			onDone: () => onChange(),
		});
	}

	function reviewerSendToOrcid(args) {
		confirmRequest({
			title: t('dashboard.reviewAssignment.action.sendReviewToOrcid'),
			message: t('dashboard.reviewAssignment.action.sendReviewToOrcid.confirm'),
			path: `${getPath(args)}/orcid/deposit`,
			method: 'POST',
			confirmLabel: t('common.ok'),
			modalStyle: 'primary',
			onDone: () => notify(t('orcid.deposit.requested'), 'success'),
		});
	}

	async function reviewerReviewHistory(args) {
		const reviewAssignment = await load(getPath(args));
		if (reviewAssignment) {
			openSideModal(ReviewHistoryModal, {reviewAssignment});
		}
	}

	function reviewerLoginAs({reviewAssignment}) {
		confirmRequest({
			title: t('grid.action.logInAs'),
			message: `${escapeHtml(getReviewerName(reviewAssignment, t))}<br>${t('grid.user.confirmLogInAs')}`,
			path: `users/${reviewAssignment.reviewer.id}/impersonate`,
			method: 'POST',
			confirmLabel: t('common.ok'),
			modalStyle: 'primary',
			// Everything on the page belongs to this account, so all of it is loaded again.
			onDone: ({url}) => window.location.assign(url),
		});
	}

	async function reviewerEditorialNotes({reviewAssignment}) {
		const path = `users/${reviewAssignment.reviewer.id}`;
		const user = await load(path);
		if (!user) {
			return;
		}

		openReviewForm(
			{
				id: 'userNotes',
				title: t('user.gossip'),
				description: user.name,
				path: `${path}/editorialNotes`,
				method: 'PUT',
				build: (form) => {
					form.addGroup('default');
					form.addFieldRichTextArea('editorialNotes', {
						label: t('user.gossip'),
						description: t('user.gossip.description'),
						value: user.editorialNotes ?? '',
					});
				},
			},
			() => {},
		);
	}

	return {
		reviewerAddReviewer,
		reviewerReviewDetails,
		reviewerEditReview,
		reviewerEmailReviewer,
		reviewerSendReminder,
		reviewerThankReviewer,
		reviewerUnassignReviewer,
		reviewerCancelReviewer,
		reviewerReinstateReviewer,
		reviewerResendRequest,
		reviewerLogResponse,
		reviewerRevertConsider,
		reviewerSendToOrcid,
		reviewerReviewHistory,
		reviewerLoginAs,
		reviewerEditorialNotes,
	};
}
