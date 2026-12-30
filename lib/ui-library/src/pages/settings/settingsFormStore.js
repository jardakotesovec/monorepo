import {computed, ref, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useForm} from '@/composables/useForm';
import {useUrl} from '@/composables/useUrl';
import {useSavedFormsStore} from '@/stores/savedFormsStore';
import {useSessionStore} from '@/stores/sessionStore';
import {t} from '@/utils/i18n';

/**
 * One form for settings of the context or the site
 *
 * Plugins change it with `pkp.registry.extendForm('reviewSetup', (form, settings) => …)`.
 */
export const useSettingsFormStore = defineComponentStore(
	'settingsForm',
	(props) => {
		const extender = useExtender();
		const fns = extender.addFns({
			addFields: async (form, settings) => props.addFields(form, settings),
		});

		const {apiUrl} = useUrl(props.path ?? `settings/${props.group}`);
		const {data, fetch} = useFetch(apiUrl);
		const session = useSessionStore();
		const formFunctions = useForm();
		const {form, set, setValues, initEmptyForm, addPage, addGroup} =
			formFunctions;
		const isReady = ref(false);
		const loadCount = ref(0);

		async function load() {
			await fetch();
			const settings = data.value?.data;
			if (!settings) {
				return;
			}

			initEmptyForm(props.id, {
				action: apiUrl.value,
				method: 'PATCH',
				toRequest: props.toRequest,
			});
			addPage('default', {submitButton: {label: t('common.save')}});
			const values = await fns.addFields(formFunctions, settings);
			const {fields, groups} = form.value;
			if (
				fields.some(({groupId}) => groupId === 'default') &&
				!groups.some(({id}) => id === 'default')
			) {
				addGroup('default');
			}
			setValues({...settings, ...values});
			isReady.value = true;
			loadCount.value++;
		}
		load();

		// The fields are for each language of forms.
		watch(
			() =>
				[session.owner.primaryLocale]
					.concat(session.owner.formLocales.map(({code}) => code))
					.join(),
			load,
		);

		/** The menu and other parts of the page depend on the settings. */
		function onSaved() {
			session.reload();
		}

		const savedForms = useSavedFormsStore();
		watch(
			() => savedForms.lastSaved,
			({id}) => id === props.dependsOn && load(),
		);

		return {
			form,
			set,
			isReady,
			/** Goes up whenever the form has the values of the API again */
			loadCount,
			/** From the API, as they were when the form was loaded */
			settings: computed(() => data.value?.data),
			reload: load,
			/** Only the settings, what somebody has typed in the form stays */
			refreshSettings: () => fetch(),
			onSaved,
			extender,
		};
	},
);
