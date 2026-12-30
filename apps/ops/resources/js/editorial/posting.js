import {useSubmission} from '@/composables/useSubmission';
import {escapeHtml} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {useSessionStore} from '@/stores/sessionStore';

/**
 * Some servers let authors post their preprints by themselves, see Posting.php. What
 * they find on the workflow page and in the wizard, by the function that it changes.
 */

const button = (props) => ({component: 'WorkflowActionButton', props});
const isWaitingOrPosted = ({status}) =>
	['scheduled', 'published'].includes(status);

/** The buttons there are for the editorial team. What a moderator has declined or taken offline cannot be posted. */
export const workflowOfAuthors = {
	getMenuItems(items, {submission, isEditorial}) {
		if (isEditorial || !submission.can.createVersion) {
			return items;
		}
		return items.map((item) =>
			item.key === 'publication'
				? {
						...item,
						items: [
							...item.items,
							{
								key: 'publication_create_new_version',
								label: t('publication.createVersion'),
								action: 'versionCreate',
							},
						],
					}
				: item,
		);
	},

	/** From the page of the workflow to the version, where it can be posted */
	getActionItems(items, {submission, selection, isEditorial}) {
		const latest = useSubmission().getLatestPublication(submission);
		if (
			isEditorial ||
			selection.page !== 'workflow' ||
			!submission.can.createVersion ||
			isWaitingOrPosted(latest)
		) {
			return items;
		}
		return [
			...items,
			button({
				label: t('editor.submission.schedulePublication'),
				isPrimary: true,
				action: 'navigateToMenu',
				actionArgs: `publication_${latest.id}_titleAbstract`,
			}),
		];
	},

	getPublicationControlsRight(items, {submission, publication, isEditorial}) {
		if (
			isEditorial ||
			submission.isDraft ||
			!publication?.can.publish ||
			isWaitingOrPosted(publication)
		) {
			return items;
		}
		return [
			...items,
			button({
				label: t('editor.submission.schedulePublication'),
				isSecondary: true,
				action: 'publicationPublish',
			}),
		];
	},

	/** Else they look for the button. */
	getPrimaryItems(items, {submission, isEditorial}) {
		return isEditorial || !submission.takenOffline
			? items
			: [
					{
						component: 'WorkflowMessage',
						props: {text: t('submission.takenOffline')},
						key: 'takenOffline',
					},
					...items,
				];
	},
};

/** Whoever can post it hears that before and after submitting, instead of that a moderator looks at it. */
export const submittingOfAuthors = {
	getConfirmation(text, {publication}) {
		return publication.can.postOnceSubmitted
			? t('submission.wizard.confirmSubmit.canPublish', {
					title: localize(publication.title, publication.locale),
					context: escapeHtml(useSessionStore().context.name),
				})
			: text;
	},

	getOutcome(outcome, {publication, submissionUrl}) {
		return publication?.can.postOnceSubmitted
			? {
					text: t('submission.submit.complete.canPost', {
						workflowUrl: submissionUrl,
					}),
					hasLinks: false,
				}
			: outcome;
	},
};
