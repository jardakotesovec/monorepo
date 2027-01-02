import {beforeAll, expect, it, vi} from 'vitest';

vi.mock('@/utils/i18n', () => ({
	t: (key, params) => (params ? `${key} ${Object.values(params)}` : key),
	localize: (text) => text?.en ?? '',
}));
vi.mock('@/utils/languages', () => ({getLanguageName: (locale) => locale}));
vi.mock('@/composables/useLocalize', () => ({
	useLocalize: () => ({tk: (key) => key}),
}));

let addChapterLicenseField;
let addWorkTypeButton;
let addWorkTypeField;
let nameWorkType;
let offerThemaSubjects;

beforeAll(async () => {
	({
		addChapterLicenseField,
		addWorkTypeButton,
		addWorkTypeField,
		nameWorkType,
		offerThemaSubjects,
	} = await import('./extend.js'));
});

function fieldFor(submission, publication) {
	const addFieldText = vi.fn();
	addChapterLicenseField(
		{addFieldText},
		{submission, publication: {can: {update: true}, ...publication}},
	);
	return addFieldText.mock.calls[0]?.[1];
}

it('asks for the licence of the chapters only in an edited volume', () => {
	const publication = {defaultRights: {licenseUrl: 'https://a.example/<b>'}};

	expect(fieldFor({workType: 'monograph'}, publication)).toBeUndefined();
	const field = fieldFor({workType: 'editedVolume'}, publication);
	expect(field.optIntoEdit).toBe(true);
	expect(field.description).toContain('https://a.example/&lt;b&gt;');
});

it('shows the one that somebody entered', () => {
	const field = fieldFor(
		{workType: 'editedVolume'},
		{
			chapterLicenseUrl: 'https://a.example/own',
			licenseUrl: 'https://a.example',
			defaultRights: {},
		},
	);

	expect(field).toMatchObject({
		value: 'https://a.example/own',
		optIntoEdit: false,
		description: undefined,
	});
});

it('asks for the kind of book, which is a monograph until the author says something else', () => {
	const valueFor = (context) => {
		const addFieldOptions = vi.fn();
		addWorkTypeField({addFieldOptions}, context);
		return addFieldOptions.mock.calls[0][2].value;
	};

	expect(valueFor({options: {}})).toBe('monograph');
	expect(valueFor({submission: {workType: 'editedVolume'}})).toBe(
		'editedVolume',
	);
});

it('names the kind of book and its series above the steps of the wizard', () => {
	const textFor = (workType, locales, section = null) =>
		nameWorkType('', {
			submission: {workType, locale: 'en', section},
			wizard: {locales},
		});
	const text = 'submission.wizard.submitting';

	expect(textFor('monograph', ['en'])).toBe(`${text}.monograph`);
	expect(textFor('editedVolume', ['en', 'fr'])).toBe(
		`${text}.editedVolumeInLanguage en`,
	);
	expect(textFor('monograph', ['en'], {title: {en: 'Moss & Fern'}})).toBe(
		`${text}.monograph semicolon series.series<strong>Moss &amp; Fern</strong>.`,
	);
});

it('takes only subjects of Thema where the press wants that', () => {
	const fieldWith = (thema, subjects = {tooltip: 'Any subject'}) => {
		offerThemaSubjects(
			{getField: () => subjects},
			{publication: {requirements: {thema}}},
		);
		return subjects;
	};
	const thema = 'manager.setup.metadata.subjects.thema';

	expect(fieldWith('off')).toEqual({tooltip: 'Any subject'});
	expect(fieldWith('enabled', {description: 'Any subject'})).toEqual({
		description: `${thema}.tooltip`,
		allowCustom: true,
	});
	expect(fieldWith('required')).toEqual({
		tooltip: `${thema}.tooltip ${thema}.freeTextNotAllowed`,
		allowCustom: false,
	});
	expect(() =>
		offerThemaSubjects(
			{getField: () => undefined},
			{publication: {requirements: {thema: 'required'}}},
		),
	).not.toThrow();
});

it('has the kind of book after the library, for editors', () => {
	const items = ['activityLogOpen', 'libraryOpen', 'decisionConfirm'].map(
		(action) => ({component: 'WorkflowActionButton', props: {action}}),
	);

	expect(
		addWorkTypeButton(items, {isEditorial: true}).findIndex(
			({component}) => component === 'WorkTypeButton',
		),
	).toBe(2);
	expect(addWorkTypeButton(items, {isEditorial: false})).toBe(items);
});
