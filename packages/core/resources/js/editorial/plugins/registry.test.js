import {afterEach, beforeEach, expect, test, vi} from 'vitest';
import {createApp, h} from 'vue';
import {createPinia, defineStore, setActivePinia} from 'pinia';
import {useBuiltFormStore} from '@/components/Form/builtFormStore.js';
import {useExtender} from '@/composables/useExtender';
import {createRegistry} from './registry.js';
import {addPluginPages} from './menu.js';

let pinia, registry, useTable;

beforeEach(() => {
	pinia = createPinia();
	registry = createRegistry({pinia, basePath: '/plugins'});
	useTable = defineStore('table', () => {
		const extender = useExtender();
		const fns = extender.addFns({getColumns: (kind) => [kind, 'name']});
		return {
			extender,
			columns: fns.getColumns,
			read: () => fns.getColumns('id'),
		};
	});
	vi.spyOn(console, 'error').mockImplementation(() => {});
	vi.stubGlobal('pkp', {
		context: {primaryLocale: 'en', supportedFormLocales: {en: 'English'}},
		localeKeys: {
			'plugins.report': 'Report',
			'submission.publication': 'Publication',
			semicolon: '{$label}:',
		},
	});
});
afterEach(() => vi.unstubAllGlobals());

function start() {
	// Plugins run before the application takes over the stores.
	pinia.install(createApp({render: () => h('div')}));
	setActivePinia(pinia);
}

test('a plugin changes the result of a function of a store', () => {
	registry.storeExtendFn('table', 'getColumns', (columns, kind) => [
		...columns,
		`${kind} of the plugin`,
	]);
	start();

	expect(useTable().read()).toEqual(['id', 'name', 'id of the plugin']);
	expect(console.error).not.toHaveBeenCalled();
});

test('the second plugin gets what the first has made of it', () => {
	registry.storeExtendFn('table', 'getColumns', (columns) => [...columns, 1]);
	registry.storeExtendFn('table', 'getColumns', (columns) => [...columns, 2]);
	start();

	expect(useTable().read()).toEqual(['id', 'name', 1, 2]);
});

test('a mistake in a plugin does not break the page', () => {
	registry.storeExtendFn('table', 'getColumns', () => {
		throw new Error('mistake');
	});
	registry.storeExtendFn('table', 'getRows', (rows) => rows);
	registry.storeExtend('table', () => {
		throw new Error('another');
	});
	start();

	expect(useTable().read()).toEqual(['id', 'name']);
	const messages = console.error.mock.calls.map(([, error]) => error.message);
	expect(messages).toEqual([
		'cannot be extended, only: getColumns',
		'another',
		'mistake',
	]);
});

test('a store can be found and asked what it offers', () => {
	registry.storeAddFn('table', 'hello', () => 'hello');
	start();
	useTable();

	expect(registry.getPiniaStore('table').hello()).toBe('hello');
	expect(registry.storeListExtendableFns('table')).toEqual(['getColumns']);
	expect(() => registry.getPiniaStore('chair')).toThrow('no store "chair"');
});

test('components are known to the application, also those that come later', () => {
	const app = {component: vi.fn(), directive: vi.fn()};
	registry.registerComponent('First', {});
	registry.install(app);
	registry.registerComponent('Second', {});

	expect(app.component.mock.calls.map(([name]) => name)).toEqual([
		'First',
		'Second',
	]);
});

