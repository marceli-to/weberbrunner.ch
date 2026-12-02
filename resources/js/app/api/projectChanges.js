import api from '@/api/axios'

export default {
	index: (params) => api.get('/project-changes', { params }),
	people: () => api.get('/project-changes/people'),
}
