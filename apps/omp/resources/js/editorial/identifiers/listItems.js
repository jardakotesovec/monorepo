import {localize} from '@/utils/i18n';

/**
 * What of a book can have one of the identifiers in use, in the order of the
 * book: `[{kind, id, label}]`. `kinds` are those of the API.
 */
export function listItems({book, chapters, formats, kinds}) {
	return [
		{kind: 'publication', id: book.id, label: book.label},
		...chapters.map(({id, fullTitle}) => ({
			kind: 'chapter',
			id,
			label: localize(fullTitle),
		})),
		...formats.flatMap(({id, name, files}) => [
			{kind: 'representation', id, label: localize(name)},
			// Two formats can have files with the same name.
			...files.map((file) => ({
				kind: 'file',
				id: file.id,
				label: `${localize(name)} / ${localize(file.name)}`,
			})),
		]),
	].filter(({kind}) => kinds.includes(kind));
}
