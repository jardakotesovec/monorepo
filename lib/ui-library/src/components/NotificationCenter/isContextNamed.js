/** Whether a notification names its context. Who works only with the open one does not need the name. */
export function isContextNamed({context}, session) {
	return Boolean(
		context &&
			(session.contexts.length > 1 || context.id !== session.context?.id),
	);
}
