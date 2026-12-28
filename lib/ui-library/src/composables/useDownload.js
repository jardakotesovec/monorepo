import {ref} from 'vue';
import {ofetch} from 'ofetch';
import {useModalStore} from '@/stores/modalStore';
import {formatQueryParams, getCSRFToken} from './useFetch';
import {useUrl} from './useUrl';

/**
 * Files that the API makes on request, such as `Accept: text/csv` of a list.
 * For a file that has an address of its own, a link is enough.
 */
export function useDownload() {
	const modalStore = useModalStore();
	const isDownloading = ref(false);

	/**
	 * @param {string} path - In the API, below the journal
	 * @param {Object} [options] - See fetchFile()
	 * @returns {Promise<boolean>} Whether there is a file. What went wrong is told to the user.
	 */
	async function download(path, options) {
		isDownloading.value = true;
		try {
			await fetchFile(path, options);
			return true;
		} catch (error) {
			modalStore.openDialogNetworkError({data: toProblem(error.data)});
			return false;
		} finally {
			isDownloading.value = false;
		}
	}

	/** For `customSubmit` of a form with options: what is wrong with them stands at the fields. */
	async function submitDownload(path, options) {
		try {
			await fetchFile(path, options);
			return {data: {}, validationError: null};
		} catch (error) {
			if (error.status === 422) {
				return {data: null, validationError: error.data};
			}
			modalStore.openDialogNetworkError({data: toProblem(error.data)});
			return {data: null, validationError: null};
		}
	}

	return {download, submitDownload, isDownloading};
}

/**
 * @param {string} path
 * @param {Object} [options]
 * @param {string} [options.accept] - The type of the file
 * @param {Object} [options.query]
 * @param {string} [options.method]
 * @param {Object} [options.body]
 */
async function fetchFile(
	path,
	{accept = 'text/csv', query, method = 'GET', body} = {},
) {
	try {
		const response = await ofetch.raw(useUrl(path).apiUrl.value, {
			method,
			body,
			query: formatQueryParams(query),
			headers: {
				Accept: `${accept}, application/problem+json;q=0.5`,
				...(method !== 'GET' && {'X-Csrf-Token': getCSRFToken()}),
			},
			responseType: 'blob',
		});
		saveFile(
			response._data,
			getFileName(response.headers.get('Content-Disposition')),
		);
	} catch ({status, data}) {
		// The answer was read as a file, although it is a message.
		throw {status, data: await readJson(data)};
	}
}

function saveFile(blob, name) {
	const url = URL.createObjectURL(blob);
	const link = document.createElement('a');
	link.href = url;
	link.download = name;
	document.body.append(link);
	link.click();
	link.remove();
	URL.revokeObjectURL(url);
}

/** From a header such as `attachment; filename="Lena.csv"; filename*=utf-8''L%C3%A9na.csv` */
export function getFileName(disposition) {
	const encoded = disposition?.match(/filename\*=utf-8''([^;]+)/i)?.[1];
	if (encoded) {
		return decodeURIComponent(encoded);
	}
	return disposition?.match(/filename="?([^";]+)"?/i)?.[1] ?? 'download';
}

async function readJson(blob) {
	try {
		return JSON.parse(await blob.text());
	} catch {
		return null;
	}
}

/** Those of the COUNTER standard have a form of their own: `{Message, Data}` */
function toProblem(answer) {
	const [message] = Object.values(answer?.errors ?? {}).flat();
	const detail =
		message ??
		answer?.detail ??
		[answer?.Message, answer?.Data].filter(Boolean).join(': ');
	return detail ? {detail} : null;
}
