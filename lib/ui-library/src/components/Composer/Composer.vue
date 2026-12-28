<template>
	<Panel class="composer">
		<PanelSection>
			<template #header>
				<slot name="description" />
				<ComposerTemplates
					:letter="letter"
					:locale="message.locale"
					:can-search="canSearchTemplates"
					@choose="loadTemplate"
				/>
				<div v-if="otherLocales.length" class="composer__locales">
					{{ withColon(t('common.switchTo')) }}
					<template v-for="(locale, i) in otherLocales" :key="locale">
						<PkpButton is-link @click="confirmSwitch(locale)">
							{{ getLanguageName(locale) }}
						</PkpButton>
						<template v-if="i < otherLocales.length - 1">
							{{ t('common.commaListSeparator') }}
						</template>
					</template>
				</div>
			</template>
			<div class="composer__message">
				<div class="composer__recipients__wrapper">
					<FieldAutosuggestPreset
						class="composer__recipients"
						name="recipientIds"
						:label="withColon(t('email.to'))"
						is-label-inline
						:all-errors="errors"
						group-id="composer"
						:form-id="id"
						:selected-label="withColon(t('email.to'))"
						:options="recipientOptions"
						:selected="selectedRecipients"
						:value="message.recipientIds"
						:is-disabled="!canChangeRecipients"
						@change="changeRecipients"
					>
						<template #end>
							<PkpButton
								v-if="canAddCopies && !hasCopies"
								is-link
								@click="hasCopies = true"
							>
								{{ t('common.addCCBCC') }}
							</PkpButton>
						</template>
					</FieldAutosuggestPreset>
				</div>
				<ComposerTextField
					v-for="field in textFields"
					:key="field.name"
					:name="field.name"
					:label="field.label"
					:model-value="message[field.name]"
					:errors="errors[field.name]"
					@update:model-value="(value) => change({[field.name]: value})"
				/>
				<FieldPreparedContent
					class="composer__body"
					name="body"
					:label="t('stageParticipants.notify.message')"
					group-id="message"
					:primary-locale="message.locale"
					:all-errors="errors"
					:init="{setup: addAttachButton, toolbar_mode: 'wrap'}"
					:form-id="id"
					:plugins="['link']"
					size="large"
					:toolbar="toolbar"
					:value="message.body"
					:prepared-content="preparedContent"
					@change="(name, prop, value) => change({body: value})"
				>
					<template #footer>
						<AttachedFiles
							:attachments="message.attachments"
							@remove="removeAttachment"
						/>
					</template>
				</FieldPreparedContent>
				<FieldError
					v-if="errors.attachments"
					:id="`${id}-attachments-error`"
					:messages="errors.attachments"
				/>
			</div>
		</PanelSection>
	</Panel>
</template>

