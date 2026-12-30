import {t} from '@/utils/i18n';
import {getStageNames, getStages} from '@/utils/stages';
import {useLocalize} from './useLocalize';

const {tk} = useLocalize();

const StageTitles = {
	submission: tk('stage.submission'),
	internalReview: tk('stage.review.internal'),
	review: tk('stage.review'),
	copyediting: tk('stage.copyediting'),
	production: tk('stage.production'),
};

/** The usual review is the external one where there is an internal one too. */
function getStageTitle(stage) {
	const hasTwoReviews = getStages().filter(({isReview}) => isReview).length > 1;
	return stage === 'review' && hasTwoReviews
		? t('stage.review.external')
		: t(StageTitles[stage]);
}

/** What the interface knows about the journal or the site that is open, and about the application */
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
		getAppStages: () =>
			getStageNames().map((id) => ({id, name: getStageTitle(id)})),
	};
}
