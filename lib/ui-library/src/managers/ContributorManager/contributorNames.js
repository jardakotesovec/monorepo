import {localize, t} from '@/utils/i18n';

/** How the contributors are called in a table of contents, where there is little space: "Woods et al." */
export function getShortNames([first, ...others]) {
	if (!first) {
		return '';
	}
	const name =
		(first.type === 'person' &&
			(localize(first.familyName) || localize(first.givenName))) ||
		first.name;

	return others.length ? t('submission.shortAuthor', {author: name}) : name;
}

/** All of them with their roles: "Zita Woods (Author); Ana Lima (Translator)" */
export function getNamesWithRoles(contributors) {
	return contributors
		.map(({name, roles}) =>
			roles.length
				? `${name} (${roles
						.map((role) => localize(role.name))
						.join(t('common.commaListSeparator'))})`
				: name,
		)
		.join(t('common.semicolonListSeparator'));
}
