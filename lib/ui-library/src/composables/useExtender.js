/**
 * Provides functions to extend and enhance existing functions
 */
export function useExtender() {
	/**
	 * Collection of functions that can be extended
	 * @type {Object<string, Function>}
	 */
	const availableFunctions = {};

	/**
	 * What the store itself calls. Plugins extend a function after the store has
	 * been set up, so these look for the current one with every call. That way they
	 * can be passed on, e.g. `return {getItemActions: fns.getItemActions}`.
	 */
	const callers = {};

	/**
	 * Add functions that can be extended
	 * @param {Object<string, Function>} extendableFns - Object containing functions that can be extended
	 * @returns {Object<string, Function>} All functions that were added, to be called instead of the original ones
	 */
	function addFns(extendableFns) {
		Object.keys(extendableFns).forEach((fnName) => {
			availableFunctions[fnName] = extendableFns[fnName];
			callers[fnName] = (...args) => availableFunctions[fnName](...args);
		});

		return callers;
	}

	/**
	 * Extend an existing function with additional functionality
	 * @param {string} fnName - The name of the function to extend
	 * @param {Function} extendingFn - The function that will extend the original
	 * @param {*} extendingFn.originalResult - The result from the original function
	 * @param {...*} extendingFn.args - The original arguments passed to the function
	 */
	function extendFn(fnName, extendingFn) {
		const originalFn = availableFunctions[fnName];

		availableFunctions[fnName] = (...args) => {
			const originalResult = originalFn(...args);
			return extendingFn(originalResult, ...args);
		};
	}

	/**
	 * Get a list of all extendable function names
	 * @returns {Array<string>} Array of function names that can be extended
	 */
	function listExtendableFns() {
		return Object.keys(availableFunctions);
	}

	return {addFns, extendFn, listExtendableFns};
}
