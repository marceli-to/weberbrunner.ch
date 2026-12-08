# TODO

## Client feedback (November 2026)

Branch: `feature/project-keywords-contact-emails`

### Projekte

- [x] **1. Several statuses per project.** The client wants "Projekt" assigned to every project, alongside "in Bearbeitung" or "realisiert".
	- Dashboard: statuses are now checkboxes, like categories (`useProjectSettings.js`, `web/SettingsPage.vue`). The backend and website filter already supported several.
	- [x] "Projekt" stays in the public filter (decided, no change needed).
- [x] **2. Free keywords above the Stammdaten.** Five terms per project, no fixed label.
	- `projects.keywords` (JSON), `PATCH projects/{uuid}/keywords`, suggestions via `GET projects/keywords`.
	- Dashboard: "Schlagworte" section on the Stammdaten page, with autocomplete from existing keywords.
	- Website: shown at the top of the project info box, one per line.
- [x] **3. Filter or sort projects by publiziert / nicht publiziert.**
	- Dashboard project list: "Filter" link above the list opens a lightbox with Alle Arbeiten / Publiziert / Nicht publiziert. An active filter is named in the link ("Filter: Publiziert"); the choice is remembered per browser.
	- Clicking the dot in the publish column header sorts by publish status (empty ring: not sorted, grey: unpublished first, green: published first).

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

- [x] **6. Finer permissions → change history.** Authors have accidentally changed published projects, but they should keep the freedom to edit.
	- Client (2 December 2026): she and Elise would like a "Mitteilungszentrale" to see recent changes and follow the history, because changes were only noticed by chance on the website. Quoted ~1.5–2 days, ~2–3 days with an email summary.
	- [x] Branch `feature/change-history`: "Änderungen" page in the dashboard (admins + editors). Changes are grouped per day (collapsible, closed by default), then by person and project (within 30 minutes), showing what changed (old → new, long texts expandable, all file names listed). "Filter" link with lightbox: only published projects (default, remembered) or all, and person. "Ältere Änderungen laden" pages back.
	- [x] "Letzte Änderungen" card on each project page (last 5 groups, one row each) with a link to the full list filtered to that project.
	- [x] Logging gaps closed: statuses, categories, Stammdaten values and visibility, content blocks, block links. Project `sort_order` changes are no longer logged.
	- [x] `activity_log.project_id` links every entry to its project (backfilled for existing project and image entries).
	- [x] Weekly email summary: `project-changes:send-summary`, Mondays 07:00 (Europe/Zurich), covering the previous Monday–Sunday. Grouped per project (published first), with who changed it and the merged changes. Sends nothing when there were no changes. Recipients in `PROJECT_CHANGES_SUMMARY_TO` (comma-separated). Header with the symbol only (48px, embedded PNG). Each project links to its dashboard page. Long texts only say "geändert". Tested in MailHog and Apple Mail.
	- [x] Recipient confirmed: publikation@wbp-architektur.de.
	- [x] "Zum Projekt" is labelled "Text Zum Projekt" in the history and email. Change rows are top-aligned.
	- [x] Garbled file names (`┬⌐` for `©`, from names read as CP437) are repaired: migration `repair_garbled_media_names` for stored names, `App\Support\FileName::clean()` on upload and in the history.
	- Later, if wanted: undo for admins; the same history for team, jobs, publications.

### Deploy

- [x] Deployed (8 December 2026): migrations run, `PROJECT_CHANGES_SUMMARY_TO` and production mail settings set, scheduler cron running every minute (`/usr/local/php84/bin/php artisan schedule:run`).
- [ ] Check that the first weekly summary arrives at publikation@wbp-architektur.de (Monday 14 December 2026, 07:00). If not, see `storage/logs/laravel.log`.
- [ ] Then send Sophie the summary of the changes (draft on the desktop: `mail-sophie-anpassungen.txt`).

### Later

- Three tests fail and did before these changes: `ProjectBlockTest` and `PublicationBlockTest` "it deletes a block", `ProjectTest` "it creates a project with categories and statuses".
