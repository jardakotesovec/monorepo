<template>
	<SideModalBody>
		<template #title>
			{{
				isEditorial
					? t('submission.reviewRound.authorResponseToReviews')
					: t('submission.reviewRound.authorResponse')
			}}
		</template>
		<template #description>
			{{
				isEditorial
					? t('submission.reviewRound.authorResponse.noteForEditor')
					: t('submission.reviewRound.authorResponse.authorCannotEdit')
			}}
		</template>
		<template #post-description>
			<Spinner v-if="!response" />
			<p
				v-else-if="response.lastModifiedBy"
				class="text-lg-normal text-secondary"
			>
				{{
					t('editor.submission.reviewRound.authorResponse.lastModifiedBy', {
						userFullName: response.lastModifiedBy,
					})
				}}
			</p>
		</template>
		<SideModalLayoutBasic v-if="response">
			<div class="space-y-8">
				<section v-if="isEditorial && canUpdate">
					<h2 class="text-2xl-bold">{{ response.submittedBy }}</h2>
					<p class="mb-6 mt-1 text-lg-normal text-secondary">
						{{ t('submission.reviewRound.authorResponse.readConfirmation') }}
					</p>
					<Notification>
						<strong>{{ t('semicolon', {label: latestEvent.label}) }}</strong>
						{{ formatShortDateTime(latestEvent.date) }}
					</Notification>
				</section>
				<section>
					<h2 class="mb-2 text-2xl-bold">
						{{ t('submission.reviewRound.authorResponse') }}
					</h2>
					<div
						v-for="{locale, language, text} in texts"
						:key="locale"
						class="mb-4"
					>
						<h3 v-if="texts.length > 1" class="text-lg-bold">
							{{ language }}
						</h3>
						<div
							v-strip-unsafe-html="text"
							dir="auto"
							:lang="toLanguageTag(locale)"
							class="semantic-defaults text-lg-normal"
						></div>
					</div>
				</section>
				<section v-if="response.contributors.length">
					<h2 class="mb-2 text-2xl-bold">{{ t('submission.authors') }}</h2>
					<ul class="text-lg-normal">
						<li v-for="{id, name} in response.contributors" :key="id">
							{{ name }}
						</li>
					</ul>
				</section>
			</div>
			<div class="mt-6 border-t border-light pt-4">
				<ButtonRow>
					<PkpButton is-warnable @click="closeModal()">
						{{ t('common.close') }}
					</PkpButton>
					<PkpButton v-if="canUpdate" @click="correct">
						{{ t('submission.reviewRound.authorResponse.modify') }}
					</PkpButton>
					<PkpButton
						v-if="canUpdate"
						is-primary
						:is-disabled="!response.can.confirm"
						@click="confirm"
					>
						{{ t('editor.review.markAsComplete') }}
					</PkpButton>
				</ButtonRow>
			</div>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {computed, inject} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Notification from '@/components/Notification/Notification.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {escapeHtml} from '@/utils/html';
import {toFormLocales} from '@/utils/languages';
import {useAuthorResponseForms} from './useAuthorResponseForms';

/** What the authors answered to the reviews: to read, and for editors to correct and confirm */
const props = defineProps({
	submission: {type: Object, required: true},
	/** From `submissions/{id}/reviewRounds` */
	reviewRound: {type: Object, required: true},
	/** For the team of the journal, also for those who only read it. The authors have other texts. */
	isEditorial: {type: Boolean, default: false},
	/** Is called after each change. */
	onChange: {type: Function, required: true},
});

const closeModal = inject('closeModal');
const {t} = useLocalize();
const {formatShortDateTime} = useDate();
const {notify} = useNotify();
const {openDialog} = useModal();
const {confirmRequest} = useConfirmedRequest();
const {getPath, openCorrectionForm} = useAuthorResponseForms();

const path = getPath(props);
const {data, fetch} = useFetch(useUrl(path).apiUrl);
fetch();

const response = computed(() => data.value?.data);
const canUpdate = computed(() => !!response.value?.can.update);

const latestEvent = computed(() =>
	response.value.isConfirmed
		? {
				label: t('submission.reviewRound.authorResponse.completedOn'),
				date: response.value.confirmedAt,
			}
		: {
				label: t('submission.reviewRound.authorResponse.submittedOn'),
				date: response.value.submittedAt,
			},
);

const texts = computed(() => {
	const {text} = response.value;
	return toFormLocales(Object.keys(text).filter((locale) => text[locale])).map(
		({key, label}) => ({
			locale: key,
			language: label,
			text: text[key],
		}),
	);
});

const toLanguageTag = (locale) => locale.replace(/_/g, '-');

function reload() {
	props.onChange();
	return fetch();
}

function correct() {
	openDialog({
		title: t('submission.reviewRound.authorResponse.modify.confirmTitle'),
		message: t('submission.reviewRound.authorResponse.modify.confirmMessage', {
			userFullName: escapeHtml(response.value.submittedBy),
		}),
		modalStyle: 'primary',
		actions: [
			{
				label: t('submission.reviewRound.authorResponse.modifyAuthorResponse'),
				isPrimary: true,
				callback: (close) => {
					close();
					openCorrectionForm({...props, response: response.value}, reload);
				},
			},
			{
				label: t('common.cancel'),
				isWarnable: true,
				callback: (close) => close(),
			},
		],
	});
}

function confirm() {
	confirmRequest({
		title: t('submission.reviewRound.authorResponse.markAsComplete.title'),
		message: [
			response.value.isPublicWhenConfirmed &&
				t(
					'submission.reviewRound.authorResponse.markAsComplete.message.publiclyVisible',
				),
			t('submission.reviewRound.authorResponse.markAsComplete.message'),
		]
			.filter(Boolean)
			.join(' '),
		path: `${path}/${response.value.id}/confirm`,
		method: 'POST',
		confirmLabel: t('editor.review.markAsComplete'),
		modalStyle: 'primary',
		onDone: () => {
			notify(
				t('submission.reviewRound.authorResponse.markAsComplete.success'),
				'success',
			);
			return reload();
		},
	});
}
</script>
