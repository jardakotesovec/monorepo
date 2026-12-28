<template>
	<SideModalBody>
		<template #title>{{ t('common.filter') }}</template>
		<SideModalLayoutBasic>
			<div class="border border-light p-4">
				<PkpForm v-bind="form" @set="set" />
				<div class="mt-4 flex justify-end gap-2 border-t border-light pt-4">
					<PkpButton @click="clearForm">
						{{ t('common.filtersClear') }}
					</PkpButton>
					<PkpButton is-primary @click="apply">
						{{ t('dashboard.applyFilters') }}
					</PkpButton>
				</div>
			</div>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import PkpForm from '@/components/Form/Form.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({
	/** Makes the form, see useDashboardFilters */
	buildForm: {type: Function, required: true},
	/** Gets the chosen values by the name of the filter. */
	onApply: {type: Function, required: true},
});

const {t} = useLocalize();

const {form, set, clearForm} = props.buildForm();

function apply() {
	props.onApply(
		Object.fromEntries(form.value.fields.map(({name, value}) => [name, value])),
	);
}
</script>
