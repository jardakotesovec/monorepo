<template>
	<SideModalBody>
		<template #title>{{ current.title }}</template>
		<template #post-description>
			<Badge v-bind="badge.props" class="mt-1">{{ badge.text }}</Badge>
		</template>
		<template v-if="current.can.viewHistory" #actions>
			<PkpButton :is-disabled="!current.can.update || !data" @click="edit">
				{{ t('common.edit') }}
			</PkpButton>
		</template>
		<SideModalLayoutBasic>
			<div v-if="!data" class="p-8">
				<Spinner />
				<span class="-screenReader">{{ t('common.loading') }}</span>
			</div>
			<template v-else>
				<section class="border-b border-light p-6">
					<h2 class="text-xl-bold">{{ t('common.details') }}</h2>
					<h3 class="mt-4 text-lg-bold">
						{{ t('editor.submission.stageParticipants') }}
					</h3>
					<ol class="mt-2 list-inside list-decimal text-lg-normal">
						<li v-for="person in current.participants" :key="person.id">
							{{ getPersonLabel(person, session.user.id) }}
							<span class="block ps-5 text-base-normal text-secondary">
								{{ getRoleNames(person) }}
							</span>
							<span
								v-if="person.reviews.length"
								class="block ps-5 text-base-normal text-secondary"
							>
								{{ describeReviews(person) }}
							</span>
						</li>
					</ol>
				</section>

				<section
					v-if="isTask(current) || canSeeStep"
					class="border-b border-light p-6"
				>
					<h2 class="text-xl-bold">
						{{ t('discussion.form.taskInformation') }}
					</h2>
					<template v-if="isTask(current)">
						<label v-if="canSeeStep" class="mt-4 flex gap-2 text-lg-normal">
							<input
								v-model="isStepChosen"
								type="checkbox"
								:true-value="step !== 'reopen'"
								:false-value="step === 'reopen'"
								:disabled="!current.can[step]"
							/>
							{{
								step === 'start'
									? t('task.startThisTask')
									: t('task.completeThisTask')
							}}
						</label>
						<dl class="mt-4">
							<template v-for="fact in taskFacts" :key="fact.label">
								<dt class="mt-3 text-lg-bold">{{ fact.label }}</dt>
								<dd class="text-lg-normal">{{ fact.value }}</dd>
							</template>
						</dl>
					</template>
					<p
						v-else-if="canSeeStep"
						v-strip-unsafe-html="
							current.status === 'closed'
								? t('discussion.form.taskInfoReopenAndConvertToTask')
								: t('discussion.form.taskInfoConvertToTask')
						"
						class="mt-2 text-base-normal"
					/>
				</section>

				<section class="p-6">
					<h2 class="text-xl-bold">{{ t('discussion.name') }}</h2>
					<label
						v-if="!isTask(current) && canSeeStep"
						class="mt-4 flex gap-2 text-lg-normal"
					>
						<input
							v-model="isStepChosen"
							type="checkbox"
							:true-value="step !== 'reopen'"
							:false-value="step === 'reopen'"
							:disabled="!current.can[step]"
						/>
						{{ t('discussion.closeThisDiscussion') }}
					</label>
					<ul class="mt-6 flex flex-col gap-y-6">
						<DiscussionMessage
							v-for="message in current.messages"
							:key="message.id"
							:message="message"
							@delete="confirmDelete(message)"
						/>
					</ul>
					<div class="mt-6">
						<PkpButton
							v-if="current.can.reply"
							:is-disabled="isWriting"
							@click="isWriting = true"
						>
							{{ t('discussion.addNewMessage') }}
						</PkpButton>
						<p v-else class="text-base-normal">
							{{ t('discussion.noAccessToAddMessage') }}
						</p>
						<FieldRichTextarea
							v-if="isWriting"
							class="mt-4"
							v-bind="messageField"
							name="text"
							group-id="discussion"
							form-id="discussionMessage"
							:label="t('discussion.addNewMessage')"
							is-required
							size="large"
							:value="text"
							:all-errors="errors"
							@change="onTextChange"
						/>
					</div>
				</section>

				<ButtonRow class="px-6 pb-6">
					<PkpButton @click="closeModal()">
						{{ t('common.cancel') }}
					</PkpButton>
					<PkpButton
						is-primary
						:is-disabled="!hasChanges || isSaving"
						@click="save"
					>
						{{ t('common.save') }}
					</PkpButton>
				</ButtonRow>
			</template>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {computed, inject, reactive, ref, watch} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import {
	getSubmissionFileSources,
	useAttachments,
} from '@/components/FileAttacher/useAttachments';
import {TEXT_EDITOR} from '@/components/Form/editors';
import FieldRichTextarea from '@/components/Form/fields/FieldRichTextarea.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useFormChanged} from '@/composables/useFormChanged';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {hasText} from '@/utils/html';
import DiscussionMessage from './DiscussionMessage.vue';
import {
	describeReviews,
	getNextStep,
	getPersonLabel,
	getRoleNames,
	getStatusBadge,
	isTask,
} from './discussions.js';

