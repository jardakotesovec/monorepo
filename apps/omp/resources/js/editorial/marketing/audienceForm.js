import {useUrl} from '@/composables/useUrl';
import {t} from '@/utils/i18n';
import {loadCodeLists, toOptions} from '../onix/codeLists.js';

/** For whom a book is, in all its versions */
export async function buildAudienceForm(form, submission) {
	const {audiences, audienceRangeQualifiers, audienceRanges} =
		await loadCodeLists([
			'audiences',
			'audienceRangeQualifiers',
			'audienceRanges',
		]);

	const canUpdate = submission.can.update;
	form.initEmptyForm('audience', {
		action: useUrl(`submissions/${submission.id}/book`).apiUrl.value,
		method: 'PATCH',
		displayOnly: !canUpdate,
	});
	form.addPage(
		'default',
		canUpdate ? {submitButton: {label: t('common.save')}} : {},
	);
	form.addGroup('default');

	const add = (name, label, list) =>
		form.addFieldSelect(name, {
			label,
			options: toOptions(list, {isOptional: true}),
			value: submission[name],
		});
	add('audience', t('monograph.audience'), audiences);
	add(
		'audienceRangeQualifier',
		t('monograph.audience.rangeQualifier'),
		audienceRangeQualifiers,
	);
	add('audienceRangeFrom', t('monograph.audience.rangeFrom'), audienceRanges);
	add('audienceRangeTo', t('monograph.audience.rangeTo'), audienceRanges);
	add('audienceRangeExact', t('monograph.audience.rangeExact'), audienceRanges);
}
