# TODO

## Client feedback (November 2026)

Branch: `feature/project-keywords-contact-emails`

### Projekte

- [x] **1. Several statuses per project.** The client wants "Projekt" assigned to every project, alongside "in Bearbeitung" or "realisiert".
	- Dashboard: statuses are now checkboxes, like categories (`useProjectSettings.js`, `web/SettingsPage.vue`). The backend and website filter already supported several.
	- [ ] Ask the client: should "Projekt" stay in the public filter? Once every project has it, filtering by it shows all projects. Kept for now.
- [x] **2. Free keywords above the Stammdaten.** Five terms per project, no fixed label.
	- `projects.keywords` (JSON), `PATCH projects/{uuid}/keywords`, suggestions via `GET projects/keywords`.
	- Dashboard: "Schlagworte" section on the Stammdaten page, with autocomplete from existing keywords.
	- Website: shown at the top of the project info box, one per line.
- [x] **3. Filter or sort projects by publiziert / nicht publiziert.**
	- Dashboard project list: funnel icon in the publish column opens a lightbox with Alle Arbeiten / Publiziert / Nicht publiziert. The funnel turns black while a filter is active; the choice is remembered per browser.

### Team

- [x] **4. Sort team members alphabetically by first name.**
	- Website team page (`app/Livewire/Team.php`): sorted by `firstname`, then `name`.
	- The dashboard list already has a sortable "Vorname" column, so nothing changed there.

### Kontakt

- [x] **5. More email addresses per contact.** For the applications and press addresses.
	- `contacts.additional_emails` (JSON list of addresses, no labels).
	- Dashboard: repeatable email fields with "Weitere E-Mail hinzufügen".
	- Website: listed under the main email as mailto links.

### Berechtigungen

- [ ] **6. Finer permissions.** Authors have accidentally changed published projects, but they should keep the freedom to edit.
	- Proposed instead of a hard lock (sent to the client, waiting for their answer):
		- [ ] Warning banner on every edit page of a published project: "Dieses Projekt ist publiziert – Änderungen sind sofort online sichtbar." (~2–3 h)
		- [ ] Change history per project, with undo for admins, built on the activity log. Undo for text fields, title, masterdata, categories and statuses; blocks and slider changes shown only. (~1–1.5 days)
	- Later, only if still needed: drafts with an approval step (5+ days).

### Deploy

- [ ] Run the migrations `add_keywords_to_projects_table` and `add_additional_emails_to_contacts_table`.
