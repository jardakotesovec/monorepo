/** The kinds of documents that have a picture, by the names of the icons */
export const documentTypeIcons = {
	audio: 'FileAudio',
	default: 'DefaultDocument',
	epub: 'FileEpub',
	excel: 'FileExcel',
	html: 'FileHtml',
	image: 'FileImage',
	pdf: 'FilePdf',
	powerpoint: 'FilePowerpoint',
	text: 'FileText',
	url: 'Url',
	video: 'FileVideo',
	word: 'FileDoc',
	xml: 'FileCode',
	zip: 'FileZip',
};

const typesByPattern = [
	[/^image\//, 'image'],
	[/^audio\//, 'audio'],
	[/^video\//, 'video'],
	[/pdf/, 'pdf'],
	[/epub/, 'epub'],
	[/word|opendocument\.text|rtf/, 'word'],
	[/excel|spreadsheet|csv/, 'excel'],
	[/powerpoint|presentation/, 'powerpoint'],
	[/html/, 'html'],
	[/xml/, 'xml'],
	[/zip|compress|tar|rar/, 'zip'],
	[/^text\//, 'text'],
];

/**
 * What kind of document is it?
 *
 * @param {string} mimeType E.g. `application/pdf`
 */
export function getDocumentType(mimeType) {
	return (
		typesByPattern.find(([pattern]) => pattern.test(mimeType ?? ''))?.[1] ??
		'default'
	);
}
