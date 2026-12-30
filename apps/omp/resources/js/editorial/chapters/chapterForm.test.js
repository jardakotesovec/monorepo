import {expect, it, vi} from 'vitest';
import {loadData} from '@/utils/loadData.js';
import {buildChapterForm} from './chapterForm.js';

vi.mock('@/utils/i18n', () => ({
	t: (key, values) => values ?? key,
	localize: (text) => text?.en,
}));
vi.mock('@/utils/languages', () => ({toFormLocales: () => []}));
vi.mock('@/utils/licenses', () => ({getLicenseName: () => 'CC BY'}));
vi.mock('@/utils/sendForm.js', () => ({sendForm: vi.fn()}));
vi.mock('@/utils/loadData.js', () => ({loadData: vi.fn()}));

/** The options of the fields by name */
async function fieldsOf({submission = {}, publication = {}, chapter}) {
	const fields = {};
	const add = (name, ...options) => (fields[name] = options.at(-1));
	const form = new Proxy(
		{form: {value: {}}},
		{get: (target, name) => target[name] ?? add},
	);
	await buildChapterForm(form, {
		submission,
		publication: {
			can: {},
			requirements: {},
			defaultRights: {licenseUrl: 'https://a.example/usual'},
			...publication,
		},
		chapter,
	});
	return fields;
}

it('asks only for what the book and the press use', async () => {
	const plain = await fieldsOf({});
	const full = await fieldsOf({
		submission: {hasChapterDates: true, workType: 'editedVolume'},
		publication: {requirements: {chapterPublisherId: true}},
	});

	const further = ['publicationDate', 'licenseUrl', 'publisherId'];
	further.forEach((name) => {
		expect(plain).not.toHaveProperty(name);
		expect(full).toHaveProperty(name);
	});
});

it('offers the files of the formats, with those of the chapter', async () => {
	loadData.mockImplementation(async (path) =>
		path.endsWith('publicationFormats')
			? [
					{files: [{id: 1, name: {en: 'A <b>'}, chapterId: 5}]},
					{
						files: [
							{id: 2, name: {en: 'B'}, chapterId: null},
							{id: 3, name: {en: 'Of another chapter'}, chapterId: 6},
						],
					},
				]
			: [],
	);
	const publication = {can: {manageGalleys: true}};

	const {fileIds} = await fieldsOf({
		publication,
		chapter: {id: 5, authors: []},
	});
	expect(fileIds.options).toEqual([
		{value: 1, label: 'A &lt;b&gt;'},
		{value: 2, label: 'B'},
	]);
	expect(fileIds.value).toEqual([1]);

	const added = (await fieldsOf({publication})).fileIds;
	expect(added.options.map(({value}) => value)).toEqual([2]);
	expect(added.value).toEqual([]);
});

it('says which licence the chapter gets without one of its own', async () => {
	const usualOf = async (publication) =>
		(await fieldsOf({submission: {workType: 'editedVolume'}, publication}))
			.licenseUrl.description.licenseUrl;

	expect(await usualOf({})).toBe('https://a.example/usual');
	const licenseUrl = 'https://a.example/book';
	expect(await usualOf({licenseUrl})).toBe(licenseUrl);
	const chapterLicenseUrl = 'https://a.example/chapters';
	expect(await usualOf({licenseUrl, chapterLicenseUrl})).toBe(
		chapterLicenseUrl,
	);
});

it('leaves the page to a chapter with a DOI', async () => {
	const {hasPage} = await fieldsOf({
		chapter: {id: 5, authors: [], doi: '10.1/x', hasPage: false},
	});

	expect(hasPage.value).toBe(true);
	expect(hasPage.options[0].disabled).toBe(true);
});
