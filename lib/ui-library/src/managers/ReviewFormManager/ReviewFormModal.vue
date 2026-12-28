<template>
	<SideModalBody>
		<template #title>{{ localize(reviewForm.title) }}</template>
		<SideModalLayoutBasic>
			<PkpTabs
				v-if="reviewForm.can.update"
				v-model:active-tab="activeTab"
				:label="t('manager.reviewForms.edit')"
			>
				<PkpTab id="reviewForm" :label="t('manager.reviewForms.edit')">
					<BuiltForm
						id="reviewForm"
						:build="(form) => buildReviewFormForm(form, reviewForm)"
						warn-on-close
						@success="onSuccess"
					/>
				</PkpTab>
				<PkpTab id="elements" :label="t('manager.reviewFormElements')">
					<ReviewFormElementManager :review-form-id="reviewForm.id" />
				</PkpTab>
				<PkpTab id="preview" :label="t('manager.reviewForms.preview')">
					<ReviewFormPreview
						v-if="activeTab === 'preview'"
						:review-form="reviewForm"
					/>
				</PkpTab>
			</PkpTabs>
			<ReviewFormPreview v-else :review-form="reviewForm" />
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject, ref} from 'vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import PkpTab from '@/components/Tabs/Tab.vue';
import PkpTabs from '@/components/Tabs/Tabs.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useProgressStore} from '@/stores/progressStore';
import ReviewFormElementManager from './ReviewFormElementManager.vue';
import ReviewFormPreview from './ReviewFormPreview.vue';
import {buildReviewFormForm} from './reviewFormForm.js';

const props = defineProps({
	reviewForm: {type: Object, required: true},
	/** The tab to begin with: `reviewForm`, `elements` or `preview` */
	tab: {type: String, required: true},
	onSaved: {type: Function, required: true},
});

const {t, localize} = useLocalize();
const activeTab = ref(props.tab);
const closeModal = inject('closeModal');
const {block} = useProgressStore();

function onSuccess() {
	closeModal();
	block(() => props.onSaved());
}
</script>
