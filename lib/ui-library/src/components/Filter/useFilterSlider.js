import {ref, watch} from 'vue';
import {useDebounceFn} from '@vueuse/core';

/**
 * The value of a filter that is moved with the mouse. While it moves, only the last
 * value of each moment is told, with the event `update-filter`.
 *
 * @param {Object} props - `param` and `value`, a number or a list of numbers
 * @param {Function} emit
 */
export function useFilterSlider(props, emit) {
	const copy = (value) => (Array.isArray(value) ? [...value] : value);
	const currentValue = ref(copy(props.value));

	const tell = useDebounceFn(
		(value) => emit('update-filter', props.param, value),
		250,
	);
	watch(currentValue, (value) => tell(copy(value)), {deep: true});

	return {
		currentValue,
		add: () => emit('add-filter', props.param, copy(currentValue.value)),
		remove: () => emit('remove-filter', props.param),
	};
}
