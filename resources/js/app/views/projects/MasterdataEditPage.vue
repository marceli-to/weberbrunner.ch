<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useProject } from '@/composables/useProject'
import { useCan } from '@/composables/useCan'
import projectMasterdataApi from '@/api/project-masterdata'
import projectsApi from '@/api/projects'
import Grid from '@/components/ui/grid/Grid.vue'
import Span from '@/components/ui/grid/Span.vue'
import PageTitle from '@/components/ui/PageTitle.vue'
import SectionTitle from '@/components/ui/SectionTitle.vue'
import BackButton from '@/components/ui/BackButton.vue'
import ProjectNavBar from '@/views/projects/components/ProjectTabs.vue'
import FormContainer from '@/components/ui/form/FormContainer.vue'
import ActionBar from '@/components/ui/form/ActionBar.vue'
import MasterdataInputRow from '@/components/ui/MasterdataInputRow.vue'
import Input from '@/components/ui/form/Input.vue'

const route = useRoute()
const router = useRouter()

const { project } = useProject()
const { canUpdate } = useCan()

const KEYWORD_SLOTS = 5

const entries = ref([])
const form = ref({})
const keywords = ref(Array(KEYWORD_SLOTS).fill(''))
const keywordSuggestions = ref([])
let keywordsInitialized = false

watch(project, (value) => {
	if (!value || keywordsInitialized) return
	keywordsInitialized = true
	const current = value.keywords || []
	keywords.value = Array.from({ length: KEYWORD_SLOTS }, (_, i) => current[i] ?? '')
}, { immediate: true })

const availableSuggestions = computed(() =>
	keywordSuggestions.value.filter(k => !keywords.value.includes(k))
)

onMounted(async () => {
	const [masterdataRes, keywordsRes] = await Promise.all([
		projectMasterdataApi.all(route.params.id),
		projectsApi.keywords(),
	])
	entries.value = masterdataRes.data.data
	form.value = Object.fromEntries(entries.value.map(e => [e.uuid, e.value ?? '']))
	keywordSuggestions.value = keywordsRes.data.data
})

function goBack() {
	router.push({ name: 'projects.show', params: { id: route.params.id } })
}

async function handleSubmit() {
	const payload = entries.value.map(e => ({ uuid: e.uuid, value: form.value[e.uuid] || null }))
	await Promise.all([
		projectMasterdataApi.updateValues(route.params.id, payload),
		projectsApi.updateKeywords(route.params.id, keywords.value),
	])
	goBack()
}
</script>

<template>

	<!-- NavBar -->
	<Grid v-if="project" class="mb-40">
		<Span class="col-span-8 col-start-2">
			<ProjectNavBar />
		</Span>
	</Grid>

	<!-- Header -->
	<Grid class="mb-20">
		<Span class="col-span-1 flex items-center justify-center">
			<BackButton @click="goBack" />
		</Span>
		<Span class="col-span-8">
			<PageTitle :slug="project?.slug">
				{{ project?.full_title }}
			</PageTitle>
		</Span>
	</Grid>

	<!-- Content -->
	<FormContainer v-if="project" @submit="handleSubmit">
		<Grid class="mb-40">
			<Span class="col-span-8 col-start-2">
				<SectionTitle>Schlagworte</SectionTitle>
				<div class="flex flex-col gap-10 mt-10">
					<Input
						v-for="(keyword, index) in keywords"
						:key="index"
						v-model="keywords[index]"
						list="keyword-suggestions"
						:placeholder="`Schlagwort ${index + 1}`" />
				</div>
				<datalist id="keyword-suggestions">
					<option v-for="suggestion in availableSuggestions" :key="suggestion" :value="suggestion" />
				</datalist>
			</Span>
		</Grid>

		<Grid class="mb-20">
			<Span class="col-span-8 col-start-2">
				<SectionTitle>Stammdaten</SectionTitle>
				<div class="flex flex-col gap-10 mt-10">
					<MasterdataInputRow
						v-for="entry in entries"
						:key="entry.uuid"
						:label="entry.title"
						v-model="form[entry.uuid]" />
				</div>
			</Span>
		</Grid>

		<template v-if="canUpdate">
			<ActionBar @cancel="goBack" />
		</template>
	</FormContainer>

</template>
