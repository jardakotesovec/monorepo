import {t} from '@/utils/i18n';

/** For applications with contents that not everybody reads. A press sells its files instead. */
export function addAccessFields({addFieldOptions}) {
	addFieldOptions('publishingMode', 'radio', {
		label: t('manager.distribution.publishingMode'),
		options: [
			{
				value: 'openAccess',
				label: t('manager.distribution.publishingMode.openAccess'),
			},
			{value: 'none', label: t('manager.distribution.publishingMode.none')},
		],
	});
	addFieldOptions('enableOai', 'radio', {
		label: t('manager.setup.enableOai'),
		description: t('manager.setup.enableOai.description'),
		options: [
			{value: true, label: t('common.enable')},
			{value: false, label: t('common.disable')},
		],
	});
}
