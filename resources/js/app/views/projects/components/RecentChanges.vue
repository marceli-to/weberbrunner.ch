<script setup>
import { ref, computed, watch } from 'vue'
import projectChangesApi from '@/api/projectChanges'
import { groupChanges, timeLabel } from '@/views/changes/groupChanges'
import Card from '@/components/ui/Card.vue'
import Grid from '@/components/ui/grid/Grid.vue'
import Span from '@/components/ui/grid/Span.vue'
import Arrow from '@/components/icons/Arrow.vue'

const LIMIT = 5

const props = defineProps({
	project: { type: Object, required: true },
})

const entries = ref([])
const groups = computed(() => groupChanges(entries.value).slice(0, LIMIT))

function when(group) {
	return `${group.to.toLocaleDateString('de-CH', { day: '2-digit', month: '2-digit', year: 'numeric' })}, ${timeLabel(group.to)}`
}

function summary(group) {
	return group.lines
		.map(line => line.kind === 'event' && line.values.length > 1 ? `${line.label} (${line.values.length})` : line.label)
		.join(', ')
}

async function fetch() {
	const { data } = await projectChangesApi.index({ project: props.project.uuid })
	entries.value = data.data
}

watch(() => props.project.uuid, fetch, { immediate: true })
</script>

<template>
	<Card header>
		<Grid :cols="6">
			<Span class="col-span-2 font-semibold text-md min-h-50 flex items-center border-b-thin">
				Letzte Änderungen
			</Span>
			<Span class="col-span-4 min-h-50 flex items-center justify-end border-b-thin">
				<RouterLink
					:to="{ name: 'changes.index', query: { arbeit: project.uuid } }"
					class="flex items-center gap-x-8 text-md hover:text-navy">
					Alle anzeigen
					<Arrow variant="right" class="w-15 h-12" />
				</RouterLink>
			</Span>
		</Grid>
		<Grid v-for="group in groups" :key="group.key" :cols="6" class="min-h-30 text-md">
			<Span class="col-span-2 font-semibold border-b-thin border-b-gray flex items-center py-4">
				{{ when(group) }}
			</Span>
			<Span class="col-span-4 border-b-thin border-b-gray flex items-center gap-x-10 py-4 min-w-0">
				<span class="shrink-0">{{ group.causer?.name ?? 'Unbekannt' }}:</span>
				<span class="truncate">{{ summary(group) }}</span>
			</Span>
		</Grid>
		<Grid v-if="!groups.length" :cols="6" class="min-h-30 text-md">
			<Span class="col-span-6 border-b-thin border-b-gray flex items-center">
				Noch keine Änderungen erfasst.
			</Span>
		</Grid>
	</Card>
</template>
