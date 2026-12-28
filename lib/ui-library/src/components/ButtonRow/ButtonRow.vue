<template>
	<div class="buttonRow">
		<div v-if="$slots.end" class="buttonRow__end">
			<slot name="end" />
		</div>
		<slot />
	</div>
</template>

<style lang="less">
@import '../../styles/_import';

.buttonRow {
	display: flex;
	flex-wrap: wrap;
	row-gap: 0.5rem;
	align-items: center;
	justify-content: flex-end;

	> * + * {
		margin-inline-start: 1rem;
	}
}

.buttonRow__end {
	margin-inline-start: 0;
	margin-inline-end: auto;

	> * + * {
		margin-inline-end: auto;
	}
}
</style>
