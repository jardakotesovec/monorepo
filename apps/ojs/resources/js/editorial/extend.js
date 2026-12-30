import {settingsFields} from './settingsFields.js';

/**
 * What a journal adds to the pages that all applications have, in the same way as a
 * plugin. What it has instead of something is in definition.js.
 */
export function extendEditorial(registry) {
	Object.entries(settingsFields).forEach(([form, addFields]) =>
		registry.extendForm(form, addFields),
	);
}
