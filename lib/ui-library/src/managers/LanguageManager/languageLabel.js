/** "German/Deutsch". The names are isolated, else the brackets of one move into an Arabic one beside it. */
export function languageLabel({name, nativeName}) {
	return name === nativeName
		? name
		: `\u2068${name}\u2069/\u2068${nativeName}\u2069`;
}
