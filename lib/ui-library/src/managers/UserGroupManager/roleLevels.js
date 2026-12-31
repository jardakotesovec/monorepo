import {app} from '@/app/app.js';
import {useLocalize} from '@/composables/useLocalize';
import {
	getStageNames,
	getStages as getWorkflowStages,
	hasReviews,
	isReviewStage,
} from '@/utils/stages';

/** The stages in which people with this permission level can take part */
export function getPossibleStages(role) {
	switch (role) {
		case 'reviewer':
			return getStageNames().filter(isReviewStage);
		case 'reader':
		case 'subscriptionManager':
			return [];
		default:
			return getStageNames();
	}
}

/** The options of a role that make sense for its permission level */
export function getPossibleOptions(role) {
	return {
		permitSelfRegistration: ['reviewer', 'author', 'reader'].includes(role),
		recommendOnly: ['manager', 'sectionEditor'].includes(role),
		// Managers can always do this, so there is nothing to choose.
		permitMetadataEdit: role !== 'manager',
		permitSettings: role === 'manager',
	};
}

/** Changes to a role as the API takes them: without what its permission level cannot have */
export function toUserGroupRequest({stages, ...values}, role) {
	const possible = getPossibleOptions(role);
	const possibleStages = getPossibleStages(role);

	return {
		...Object.fromEntries(
			Object.entries(values).map(([name, value]) => [
				name,
				possible[name] === false ? false : value,
			]),
		),
		...(role === 'manager' && {permitMetadataEdit: true}),
		stages: (stages ?? []).filter((stage) => possibleStages.includes(stage)),
	};
}

/** The permission levels by name */
export function useRoleLevels() {
	const {t} = useLocalize();

	/** Site administrators belong to the site, so this level cannot be chosen. */
	function getAllLevels() {
		return [
			{role: 'manager', name: t('user.role.manager')},
			{role: 'sectionEditor', name: t('user.role.subEditor')},
			{role: 'assistant', name: t('user.role.assistant')},
			{role: 'author', name: t('user.role.author')},
			{role: 'reviewer', name: t('user.role.reviewer')},
			{role: 'reader', name: t('user.role.reader')},
			...app.roleLevels.map(({role, labelKey}) => ({role, name: t(labelKey)})),
		];
	}

	/** Those to choose from: without one that has nothing to do here. */
	function getLevels() {
		return getAllLevels().filter(
			({role}) => role !== 'reviewer' || hasReviews(),
		);
	}

	function getLevelName(role) {
		return getAllLevels().find((level) => level.role === role)?.name ?? role;
	}

	/** The stages in short, for a table and for "… role assigned to … stage." */
	function getStages() {
		return getWorkflowStages().map(({stage, label}) => ({
			id: stage,
			name: label,
		}));
	}

	return {getLevels, getLevelName, getStages};
}
