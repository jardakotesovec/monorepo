/* URNs are assigned where all public identifiers are. These take many away at once. */

const {registry} = pkp;
const t = (key) => pkp.modules.useLocalize.useLocalize().t(key);

addClearAction('pluginManager', {
	name: 'urnReassign',
	getLabel: () => t('plugins.pubIds.urn.manager.settings.urnReassign'),
	getMessages: () => [
		t('plugins.pubIds.urn.manager.settings.urnReassign.description'),
		t('plugins.pubIds.urn.manager.settings.urnReassign.confirm'),
	],
	getPath: () => 'identifiers/urn',
	isShown: ({name, isEnabled, can}) =>
		name === 'urn' && isEnabled && can.manageSettings,
});

// The issues to come and those that are online are two tables. Only journals have them.
for (const table of ['issueManager_future', 'issueManager_back']) {
	addClearAction(table, {
		name: 'urnClearArticles',
		getLabel: () => t('plugins.pubIds.urn.editor.clearIssueObjectsURN'),
		getMessages: () => [
			t('plugins.pubIds.urn.editor.clearIssueObjectsURN.confirm'),
		],
		getPath: ({id}) => `identifiers/urn/articlesOf/${id}`,
		// The number of articles is only that of the published ones, others can have URNs too.
		isShown: ({can}) => can.update,
	});
}

/** Adds an action to the menu of the items of a table. */
function addClearAction(
	store,
	{name, getLabel, getMessages, getPath, isShown},
) {
	registry.storeExtendFn(store, 'getItemActions', (actions, item) =>
		isShown(item)
			? [
					...actions,
					{name, label: getLabel(), icon: 'Cancel', isWarnable: true},
				]
			: actions,
	);
	registry.storeAddFn(store, name, (item) =>
		pkp.modules.useConfirmedRequest.useConfirmedRequest().confirmRequest({
			title: getLabel(),
			message: getMessages()
				.map((message) => `<p>${message}</p>`)
				.join(''),
			path: getPath(item),
			onDone: () =>
				pkp.modules.useNotify
					.useNotify()
					.notify(t('common.changesSaved'), 'success'),
		}),
	);
}
