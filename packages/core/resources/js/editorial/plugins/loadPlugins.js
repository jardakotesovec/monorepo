/**
 * Runs the scripts of the plugins the context uses, before the application
 * starts. What they need of the library is loaded only if there are any. The
 * application itself comes first with `extend`: what it adds to the pages of the
 * core it adds in the same way as a plugin.
 *
 * @returns {Promise<{registry: Object|null, failed: string[]}>} `failed`: titles of plugins that did not load
 */
export async function loadPlugins(
	plugins,
	{
		pinia,
		basePath,
		extend,
		importScript = (url) => import(/* @vite-ignore */ url),
	},
) {
	if (!plugins.length && !extend) {
		return {registry: null, failed: []};
	}

	const {createRegistry} = await import('./registry.js');
	const registry = createRegistry({pinia, basePath});
	await extend?.(registry);

	if (!plugins.length) {
		return {registry, failed: []};
	}

	const {modules, components} = await import('./modules.js');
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