<script setup>
import {computed, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import AttachedFiles from '@/components/FileAttacher/AttachedFiles.vue';
import {useAttachments} from '@/components/FileAttacher/useAttachments.js';
import FieldError from '@/components/Form/FieldError.vue';
import FieldAutosuggestPreset from '@/components/Form/fields/FieldAutosuggestPreset.vue';
import FieldPreparedContent from '@/components/Form/fields/FieldPreparedContent.vue';
import Panel from '@/components/Panel/Panel.vue';
import PanelSection from '@/components/Panel/PanelSection.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {getLanguageName} from '@/utils/languages';
import {getLetterLocales, getLetterText} from '@/utils/letter';
import ComposerTemplates from './ComposerTemplates.vue';
import ComposerTextField from './ComposerTextField.vue';

const props = defineProps({
	/** Unique on the page */
	id: {type: String, default: 'composer'},
	/** What the email can begin with and what can be inserted, see utils/letter.js */
	letter: {type: Object, required: true},
	/** To whom it can go, `[{id, name}]` */
	recipients: {type: Array, required: true},
	/** Can some of them be left out? */
	canChangeRecipients: {type: Boolean, default: false},
	/** Can it go to other addresses, too? */
	canAddCopies: {type: Boolean, default: true},
	/** Offer all templates of the journal */
	canSearchTemplates: {type: Boolean, default: false},
	/** From where files can be attached, see useAttachments(). With none there is no button. */
	attachmentSources: {type: Array, default: () => []},
	/** Messages by the names of the fields, e.g. `{subject: ['…']}` */
	errors: {type: Object, default: () => ({})},
});

/** The email, see createMessage() */
const message = defineModel('message', {type: Object, required: true});

const {t} = useLocalize();
const {openDialog} = useModal();

const withColon = (label) => t('semicolon', {label}).trim();

function change(changes) {
	message.value = {...message.value, ...changes};
}

const recipientOptions = computed(() =>
	props.recipients.map(({id, name}) => ({value: id, label: name})),
);
const selectedRecipients = computed(() =>
	recipientOptions.value.filter(({value}) =>
		message.value.recipientIds.includes(value),
	),
);
function changeRecipients(name, prop, value) {
	if (prop === 'value') {
		change({recipientIds: value});
	}
}

const hasCopies = ref(!!(message.value.cc || message.value.bcc));
const textFields = computed(() => [
	...(hasCopies.value
		? [
				{name: 'cc', label: withColon(t('email.cc'))},
				{name: 'bcc', label: withColon(t('email.bcc'))},
			]
		: []),
	{name: 'subject', label: withColon(t('email.subject'))},
]);

const preparedContent = computed(() => {
	const values = props.letter.variables[message.value.locale] ?? {};

	return props.letter.placeholders.map(({name, description}) => ({
		key: name,
		description,
		// What is not known yet stays a placeholder until the email is sent.
		value: values[name] ?? '{$' + name + '}',
	}));
});

/** Texts of other emails can be chosen, too, which `letter` does not have. */
function loadTemplate(template, locale = message.value.locale) {
	const {variables} = props.letter;
	change({
		locale,
		...getLetterText({templates: [template], variables}, template.key, locale),
	});
}

const otherLocales = computed(() =>
	getLetterLocales(props.letter).filter(
		(locale) => locale !== message.value.locale,
	),
);
function confirmSwitch(locale) {
	const name = getLanguageName(locale);

	openDialog({
		title: t('common.switchToNamedItem', {name}),
		message: t('email.confirmSwitchLocale', {localeName: name}),
		modalStyle: 'primary',
		actions: [
			{
				label: t('common.switchToNamedItem', {name}),
				isPrimary: true,
				callback: (close) => {
					loadTemplate(props.letter.templates[0], locale);
					close();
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

const {removeAttachment, addAttachButton} = useAttachments(
	props.attachmentSources,
	computed({
		get: () => message.value.attachments,
		set: (attachments) => change({attachments}),
	}),
);
const toolbar = computed(
	() =>
		'bold italic superscript subscript | link' +
		(props.attachmentSources.length ? ' | pkpAttachFiles' : ''),
);
</script>

<style lang="less">
@import '../../styles/_import';

.composer__message {
	position: relative;
	flex: 1;
}

.composer__templates__heading {
	font-weight: @bold;
}

.composer__templates__list {
	margin: 0.25rem 0 0;
	padding: 0;
	list-style: none;
}

.composer__templates__search {
	margin-top: 0.5rem;
}

.composer__template {
	width: 100%;
	margin-top: 0.5rem;
	padding: 1rem;
	background: @bg-very-light;
	text-align: inherit;
	border: @bg-border-light;
	border-radius: @radius;
	box-shadow: 0 1px 0 @bg-border-color-light;
	cursor: pointer;

	&:hover,
	&:focus {
		border-color: @primary;
		background: @lift;
		outline: 0;
	}
}

.composer__template__body {
	margin-top: 0.5rem;
	line-height: 1.5em;
}

.composer__templates__searching {
	margin-top: 0.5rem;
}

.composer__locales {
	margin-top: 2rem;
}

.composer__recipients {
	display: flex;
	align-items: center;

	.pkpAutosuggest__control {
		margin-top: 0;
	}
}

.composer__recipients__wrapper {
	position: relative;
}

.composer__text {
	margin-top: 0.5rem;
	display: flex;
	height: 2.5rem;
	background-color: @lift;
	font-size: @font-sml;
	line-height: 2.5rem;
	border: @bg-border;
	border-radius: 2px;
	padding: 0 0.25rem;

	&:hover {
		border-color: @shade;
	}

	label {
		margin: 0 0.25rem;
		font-weight: @bold;
	}

	input {
		margin: 0 0.25rem;
		width: 100%;
		border: none;
		padding-top: 0.15rem; // Vertically center text with label

		&:focus {
			border: none;
			outline: none;
		}
	}
}

.composer__text:focus-within {
	border-color: @primary;
	box-shadow: inset 3px 0 0 @primary;
	outline: 0;
}

.composer__body {
	margin-top: 0.5rem;

	.pkpFormFieldLabel {
		// use tailwind class which works better with rtl
		@apply sr-only;
	}
}
</style>
