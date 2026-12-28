import {useSessionStore} from '@/stores/sessionStore';

/**
 * The name of a language in that language. An article can be written in one
 * that the journal does not have, then the browser names it in the language of
 * the page: "French (Canada)".
 *
 * @param {string} code E.g. `fr_CA`
 */
export function getLanguageName(code) {
	const known = findLanguage(code);
	if (known) {
		return known.name;
	}

	try {
		const name = new Intl.DisplayNames([toTag(pkp.context.currentLocale)], {
			type: 'language',
			languageDisplay: 'standard',
		}).of(toTag(code));
		return name.charAt(0).toUpperCase() + name.slice(1);
	} catch {
		return code;
	}
}

/** PHP writes the variant of a language with @: `sr@latin` */
function toTag(code) {
	return code.replace(/@.*/, '').replaceAll('_', '-');
}

/** `rtl` or `ltr`, as the attribute `dir` takes it */
export function getDirection(code) {
	return findLanguage(code)?.isRightToLeft ? 'rtl' : 'ltr';
}

/** One of the languages of the journal or the site */
function findLanguage(code) {
	const {owner} = useSessionStore();
	return [...(owner?.locales ?? []), ...(owner?.formLocales ?? [])].find(
		(locale) => locale.code === code,
	);
}

/** For `locales` of a form */
export function toFormLocales(codes) {
	return codes.map((code) => ({key: code, label: getLanguageName(code)}));
}
