<template>
	<div class="p-4 max-sm:p-0 lg:min-w-fit">
		<div class="flex w-full bg-secondary max-sm:flex-col">
			<div class="flex flex-col border-t border-light max-sm:[&_nav>*]:w-full">
				<slot name="menu"></slot>
				<div class="flex-grow border-x border-b border-light bg-tertiary"></div>
			</div>
			<div
				class="flex w-full flex-col border-y border-e border-s border-light max-lg:min-w-0"
			>
				<div
					:class="
						hideHeading
							? 'sr-only'
							: 'border-b border-light p-5 text-3xl-bold uppercase text-heading'
					"
				>
					<slot name="heading"></slot>
				</div>
				<div class="flex-grow">
					<div class="flex h-full max-lg:flex-col">
						<div class="flex-grow border-e border-light max-lg:overflow-x-auto">
							<div
								v-if="
									!hideControls &&
									($slots['publication-controls-left'] ||
										$slots['publication-controls-right'])
								"
								class="flex justify-between gap-4 border-b border-light p-4 max-lg:flex-wrap"
							>
								<div class="">
									<slot name="publication-controls-left"></slot>
								</div>
								<div>
									<slot name="publication-controls-right"></slot>
								</div>
							</div>

							<slot name="primary"></slot>
						</div>
						<div
							v-if="$slots.secondary || $slots.actions"
							class="w-96 border-s border-light max-lg:w-full"
						>
							<div class="border-b border-light"><slot name="actions" /></div>
							<div><slot name="secondary"></slot></div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</template>

<script setup>
defineProps({
	/** Visually hide the heading, keeping it available to assistive technology */
	hideHeading: {type: Boolean, default: false},
	/** Hide the publication controls bar */
	hideControls: {type: Boolean, default: false},
});
</script>
