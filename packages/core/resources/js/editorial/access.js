import {hasReviews} from '@/utils/stages';

/**
 * Is a page for this user? `requires` is any of `{permission, role, siteAdmin, feature, reviews}`.
 * Of several permissions one is enough.
 * It is about what is offered. What somebody may read and do is up to the API.
 */
export function isPageFor(session, requires) {
	const {permission, role, siteAdmin} = requires ?? {};

	return (
		isPageThere(session, requires) &&
		(!permission || [permission].flat().some(session.can)) &&
		(!role || session.hasRole(role)) &&
		(!siteAdmin || session.user.isSiteAdmin)
	);
}

/** Does the context, or the application, have what the page is about? Otherwise it is for nobody. */
export function isPageThere(session, requires) {
	const {feature, reviews} = requires ?? {};

	return (
		(!feature || Boolean(session.context?.features[feature])) &&
		(!reviews || hasReviews())
	);
}
