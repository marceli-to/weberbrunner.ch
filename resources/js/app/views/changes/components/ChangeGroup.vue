<script setup>
import { ref } from 'vue'
import { stripHtml, timeLabel } from '@/views/changes/groupChanges'
import Card from '@/components/ui/Card.vue'
import Grid from '@/components/ui/grid/Grid.vue'
import Span from '@/components/ui/grid/Span.vue'
import Chevron from '@/components/icons/Chevron.vue'

const props = defineProps({
	group: { type: Object, required: true },
	showProject: { type: Boolean, default: true },
})

const open = ref(new Set())

function toggle(index) {
	const next = new Set(open.value)
	next.has(index) ? next.delete(index) : next.add(index)
	open.value = next
}

function timeRange() {
	const from = timeLabel(props.group.from)
	const to = timeLabel(props.group.to)
	const range = from === to ? to : `${from}–${to}`
	if (props.showProject) return range
	return `${props.group.to.toLocaleDateString('de-CH', { day: '2-digit', month: '2-digit', year: 'numeric' })}, ${range}`
}
</script>

<template>
	<Card header>

		<Grid :cols="12">
			<Span class="col-span-8 font-semibold text-md min-h-50 flex items-center border-b-thin min-w-0">
				<template v-if="showProject">
					<RouterLink
						v-if="group.project && !group.project.deleted"
						:to="{ name: 'projects.show', params: { id: group.project.uuid } }"
						class="truncate hover:text-navy">
						{{ group.project.title }}
					</RouterLink>
					<span v-else class="truncate">
						{{ group.project?.title ?? 'Unbekanntes Projekt' }}<template v-if="group.project?.deleted"> (gelöscht)</template>
					</span>
				</template>
				<template v-else>
					{{ group.causer?.name ?? 'Unbekannt' }}
				</template>
			</Span>
			<Span class="col-span-4 text-md min-h-50 flex items-center justify-end gap-x-10 border-b-thin">
				<span>
					<template v-if="showProject">{{ group.causer?.name ?? 'Unbekannt' }}, </template>{{ timeRange() }}
				</span>
				<span
					v-if="showProject && group.project"
					class="rounded-full w-9 h-9 shrink-0"
					:class="group.project.publish ? 'bg-lime' : 'bg-gray/50'"></span>
			</Span>
		</Grid>

		<div v-for="(line, index) in group.lines" :key="index">
			<Grid :cols="12" class="min-h-30 text-md">

				<Span class="col-span-4 font-semibold border-b-thin border-b-gray flex items-center py-4">
					{{ line.label }}<template v-if="line.kind === 'event' && line.values.length > 1"> ({{ line.values.length }})</template>
				</Span>

				<Span class="col-span-8 border-b-thin border-b-gray flex items-center py-4 min-w-0">

					<span v-if="line.kind === 'event'">{{ line.values.join(', ') }}</span>

					<button
						v-else-if="line.long"
						type="button"
						class="w-full flex items-center justify-between cursor-pointer hover:text-navy"
						@click="toggle(index)">
						<span>Geändert</span>
						<Chevron :variant="open.has(index) ? 'up' : 'down'" class="w-10 h-auto" />
					</button>

					<span v-else class="min-w-0">
						<template v-if="line.context">{{ line.context }}: </template>
						<span v-if="line.old" class="opacity-50">{{ stripHtml(line.old) }}</span>
						<template v-if="line.old && line.new"> → </template>
						<span v-if="line.new">{{ stripHtml(line.new) }}</span>
						<template v-if="!line.new"> (entfernt)</template>
					</span>

				</Span>

			</Grid>

			<Grid v-if="line.long && open.has(index)" :cols="12" class="text-md">
				<Span class="col-span-4 col-start-5 border-b-thin border-b-gray py-10">
					<div class="font-semibold mb-4">Vorher</div>
					<p class="opacity-50">{{ stripHtml(line.old) || '–' }}</p>
				</Span>
				<Span class="col-span-4 border-b-thin border-b-gray py-10">
					<div class="font-semibold mb-4">Nachher</div>
					<p>{{ stripHtml(line.new) || '–' }}</p>
				</Span>
			</Grid>
		</div>

	</Card>
</template>
