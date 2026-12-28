import {ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';
import {useForm} from '@/composables/useForm';

/**
 * One form that is built in the browser
 *
 * Plugins change it with `pkp.registry.extendForm('userAccount', (form, context) => …)`.
 */
export const useBuiltFormStore = defineComponentStore('builtForm', (props) => {
	const extender = useExtender();
	const fns = extender.addFns({
		build: async (form, context) => props.build(form, context),
	});
	const formFunctions = useForm();
	const {form, set} = formFunctions;
	const isReady = ref(false);

	async function start() {
		// Plugins extend a store when it is set up.
		await Promise.resolve();
		await fns.build(formFunctions, props.context ?? {});
		isReady.value = true;
	}
	start();

	return {form, set, isReady, extender};
});
