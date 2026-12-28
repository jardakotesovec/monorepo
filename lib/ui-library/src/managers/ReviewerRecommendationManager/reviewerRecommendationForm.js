import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** The form to add a recommendation, or to edit the given one */
export function buildReviewerRecommendationForm(form, recommendation) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(
		recommendation
			? `reviewerRecommendations/${recommendation.id}`
			: 'reviewerRecommendations',
	);
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldSelect,
		addFieldOptions,
	} = form;

	initEmptyForm('reviewerRecommendation', {
		action: apiUrl.value,
		method: recommendation ? 'PATCH' : 'POST',
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('title', {
		label: t('manager.reviewerRecommendations.title.label'),
		description: t('manager.reviewerRecommendations.title.description'),
		size: 'large',
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldSelect('type', {
		label: t('manager.reviewerRecommendations.recommendationType'),
		options: [
			{
				value: 'approved',
				label: t('manager.reviewerRecommendations.type.approved'),
			},
			{
				value: 'notApproved',
				label: t('manager.reviewerRecommendations.type.notApproved'),
			},
			{
				value: 'revisionsRequested',
				label: t('manager.reviewerRecommendations.type.revisionsRequested'),
			},
			{
				value: 'withComments',
				label: t('manager.reviewerRecommendations.type.withComments'),
			},
		],
		isRequired: true,
		value: null,
	});
	addFieldOptions('isActive', 'checkbox', {
		label: t('common.active'),
		options: [
			{
				value: true,
				label: t('manager.reviewerRecommendations.activateUponSaving.label'),
			},
		],
		value: true,
	});

	if (recommendation) {
		setValues(recommendation);
	}
}
