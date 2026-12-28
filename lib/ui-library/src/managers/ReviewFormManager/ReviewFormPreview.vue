<template>
	<div>
		<h2 class="text-2xl-bold">{{ localize(reviewForm.title) }}</h2>
		<div
			v-if="localize(reviewForm.description)"
			v-strip-unsafe-html="localize(reviewForm.description)"
			dir="auto"
			class="semantic-defaults mt-2 text-lg-normal"
		></div>
		<Spinner v-if="!data" class="mt-4" />
		<p v-else-if="!data.data.length" class="mt-4 text-lg-normal">
			{{ t('manager.reviewFormElements.noneCreated') }}
		</p>
		<ol v-else class="mt-6 space-y-8">
			<li v-for="element in data.data" :key="element.id">
				<div :id="`reviewFormQuestion${element.id}`" class="flex">
					<div
						v-strip-unsafe-html="localize(element.question)"
						dir="auto"
						class="semantic-defaults text-lg-bold"
					></div>
					<span v-if="element.isRequired" class="ms-1 text-negative">
						<span aria-hidden="true">*</span>
						<span class="sr-only">{{ t('common.required') }}</span>
					</span>
				</div>
				<div
					v-if="localize(element.description)"
					v-strip-unsafe-html="localize(element.description)"
					dir="auto"
					class="semantic-defaults mt-1 text-base-normal"
				></div>
				<div class="mt-2">
					<textarea
						v-if="element.type === 'textarea'"
						class="pkpFormField__input !h-32 w-full"
						:aria-labelledby="`reviewFormQuestion${element.id}`"
					></textarea>
					<select
						v-else-if="element.type === 'dropdown'"
						class="pkpFormField__input"
						:aria-labelledby="`reviewFormQuestion${element.id}`"
					>
						<option></option>
						<option v-for="(option, i) in element.options" :key="i">
							{{ localize(option) }}
						</option>
					</select>
					<div
						v-else-if="['checkboxes', 'radioButtons'].includes(element.type)"
						class="space-y-2"
						:role="element.type === 'checkboxes' ? 'group' : 'radiogroup'"
						:aria-labelledby="`reviewFormQuestion${element.id}`"
					>
						<label
							v-for="(option, i) in element.options"
							:key="i"
							class="flex items-center gap-2 text-lg-normal"
						>
							<input
								:type="element.type === 'checkboxes' ? 'checkbox' : 'radio'"
								:name="`reviewFormElement${element.id}`"
							/>
							{{ localize(option) }}
						</label>
					</div>
					<input
						v-else
						type="text"
						class="pkpFormField__input"
						:class="element.type === 'smallText' ? 'w-48' : 'w-full'"
						:aria-labelledby="`reviewFormQuestion${element.id}`"
					/>
				</div>
			</li>
		</ol>
	</div>
</template>

<script setup>
import Spinner from '@/components/Spinner/Spinner.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** The form as reviewers see it. The fields can be tried, nothing is saved. */
const props = defineProps({reviewForm: {type: Object, required: true}});

const {t, localize} = useLocalize();
const {data, fetch} = useFetch(
	useUrl(`reviewForms/${props.reviewForm.id}/elements`).apiUrl,
);
fetch();
</script>
