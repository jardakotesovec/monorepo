import {ofetch} from 'ofetch';
import {getCSRFToken} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';

/** Uploads an image that was put into a text, for `images_upload_handler` of TinyMCE. */
export async function uploadImage(blobInfo) {
	const {apiUrl} = useUrl('publicImages');
	const body = new FormData();
	body.append('file', blobInfo.blob(), blobInfo.filename());

	try {
		const {data} = await ofetch(apiUrl.value, {
			method: 'POST',
			body,
			headers: {'X-Csrf-Token': getCSRFToken(), Accept: 'application/json'},
		});
		return data.url;
	} catch ({data: problem}) {
		throw {
			message: problem?.errors?.file?.[0] ?? problem?.detail ?? problem?.title,
			remove: true,
		};
	}
}
