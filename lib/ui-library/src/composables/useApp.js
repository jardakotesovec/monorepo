import {t} from '@/utils/i18n';

/** What the interface knows about the journal or the site that is open, and about OJS */
export function useApp() {
	return {
		/** The language of the interface, e.g. `en` */
		getCurrentLocale: () => pkp.context.currentLocale,
		/** The language in which everything has to be entered */
		getPrimaryLocale: () => pkp.context.primaryLocale,
		/** The languages of forms: `{en: 'English', fr_CA: 'Français'}` */
		getSupportedFormLocales: () => pkp.context.supportedFormLocales,
		getHelpUrl: () => pkp.context.helpUrl,
		/** The stages of the workflow, without "done": `[{id, name}]` */
		getAppStages: () => [
			{id: 'submission', name: t('stage.submission')},
			{id: 'review', name: t('stage.review')},
			{id: 'copyediting', name: t('stage.copyediting')},
			{id: 'production', name: t('stage.production')},
		],
	};
}
