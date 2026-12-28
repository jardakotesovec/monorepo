/**
 * Runs the scripts of the plugins the journal uses, before the application
 * starts. What they need of the library is loaded only if there are any.
 *
 * @returns {Promise<{registry: Object|null, failed: string[]}>} `failed`: titles of plugins that did not load
 */
export async function loadPlugins(
	plugins,
	{pinia, basePath, importScript = (url) => import(/* @vite-ignore */ url)},
) {
	if (!plugins.length) {
		return {registry: null, failed: []};
	}

	const [{modules, components}, {createRegistry}] = await Promise.all([
		import('./modules.js'),
		import('./registry.js'),
	]);
	const registry = createRegistry({pinia, basePath});
	Object.entries(components).forEach((entry) =>
		registry.registerComponent(...entry),
	);

	Object.assign(window.pkp, {registry, modules});

	const failed = [];

	// One after the other: they may extend the same thing, and the order must stay the same.
	for (const {title, scripts, styles, messages} of plugins) {
		Object.assign(window.pkp.localeKeys, messages);
		styles.forEach(addStyle);

		try {
			for (const script of scripts) {
				await importScript(script);
			}
		} catch (error) {
			console.error(`The plugin "${title}" could not be loaded:`, error);
			failed.push(title);
		}
	}

	return {registry, failed};
}

function addStyle(href) {
	const link = document.createElement('link');
	link.rel = 'stylesheet';
	link.href = href;
	document.head.append(link);
}
