import {computed, inject, onBeforeUnmount, provide, shallowRef} from 'vue';

/**
 * For Tabs and Steps, which show one of the components in their slot and need to
 * know all of them for the buttons.
 *
 * @param {string} name - Common to both sides
 * @param {Ref<string>} currentId - Of the one that is shown
 * @returns {Ref<Array>} The props of the components in the slot
 */
export function useSlotRegister(name, currentId) {
	const entries = shallowRef([]);

	provide(name, {
		currentId,
		add: (entry) => (entries.value = [...entries.value, entry]),
		remove: (entry) =>
			(entries.value = entries.value.filter((other) => other !== entry)),
	});

	return entries;
}

/**
 * The other side: a component in the slot
 *
 * @param {string} name
 * @param {Object} props - With an `id`
 * @returns {{isActive: Ref<boolean>}}
 */
export function useRegistered(name, props) {
	const {currentId, add, remove} = inject(name);

	add(props);
	onBeforeUnmount(() => remove(props));

	return {isActive: computed(() => currentId.value === props.id)};
}