test('a page has an address and an entry in the menu', () => {
	registry.addPage({
		path: 'funding/report/:id',
		title: 'plugins.report',
		component: {},
		requires: {permission: 'viewStatistics'},
		menu: {label: 'plugins.report', parent: 'statistics'},
	});
	const [{route}] = registry.pages;

	expect(route).toMatchObject({
		path: '/plugins/funding/report/:id',
		name: 'plugins/funding/report',
		meta: {requires: {permission: 'viewStatistics'}},
	});

	const menu = [{key: 'statistics', items: [{key: 'statistics.users'}]}];
	const entry = {
		key: 'plugins/funding/report',
		route: 'plugins/funding/report',
		label: 'Report',
	};
	expect(addPluginPages(menu, registry.pages, () => true)).toEqual([
		{key: 'statistics', items: [{key: 'statistics.users'}, entry]},
	]);
	// Who does not see statistics may still see this page.
	expect(addPluginPages([], registry.pages, () => true)).toEqual([entry]);
	expect(addPluginPages(menu, registry.pages, () => false)).toEqual(menu);
});

test('a plugin adds a field to a form, also to the first one that is shown', async () => {
	vi.stubGlobal('pkp', {context: {supportedFormLocales: []}});
	registry.extendForm('article', (form, {title}) => {
		form.addFieldText('own', {value: title});
	});
	registry.extendForm('article', async () => {
		throw new Error('mistake');
	});
	start();

	const form = useBuiltFormStore(
		{
			build: (form) => {
				form.initEmptyForm('article');
				form.addFieldText('title', {});
			},
			context: {title: 'On moss'},
		},
		'article',
	);

	await vi.waitFor(() => expect(form.isReady).toBe(true));
	expect(form.form.fields.map(({name}) => name)).toEqual(['title', 'own']);
	expect(form.form.fields[1].value).toBe('On moss');
	expect(console.error.mock.calls.map(([, {message}]) => message)).toEqual([
		'mistake',
	]);
});

test('a plugin adds a part to each version of an article', () => {
	const component = {};
	registry.addPublicationTab({
		tab: 'grants',
		label: 'plugins.report',
		component,
		isShown: ({isEditorial}) => isEditorial,
	});
	const useWorkflow = defineStore('workflow', () => {
		const extender = useExtender();
		return {
			extender,
			...extender.addFns({
				getMenuItems: () => [
					{key: 'workflow', items: []},
					{
						key: 'publication',
						items: [
							{
								key: 'publication_7',
								items: [
									{key: 'publication_7_a', state: {publicationId: 7, tab: 'a'}},
								],
							},
							{key: 'publication_create_new_version', action: 'versionCreate'},
						],
					},
				],
				getPrimaryItems: () => [],
			}),
		};
	});
	start();
	const workflow = useWorkflow();

	const versions = (args) => workflow.getMenuItems(args)[1].items;
	expect(versions({isEditorial: true})[0].items.at(-1)).toEqual({
		key: 'publication_7_grants',
		label: 'Report',
		state: {
			page: 'publication',
			publicationId: 7,
			tab: 'grants',
			title: 'Publication: Report',
		},
	});
	expect(versions({isEditorial: true})[1].items).toBeUndefined();
	expect(versions({isEditorial: false})[0].items).toHaveLength(1);

	const open = {isEditorial: true, submission: 1, publication: {id: 7}};
	expect(
		workflow.getPrimaryItems({...open, selection: {tab: 'grants'}}),
	).toEqual([
		{
			component,
			props: {submission: 1, publication: {id: 7}},
			key: 7,
		},
	]);
	expect(workflow.getPrimaryItems({...open, selection: {tab: 'a'}})).toEqual(
		[],
	);
});

