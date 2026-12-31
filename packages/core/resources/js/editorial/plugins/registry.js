import {markRaw} from 'vue';
import {getComponentStoreByName} from '@/utils/defineComponentStore';
import {t} from '@/utils/i18n';
import {
	makeFieldsBox,
	makeReviewPanels,
	makeWizardSection,
} from './publicationFields.js';
import {makeSubmissionColumn} from './submissionColumn.js';

/**
 * `pkp.registry`: how the scripts of plugins change the editorial interface.
 *
 * A mistake in a plugin is reported in the console with the name of what it
 * wanted to change. The page goes on without this change.
 */
export function createRegistry({pinia, basePath}) {
	const components = {};
	const directives = {};
	const pages = [];
	let app = null;

	/** Runs when a store starts, each time: the store of a table lives as long as the table. */
	function storeExtend(storeName, extend) {
		pinia.use((context) => {
			if (context.store.$id === storeName) {
				attempt(`store "${storeName}"`, () => extend(context));
			}
		});
	}

	/** Stores belong to a component on the page, or to the whole application. */
	function getStore(name) {
		const store = getComponentStoreByName(name) ?? pinia._s.get(name);
		if (!store) {
			throw new Error(`There is no store "${name}" on this page.`);
		}
		return store;
	}

	return {
		/** Makes a component known by name, for templates and for the places that name components. */
		registerComponent(name, component) {
			components[name] = component;
			app?.component(name, component);
		},

		getComponent: (name) => components[name] ?? app?.component(name),

		registerDirective(name, directive) {
			directives[name] = directive;
			app?.directive(name, directive);
		},

		storeExtend,

		/** `extendFn` gets the result of the function and its arguments, and returns the new result. */
		storeExtendFn(storeName, fnName, extendFn) {
			const what = `"${fnName}" of store "${storeName}"`;

			storeExtend(storeName, ({store}) => {
				const names = store.extender?.listExtendableFns() ?? [];
				if (!names.includes(fnName)) {
					throw new Error(`cannot be extended, only: ${names.join(', ')}`);
				}
				store.extender.extendFn(fnName, (result, ...args) =>
					attempt(what, () => extendFn(result, ...args), result),
				);
			});
		},

		/**
		 * Changes a form after it was made: `extendForm('publicationTitleAbstract',
		 * (form, {publication}) => form.addFieldText('projectCode', {…}))`. `form` has the
		 * functions of useForm(), the second argument is what the form is about. For a
		 * form of settings these are the settings, and values that `extend` returns go before
		 * them, as with SettingsForm.
		 */
		extendForm(id, extend) {
			for (const [store, fn] of [
				['builtForm', 'build'],
				['settingsForm', 'addFields'],
			]) {
				storeExtend(`${store}_${id}`, ({store}) =>
					store.extender.extendFn(fn, async (made, form, context) => {
						const values = await made;
						const further = await attemptAsync(`form "${id}"`, () =>
							extend(form, context),
						);
						return {...values, ...further};
					}),
				);
			}
		},

		/**
		 * Adds a part to each version of an article, beside "Contributors" and "Metadata".
		 * The component gets `submission` and `publication` as the API gives them.
		 * `label` is the key of a message. `isShown` gets the same as the functions of
		 * useWorkflowNavigation.js, e.g. `({submission, isEditorial}) => isEditorial`.
		 */
		addPublicationTab({tab, label, component, isShown = () => true}) {
			this.storeExtendFn('workflow', 'getMenuItems', (items, args) =>
				isShown(args) ? withPublicationTab(items, tab, t(label)) : items,
			);
			this.storeExtendFn(
				'workflow',
				'getPrimaryItems',
				(items, {selection, submission, publication}) =>
					selection.tab === tab && publication
						? [
								...items,
								{
									component: markRaw(component),
									props: {submission, publication},
									// Another version is another component, not the same one with other props.
									key: publication.id,
								},
							]
						: items,
			);
		},

		/**
		 * Fields of the plugin about a version: a tab of the workflow page, where editors
		 * and authors change them, and with a `wizardStep`, e.g. "details" or that of the
		 * plugin, "funding:grants", a section of the wizard and what authors read again
		 * at the end. `addFields` is called for each of them,
		 * `(form, {submission, publication}) => form.addFieldText('projectCode', {…})`.
		 * `name` is that of the form too, `label` the key of a message, `isShown` as above.
		 * `review` is for fields whose value is not what authors shall read again: a function
		 * of `{submission, publication}` that returns `{html}` or `{lines}`, or null to leave it
		 * out, e.g. `{projectCode: ({publication}) => ({lines: ['…']}), projectUrl: null}`.
		 */
		addPublicationFields({
			name,
			label,
			addFields,
			wizardStep,
			isShown,
			review,
		}) {
			this.addPublicationTab({
				tab: name,
				label,
				component: makeFieldsBox(name, addFields),
				isShown,
			});
			if (!wizardStep) {
				return;
			}
			extendWizard(
				this,
				wizardStep,
				makeWizardSection(name, addFields),
				(context) =>
					makeReviewPanels(name, t(label), addFields, context, review),
			);
		},

		/**
		 * Adds a component to a step of the wizard, "details" or that of the plugin,
		 * "funding:grants". It saves by itself what the author enters. `reviewComponent`
		 * shows it again at the end, below `label`, the key of a message. Both get
		 * `submission` and `publication` as the API gives them. Problems that
		 * CheckingSubmission has for `name` are shown above them. With a `description`,
		 * a key too, the section has the label and that text above it.
		 */
		addWizardSection({
			step,
			name,
			label,
			description,
			component,
			reviewComponent,
		}) {
			extendWizard(
				this,
				step,
				{
					id: name,
					component: markRaw(component),
					property: name,
					...(description && {title: t(label), description: t(description)}),
				},
				() =>
					reviewComponent
						? [
								{
									id: name,
									title: t(label),
									component: markRaw(reviewComponent),
									property: name,
									properties: [name],
								},
							]
						: [],
			);
		},

		/**
		 * Adds a column to the lists of submissions, `list` is "editorial" or "mySubmissions".
		 * `path` is a list in the API of the plugin that takes `submissionIds` and whose
		 * entries have a `submissionId`. `component` gets the submission as `item` and its
		 * entries as `rows`. `label` is the key of a message.
		 */
		addSubmissionColumn({name, label, component, path, list = 'editorial'}) {
			const {column, follow} = makeSubmissionColumn({name, component, path});
			storeExtend(
				'dashboard',
				({store}) => store.list === list && follow(store),
			);
			this.storeExtendFn('dashboard', 'getColumns', (columns, shown) =>
				shown.list === list
					? // The last one has the buttons.
						columns.toSpliced(-1, 0, {...column, header: t(label)})
					: columns,
			);
		},

		storeAddFn(storeName, fnName, fn) {
			storeExtend(storeName, ({store}) => {
				store[fnName] = fn;
			});
		},

		/** For the console of the browser: what can be extended here? */
		storeListExtendableFns: (storeName) =>
			getStore(storeName).extender?.listExtendableFns() ?? [],

		getPiniaStore: getStore,

		getPiniaInstance: () => pinia,

		/**
		 * Adds a page with an address of its own, `{context}/plugins/{path}`:
		 *
		 *   {path: 'funding/report', title: 'plugins.funding.report', component,
		 *    requires: {permission: 'viewStatistics'},
		 *    menu: {label: 'plugins.funding.report', parent: 'statistics'}}
		 *
		 * `title` and `menu.label` are keys of messages. `requires` hides the page from
		 * others, but only the API protects its data. A menu entry without a `parent`
		 * needs an `icon`. `width` is "wide" or "full" for a page with much beside each other.
		 */
		addPage({path, title, component, requires, menu, width, props = false}) {
			const name = `plugins/${path.split('/:')[0]}`;
			pages.push({
				route: {
					path: `${basePath}/${path}`,
					name,
					component,
					props,
					meta: {title, requires, width},
				},
				menu: menu && {...menu, key: name, route: name, requires},
			});
		},

		/** For the application itself. */
		pages,
		install(vueApp) {
			app = vueApp;
			Object.entries(components).forEach((entry) => app.component(...entry));
			Object.entries(directives).forEach((entry) => app.directive(...entry));
		},
	};
}

