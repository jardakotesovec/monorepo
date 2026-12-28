/**
 * What the API says about a refused request, as one sentence. Its problems look
 * like `{title, detail, errors: {field: ['…']}}`.
 *
 * @returns {string|undefined}
 */
export function getProblemMessage(problem) {
	return Object.values(problem?.errors ?? {}).flat()[0] ?? problem?.detail;
}
