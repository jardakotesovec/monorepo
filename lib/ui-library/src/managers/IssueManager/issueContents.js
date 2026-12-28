/**
 * The order of the sections of an issue, and of the articles in them, as
 * `sections` of the API. Nothing here changes what it is given.
 */

function move(items, index, step) {
	const target = index + step;
	if (index < 0 || target < 0 || target >= items.length) {
		return items;
	}
	const moved = [...items];
	[moved[index], moved[target]] = [moved[target], moved[index]];
	return moved;
}

/** One place up with the step -1, down with 1. Its articles go with it. */
export function moveSection(sections, sectionId, step) {
	return move(
		sections,
		sections.findIndex((section) => section.sectionId === sectionId),
		step,
	);
}

/** Within its section. Which section an article belongs to is decided on its own page. */
export function moveArticle(sections, submissionId, step) {
	return sections.map((section) => ({
		...section,
		articles: move(
			section.articles,
			section.articles.findIndex(
				(article) => article.submissionId === submissionId,
			),
			step,
		),
	}));
}

/** For `PUT issues/{issue}/contents` */
export function toOrder(sections) {
	return {
		sections: sections.map(({sectionId, articles}) => ({
			sectionId,
			submissionIds: articles.map(({submissionId}) => submissionId),
		})),
	};
}
