import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {getProblemMessage} from '@/utils/problemMessage.js';

/**
 * Upload files as dependent files of another submission file, for example
 * the figure images that belong to a body-text document.
 *
 * The composable does not report failures itself: it never opens the
 * network-error dialog and never throws. `uploadFile` resolves to
 * `{id, url}` on success or `{error}` with a human-readable message, and
 * each caller decides how to show that.
 *
 * @param {Object} options
 * @param {number} options.submissionId
 * @param {() => Promise<number|null|undefined>} options.getParentFileId Resolves
 *   the id of the submission file the upload is attached to. Called for
 *   every upload so the caller can create that file lazily.
 */
export function useDependentFileUpload({submissionId, getParentFileId}) {
	const {t} = useLocalize();

	async function uploadFile(file) {
		const parentFileId = await getParentFileId();
		if (!parentFileId) {
			return {error: t('common.uploadFailed')};
		}

		const upload = new FormData();
		upload.append('file', file);
		const {data: uploaded, error: uploadError} = await post('uploads', upload);
		if (!uploaded) {
			return {error: uploadError};
		}

		const {data: added, error} = await post(
			`submissions/${submissionId}/files`,
			{uploadId: uploaded.id, fileStage: 'dependent', parentFileId},
		);
		return added ? {id: added.id, url: added.url} : {error};
	}

	async function post(path, body) {
		let error = null;
		const {data, fetch} = useFetch(useUrl(path).apiUrl, {
			method: 'POST',
			body,
			onError: ({data: answer}) => {
				error = getProblemMessage(answer);
				return true;
			},
		});
		await fetch();
		return {data: data.value?.data, error: error || t('common.uploadFailed')};
	}

	return {uploadFile};
}
