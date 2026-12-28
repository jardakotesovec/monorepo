import {useUrl} from '@/composables/useUrl';
import {localize, t} from '@/utils/i18n';
import {
	getCandidates,
	getCounterpart,
	isWebVersion,
} from './mediaFileVariants.js';

/** To say which file is the same picture in the other resolution */
export function buildLinkForm(form, {path, mediaFile, files}) {
	form.initEmptyForm('mediaFileLink', {
		action: useUrl(`${path}/${mediaFile.id}/variant`).apiUrl.value,
		method: 'PUT',
		spacingVariant: 'fullWidth',
		toRequest: ({variantFileId}) => ({
			variantFileId: Number(variantFileId) || null,
		}),
	});
	form.addPage('default', {
		submitButton: {label: t('publication.mediaFiles.linkMedia')},
	});
	form.addGroup('default');
	form.addFieldHtml('currentFile', {
		label: t('common.selectedFile'),
		description: localize(mediaFile.name),
		isInert: true,
	});
	form.addFieldSelect('variantFileId', {
		label: t('publication.mediaFiles.selectMediaFileToLink'),
		description: t('publication.mediaFiles.selectMediaFileToLink.description'),
		options: [
			...getCandidates(mediaFile, files)
				.filter(
					({variantGroupId}) =>
						!variantGroupId || variantGroupId === mediaFile.variantGroupId,
				)
				.map(({id, name}) => ({value: id, label: localize(name)})),
			{
				value: '',
				label: isWebVersion(mediaFile)
					? t('publication.mediaFiles.noHighResolutionFile')
					: t('publication.mediaFiles.noWebVersionFile'),
			},
		],
		size: 'large',
		value: getCounterpart(mediaFile, files)?.id ?? '',
	});
}
