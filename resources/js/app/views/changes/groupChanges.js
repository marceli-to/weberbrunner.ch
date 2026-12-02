const GAP_MINUTES = 30

export function groupChanges(entries) {
	const groups = []

	for (const entry of entries) {
		const last = groups[groups.length - 1]
		const time = new Date(entry.created_at)

		if (
			last
			&& last.project?.uuid === entry.project?.uuid
			&& last.causer?.id === entry.causer?.id
			&& last.from - time <= GAP_MINUTES * 60 * 1000
		) {
			last.entries.push(entry)
			last.from = time
			continue
		}

		groups.push({
			key: entry.id,
			project: entry.project,
			causer: entry.causer,
			to: time,
			from: time,
			entries: [entry],
		})
	}

	return groups.map(group => ({ ...group, lines: mergeLines(group.entries) }))
}

function mergeLines(entries) {
	const merged = []
	const byKey = new Map()

	for (const entry of [...entries].reverse()) {
		for (const line of entry.lines) {
			const key = `${line.kind}|${line.label}|${line.context ?? ''}`
			const existing = byKey.get(key)

			if (!existing) {
				const copy = line.kind === 'event'
					? { ...line, values: line.value ? [line.value] : [] }
					: { ...line }
				byKey.set(key, copy)
				merged.push(copy)
				continue
			}

			if (line.kind === 'event') {
				if (line.value && !existing.values.includes(line.value)) existing.values.push(line.value)
				continue
			}

			existing.new = line.new
		}
	}

	return merged.filter(line => line.kind === 'event' || line.old !== line.new)
}

export function stripHtml(value) {
	if (!value) return ''
	const div = document.createElement('div')
	div.innerHTML = value
	return (div.textContent ?? '').replace(/\s+/g, ' ').trim()
}

export function dayLabel(date) {
	const today = new Date()
	const yesterday = new Date()
	yesterday.setDate(today.getDate() - 1)

	if (date.toDateString() === today.toDateString()) return 'Heute'
	if (date.toDateString() === yesterday.toDateString()) return 'Gestern'

	return date.toLocaleDateString('de-CH', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
}

export function timeLabel(date) {
	return date.toLocaleTimeString('de-CH', { hour: '2-digit', minute: '2-digit' })
}