test('fields of a plugin are in a tab, in the wizard and in what authors read again', () => {
	const describeKind = () => ({lines: ['The state']});
	registry.addPublicationFields({
		name: 'funding',
		label: 'plugins.funding.report',
		wizardStep: 'details',
		addFields: (form, {publication}) => {
			form.addFieldSelect('kind', {
				options: [{value: 'state', label: 'State'}],
				value: publication.kind,
			});
			form.addFieldText('other', {showWhen: ['kind', 'other']});
			form.addFieldText('role', {isMultilingual: true, value: {}});
			form.addFieldText('note', {});
		},
		review: {kind: describeKind, note: null},
	});
	const useWizard = defineStore('submissionWizardPage', () => {
		const extender = useExtender();
		return {
			extender,
			...extender.addFns({
				getStepSections: () => [{id: 'title'}],
				getReviewPanels: () => [],
			}),
		};
	});
	start();
	const wizard = useWizard();

	const ids = (step) => wizard.getStepSections({step}).map(({id}) => id);
	expect(ids('details')).toEqual(['title', 'funding']);
	expect(ids('files')).toEqual(['title']);

	const publication = {
		languages: ['en', 'fr_CA'],
		locale: 'en',
		kind: 'state',
	};
	const panels = (step) =>
		wizard.getReviewPanels({step: {step}, submission: {}, publication});
	expect(panels('details').map(({properties}) => properties)).toEqual([
		['kind', 'role'],
		['role'],
	]);
	const [kind, role] = panels('details')[0].props.names;
	expect([kind.review, role.review]).toEqual([describeKind, undefined]);
	expect(panels('files')).toEqual([]);
});

test('what authors write to the editors stays the last of its step', () => {
	['first', 'second'].forEach((name) =>
		registry.addWizardSection({
			step: 'editors',
			name,
			label: 'plugins.report',
			component: {},
		}),
	);
	const useWizard = defineStore('submissionWizardPage', () => {
		const extender = useExtender();
		return {
			extender,
			...extender.addFns({
				getStepSections: () => [{id: 'metadata'}, {id: 'wizardComments'}],
				getReviewPanels: () => [],
			}),
		};
	});
	start();

	const sections = useWizard().getStepSections({step: 'editors'});
	expect(sections.map(({id}) => id)).toEqual([
		'metadata',
		'first',
		'second',
		'wizardComments',
	]);
});

test('a component of a plugin is in its step of the wizard, and another one in what authors read again', () => {
	const component = {name: 'Grants'};
	const reviewComponent = {name: 'GrantsReview'};
	const step = 'funding:grants';
	registry.addWizardSection({
		step,
		name: 'grants',
		label: 'plugins.report',
		component,
		reviewComponent,
	});
	registry.addWizardSection({
		step,
		name: 'advice',
		label: 'plugins.report',
		description: 'plugins.report',
		component: {},
	});
	const useWizard = defineStore('submissionWizardPage', () => {
		const extender = useExtender();
		return {
			extender,
			...extender.addFns({
				getStepSections: () => [],
				getReviewPanels: () => [],
			}),
		};
	});
	start();
	const wizard = useWizard();

	expect(wizard.getStepSections({step})).toEqual([
		{id: 'grants', component, property: 'grants'},
		{
			id: 'advice',
			component: {},
			property: 'advice',
			title: 'Report',
			description: 'Report',
		},
	]);
	expect(wizard.getStepSections({step: 'details'})).toEqual([]);
	expect(wizard.getReviewPanels({step: {step}})).toEqual([
		{
			id: 'grants',
			title: 'Report',
			component: reviewComponent,
			property: 'grants',
			properties: ['grants'],
		},
	]);
	expect(wizard.getReviewPanels({step: {step: 'details'}})).toEqual([]);
});

test('a column comes before the buttons, in the list it is for', () => {
	registry.addSubmissionColumn({
		name: 'grants',
		label: 'plugins.funding.report',
		component: {},
		path: 'plugins/funding/grants',
		list: 'mySubmissions',
	});
	const useDashboard = defineStore('dashboard', () => {
		const extender = useExtender();
		return {
			extender,
			list: 'editorial',
			...extender.addFns({
				getColumns: () => [{id: 'title'}, {id: 'actions'}],
			}),
		};
	});
	start();
	const columns = (list) =>
		useDashboard()
			.getColumns({list})
			.map(({id}) => id);

	expect(columns('mySubmissions')).toEqual(['title', 'grants', 'actions']);
	expect(columns('editorial')).toEqual(['title', 'actions']);
});
