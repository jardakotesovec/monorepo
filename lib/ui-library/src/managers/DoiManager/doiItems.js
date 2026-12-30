import {localize} from '@/utils/i18n';

/**
 * What the list of DOIs has to know about a submission or something else. The API
 * describes them differently: a submission has versions with DOIs, the others have their own.
 */

/** @param {string} of - `submissions`, or the path of another list */
export function toItem(of, raw) {
	if (of !== 'submissions') {
		return {
			id: raw.id,
			title: raw.identification,
			versions: [
				{
					id: raw.id,
					url: raw.url,
					isPublished: raw.isPublished,
					dois: raw.dois,
				},
			],
			shown: 0,
		};
	}

	const shown = Math.max(
		raw.versions.findIndex(({isCurrent}) => isCurrent),
		0,
	);
	return {
		id: raw.id,
		title: localize(raw.title),
		authors: raw.authorsShort,
		versions: raw.versions.map(({publicationId, ...version}) => ({
			id: publicationId,
			...version,
		})),
		shown,
	};
}

/** The version that is shown first, the others are in a panel of their own. */
export const getShownVersion = ({versions, shown}) => versions[shown] ?? null;

/** What somebody has to look at comes first. */
const ByUrgency = ['error', 'stale', 'unregistered', 'submitted', 'registered'];

/**
 * One status for all DOIs of a version: the one that needs most attention.
 * Without any DOI it is "needsDoi", before the version is online "unpublished".
 */
export function getStatus({isPublished, dois}) {
	if (!isPublished) {
		return 'unpublished';
	}

	const statuses = dois.map(({status}) => status).filter(Boolean);
	return ByUrgency.find((status) => statuses.includes(status)) ?? 'needsDoi';
}

/** What the agency does not know, or not as it is now */
const OpenStatuses = ['unregistered', 'error', 'stale'];

/** Whether the agency can be told about a version, for the first time or again */
export function canDeposit({isPublished, dois}) {
	return isPublished && dois.some(({status}) => OpenStatuses.includes(status));
}

/** An item after "Deposit All", which is done in the background: as it will be in a moment */
export function asSubmitted(item, agency) {
	const isSent = ({type, isPublished, status}) =>
		isPublished && agency.types.includes(type) && OpenStatuses.includes(status);

	return {
		...item,
		versions: item.versions.map((version) => ({
			...version,
			dois: version.dois.map((doi) =>
				isSent(doi) ? {...doi, status: 'submitted', can: {update: false}} : doi,
			),
		})),
	};
}

/** Identifies a DOI in the forms of the list */
export const getDoiKey = ({type, id}) => `${type}-${id}`;