/** A task or discussion with its messages. One can answer, and close it. */
const props = defineProps({
	submission: {type: Object, required: true},
	/** From the list, for what is shown before the messages are there */
	task: {type: Object, required: true},
	/** Opens the form: `(task, onSaved) => {}` */
	onEdit: {type: Function, required: true},
	/** Is called when something has changed. */
	onChanged: {type: Function, required: true},
});

const {t} = useLocalize();
const {formatShortDate} = useDate();
const {notify} = useNotify();
const {confirmRequest} = useConfirmedRequest();
const session = useSessionStore();
const closeModal = inject('closeModal');

const path = `submissions/${props.submission.id}/tasks/${props.task.id}`;
const {data, fetch} = useFetch(useUrl(path).apiUrl);
fetch();

const current = computed(() => data.value?.data ?? props.task);
const badge = computed(() => getStatusBadge(current.value));

const taskFacts = computed(() => {
	const {dueDate, startedAt, starter, participants, responsibleId} =
		current.value;
	const responsible = participants.find(({id}) => id === responsibleId);

	return [
		starter && {label: t('task.startedBy'), value: starter.name},
		startedAt && {
			label: t('common.startDate'),
			value: formatShortDate(startedAt),
		},
		dueDate && {label: t('common.dueDate'), value: formatShortDate(dueDate)},
		responsible && {
			label: t('discussion.form.taskInfoAssigneesLabel'),
			value: getPersonLabel(responsible, session.user.id),
		},
	].filter(Boolean);
});

// The state is changed together with the message when all is saved.
const step = computed(() => getNextStep(current.value));
const canSeeStep = computed(() => current.value.can.viewHistory);
const isStepChosen = ref(false);

const isWriting = ref(false);
const text = ref('');
const errors = ref({});
const {attachments, addAttachments, getIds} = useAttachments(
	getSubmissionFileSources(props.submission, props.submission.can.attachFiles),
);
const messageField = reactive({...TEXT_EDITOR, isMultilingual: false});
addAttachments(messageField);

function onTextChange(name, prop, value) {
	text.value = value;
	errors.value = {};
}

const hasMessage = computed(
	() => hasText(text.value) || attachments.value.length > 0,
);
const hasChanges = computed(() => isStepChosen.value || isWriting.value);

useFormChanged(ref({fields: []}), [isStepChosen, text, attachments], {
	warnOnClose: true,
});

// A message that was begun stays while something else is changed.
watch(data, () => (isStepChosen.value = false));

const isSaving = ref(false);
async function save() {
	if (isWriting.value && !hasText(text.value)) {
		if (hasMessage.value || !isStepChosen.value) {
			errors.value = {text: [t('validator.required')]};
			return;
		}
	}
	isSaving.value = true;
	const isSent = await sendMessage();
	if (isSent && (await doStep())) {
		notify(t('common.changesSaved'), 'success');
	}
	if (isSent) {
		await reload();
	}
	isSaving.value = false;
}

async function sendMessage() {
	if (!hasMessage.value) {
		return true;
	}
	const {fetch, isSuccess, validationError} = useFetch(
		useUrl(`${path}/messages`).apiUrl,
		{
			method: 'POST',
			body: {text: text.value, ...getIds()},
			expectValidationError: true,
		},
	);
	await fetch();
	if (validationError.value) {
		errors.value = {text: Object.values(validationError.value.errors).flat()};
	}
	if (isSuccess.value) {
		// It must not be sent again if the state cannot be changed.
		text.value = '';
		attachments.value = [];
		isWriting.value = false;
	}

	return isSuccess.value;
}

async function doStep() {
	if (!isStepChosen.value) {
		return true;
	}
	const {fetch, isSuccess} = useFetch(useUrl(`${path}/${step.value}`).apiUrl, {
		method: 'POST',
	});
	await fetch();

	return isSuccess.value;
}

async function reload() {
	await Promise.all([fetch(), props.onChanged()]);
}

function edit() {
	props.onEdit(data.value.data, reload);
}

function confirmDelete({id}) {
	confirmRequest({
		title: t('common.delete'),
		message: t('common.confirmDelete'),
		path: `${path}/messages/${id}`,
		onDone: reload,
	});
}
</script>
