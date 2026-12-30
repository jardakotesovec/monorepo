<template>
	<div v-if="settingsFormStore.isReady" class="flex flex-col gap-8">
		<PkpForm
			v-bind="settingsFormStore.form"
			@set="settingsFormStore.set"
			@success="onSaved"
		/>
		<div v-if="agency" class="flex flex-col gap-4 px-8 pb-8">
			<Notification v-if="droppedTypes.length" type="warning">
				{{
					t('doi.manager.settings.registrationAgency.droppedTypes', {
						agency: agency.title,
						types: droppedTypes.join(t('common.commaListSeparator')),
					})
				}}
			</Notification>
			<Notification v-if="agency.problems.length" type="warning">
				<strong>
					{{ t('plugins.importexport.common.missingRequirements') }}
				</strong>
				<ul>
					<li v-for="problem in agency.problems" :key="problem">
						{{ problem }}
					</li>
				</ul>
			</Notification>
			<section v-if="agency.plugin">
				<h3 class="mb-2 text-lg-bold">
					{{ agency.title }}: {{ t('manager.plugins.settings') }}
				</h3>
				<PluginSettings
					:key="agency.plugin"
					:plugin="{name: agency.plugin}"
					@saved="settingsFormStore.refreshSettings"
				/>
			</section>
		</div>
	</div>
	<Spinner v-else />
</template>

<script setup>
import {computed} from 'vue';
import PkpForm from '@/components/Form/Form.vue';
import Notification from '@/components/Notification/Notification.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLocalize} from '@/composables/useLocalize';
import PluginSettings from '@/managers/PluginManager/PluginSettings.vue';
import {useSettingsFormStore} from '../settingsFormStore.js';
import {addDoiRegistrationFields, getDoiTypes} from './doiForms.js';

/** Where the DOIs are registered: the agency, and with it the settings of its plugin. */
const props = defineProps({
	/** The name of the form, unique on the page */
	id: {type: String, required: true},
	group: {type: String, required: true},
});

const {t} = useLocalize();
const settingsFormStore = useSettingsFormStore(
	{...props, addFields: addDoiRegistrationFields},
	props.id,
);

const settings = computed(() => settingsFormStore.settings);
/** The one in the field, also before it is saved */
const agency = computed(() => {
	const field = settingsFormStore.form.fields.find(
		({name}) => name === 'registrationAgency',
	);
	return settings.value.registrationAgencies?.find(
		({name}) => name === field?.value,
	);
});

/** What gets no DOIs any more if the agency is saved */
const droppedTypes = computed(() =>
	getDoiTypes()
		.filter(
			({value}) =>
				settings.value.enabledDoiTypes.includes(value) &&
				!agency.value.types.includes(value),
		)
		.map(({label}) => label),
);

/** Not the whole form again: something may be typed in that of the plugin below. */
function onSaved() {
	settingsFormStore.onSaved();
	return settingsFormStore.refreshSettings();
}
</script>
