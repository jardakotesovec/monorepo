/** Calls the function after a field was changed, e.g. to offer other options in the next one. */
export function afterChange({form, set}, react) {
	const setBefore = form.value.onSet ?? set;
	form.value.onSet = (formId, data) => {
		setBefore(formId, data);
		react();
	};
}
