<script setup>
import { useLightbox } from '@/composables/useLightbox'
import Lightbox from '@/components/ui/lightbox/Lightbox.vue'
import Radio from '@/components/ui/form/Radio.vue'

defineProps({
	scope: { type: String, required: true },
	causer: { type: String, required: true },
	people: { type: Array, required: true },
	showScope: { type: Boolean, default: true },
})

const emit = defineEmits(['update:scope', 'update:causer'])

const { show, open, close } = useLightbox()

defineExpose({ open })
</script>

<template>
	<Lightbox :open="show" title="Änderungen filtern" span="col-start-5 col-span-3" close-on-backdrop @close="close">
		<div class="px-20 flex flex-col gap-y-20">

			<div v-if="showScope" class="flex flex-col gap-y-10">
				<div class="text-md font-semibold border-b-thin pb-10">Arbeiten</div>
				<Radio :model-value="scope" value="published" label="Nur publizierte Arbeiten" name="changes-scope" @update:model-value="emit('update:scope', $event)" />
				<Radio :model-value="scope" value="all" label="Alle Arbeiten" name="changes-scope" @update:model-value="emit('update:scope', $event)" />
			</div>

			<div class="flex flex-col gap-y-10">
				<div class="text-md font-semibold border-b-thin pb-10">Person</div>
				<Radio :model-value="causer" value="" label="Alle Personen" name="changes-causer" @update:model-value="emit('update:causer', $event)" />
				<Radio
					v-for="person in people"
					:key="person.id"
					:model-value="causer"
					:value="String(person.id)"
					:label="person.name"
					name="changes-causer"
					@update:model-value="emit('update:causer', $event)" />
			</div>

		</div>
	</Lightbox>
</template>
