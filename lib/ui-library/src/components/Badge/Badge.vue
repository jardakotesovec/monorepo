<template>
	<button v-if="isButton" :class="classes">
		<div class="flex items-center gap-x-2">
			<Icon v-if="icon" class="h-5 w-5" :icon="icon" />
			<slot />
			<span v-if="label" class="-screenReader">{{ label }}</span>
		</div>
	</button>
	<span v-else :class="classes">
		<div class="flex items-center justify-center">
			<Icon v-if="icon" class="me-2 h-5 w-5" :icon="icon" />
			<slot />
			<span v-if="label" class="-screenReader">{{ label }}</span>
		</div>
	</span>
</template>

<script setup>
import {computed} from 'vue';
import Icon from '@/components/Icon/Icon.vue';

const props = defineProps({
	/** For those who do not see the color or the icon */
	label: {type: String, default: ''},
	/** Stands out from the badges beside it */
	isPrimary: Boolean,
	/** Something is complete. */
	isSuccess: Boolean,
	/** Something needs attention. */
	isWarnable: Boolean,
	/** Can be clicked, with the event `click` */
	isButton: Boolean,
	/** Stands before the text */
	icon: {type: String, default: null},
	/** Instead of `isPrimary`, `isSuccess` and `isWarnable`, for more colors */
	colorVariant: {
		type: String,
		default: null,
		validator: (variant) => variant in COLORS,
	},
	/** `compact` is for a badge with a `colorVariant`. */
	sizeVariant: {
		type: String,
		default: 'default',
		validator: (variant) => variant in SIZES,
	},
	/** A small dot before the text */
	hasDot: Boolean,
	/** The dot has the color of the stage: `submission`, `review`, `copyediting` or `production`. */
	stage: {type: String, default: null},
});

const classes = computed(() =>
	props.colorVariant
		? [
				'inline-block rounded-[1.2em] border',
				SIZES[props.sizeVariant],
				COLORS[props.colorVariant],
			]
		: {
				pkpBadge: true,
				'pkpBadge--button': props.isButton,
				'pkpBadge--isPrimary': props.isPrimary,
				'pkpBadge--isSuccess': props.isSuccess,
				'pkpBadge--isWarnable': props.isWarnable,
				'pkpBadge--dot': props.hasDot || props.stage,
				[`pkpBadge--${props.stage}`]: props.stage,
			},
);
</script>

<script>
const SIZES = {
	default: 'text-base-normal py-1 px-3',
	compact: 'text-sm-normal py-[0.18rem] px-2',
};

const COLORS = {
	default: 'text-default border-light',
	'default-on-dark': 'text-on-dark border-light',
	primary: 'border-primary text-primary bg-secondary',
	attention: 'border-dark text-attention bg-secondary',
	'primary-bg': 'bg-primary text-on-dark border-primary',
	'success-bg': 'bg-success text-on-dark border-success',
	'attention-bg': 'bg-attention text-on-dark border-attention',
	'negative-bg': 'bg-negative text-on-dark border-negative',
	'stage-in-review-bg':
		'bg-stage-in-review text-on-dark border-stage-in-review',
};
</script>

<style lang="less">
@import '../../styles/_import';

.pkpBadge {
	display: inline-block;
	padding: 0.25em 1em;
	font-size: @font-tiny;
	font-weight: @normal;
	line-height: 1.5em;
	border: 1px solid @bg-border-color-light;
	border-radius: 1.2em;
	color: @text;
}

.pkpBadge--isPrimary {
	border-color: @primary;
	background-color: @primary;
	color: #fff;

	&:before {
		border-color: #fff;
	}

	&.pkpBadge--button {
		&:hover,
		&:focus {
			background: transparent;
			border-color: @primary;
			color: @primary;

			&:before {
				border-color: @primary;
			}
		}
	}
}

.pkpBadge--isSuccess {
	border-color: @yes;
	background-color: @yes;
	color: #fff;

	&:before {
		border-color: #fff;
	}

	&.pkpBadge--button {
		&:hover,
		&:focus {
			background: transparent;
			border-color: @yes;
			color: @yes;

			&:before {
				border-color: @yes;
			}
		}
	}
}

.pkpBadge--isWarnable {
	border-color: @no;
	background-color: @no;
	color: #fff;

	&:before {
		border-color: #fff;
	}

	&.pkpBadge--button {
		&:hover,
		&:focus {
			background: transparent;
			border-color: @no;
			color: @no;

			&:before {
				border-color: @no;
			}
		}
	}
}

.pkpBadge--button {
	background: inherit;
	text-decoration: none;
	cursor: pointer;

	&:hover,
	&:focus {
		background: @primary;
		color: #fff;
		border-color: @primary;
		outline: 0;

		&:before {
			border-color: #fff;
		}
	}
}

.pkpBadge--dot {
	position: relative;
	padding-inline-start: 2em;

	&:before {
		content: '';
		position: absolute;
		top: 50%;
		inset-inline-start: 0.75em;
		transform: translateY(-50%);
		width: 10px;
		height: 10px;
		border: 2px solid;
		border-radius: 50%;
	}
}

.pkpBadge--submission {
	border-color: @submission;

	&:before {
		border-color: @submission;
	}

	&:hover,
	&:focus {
		background: @submission;
		border-color: @submission;

		&:before {
			border-color: #fff;
		}
	}
}

.pkpBadge--review {
	border-color: @review;

	&:before {
		border-color: @review;
	}

	&:hover,
	&:focus {
		background: @review;
		border-color: @review;

		&:before {
			border-color: #fff;
		}
	}
}

.pkpBadge--copyediting {
	border-color: @copyediting;

	&:before {
		border-color: @copyediting;
	}

	&:hover,
	&:focus {
		background: @copyediting;
		border-color: @copyediting;

		&:before {
			border-color: #fff;
		}
	}
}

.pkpBadge--production {
	border-color: @production;

	&:before {
		border-color: @production;
	}

	&:hover,
	&:focus {
		background: @production;
		border-color: @production;

		&:before {
			border-color: #fff;
		}
	}
}
</style>
