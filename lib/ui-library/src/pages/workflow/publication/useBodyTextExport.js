import {ref} from 'vue';
import {bodyTextMathStyles} from '@/components/BodyTextEditor/useBodyTextEditor.js';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {getProblemMessage} from '@/utils/problemMessage.js';
import {loadData} from '@/utils/loadData.js';
import {htmlLanguage, preparePDFHTML} from './bodyTextPdf.js';

/**
 * Makes galleys of the text in the editor, also of what was not saved yet.
 *
 * @param {Object} options
 * @param {string} options.path - Of the version in the API
 * @param {() => Promise<string>} options.getHTML - The text of the editor
 * @param {() => string} options.getLocale - Its language
 * @param {() => Promise} options.onGalleySaved
 */
export function useBodyTextExport({path, getHTML, getLocale, onGalleySaved}) {
	const {t} = useLocalize();
	const {openDialog} = useModal();
	const isPreviewing = ref(false);
	const previewHTML = ref('');
	const previewLocale = ref('');
	const isExporting = ref(false);
	const exportStatus = ref('');

	async function runExport(action) {
		if (isExporting.value) {
			return;
		}
		isExporting.value = true;
		exportStatus.value = '';
		try {
			await action();
		} catch (error) {
			openDialog({
				title: t('common.error'),
				message: error?.message || t('common.error'),
				actions: [{label: t('common.ok'), callback: (close) => close()}],
				modalStyle: 'negative',
			});
		} finally {
			isExporting.value = false;
		}
	}

	const previewPDF = () =>
		runExport(async () => {
			previewLocale.value = getLocale();
			previewHTML.value = await getHTML();
			isPreviewing.value = true;
		});

	const exportHTML = () =>
		runExport(async () => {
			const locale = getLocale();
			if (!(await mayAddGalley('HTML', locale))) {
				return;
			}
			const html = preparePDFHTML(await getHTML(), document.baseURI);
			await saveGalley({
				locale,
				html: `<!doctype html><html lang="${htmlLanguage(locale)}"><head><meta charset="utf-8"><style>${bodyTextMathStyles}</style></head><body>${html}</body></html>`,
			});
			exportStatus.value = t('publication.bodyText.exportedToHTML');
		});

	/** Asks if there is a galley that somebody uploaded, because it stays beside the new one. */
	async function mayAddGalley(label, locale) {
		const galleys = await loadData(`${path}/galleys`);
		const present = galleys?.filter(
			(galley) => galley.label === label && galley.locale === locale,
		);
		if (
			!present?.length ||
			present.some(({generatedFrom}) => generatedFrom === 'editor')
		) {
			return !!galleys;
		}
		return new Promise((resolve) => {
			const answer = (isYes) => (close) => {
				// First, as closing the window means "no".
				resolve(isYes);
				close();
			};
			openDialog({
				title: t('grid.action.addGalley'),
				message: t('publication.bodyText.galleyExists', {label}),
				actions: [
					{label: t('common.ok'), callback: answer(true)},
					{
						label: t('common.cancel'),
						isWarnable: true,
						callback: answer(false),
					},
				],
				close: () => resolve(false),
			});
		});
	}

	const mayAddPDF = () => mayAddGalley('PDF', previewLocale.value);

	async function savePDF(pdf) {
		const upload = new FormData();
		upload.append('file', pdf, 'bodyText.pdf');
		const {id: uploadId} = await post('uploads', upload);
		await saveGalley({locale: previewLocale.value, uploadId});
	}

	async function saveGalley(body) {
		await post(`${path}/bodyText/galley`, body);
		await onGalleySaved();
	}

	/** @throws Error with what the server says */
	async function post(url, body) {
		let message;
		const {data, isSuccess, fetch} = useFetch(useUrl(url).apiUrl, {
			method: 'POST',
			body,
			onError: ({data: answer}) => {
				message = getProblemMessage(answer);
				return true;
			},
		});
		await fetch();
		if (!isSuccess.value) {
			throw new Error(message || t('common.error'));
		}
		return data.value.data;
	}

	return {
		isPreviewing,
		previewHTML,
		previewLocale,
		isExporting,
		exportStatus,
		previewPDF,
		mayAddPDF,
		savePDF,
		exportHTML,
	};
}
