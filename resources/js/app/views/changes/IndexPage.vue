<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import projectChangesApi from '@/api/projectChanges'
import projectsApi from '@/api/projects'
import { usePageLoader } from '@/composables/usePageLoader'
import { groupChanges, dayLabel } from '@/views/changes/groupChanges'
import PageTitle from '@/components/ui/PageTitle.vue'
import CollapsibleHeader from '@/components/ui/CollapsibleHeader.vue'
import Grid from '@/components/ui/grid/Grid.vue'
import Span from '@/components/ui/grid/Span.vue'
import Button from '@/components/ui/form/Button.vue'
import BackButton from '@/components/ui/BackButton.vue'
import Funnel from '@/components/icons/Funnel.vue'
import ChangeGroup from '@/views/changes/components/ChangeGroup.vue'
import ChangesFilterLightbox from '@/views/changes/components/ChangesFilterLightbox.vue'

const STORAGE_KEY = 'changes:scope'

const route = useRoute()
const router = useRouter()
const { load } = usePageLoader()

const entries = ref([])
const next = ref(null)
const loadingMore = ref(false)
const people = ref([])
const causer = ref('')
const scope = ref(loadScope())
const filterLightbox = ref(null)
const project = ref(null)
const openDays = ref(new Set())

const projectFilter = computed(() => route.query.arbeit ?? null)

const activeFilterLabel = computed(() => {
	const parts = []
	if (!projectFilter.value && scope.value === 'published') parts.push('Nur publizierte Arbeiten')
	if (causer.value) parts.push(people.value.find(p => String(p.id) === causer.value)?.name)
	return parts.filter(Boolean).join(', ')
})

const days = computed(() => {
	const result = []
	for (const group of groupChanges(entries.value)) {
		const label = dayLabel(group.to)
		const last = result[result.length - 1]
		if (last?.label === label) {
			last.groups.push(group)
		} else {
			result.push({ label, groups: [group] })
		}
	}
	return result
})

function loadScope() {
	try {
		return localStorage.getItem(STORAGE_KEY) === 'all' ? 'all' : 'published'
	} catch {
		return 'published'
	}
}

function params(before = null) {
	return {
		before: before || undefined,
		project: projectFilter.value || undefined,
		causer: causer.value || undefined,
		published: !projectFilter.value && scope.value === 'published' ? 1 : undefined,
	}
}

async function fetch() {
	const { data } = await projectChangesApi.index(params())
	entries.value = data.data
	next.value = data.next
}

async function fetchProject() {
	project.value = null
	if (!projectFilter.value) return
	const { data } = await projectsApi.show(projectFilter.value)
	project.value = data.data
}

async function fetchPeople() {
	const { data } = await projectChangesApi.people()
	people.value = data.data
}

async function loadMore() {
	if (!next.value || loadingMore.value) return
	loadingMore.value = true
	try {
		const { data } = await projectChangesApi.index(params(next.value))
		entries.value = [...entries.value, ...data.data]
		next.value = data.next
	} finally {
		loadingMore.value = false
	}
}

function toggleDay(label) {
	const next = new Set(openDays.value)
	next.has(label) ? next.delete(label) : next.add(label)
	openDays.value = next
}

function goBack() {
	router.push({ name: 'projects.show', params: { id: projectFilter.value } })
}

watch(scope, (value) => {
	try {
		localStorage.setItem(STORAGE_KEY, value)
	} catch {}
})

watch([scope, causer], () => load(fetch))
watch(projectFilter, () => load(() => Promise.all([fetch(), fetchProject()])))

load(() => Promise.all([fetch(), fetchPeople(), fetchProject()]))
</script>

<template>

	<Grid class="mb-20">
		<Span v-if="projectFilter" class="col-span-1 flex items-center justify-center">
			<BackButton @click="goBack" />
		</Span>
		<Span class="col-span-8" :class="{ 'col-start-2': !projectFilter }">
			<PageTitle>
				<template v-if="projectFilter">Änderungen: {{ project?.full_title }}</template>
				<template v-else>Änderungen</template>
			</PageTitle>
		</Span>
	</Grid>

	<Grid class="mb-20">
		<Span class="col-span-8 col-start-2 flex">
			<button
				type="button"
				class="flex items-center gap-x-8 text-md cursor-pointer hover:text-navy"
				@click="filterLightbox.open()">
				<Funnel class="w-12 h-12" />
				<span v-if="!activeFilterLabel">Filter</span>
				<span v-else class="font-semibold">Filter: {{ activeFilterLabel }}</span>
			</button>
		</Span>
	</Grid>

	<Grid v-for="day in days" :key="day.label" class="mb-20">
		<Span class="col-span-8 col-start-2">
			<CollapsibleHeader
				:title="day.label"
				:collapsed="!openDays.has(day.label)"
				@toggle="toggleDay(day.label)" />
		</Span>
		<Span v-for="group in day.groups" v-show="openDays.has(day.label)" :key="group.key" class="col-span-8 col-start-2">
			<ChangeGroup :group="group" :show-project="!projectFilter" />
		</Span>
	</Grid>

	<Grid v-if="!entries.length && !next" class="mb-20">
		<Span class="col-span-8 col-start-2 text-md">
			Keine Änderungen gefunden.
		</Span>
	</Grid>

	<Grid v-if="next" class="mb-40">
		<Span class="col-span-8 col-start-2">
			<Button type="button" class="px-20" :disabled="loadingMore" @click="loadMore">
				Ältere Änderungen laden
			</Button>
		</Span>
	</Grid>

	<ChangesFilterLightbox
		ref="filterLightbox"
		v-model:scope="scope"
		v-model:causer="causer"
		:people="people"
		:show-scope="!projectFilter" />

</template>