/** One more section of a step, and what authors read again of it before they submit */
function extendWizard(registry, wizardStep, section, getPanels) {
	registry.storeExtendFn(
		'submissionWizardPage',
		'getStepSections',
		(sections, {step}) => {
			if (step !== wizardStep) {
				return sections;
			}
			// What authors write to the editors stays the last one of its step.
			const last = sections.at(-1)?.id === 'wizardComments' ? -1 : Infinity;
			return sections.toSpliced(last, 0, section);
		},
	);
	registry.storeExtendFn(
		'submissionWizardPage',
		'getReviewPanels',
		(panels, {step, ...context}) =>
			step.step === wizardStep ? [...panels, ...getPanels(context)] : panels,
	);
}

/** The entry to make a new version has no parts. */
function withPublicationTab(items, tab, label) {
	return items.map((item) =>
		item.key === 'publication'
			? {
					...item,
					items: item.items.map((version) => {
						if (!version.items?.length) {
							return version;
						}
						const {publicationId} = version.items[0].state;
						const title = `${t('semicolon', {label: t('submission.publication')})} ${label}`;
						const state = {page: 'publication', publicationId, tab, title};
						const key = `publication_${publicationId}_${tab}`;
						return {...version, items: [...version.items, {key, label, state}]};
					}),
				}
			: item,
	);
}

function attempt(what, fn, fallback) {
	try {
		return fn();
	} catch (error) {
		report(what, error);
		return fallback;
	}
}

async function attemptAsync(what, fn) {
	try {
		return await fn();
	} catch (error) {
		report(what, error);
	}
}

function report(what, error) {
	console.error(`A plugin could not change ${what}:`, error);
}
