import {app} from '@/app/app.js';
import {computed, ref, shallowRef, watch} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import {
	defineComponentStore,
	injectFromCurrentInstance,
} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChangedProvider} from '@/composables/useDataChangedProvider';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useSideMenu} from '@/composables/useSideMenu';
import {useSubmission} from '@/composables/useSubmission';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {getStageNames} from '@/utils/stages';
import {submissionActions} from './submissionActions';
import {workflowComponents} from './workflowComponents';
import {useWorkflowConfig} from './composables/useWorkflowConfig';
import {useWorkflowDecisions} from './composables/useWorkflowDecisions';
import {useWorkflowNavigation} from './composables/useWorkflowNavigation';

/**
 * One submission with everything that is done about it. It knows the
 * submission, its rounds of reviews, the decisions that can be taken and the
 * version on the screen; the boxes on the page load what they show themselves.
 *
 * Whoever changes something calls `triggerDataChange()` of `useDataChanged()`:
 * then the page and all boxes that gave a function to `useDataChanged()` load again.
 */
export const useWorkflowStore = defineComponentStore(
	'workflow',
	({submissionId, list, title}) => {
		const {t} = useLocalize();
		const route = useRoute();
		const router = useRouter();
		const session = useSessionStore();
		const {getExtendedStage, getExtendedStageLabel, getLatestPublication} =
			useSubmission();
		const {confirmRequest} = useConfirmedRequest();
		const {openDialog} = useModal();
		const close = injectFromCurrentInstance('closeModal');

		const extender = useExtender();
		const config = extender.addFns({
			...useWorkflowNavigation(),
			...useWorkflowConfig(),
		});

		/**
		 * The submission
		 */
		const path = `submissions/${submissionId}`;
		const submissionRequest = useFetch(useUrl(path).apiUrl);
		const roundsRequest = useFetch(useUrl(`${path}/reviewRounds`).apiUrl);
		const decisionsRequest = useFetch(
			useUrl(`${path}/possibleDecisions`).apiUrl,
		);

		/** All of it changes at once, or the page would for a moment show what does not fit together. */
		const loaded = shallowRef(null);
		const submission = computed(() => loaded.value?.submission ?? null);

		async function load() {
			await submissionRequest.fetch();
			const fetched = submissionRequest.data.value?.data;
			if (!fetched) {
				// What went wrong was said already. Without a submission there is nothing to stay for.
				if (submissionRequest.isSuccess.value === false && !loaded.value) {
					close();
				}
				return;
			}

			// E.g. a reviewer with the address for the authors
			if (!fetched.can.viewWorkflow && !fetched.can.follow) {
				openDialog({
					title: t('common.error'),
					message: t('user.authorization.authorRoleMissing'),
					modalStyle: 'negative',
					actions: [{label: t('common.ok'), callback: (close) => close()}],
				});
				return close();
			}

			const isEditorial = list !== 'mySubmissions' && fetched.can.viewWorkflow;
			await Promise.all([
				fetched.reviewRound && roundsRequest.fetch(),
				isEditorial && decisionsRequest.fetch(),
			]);

			loaded.value = {
				submission: fetched,
				isEditorial,
				reviewRounds:
					(fetched.reviewRound && roundsRequest.data.value?.data) || [],
				decisions: (isEditorial && decisionsRequest.data.value?.data) || [],
				features: session.context.features,
			};
		}

		/**
		 * The menu. What is open is in the address; without that it is where the work is.
		 */
		const menuItems = computed(() =>
			loaded.value ? config.getMenuItems(loaded.value) : [],
		);
		const states = computed(() => new Map(collectStates(menuItems.value)));
		const initialKey = ref(null);

		const openKey = computed(() => {
			if (!loaded.value) {
				return null;
			}
			const {workflowMenuKey} = route.query;
			return [
				workflowMenuKey,
				// The review as a whole: its latest round
				[...states.value.keys()].findLast((key) =>
					key.startsWith(`${workflowMenuKey}_`),
				),
				initialKey.value,
			].find((key) => states.value.has(key));
		});

		const selection = computed(() => states.value.get(openKey.value) ?? {});

		/** @param {Object} query - What else is added to the address */
		function navigateToMenu(key, query = {}) {
			return router.replace({
				query: {...route.query, ...query, workflowMenuKey: key},
			});
		}

		const {sideMenuProps, setActiveItemKey, setExpandedKeys} = useSideMenu(
			computed(() => menuItems.value.map(toSideMenuItem)),
			{
				onActionFn: (action, {key}) =>
					action === 'open' ? navigateToMenu(key) : runAction(action),
			},
		);

		watch(loaded, (now, before) => {
			if (!before) {
				setExpandedKeys([
					...menuItems.value.map(({key}) => key),
					...getStageNames().map((stage) => `workflow_${stage}`),
					`publication_${getLatestPublication(now.submission).id}`,
				]);
			}
			// Stays where it is after a change, unless there is no such place any more.
			if (!states.value.has(initialKey.value)) {
				initialKey.value = config.getInitialItemKey(now);
			}
		});
		watch(openKey, (key) => key && setActiveItemKey(key));
		// The address says what is open, also if it asked for something that is not there.
		watch([openKey, () => route.query.workflowMenuKey], ([key, asked]) => {
			const isOpen = Number(route.query.workflowSubmissionId) === submissionId;
			if (isOpen && key && asked && asked !== key) {
				navigateToMenu(key);
			}
		});

		/**
		 * The version on the screen
		 */
		const publicationRequest = useFetch(
			useUrl(
				computed(() => `${path}/publications/${selection.value.publicationId}`),
			).apiUrl,
		);
		const publication = computed(() => {
			const fetched = publicationRequest.data.value?.data;
			return fetched && fetched.id === selection.value.publicationId
				? fetched
				: null;
		});

		watch(
			() => selection.value.publicationId,
			(publicationId) => {
				if (publicationId && !publication.value) {
					publicationRequest.fetch({clearData: true});
				}
			},
		);

		async function loadPublication() {
			if (selection.value.publicationId) {
				await publicationRequest.fetch();
			} else {
				publicationRequest.data.value = null;
			}
		}

		const {triggerDataChange} = useDataChangedProvider(() =>
			Promise.all([load(), loadPublication()]),
		);

		load();

		/**
		 * What is on the page
		 */
		const reviewRound = computed(
			() =>
				loaded.value?.reviewRounds.find(
					({id}) => id === selection.value.reviewRoundId,
				) ?? null,
		);
		const itemsOf = (getItems) =>
			computed(() =>
				loaded.value && openKey.value
					? config[getItems]({
							...loaded.value,
							selection: selection.value,
							reviewRound: reviewRound.value,
							publication: publication.value,
						})
					: [],
			);

		/** The text of an article has its own heading and buttons. */
		const isFocusedContent = ref(false);
		watch(openKey, () => (isFocusedContent.value = false));

		/**
		 * Actions of the buttons
		 */
		const {takeDecision, confirmDecision} = useWorkflowDecisions({
			submission,
			onChange: () => triggerDataChange(),
		});

		const ownActions = {
			navigateToMenu,
			decisionConfirm: ({decision}) => confirmDecision(decision),
			submissionDelete: () =>
				confirmRequest({
					title: t('common.delete'),
					message: t('editor.submissionArchive.confirmDelete'),
					path,
					confirmLabel: t('common.confirm'),
					onDone: () => close(),
				}),
		};

		const getAction = (name) => ownActions[name] ?? submissionActions[name];

		/** @param {*} args - For the actions of others an object, which they get with the submission */
		function runAction(name, args) {
			if (ownActions[name]) {
				return ownActions[name](args);
			}
			return submissionActions[name]?.(
				{
					submission: submission.value,
					stage: selection.value.stage,
					reviewRound: reviewRound.value,
					publication: publication.value,
					navigateToMenu,
					...args,
				},
				(closeData) => triggerDataChange(closeData),
			);
		}

		return {
			submissionId,
			list,
			title: computed(() => submission.value?.authorsShort || title),
			submission,
			extendedStage: computed(
				() => submission.value && getExtendedStage(submission.value),
			),
			stageLabel: computed(
				() => submission.value && getExtendedStageLabel(submission.value),
			),
			publication,
			reviewRound,

			sideMenuProps,
			selection,
			navigateToMenu,

			headerItems: itemsOf('getHeaderItems'),
			primaryItems: itemsOf('getPrimaryItems'),
			secondaryItems: itemsOf('getSecondaryItems'),
			actionItems: itemsOf('getActionItems'),
			publicationControlsLeft: itemsOf('getPublicationControlsLeft'),
			publicationControlsRight: itemsOf('getPublicationControlsRight'),
			isFocusedContent,
			getComponent: (component) =>
				app.workflowComponents[component] ??
				workflowComponents[component] ??
				component,

			hasAction: (name) => !!getAction(name),
			runAction,
			takeDecision: (decisions) => takeDecision(decisions, reviewRound.value),

			triggerDataChange,
			close,
			extender,
		};
	},
);

/** @returns {Array} `[key, state]` of the entries that show something */
function collectStates(items) {
	return items.flatMap((item) => [
		...(item.state ? [[item.key, item.state]] : []),
		...collectStates(item.items ?? []),
	]);
}

/** The address decides which entry is active, so a click only changes the address. */
function toSideMenuItem({state, items, ...item}) {
	return {
		...item,
		...(state ? {action: 'open'} : {}),
		...(items ? {items: items.map(toSideMenuItem)} : {}),
	};
}
