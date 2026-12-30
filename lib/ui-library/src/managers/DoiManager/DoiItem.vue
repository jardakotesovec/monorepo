<template>
	<div>
		<div class="listPanel__itemSummary">
			<input
				:id="`${uid}-select`"
				v-model="selectedIds"
				type="checkbox"
				class="me-4"
				:value="item.id"
				:aria-label="`${t('common.select')}: ${stripHtml(item.title)}`"
			/>
			<div class="listPanel__itemIdentity">
				<div class="listPanel__itemTitle !font-normal">
					<a
						class="text-primary hover:underline"
						:href="version?.url"
						target="_blank"
						rel="noopener"
					>
						<template v-if="item.authors">
							{{ `${item.authors} — ` }}
						</template>
						<span v-strip-unsafe-html="item.title" dir="auto"></span>
					</a>
				</div>
			</div>
			<div class="listPanel__itemActions">
				<span>{{ item.id }}</span>
				<DoiStatus class="mx-3" :status="status" />
				<Expander
					:is-expanded="isExpanded"
					:item-name="stripHtml(item.title)"
					@toggle="toggle"
				/>
			</div>
		</div>

		<div v-if="isExpanded && version" class="listPanel__itemExpanded ms-9 mt-2">
			<p v-if="version.name" class="mb-2 text-base-normal">
				{{ version.name }}
			</p>
			<DoiTable
				v-model:typed="editing.typed.value"
				:dois="version.dois"
				:is-editing="editing.isEditing.value"
				:is-disabled="editing.isSaving.value"
				:errors="editing.errors.value"
			/>
			<div class="mt-2 flex items-center justify-end gap-2">
				<p v-if="item.versions.length > 1" class="me-auto text-base-normal">
					{{
						t('doi.manager.versions.countStatement', {
							count: item.versions.length,
						})
					}}
					<PkpButton is-link @click="openVersions">
						{{ t('doi.manager.versions.view') }}
					</PkpButton>
				</p>
				<DoiEditingButtons :editing="editing" />
			</div>
			<div
				v-if="settings.registrationAgency?.isConfigured"
				class="mt-2 border border-light p-4"
			>
				<h4 class="text-lg-bold">{{ settings.registrationAgency.title }}</h4>
				<p class="text-base-normal">{{ registration }}</p>
				<div class="mt-2 flex justify-end gap-2">
					<PkpButton
						v-if="canDeposit(version)"
						:is-disabled="editing.isEditing.value"
						@click="emit('deposit')"
					>
						{{ t('manager.dois.registration.depositDois') }}
					</PkpButton>
				</div>
			</div>
		</div>
	</div>
</template>

<script setup>
import {computed, useId} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Expander from '@/components/Expander/Expander.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {stripHtml} from '@/utils/html';
import DoiEditingButtons from './DoiEditingButtons.vue';
import DoiStatus from './DoiStatus.vue';
import DoiTable from './DoiTable.vue';
import DoiVersionsModal from './DoiVersionsModal.vue';
import {canDeposit, getShownVersion, getStatus} from './doiItems.js';
import {useDoiEditing} from './useDoiEditing.js';

/** A submission or something else in the list of DOIs, with the DOIs of its current version */
const props = defineProps({
	/** From doiItems.js */
	item: {type: Object, required: true},
	/** From the API, `dois` */
	settings: {type: Object, required: true},
});
const emit = defineEmits(['deposit', 'saved']);
const selectedIds = defineModel('selectedIds', {type: Array, required: true});
const expandedIds = defineModel('expandedIds', {type: Array, required: true});

const {t} = useLocalize();
const {openSideModal} = useModal();
const uid = useId();

const version = computed(() => getShownVersion(props.item));
const status = computed(() =>
	version.value ? getStatus(version.value) : 'unpublished',
);
const isExpanded = computed(() => expandedIds.value.includes(props.item.id));

function toggle() {
	const others = expandedIds.value.filter((id) => id !== props.item.id);
	expandedIds.value = isExpanded.value ? others : [...others, props.item.id];
}

const editing = useDoiEditing(
	() => version.value?.dois ?? [],
	() => emit('saved'),
);

function openVersions() {
	openSideModal(DoiVersionsModal, {
		versions: props.item.versions,
		onSaved: () => emit('saved'),
	});
}

/** What the agency knows about it */
const registration = computed(() => {
	const {registrationAgency} = props.settings;
	if (!version.value.isPublished) {
		return t('manager.dois.registration.notPublishedDescription');
	}
	const known = version.value.dois.find(({status}) =>
		['submitted', 'registered', 'stale'].includes(status),
	);
	if (!known) {
		return t('manager.dois.registration.notSubmittedDescription', {
			registrationAgency: registrationAgency.title,
		});
	}
	if (known.status === 'registered' && !known.registrationAgency) {
		return t('manager.dois.registration.manuallyMarkedRegistered');
	}
	if (known.status === 'stale') {
		return t('manager.dois.status.stale.description');
	}
	return t('manager.dois.registration.submittedDescription', {
		registrationAgency:
			known.registrationAgencyTitle ?? registrationAgency.title,
	});
});
</script>
