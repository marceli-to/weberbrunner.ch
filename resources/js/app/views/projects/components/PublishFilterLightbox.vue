<script setup>
import { useLightbox } from '@/composables/useLightbox'
import Lightbox from '@/components/ui/lightbox/Lightbox.vue'
import Radio from '@/components/ui/form/Radio.vue'

defineProps({
	modelValue: { type: String, required: true },
	options: { type: Array, required: true },
})

const emit = defineEmits(['update:modelValue'])

const { show, open, close } = useLightbox()

function select(value) {
	emit('update:modelValue', value)
	close()
}

defineExpose({ open })
</script>

<template>
	<Lightbox :open="show" title="Arbeiten filtern" span="col-start-6 col-span-2" close-on-backdrop @close="close">
		<div class="px-20 flex flex-col gap-y-10">
			<Radio
				v-for="option in options"
				:key="option.value"
				:model-value="modelValue"
				:value="option.value"
				:label="option.label"
				name="publish-filter"
				@update:model-value="select" />
		</div>
	</Lightbox>
</template>
