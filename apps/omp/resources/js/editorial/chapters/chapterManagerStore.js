import {computed} from 'vue';
import {useExtender} from '@/composables/useExtender';
import {useLocalize} from '@/composables/useLocalize';
import {useSubmissionParts} from '@/composables/useSubmissionParts';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {buildChapterForm} from './chapterForm.js';
import {useChapterManagerConfig} from './useChapterManagerConfig.js';

export const useChapterManagerStore = defineComponentStore(
	'chapterManager',
	({submission, publication}) => {
		const {t} = useLocalize();
		const extender = useExtender();
		const fns = extender.addFns(useChapterManagerConfig());

		const version = `submissions/${submission.id}/publications/${publication.id}`;
		const path = `${version}/chapters`;
		const {
			items: chapters,
			isLoading,
			ordering,
			openPartForm,
			confirmDeletePart,
		} = useSubmissionParts(path, 'chapterIds');

		function openChapterForm(title, chapter) {
			openPartForm({
				id: 'chapter',
				title,
				context: {submission, publication, chapter},
				build: (form) =>
					buildChapterForm(form, {
						version,
						path,
						submission,
						publication,
						chapter,
					}),
			});
		}

		return {
			chapters,
			columns: computed(() => fns.getColumns()),
			isLoading,
			ordering: publication.can.update ? ordering : null,
			extender,
			getItemActions: (chapter) => fns.getItemActions({chapter}),
			chapterAdd: () => openChapterForm(t('submission.chapter.addChapter')),
			chapterEdit: ({chapter}) =>
				openChapterForm(t('submission.chapter.editChapter'), chapter),
			chapterDelete: ({chapter}) =>
				confirmDeletePart(chapter, {
					title: t('grid.action.deleteChapter'),
					message: t('common.confirmDelete'),
				}),
		};
	},
);
