import {t} from '@/utils/i18n';
import {useSessionStore} from '@/stores/sessionStore';

/**
 * What Dropzone needs to refuse a file at once that the server would refuse
 * after it was sent. Without a limit of the server there is none here either.
 */
export function getUploadLimit() {
	const bytes = useSessionStore().user?.site.maxUploadSize;

	return {
		// In MiB, with as many digits as people can read, and never too much.
		maxFilesize: bytes ? Math.floor((bytes / 1024 / 1024) * 100) / 100 : null,
		dictFileTooBig: t('form.dropzone.dictFileTooBig'),
	};
}
