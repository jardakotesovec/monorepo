import {computed, toRefs, watch} from 'vue';
import {
	defineComponentStore,
	injectFromCurrentInstance,
} from '@/utils/defineComponentStore';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {fileLists, getFileOwner} from './fileLists.js';
import {useFileManagerActions} from './useFileManagerActions.js';
import {useFileManagerConfig} from './useFileManagerConfig.js';

/** One list of files of a submission */
export const useFileManagerStore = defineComponentStore(
	'fileManager',
	({props, emit}) => {
		const {t} = useLocalize();
		const {namespace, submission, selectedFiles} = toRefs(props);
		const extender = useExtender();
		const fns = extender.addFns(useFileManagerConfig());

		const list = computed(() => fileLists[props.namespace]);
		/** Only there on the page of a submission with its versions */
		const sendToEditor = injectFromCurrentInstance('sendFileToEditor');
		const owner = computed(() =>
			getFileOwner(list.value.fileStage, {
				reviewRoundId: props.reviewRound?.id,
				reviewAssignmentId: props.reviewAssignmentId,
			}),
		);

		const {
			data,
			isLoading,
			fetch: fetchFiles,
		} = useFetch(
			useUrl(computed(() => `submissions/${props.submission.id}/files`)).apiUrl,
			{
				query: computed(() => ({
					fileStages: [list.value.fileStage],
					...owner.value,
				})),
			},
		);
		watch(
			() => JSON.stringify([props.submission.id, list.value, owner.value]),
			() => {
				data.value = null;
				fetchFiles();
			},
			{immediate: true},
		);
		const {triggerDataChange} = useDataChanged(() => fetchFiles());

		const files = computed(() => {
			const files = data.value?.data ?? [];
			return list.value.isNewestFirst ? files.toReversed() : files;
		});

		const managerConfig = computed(() => {
			const canAdd =
				!props.readOnly &&
				!props.canPick &&
				!!data.value?.meta.canAddTo.includes(list.value.fileStage);

			return {
				...list.value,
				title: t(list.value.titleKey),
				description: hasDescription(list.value, props.reviewRound)
					? t(list.value.descriptionKey)
					: '',
				canUpload: canAdd && !list.value.selectTitleKey,
				canSelect: canAdd && !!list.value.selectTitleKey,
				canPick: props.canPick,
				canSendToEditor: !!sendToEditor && !!props.submission.can?.sendToEditor,
				isReadOnly: props.readOnly,
			};
		});

		const args = computed(() => ({managerConfig: managerConfig.value}));
		const columns = computed(() => fns.getColumns(args.value));
		const topItems = computed(() => fns.getTopItems(args.value));
		const bottomItems = computed(() =>
			fns.getBottomItems({...args.value, filesCount: files.value.length}),
		);

		// Those that are chosen belong to whoever shows the manager.
		function toggleSelectedFile(file) {
			const others = props.selectedFiles.filter(({id}) => id !== file.id);
			emit(
				'update:selectedFiles',
				others.length === props.selectedFiles.length
					? [...others, file]
					: others,
			);
		}

		const fileManagerActions = useFileManagerActions();

		/** Gives an action what the list knows. Plugins call their own this way too. */
		function runAction(action, {file} = {}, onDone = triggerDataChange) {
			return action(
				{
					file,
					submission: props.submission,
					stage: props.stage,
					reviewRound: props.reviewRound,
					fileStage: list.value.fileStage,
					owner: owner.value,
					title: t(list.value.selectTitleKey ?? list.value.uploadTitleKey, {
						round: props.reviewRound?.round,
					}),
				},
				onDone,
			);
		}

		return {
			namespace,
			submission,
			files,
			isLoading,
			fetchFiles,
			managerConfig,
			columns,
			topItems,
			bottomItems,
			getItemActions: ({file}) => fns.getItemActions({...args.value, file}),

			selectedFiles,
			toggleSelectedFile,

			runAction,
			fileUpload: () => runAction(fileManagerActions.fileUpload),
			fileSelectUpload: () => runAction(fileManagerActions.fileSelectUpload),
			fileDownloadAll: () => runAction(fileManagerActions.fileDownloadAll),
			// Its name and the like are only here.
			fileEdit: (args) =>
				runAction(fileManagerActions.fileEdit, args, fetchFiles),
			fileSeeNotes: (args) => runAction(fileManagerActions.fileSeeNotes, args),
			fileDelete: (args) => runAction(fileManagerActions.fileDelete, args),
			fileSendToEditor: ({file}) => sendToEditor(file),

			/** For plugins */
			extender,
			props,
		};
	},
	{requireNamespace: true},
);

function hasDescription({descriptionKey, isDescribed}, reviewRound) {
	return !!descriptionKey && (isDescribed?.(reviewRound) ?? true);
}
