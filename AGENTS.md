# PROJECT STANDARDS & AGENT RULES — GEGOK12 MULTI-SCHOOL LMS

## 1. Stack & Environment
- **Backend**: Laravel 12 monolith (GegoK12 fork), **PHP 8.2+** (`composer.json` platform `8.2.28`), shared-hosting friendly (no Redis/Supervisor/Node runtime required).
- **Frontend**: Blade + Tailwind CSS (CDN) + vanilla JS, white-label CSS vars (`--school-primary`, `--school-secondary`).
- **Database**: Single DB with `school_id` multi-tenancy (SQLite local `database/database.sqlite`, MySQL production).
- **Language**: Default **Indonesian (`id`)**, toggleable to English (`en`). Always respond to user in **Bahasa Indonesia** (technical identifiers in English).
- **Demo Front**: Multi-tenant logic stays intact in backend, but UI presents cleanly as 1 school (`SCHOOL_NAME` / `SCHOOL_PORTAL_TITLE` in `.env`, no public school switcher, no superadmin demo button).
- **Local DB Safety**: **NEVER** run `migrate:fresh` on local DB unless explicitly asked (preserves user's manual test data). Use `php artisan migrate --force` for additive migrations only.

## 2. Security & Multi-Tenancy (Mandatory)
- Never trust `school_id` from request input; always scope via `TenantContext`.
- **Teacher** access is strictly limited to assigned `Teacherlink` (class + subject); unauthorized access returns `403`.
- **Branding & Master Data** are Admin/SuperAdmin only (Teachers get `403`).
- Private files (materials, logos, exam images) must be stored under `schools/{school_id}/...` and served through authorized controllers.

## 3. UI/UX Standards (Apply Globally Across ALL Roles)
- **Full-Width + Modal Pattern**: NEVER use cramped split 2-column (form left + table right) layouts for CRUD pages. All lists/tables must be **100% full-width**; Create/Edit/Import forms open in **Modal popups** (`Esc` to close, auto-open on validation errors or `edit_id`).
- **Table Controls**: Every data table must include **Pagination (`paginate(15/12)->withQueryString()`)**, **Search**, **Relevant Filters** (class, gender, status, etc.), and **Per-Page selector** where appropriate. Exception: **Buku Nilai (Excel)** stays unpaginated per class so teachers grade 1 full class at once.
- **Visual System**: Clean modern SaaS look (Lucide-style inline SVG icons, glassmorphic sticky topbar, responsive mobile slide-over sidebar, minimal emojis).
- **Terminology**: Use **"Kelas"** (never "Rombel"). Keep labels clear for Indonesian SMA/SMK users.
- **Consistency Rule**: When updating a UI pattern on one page (e.g. Admin), immediately apply the same pattern to equivalent pages (e.g. Teacher) in the same turn.

## 4. Domain & Edge-Case Rules
- **Master Data Biodata**: Reuse `users` (`mobile_no`, `registration_number`, `status`) & `userprofiles` (`gender`, `birth_place`, `date_of_birth`, `EMIS_number` as NISN, `parent_name`, `alternate_no` as parent phone, `address`). Always validate duplicate email & per-school NIS/NIP and generate unique usernames for twin names.
- **Teacher Context**: Respect navbar `Kelas Aktif` switcher (`teacher_active_assignment` session) across Dashboard & Panel Guru.
- **Dashboards**: Always group key metrics **per class** (student count, class average, pass rate ≥ 75) in addition to totals; Teacher dashboard highlights pending students, top 5, grade distribution, and remedial (< 75).
- **CBT & Essay**:
  - `practice` defaults to `max_attempts = 3`; `tryout`, `quiz`, `uts`, `uas` default to `max_attempts = 1`.
  - Essay questions are **never** auto-marked wrong: show `Menunggu Koreksi` (preliminary score) and do not write to `student_grades` until the teacher grades and finalizes.
  - Teacher exam results default to **1 row per student (latest attempt)** with `Perlu Koreksi` filter and collapsible essay grading + quick-score buttons (`0% / 25% / 50% / 75% / 100%`).

## 5. Token-Efficiency & Delivery Discipline
- Be concise; skip theory and fluff.
- Batch independent file reads, searches, and edits in parallel.
- Do not re-read unchanged files or dump large files when targeted line ranges suffice.
- Lock edge-cases upfront before coding multi-file features.
- Always run `php artisan test tests/Feature/MultiTenancy/PortalLmsAndTenantIsolationTest.php` after edits and report exact pass/fail results.
- Never commit or push unless explicitly requested.
