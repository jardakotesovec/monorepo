/**
 * The path in the router if the address is a page of the interface that is open.
 * Another journal, another language and the website need a new page.
 */
export function findEditorialPath(url, baseUrl, router) {
	const base = baseUrl.replace(/\/$/, '');
	if (!url.startsWith(`${base}/`)) {
		return null;
	}

	const path = url.slice(base.length);
	return router.resolve(path).name === 'notFound' ? null : path;
}
