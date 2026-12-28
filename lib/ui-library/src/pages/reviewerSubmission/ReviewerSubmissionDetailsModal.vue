<template>
	<SideModalBody>
		<template #title>{{ t('reviewer.step1.viewAllDetails') }}</template>
		<SideModalLayoutBasic>
			<dl class="text-lg-normal">
				<template v-for="{label, text, html, list} in details" :key="label">
					<dt class="text-lg-bold">{{ label }}</dt>
					<dd class="mb-6">
						<div
							v-if="html"
							v-strip-unsafe-html="html"
							dir="auto"
							class="semantic-defaults"
						></div>
						<ul v-else-if="list" class="list-disc ps-6">
							<li v-for="item in list" :key="item">{{ item }}</li>
						</ul>
						<template v-else>{{ text }}</template>
					</dd>
				</template>
			</dl>
			<ItemTable
				v-if="submission.dataCitations?.length"
				:label="t('submission.dataCitations')"
				:items="submission.dataCitations"
				:columns="[
					{
						header: t('submission.dataCitations.title'),
						component: 'DataCitationManagerCellCitation',
					},
				]"
				:cells="{DataCitationManagerCellCitation}"
				:get-item-title="({title}) => title"
				:get-item-actions="
					() => [{label: t('common.view'), icon: 'View', name: 'view'}]
				"
				@action="
					(name, dataCitation) =>
						openSideModal(DataCitationViewModal, {dataCitation})
				"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import DataCitationManagerCellCitation from '@/managers/DataCitationManager/DataCitationManagerCellCitation.vue';
import DataCitationViewModal from '@/managers/DataCitationManager/DataCitationViewModal.vue';
import {getSubmissionDetails} from './submissionDetails';

/** All that a reviewer can know of a submission. What the API leaves out is not mentioned. */
const props = defineProps({
	/** `submission` from `me/reviewAssignments/{id}` */
	submission: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const {openSideModal} = useModal();
const details = getSubmissionDetails(props.submission, {t, localize});
</script>
