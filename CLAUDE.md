# 24 Hour Classroom

Teachers and students sharing lesson plans, homework, study materials, practice
tests, and reports.

npm-workspaces monorepo: a Laravel API, a Stencil SPA, and two shared packages
that keep types aligned between them.

| Path | What |
|---|---|
| `apps/api` | Laravel 12 API + auth pages. Tests: Pest. |
| `apps/camis-api` | The API rebuilt on camis (IR + protected code), not served yet. See its README. |
| `apps/web` | Stencil SPA (web components). Tests: Jest via `stencil test`. |
| `packages/shared` | `@24hc/shared` — types/constants mirrored from PHP enums. |
| `packages/api-client` | `@24hc/api-client` — typed fetch wrapper for the API. |
| `docker/` | Local dev images. |
| `docs/` | Design docs. **Gitignored — local-only, absent from a fresh clone.** |

## Commands

```bash
# Local dev (see README for the docker-compose variants)
docker compose --profile localdb up --build   # bundled MySQL
docker compose up --build                     # bring your own DB

# Web only, no API — fastest loop for UI work. Serves http://localhost:3333
npm run dev -w @24hc/web

# Tests
cd apps/api && php artisan test    # Pest; needs MySQL on 127.0.0.1:3306
npm test                           # api-client + web

# Build everything (shared -> api-client -> web, in order)
npm run build

# Accessibility audit of the built SPA (axe-core, API mocked; ~4 min)
npm run a11y -w @24hc/web
```

`packages/*/dist/` is gitignored but **required** by `apps/web` — run
`npm run build` before `npm run dev -w @24hc/web` on a fresh clone.

## Architecture

**Enums are mirrored PHP <-> TS.** `apps/api/app/Enums/*.php` and
`packages/shared/src/index.ts` must agree; tests assert the mirror in both
directions. Add a case to one, add it to the other.

**Theming.** The site owner picks layout (`rail`, the default: a left side
panel; or `stacked`, a top header), palette
(`noon|evening|slate|afternoon` plus the grade-band looks below), and typeset
(`editorial|modern|storybook|adventure|studio`) at `/admin/site-theme`.

**Looks.** Every palette is also a *look* (`LOOKS` in `@24hc/shared`,
`Palette::band()`/`typeset()`/`label()` in PHP, mirrored by
`TaxonomyMirrorTest`): the palette with the typeset and grade band it was
drawn for. K–2 Crayon Box and Night Sky (Storybook: Andika + Fredoka), 3–5
Field Trip and Coral Reef (Adventure: Lexend + Baloo 2), 6–8 Graph Paper and
Arcade (Studio: Atkinson Hyperlegible Next + Space Grotesk), 9–12 Noon,
Study Hall, Slate, Afternoon, Evening. Fonts are OFL Latin subsets in
`assets/fonts`. A look's palette file may also set a frame and **motif**
(`--frame-background`, `--motif*`: a CSS-gradient pattern painted on
`app-layout`'s `.shell`) and a **panel** (`--panel-*`, `--radius`): the page
sits on a solid panel over the motif, and `theme-files.spec.ts` fails a
motif without a solid panel, because a pattern behind text would undo the
contrast checks. The a11y audit runs Noon, Evening, Crayon and Arcade by
default, each with its look's typeset.

**Your own look.** Anyone picks a look at `/appearance` (`page-appearance`,
in every visitor's menu); choosing repaints at once, so the page is the
preview. A signed-in person's pick is `users.look` (`PUT /api/profile/look`,
`auth` + `active` but not `verified`: it only changes what they see; `null`
follows the site) and comes back on `/api/user`; a guest's stays in the
browser. `theme-store` paints the site theme under **look layers**, strongest
first: `own`, `assigned` (set for the person by someone else), `page` (a
course's look), then the site. `setLooks()` changes layers; `applyTheme()`
still takes the owner's theme and returns it, and `24hc.theme.v1` always
holds what is on screen, so the boot script paints it before load. Own and
assigned are remembered in `24hc.look.v1` and cleared on log out (school
computers are shared).

**Looks set for others** (`App\Support\Looks`). A parent or guardian
(`Role::setsLooksForStudents()`, `LOOK_SETTER_ROLES`) with an accepted
connection to an active student chooses one on `page-student`
(`GET|PUT /api/students/{id}/look`, every refusal one 404;
`users.guardian_look` + `guardian_look_by`, hidden, and it lapses with the
connection). A teacher gives a class a look (`classrooms.look`, the class
settings). `/api/user` sends `assigned_look` (`Looks::assignedFor`: the
guardian's, else the most recently joined class with one whose teacher is
active), the `assigned` layer. A course's look (`courses.look`, course
editor; `CourseView.look`, practice `course.look`) is the `page` layer on
`page-course` and `page-course-practice` only. Seeded courses start in their
band's look (`Looks::forGrade`: K–2 Crayon Box, 3–5 Field Trip, 6–8 Graph
Paper) when the course row is created; a re-run keeps the owner's choice.
Nobody can lock a look: the learner's own pick always wins. Choices use
`look-select`. Stored in a single-row `site_settings` table beside the
site name, tagline, registration switch and announcement banner (edited at
`/admin/site`, which also holds the per-teacher material file cap — kept out
of the public config), all served as one config by `GET /api/site` (throttle-only —
no `auth`, no `active`). The SPA caches the theme under `24hc.theme.v1` (read
by the inline boot script) and the whole config under `24hc.site.v1`;
`applyTheme` is the only writer of the first. The SPA applies it via
`data-palette`/`data-typeset` on `<html>`, an inline pre-paint boot script in
`index.html`, and one `app-layout` component switched by a reflected prop. In
`rail`, `app-header` (orientation `vertical`) is the side panel: icons from
`services/nav-icons.tsx`, collapsible to icons on wide screens (reflected
`collapsed`, remembered per browser under `24hc.nav.collapsed.v1`). Both
orientations render the same markup; at or below the 767px breakpoint either
one becomes a slim top bar plus drawer (reflected `open`). The breakpoint
literal lives in `app-layout.css`, `app-header.css`, `app.css` (narrow-screen
form controls fill their line) and `app-header.tsx`; `breakpoint.spec.ts`
asserts every `max-width` query under `src/` agrees.

**Logo.** The chalkboard mark (the owner's pick, 2026-12-16) is one drawing
in fixed colours, the same in every look: `apps/web/src/assets/icons/`
(`favicon.svg`, also the header's `.mark` image; `favicon.ico`, copied to the
host's root too; touch and manifest icons) and, on the API host,
`public/favicon.*`, `AppLogoIcon` and the share card's footer
(`resources/images/share-card-mark.png`, the favicon at 72 px, plus the
static `share-card.png`). Change them together.

**Shadow DOM.** Components use `shadow: true`. `app.css` is delivered twice —
linked from `index.html` (so `:root`/`body`/`@font-face` work) and adopted into
every shadow root by Stencil (so element and class rules reach components).
`app-layout` lives inside `app-root`'s shadow root, so a top-level
`document.querySelector('app-layout')` finds nothing — pierce `.shadowRoot`.

**Server-rendered heads (link previews).** The SPA host's `.htaccess` sends
every page that isn't a file to `index.php` (`apps/web/src/server/`, copied
into `www/` by Stencil), which asks `GET /api/page-head?path=` and splices the
returned `<title>`/description/canonical/Open Graph/JSON-LD into `index.html`;
any failure serves `index.html` unchanged. The API side is
`App\Support\PageHead`, always the guest view (a private page gets the site
head and `noindex`), and it mirrors `services/page-meta.ts`, which takes the
same tags over after load: change the two together. `page-head` has its own
named limiter because every call comes from the web host's one IP. The web
host therefore needs PHP (7.4+) enabled.

Each head's `og:image` is a **share card**: `GET /api/page-image?path=`
(`PageImageController`, own `page-image` limiter) draws a 1200×630 PNG with
GD/FreeType (`App\Support\ShareCard`) from `PageHead::card()`: kicker, title,
one detail line, then the chalkboard mark and site name. A page a guest can't open, or any path PageHead
doesn't describe, gets the site's own card, so an image never says more than
the head. The image URL carries `v=` (`PageHead::cardHash`), so it changes
whenever the card does (bots cache images by URL); the client mirror omits it.
One cache entry per page holds the PNG and that hash, redrawn in place (bump
`ShareCard::VERSION` when the drawing changes). The fonts in
`resources/fonts` are Latin-only static instances of the SPA's variable
Literata and Manrope (OFL), because FreeType draws a variable font only at its
default weight; GD draws a missing glyph as nothing, so a title outside
`fonts/coverage.php` gets the site card and such a detail line is dropped. Without GD the route redirects to `apps/web/src/assets/share-card.png`,
the same site card, which `index.html`'s static link-preview defaults also name
(`index.php` drops those defaults when it splices and otherwise makes the image
absolute on the request's own origin). The OG image URL is built on `APP_URL`
server-side and `Env.apiBaseUrl` client-side.

## Home page and site pages (SEO)

A guest's home page (`page-home`) opens with a descriptive `<h1>` (the
site name is a kicker above it), then **"Who's visiting?"**
(`services/visitor-store.ts`): teacher or tutor, student (then a grade
band K–2, 3–5, 6–8, 9–12), parent or guardian, just looking (`VisitorType`,
mirrored in `@24hc/shared` `VISITOR_TYPES`). The answer lives in
`24hc.visitor.v1` in the browser only (cleared on log out) and the API gets
one anonymous daily count (`POST /api/analytics/visitor`, `Metrics::VISITOR`,
same rules as page views; "Who's visiting" on `/admin/analytics`). A K–8
student's answer brings their band's look through theme-store's weakest
layer, `visitor` (own > assigned > page > visitor > site; guests only), and
the page rearranges: their grade's courses first, fewer words and no sign-up
buttons for K–8, an `audience-guide` for teachers and parents. Nothing about
a child is asked beyond the band. Course lists come from one unpaginated
`GET /api/library/catalog` (`CourseCatalogController`, guest rule, canonical
paths) through `course-catalog` and `services/catalog-store.ts`.

The site's own pages are `/about` (`page-about`, AboutPage JSON-LD),
`/for-teachers|students|parents` (`page-audience`), `/privacy` and `/terms`
(`page-legal`; every sentence describes current behaviour: change the words
and the date when behaviour changes). They are linked from `app-footer`,
listed in the sitemap and asked for by `page-head.lib.php`. Their titles,
descriptions and share-card kickers, with every listing's, live in
`services/site-pages.ts` `LISTINGS` and `PageHead::LISTINGS`, word for word
(`HomePageTest` compares them); `/` also carries WebSite + Organization
JSON-LD. `/admin/site` holds an optional public **contact email**
(`site_settings.contact_email`, `contact.email` in `/api/site`), shown on
About, Privacy and Terms; set it before relying on those pages.

## Styling contract (`apps/web`)

Enforced by specs in `src/global/`. These fail CI, not review:

- **No literal colour or font outside** `tokens.css`, `palettes/`, `typesets/`.
  Use `var(--…)`. The whitelist spec scans every colour-bearing property,
  including `border-*` longhands.
- Control borders use `--color-ink-muted`, never `--color-line` (WCAG 1.4.11
  wants 3:1; `--color-line` is ~1.3:1 by design).
- **No `:visited` rule. No `!important`.**
- Any `@Prop` a stylesheet keys on must be `reflect: true`.
- Palette/typeset selectors must be exactly `:root[data-palette='<name>']` /
  `:root[data-typeset='<name>']`; contrast >= 4.5 on both surfaces is recomputed
  from the files.
- `theme-store` has no module-scope side effects; `applyTheme` always writes
  both attributes.
- **Accessibility** (`apps/web/a11y/`, CI job `a11y`): axe-core, WCAG 2.1 A/AA
  plus best practice, over 37 pages as guest, student and teacher, light and
  dark palette, both layouts, desktop and phone width, through every shadow
  root; the API is mocked by `a11y/fixtures.cjs` (extend it when a page needs
  a new endpoint). Any violation fails, bar the skip link's `region`. Every
  input needs a label (`aria-label` when the prompt is the visible label).
  `app-layout` owns the skip link and `focusMain()`, which `app-root` calls
  after each in-app navigation so focus lands on the new page.
- Page layout lives in each component's CSS. Keep `app.css` to base styles and
  shared variants — every rule in it is evaluated inside every shadow root.

## Admin accounts

**Nothing in the application can create an admin.** All four role-accepting
entry points allowlist `Role::selfAssignable()` (teacher, student, tutor,
assistant, guardian) — SPA registration, web registration, OAuth completion,
*and the admin UI's own role editor*. That is
deliberate: a stolen admin session cannot mint persistent admins. It also means
provisioning always needs shell access.

```bash
php artisan user:promote you@example.com --verify
```

`--verify` also sets `email_verified_at` and clears `deactivated_at`, because
the admin surface is gated on `['auth','verified','active','admin']` and the
role alone won't get you in. Without the flag those gates are left untouched and
the command warns you which one is still closed.

The admin UI is Inertia on the **API host** (`/admin/users`,
`/admin/users/{user}`, `/admin/site-theme`, `/admin/site`, `/admin/tests`,
`/admin/materials`, `/admin/courses`, `/admin/seeded-courses`, `/admin/comments`, `/admin/slugs`, `/admin/analytics`, `/admin/generations`), not the Stencil SPA. Log in there,
not on the SPA host.

**The panel's session is apart from the SPA's.** Both live on the API host
(the SPA signs in with a Sanctum session there), so `SeparateAdminSession`
(web group, ahead of `StartSession`) renames the session cookie to
`<SESSION_COOKIE>_admin`, host-only, for every web route except the few the
SPA uses (`sanctum/csrf-cookie`, Google sign-in), and `ValidateCsrfToken`
names the panel's XSRF cookie `XSRF-TOKEN-ADMIN` (read by `axios` in
`resources/js/app.tsx`). Signing in on one never signs in the other, and
each logs out alone. The email verification link (`verify-email/{id}/{hash}`)
is signed and needs no session.

Middleware order in `bootstrap/app.php` is load-bearing: `EnsureUserIsAdmin` is
prepended ahead of `SubstituteBindings` so `/admin/users/{user}` isn't an
existence oracle, and `active` ahead of `admin` so a deactivated non-admin is
redirected rather than told 403. Don't add admin routes that bypass those aliases.

**Registration can be closed** from `/admin/site`. Every path that creates a
`users` row goes through `App\Support\Registration` (`assertOpen()` on the
JSON entry points, `isOpen()` + redirect on the web register page, the OAuth
callback's new-account branch); `RegistrationGateTest` scans `app/` for
`User::create(` and fails until a new creator is gated. Shell commands,
seeders and factories are deliberately ungated.

## Roles

`App\Enums\Role` holds every capability as an allowlist method; branch on those,
never on a role literal. `packages/shared` mirrors each list (`AUTHOR_ROLES`,
`PUBLIC_ROLES`, …) and `RoleMirrorTest` asserts both directions.

- `authors()` — teacher, tutor: tests, materials, courses, assigning, grading,
  integrations. A tutor is a teacher in every gate.
- `isPublic()` — teacher, tutor: directory, public profile, follow, avatar.
- `supportsStudents()` — tutor, assistant (teacher assistant), guardian
  (parent or guardian): `GET /api/students/{id}/assignments`, read-only scores
  for a student they hold an accepted connection with. 404 for anything else.
- `seesConnectedStudentAnswers()` — guardian: also opens, read-only, each
  *submitted, assigned* attempt of a connected, active student at
  `GET /api/attempts/{id}` (the student's own review: answers, correct
  answers, explanations). Never an open attempt or self-practice.
  `page-student` links "See answers"; `page-attempt` then names the student.
- `gradesForConnectedTeachers()` — assistant: reads and hand-grades the
  submitted attempts on a connected teacher's assignments
  (`App\Support\GradingAccess`: assistant↔teacher and teacher↔student
  connections accepted, teacher and student active; no assistant↔student
  connection needed). `graded_by` records who graded. `GET /api/grading`
  (SPA `/grading`, "To grade") is the queue of attempts still awaiting a hand
  grade, for authors (their own) and assistants (every connected teacher's).
- `receivesShares()` — teacher, student, tutor, assistant.
- `screensAge()` — student, assistant: self-registration (SPA, web register
  page, OAuth completion) asks birth month and year and refuses anyone who
  may be under 13 (`App\Support\AgeScreen`, COPPA; a month counts as its
  last day). The answer is checked and never stored; an under-13 Google
  sign-up also forgets the Google details held in the session. The SPA
  remembers a refusal for the tab (`24hc.age-screen.v1`, sessionStorage).
- `joinsClasses()` — student: joins a class with its code (see Classes).
- `comments()` — everyone but admin; `moderatesComments()` — admin (see Comments).
- `Role::canConnect($a, $b)` — the symmetric pair matrix (no admin, no
  student↔student, guardian/assistant only with teacher, tutor, student).

Non-public roles are reached through **connect codes** (`users.connect_code`,
hidden, minted on first `GET /api/connections/code`, rotated by `PUT`):
`POST /api/connections/code/{code}` sends a request; every miss is one 404.

## Grade levels and standards

`GradeLevel` holds single grades (`kindergarten`, `grade-1` … `grade-8`)
beside the original bands (`k-2`, `3-5`, `6-8`, `9-12`, `higher-ed`), each
band after its own grades. A library or directory filter goes through
`GradeLevel::matching()`: a grade also finds its band, a band its grades.
Tests and materials carry optional curriculum standard codes (`standards`,
`App\Support\Standards`: at most 12, stored uppercase, codes only, never
the standards' text); `standard=` on `/api/library` and
`/api/library/materials` matches a code or its start at a dot or dash.

## Question pictures

A question may show one picture (`questions.figure_id` → `figures`, plus its
own required `figure_alt`). Teachers upload PNG/JPEG (`POST /api/figures`,
`App\Services\FigureWriter`, `config/figures.php`); seeded courses add SVG,
PNG or JPEG files from their data directory through `figure:` and
`figure_alt:` on an item, linted by `App\Support\SafeSvg` (no script,
event handler, external link or `url()`). A question may point only at its
author's own figures or one the test already shows (a copy keeps its
source's); `TestWriter` drops anything else. `QuestionPayload` sends
`figure: {id, url, alt}`, where `url` is a relative-signed
`figures/{figure}/image` link that lasts to the end of the next 6-hour
window, so payloads in one window share a URL and browsers cache it. The
stream has its own generous `figures` limiter (a class shares an IP) and a
sandboxing CSP. Pictures sit on `--color-figure-surface`, light in every
palette, because they are drawn dark on light.

## Read-aloud and the big view

For K–2 (`services/read-aloud.ts`). `reading-tools` draws two switches on
practice, attempt and material pages: "Read aloud" (a `read-aloud-button`
beside each question, choice, passage, explanation, flashcard side and
guide) and "Big buttons" (`.big-view` in `app.css`: larger words, each
choice a card-sized tap target). Both start on for `kindergarten`,
`grade-1`, `grade-2`, `k-2` content and off elsewhere; a click is
remembered per browser under `24hc.reading.v1`. Speech is the browser's
own `speechSynthesis`: nothing leaves the device, and no button is drawn
where it is missing. A question is read with its choices' shown letters;
a picture's alt text is never read aloud (it may state the answer; screen
readers still get it). One thing speaks at a time, and leaving the page
stops it.

## Courses

A course (`courses` + `course_items`) is a teacher's ordered list of their
**own** tests and materials, each under an optional `section` heading (repeated
per item and collapsed by the views, like a stimulus). New courses are private.
A public course's answers are public by design: there is no hide-answers switch.
`App\Support\CourseAccess` holds every rule:

- Private: author only, 404 to everyone else. Public: anyone, logged out
  included, while the author is active.
- A visitor sees only items that are **themselves public**. Publishing a course
  (`CourseWriter::publishContents`) publishes everything in it; saving a public
  course publishes only what was *added*, never an item its author unpublished
  since. An admin unpublishing a test/material therefore drops it from every
  course too. Unpublishing a course leaves its items' visibility alone.
- **Practice mode** (`/api/courses/{course}/tests/{test}`, SPA
  `/courses/:id/tests/:testId`) returns the test *with answers* — the reveal
  button needs no round trip — to anyone who can see the course, but only for a
  public test (the author can preview anything). `POST …/check` grades a run
  with `AttemptGrader::score` and writes no attempt, so guests can use it (a signed-in learner's run updates only their own study progress). Nothing
  else ever returns answers to a non-author; an assigned student cannot reach a
  private test's answers through a course.

Publishing a course exposes its answers, including to students the teacher has
assigned those tests to; the SPA's publish confirm says so.

**Branches** are how a teacher gets private answers from a public course.
`POST /api/courses/{course}/branch` (another teacher only, public course only)
runs `CourseBrancher`: a new **private** course (`branched_from_id`) whose
tests are private copies owned by the brancher (`TestCopier`, the same path as
"Copy to my tests") — theirs to rewrite, extend and assign — and whose
materials stay **references** to the original's public files rather than
copies (no answers in them, and a full course would eat the file cap). That
makes tests always the course author's own, while a material may be another
teacher's: shown only while it is public with an active author, keepable,
movable and removable in the editor, never newly addable. Later changes to the
original do not reach a branch. `page-course` watches `courseId`: a branch and
its original are the same tag, so Stencil reuses the element.

## Study progress

A signed-in learner's own record of a course (`study_progress`,
`App\Support\StudyProgress`): a finished practice run keeps their best and
latest score per test (over the points the scorer could mark), and a
material can be marked done (`PUT|DELETE /api/materials/{m}/done`, on
`page-material` and the course page), and a flashcard deck keeps the cards
marked known (`PUT /api/materials/{m}/cards`, `known_cards`: 8-hex keys from
`services/flashcards.ts` `cardKey`, never card text; the deck shows unknown
cards first, and knowing every card marks the deck done). Kept only for a verified
`Role::tracksStudyProgress()` viewer (everyone but admin) and never on their
own content. Rows are keyed on the test or material, not the course, so
done once is done in every course holding it. `CourseView.progress`
(keyed by course item id), `PracticeTest.progress`, `PracticeResult.progress`
and `MaterialView.progress` are null whenever nothing is kept. **Only the
learner ever sees it**: no teacher, guardian or admin view, and never a
`Metrics` counter. Assigned work keeps its own record (attempts).

## Gradebook export

`GET /api/tests/{test}/gradebook` (author only: "Download scores (CSV)" on
the results page) and `GET /api/courses/{course}/gradebook` (author only:
"Download gradebook (CSV)" on the course page) return `{title, columns,
rows}` from `App\Support\Gradebook`; the SPA writes the CSV
(`services/csv.ts`: RFC 4180 quoting, a BOM for Excel, and a leading `'` on
any text a spreadsheet would run as a formula, since students type their
names). The audience is the results page's: the author's assignments to
connected, active students. Never self-practice or study progress.

## Classes

A teacher's (any `Role::authors()`) roster with a join code (`classrooms`,
`classroom_students`, `classroom_assignments`; model `Classroom` because
`class` is reserved; the API and SPA say "class"). `App\Support\Classrooms`
holds every rule, and classes sit on top of what exists rather than beside it:

- A `Role::joinsClasses()` user (students only) joins with
  `POST /api/classes/join` (8-character code, case and spaces ignored, own
  `class-join` limiter, 10/min). Every miss is one 404 (unknown code, joining
  closed, inactive teacher, wrong role). Joining makes an **accepted
  connection** with the teacher, so results, grading, the gradebook,
  guardians and Up next all work unchanged. Disconnecting takes the student
  out of that teacher's classes. A student sees a class's name, grade and
  teacher, never its roster or code.
- A class assignment (`POST /api/classes/{c}/assignments`: one `test_id`
  with an optional `due_at`, or a `course_id` = the course's own tests with
  questions, in course order, no due dates) fans out to one ordinary
  `assignments` row per active student, tagged `assignments.classroom_id`.
  A student who joins later gets the class's current work; a test a student
  already had is left alone. One `TestAssigned` per student for a test, one
  `CourseAssigned` per student for a course; joining notifies the teacher
  (`ClassJoined`) and nobody else. A due-date change (`PUT
  …/assignments/{a}`) reaches only the class's own copies.
- Taking work away never destroys work: removing a class assignment
  (`DELETE …/assignments/{a}`, `…/courses/{course}`), a student (owner
  `DELETE …/students/{user}`, student `DELETE …/membership`) or the class
  deletes only that class's copies nobody has started, and moves one to
  another of the teacher's classes that still gives it.
- `GET /api/classes/{c}/gradebook` is `Gradebook::forClass`: the whole roster
  against the class's tests. Owner-only routes are 404 to everyone else.
  Caps: 100 classes per teacher, 300 students per class.
- SPA: `/classes` (`page-classes`: teacher list + new class; student join +
  leave), `/classes/:id` (`page-class`, owner), a Classes fieldset on
  `page-test-assign`. Kid accounts without email (K–5 plan item 8) are not
  built: they wait for a privacy review.

## Page addresses (slugs)

Ids keep working everywhere; a slug only adds a readable address.
`App\Support\Slugs` holds every rule over one `url_slugs` table (`SlugKind`,
`SlugStatus`, mirrored in `@24hc/shared`):

- `/teachers/<handle>`: a teacher or tutor asks on their profile
  (`PUT /api/profile/handle`); an admin approves or declines at `/admin/slugs`.
- `/teachers/<handle>/<slug>`: the author names a course in its editor
  (`PUT /api/courses/{course}/slug`). **Approved automatically once the
  handle is** (the owner's call, 2026-11-13): pending until then.
- `/courses/<slug>`: site-wide, set by an admin only at `/admin/slugs`.
  `/courses/precalculus` comes from the migration (existing installs) and
  `site_slug` in the Precalculus `course.yaml` (fresh seeds).
- A replaced slug is **retired**, never deleted: it keeps resolving and is
  never issued to anything else. A declined handle is never reissued either.
- The canonical address prefers the site slug, then the teacher's, then the
  id (`CourseView.path`, `PublicProfile.path`, practice `course.path`, the
  sitemap, `PageHead`). The SPA resolves a vanity path through
  `GET /api/resolve` in `app-root` (`needsResolve()` in `router.ts`) and
  routes on the id path it names; a page opened by id rewrites the address
  bar to its canonical path with `adoptCanonicalPath`.
- Resolving never widens access: `CourseAccess::canView` and the public
  profile rule apply, and everything else is a 404. Don't reuse
  `courses.slug` for any of this: it is the seeder's idempotency key.

## Comments

Signed-in people discuss a test, any one of its questions, a material or a
course (`GET|POST /api/comments?target_type=&target_id=`, `PATCH|DELETE
/api/comments/{comment}`; SPA `comment-thread`, compact per question on
`page-test`). `App\Support\CommentAccess` holds every rule:

- A discussion is exactly as visible as its target (`TestAccess`,
  `MaterialAccess`, `CourseAccess`; a question goes through its test): 404
  otherwise. Guests read nothing: a discussion names people.
- Posting is `Role::comments()` (everyone but admin); `Role::moderatesComments()`
  (admin) deletes anything it can see; the target's author deletes anything on
  their own content; the writer edits and deletes their own.
- Names follow decision 5: a `Role::isPublic()` commenter is named to all,
  anyone else only to themselves, their accepted connections and admins;
  others see the role ("A student"). `CommentPosted` notifications apply the
  same rule per recipient at write time.
- One nullable FK per target type (`CommentTarget`), so a deleted target takes
  its discussion with it. Replies are one level deep; deleting a comment
  deletes its replies. Deactivated people's comments are hidden, not deleted.
- **Moderation** (`CommentStatus`: pending, approved, denied): only a *public
  course's* own discussion is moderated. A comment there starts pending unless
  its writer can approve (`CommentAccess::canApprove`: the course's author, an
  assistant connected to them via `Role::approvesConnectedComments()`, an
  admin); pending and denied comments are shown only to their writer and the
  approvers (`CommentAccess::visible`). A writer's edit there sends the
  comment back to pending. `POST /api/comments/{c}/approve|deny`. A reply's
  notice to the person it answers waits for approval.
- **Deleting is soft** (`deleted_at`, replies with it): only admins are ever
  sent a deleted comment, marked by `deleted_at`. Existing comments migrated
  as approved.
- **Thumbs** (`PUT /api/comments/{c}/reaction`): the course's
  `comment_reactions` switch, off by default and set in the course editor;
  one per person, on someone else's approved comment.
- **Comments off** (`tests.comments_enabled`, on by default; `PUT
  /api/tests/{test}/comments`, the "Allow comments" box on `page-test`): the
  author closes a test's discussion and all its question threads, because
  question threads can leak answers among students assigned the same private
  test. Closed means no posts, and existing comments are shown only to the
  author and admins (`CommentAccess::isClosed` / `canRead`; a single-comment
  route is a 404 to anyone else). The thread payload carries `closed`, and
  `page-test` draws no threads for a non-author. A copy keeps the setting.
- **Practice mode** (`page-course-practice`) carries the same test and
  per-question threads as `page-test` (so no new audience: a practice test
  is public), under the same comments-off rule, with a `hint` on
  `comment-thread` telling posters to quote an option's words, not its
  letter, because options are shuffled per run.
- **Admin list** (`/admin/comments`, `CommentAdminController`): every
  comment, deleted ones included, newest first; search body or commenter,
  filter by status (pending, approved, denied, deleted) and target kind.
  Approve/deny (course discussions only, and an approved reply sends its
  held-back notice through `CommentNotifier`), delete (soft, with replies),
  restore (with the replies deleted alongside it; a reply under a deleted
  comment cannot come back alone).
- The SPA's state tints are tokens (`--color-pending-surface`,
  `--color-denied-surface`, `--color-deleted-surface`) in every palette, held
  to 4.5:1 for every text token by `theme-files.spec.ts`.

## Seeded courses (AP Biology, AP U.S. History, Algebra 1, Geometry, Algebra 2, Precalculus, Trigonometry, AP Calculus AB, AP Calculus BC, AP Statistics, AP Physics 1, AP Psychology, Chemistry, AP Chemistry, AP World History)

Fifteen full-year courses are seeded from YAML, each by a thin subclass of
`Database\Seeders\Curriculum\CurriculumSeeder` that names its data directory:

| Seeder | Command | Data | Slug | Demo accounts |
|---|---|---|---|---|
| `ApBiologySeeder` | `course:seed-ap-biology` | `data/ap-biology/` (adapted from CC BY OpenStax) | `apbio` | `apbio@`, `apbio-student@example.com` |
| `ApUsHistorySeeder` | `course:seed-ap-us-history` | `data/ap-us-history/` (original, public-domain quotations) | `apush` | `apush@`, `apush-student@example.com` |
| `Algebra1Seeder` | `course:seed-algebra-1` | `data/algebra-1/` (adapted from CC BY 4.0 IM 9–12 Math) | `alg1` | `algebra1@`, `algebra1-student@example.com` |
| `GeometrySeeder` | `course:seed-geometry` | `data/geometry/` (adapted from CC BY 4.0 IM 9–12 Math) | `geo` | `geometry@`, `geometry-student@example.com` |
| `Algebra2Seeder` | `course:seed-algebra-2` | `data/algebra-2/` (adapted from CC BY 4.0 IM 9–12 Math) | `alg2` | `algebra2@`, `algebra2-student@example.com` |
| `PrecalculusSeeder` | `course:seed-precalculus` | `data/precalculus/` (original, AP Precalculus CED) | `precalc` | `precalc@`, `precalc-student@example.com` |
| `TrigonometrySeeder` | `course:seed-trigonometry` | `data/trigonometry/` (original, Common Core trigonometry standards) | `trig` | `trig@`, `trig-student@example.com` |
| `ApCalculusAbSeeder` | `course:seed-ap-calculus-ab` | `data/ap-calculus-ab/` (original, AP Calculus AB and BC CED, AB topics) | `apcalcab` | `apcalcab@`, `apcalcab-student@example.com` |
| `ApCalculusBcSeeder` | `course:seed-ap-calculus-bc` | `data/ap-calculus-bc/` (original; builds on AB, adds the BC topics) | `apcalcbc` | `apcalcab@` (AB's teacher), `apcalcbc-student@example.com` |
| `ApStatisticsSeeder` | `course:seed-ap-statistics` | `data/ap-statistics/` (original, redesigned AP Statistics CED, fall 2026) | `apstats` | `apstats@`, `apstats-student@example.com` |
| `ApPhysics1Seeder` | `course:seed-ap-physics-1` | `data/ap-physics-1/` (original, AP Physics 1: Algebra-Based CED, fall 2024) | `apphys1` | `apphys1@`, `apphys1-student@example.com` |
| `ApPsychologySeeder` | `course:seed-ap-psychology` | `data/ap-psychology/` (original, AP Psychology CED, fall 2024) | `appsych` | `appsych@`, `appsych-student@example.com` |
| `ChemistrySeeder` | `course:seed-chemistry` | `data/chemistry/` (original, public-domain data) | `chem` | `chemistry@`, `chemistry-student@example.com` |
| `ApChemistrySeeder` | `course:seed-ap-chemistry` | `data/ap-chemistry/` (original, public-domain data) | `apchem` | `apchem@`, `apchem-student@example.com` |
| `ApWorldHistorySeeder` | `course:seed-ap-world-history` | `data/ap-world-history/` (original, public-domain quotations) | `apworld` | `apworld@`, `apworld-student@example.com` |

Everything below applies to all of them; AP Biology is the worked example.

`php artisan db:seed --class=ApBiologySeeder` (all of them are also called from `DatabaseSeeder`)
builds a full-year course from YAML under
`apps/api/database/seeders/data/ap-biology/` (`course.yaml` = week → unit → CED
topic map, plus the course's title `prefix`, its `slug` and its `attribution_markers`;
`unit-NN-*/week-NN.yaml` = guide path + flashcards + quiz;
`unit-exam.yaml`, `unit-summary.md`; `review/` = practice exam and prep guide).
`Database\Seeders\Curriculum\Course` loads it and composes every title and slug
(`AP Biology · Week 07 · Quiz · …`, `apbio-w07-quiz`) so the library's `sort=title` reads in course
order and two courses never collide. Idempotent through nullable `slug` columns on `tests`, `questions` and
`materials`: a re-run updates in place and questions keep their ids. By default
it creates `apbio@example.com` / `apbio-student@example.com`, connects them, and
assigns every test to the student with a due date from `start_date` (null = no
due dates). Those demo accounts get the password `password` only in `local` and
`testing`; anywhere else they get a random one, printed once. It also builds the
`Course` row (slug `apbio`): every item in teaching order under one section per
unit, created **private** — publishing it exposes answers, so that is the
owner's call — and a re-run keeps whatever visibility the owner chose since.

On a real server, attach the course to your own account instead. Deploys run
migrations, never seeders, so this is a one-off shell step per environment:

```bash
php artisan course:seed-ap-biology --teacher=you@example.com --no-student --force
php artisan course:seed-ap-us-history --teacher=you@example.com --no-student --force
php artisan course:seed-algebra-1 --teacher=you@example.com --no-student --force
php artisan course:seed-geometry --teacher=you@example.com --no-student --force
php artisan course:seed-algebra-2 --teacher=you@example.com --no-student --force
php artisan course:seed-precalculus --teacher=you@example.com --no-student --force
php artisan course:seed-trigonometry --teacher=you@example.com --no-student --force
php artisan course:seed-ap-calculus-ab --teacher=you@example.com --no-student --force
php artisan course:seed-ap-calculus-bc --teacher=you@example.com --no-student --force
php artisan course:seed-ap-statistics --teacher=you@example.com --no-student --force
php artisan course:seed-ap-physics-1 --teacher=you@example.com --no-student --force
php artisan course:seed-ap-psychology --teacher=you@example.com --no-student --force
php artisan course:seed-chemistry --teacher=you@example.com --no-student --force
php artisan course:seed-ap-chemistry --teacher=you@example.com --no-student --force
php artisan course:seed-ap-world-history --teacher=you@example.com --no-student --force
```

**Seeding from the admin UI.** `/admin/seeded-courses`
(`CourseSeedAdminController`) lists every registered `course:seed-*` command
(`App\Support\CourseSeeds`, titles and slugs from each `course.yaml`) and
seeds one for a named teacher without a shell: it records a
`course_seed_runs` row and `CourseSeedLauncher` starts the same command with
`--no-student --force --run=<id>` as a detached CLI process (`exec` +
`nohup … &`, output in `storage/logs/course-seeds/run-<id>.log`), so the
request returns at once and CLI PHP has no time limit. The command moves its
row to running, then succeeded or failed; the page polls every 30 seconds.
One seed at a time site-wide (a cache lock around check-then-create);
`CourseSeeds::sweep()` fails a run that never started (2 min), whose pid is
gone, or that ran over 3 h. The CLI binary is `SEED_PHP_BINARY`, else
`PHP_BINDIR/php`, else `/usr/local/phpXY/bin/php` (web PHP's `PHP_BINARY` is
the CGI/FPM binary); without `exec` the page shows the shell commands instead.

`--teacher` must name an existing, verified, active teacher; the command never
creates, verifies or re-passwords an account you name, and checks the owner's
material quota before writing anything. The course is 73 files against the
per-teacher file cap. An admin sets that cap under Materials at `/admin/site`
(stored in `site_settings`, read through `MaterialQuota::maxFiles()`); while it
is blank the server default applies: `MATERIALS_MAX_FILES_PER_TEACHER`, else
100. The deploy runs `config:cache`, so a changed env default needs a redeploy
or a fresh `config:cache`; the admin setting takes effect immediately. `--student=EMAIL`
assigns the course to an existing student; `--no-student` skips the student,
connection and assignments. Re-running with a different `--teacher` moves every
course test and material to that account. Plain `db:seed` also seeds the course
with the demo accounts and creates `test@example.com`: never run it on a server. `CurriculumContentTest` runs
`Curriculum\ContentLint` over every course's data directory (provenance, rationales,
spiral review, duplicates, attribution) and `ApBiologySeederTest` proves idempotency
on `tests/Fixtures/course`. A new course is a `course.yaml`, its data, a
`CurriculumSeeder` subclass, a `SeedCurriculum` command and a row in the lint's
dataset.

AP U.S. History is **original writing**, not adapted: OpenStax *U.S. History* is
now CC BY-NC-SA and bars LLM ingestion, so it is only linked as further reading.
Its quotations are limited to public-domain texts (federal government works,
pre-1931 publications); never quote copyrighted 20th-century private writing
into it. Its guides end with the CED name and `public domain` (its
`attribution_markers`). Each course is 72–74 files: one teacher owning more than
one needs the file cap raised at `/admin/site` (about 75 per course).

The three math courses (Algebra 1, Geometry, Algebra 2) are **adapted** from
IM 9–12 Math by Illustrative Mathematics, © 2019, CC BY 4.0, rewritten in our
own words with original examples and items; their topic codes are IM lesson
numbers (`"2.14"` = Unit 2, Lesson 14) and their guides end with
`Illustrative Mathematics` and `CC BY 4.0`. The IM name and logo are excluded
from that licence: credit IM in attribution text only, never as branding.
OpenStax is no longer usable for new courses (every book is now CC BY-NC-SA
with a no-LLM clause). The seeded courses write math in plain Unicode (x², √,
π, ≤), written before `rich-text` drew LaTeX (see Math in text); figures are
described in words.

Algebra 1 and Geometry also use the math question types: 19 Algebra 1
quiz items are `expression` (solve for y, systems as points, expand and
factor with `form`, quadratic-formula solution lists) or `graph`
(intercepts, a line from slope and intercept, an inequality on a number
line, vertices), and 12 Geometry items are `graph` (images under
reflections, rotations, translations and dilations), `proof_order`
(vertical angles, the perpendicular bisector theorem, SAS) or a
`proof_table` (diagonals of a parallelogram, hand-graded). Each replaced a
multiple-choice item in place, keeping its slug, topic and source.
`ContentLint` asks every such item for an `explanation` and does not ask
a proof table's reason bank for rationales.

Precalculus is **original writing** (no CC BY precalculus text exists: Lippman
& Rasmussen is CC BY-SA, Stitz–Zeager NC-SA, OpenStax NC-SA with the no-LLM
clause). It follows the AP Precalculus CED's four units and topic codes,
Unit 4 included although the AP exam skips it (markers `AP Precalculus Course
and Exam Description`, `CC BY 4.0`); modelling data is invented. Its practice
final opens with the May 2027 AP shape (29 no-calculator and 13 calculator
multiple choice, then the four 6-point free-response types) and adds 24 items
on Unit 4 and the other item types.

Trigonometry is **original writing** too (no full trigonometry text is CC BY:
Yoshiwara and Corral are GFDL, Boelkins CC BY-SA, Weimerskirch CC BY-NC,
Sundstrom–Schlicker and OpenStax NC-SA; research in the project files). It has
five self-designed units with its own topic codes (`"3.4"` = Unit 3, topic 4),
cites Common Core codes (HSG-SRT, HSF-TF, HSN-CN, HSN-VM) in each item's
`source`, and goes past Precalculus's Unit 3: laws of sines and cosines,
the full identity toolkit, vectors and dot products, complex numbers in
trigonometric form with De Moivre's theorem, parametric and polar conics.
Weeks 1–10 follow the approach of IM 9–12 Math's CC BY trigonometry lessons
and credit them in their footer; markers are `written for this course` and
`CC BY 4.0`. Its practice final is a regular cumulative final (70 items: no-
calculator MC, calculator items, select-all/true-false/fill-in, then four short
and four long free-response items).

AP Calculus AB is **original writing** as well (OpenStax *Calculus* is NC-SA
with the no-LLM clause; *Active Calculus* is CC BY-SA, *CLP* and *APEX*
non-commercial). It follows the CED's eight units and topic codes for **AB
only**, so the BC-only numbers (6.11–6.13, 7.5, 7.9, 8.13) are skipped in
`course.yaml` (markers `AP Calculus AB and BC Course and Exam Description`,
`CC BY 4.0`; site slug `/courses/ap-calculus-ab`). Its practice final opens
with the May 2027 AP shape (29 no-calculator and 13 calculator multiple choice,
then two calculator and four no-calculator 9-point free-response questions)
and adds 22 items in the other types; unit exams carry two 9-point FRQs each.

AP Calculus BC **builds on AB** (`builds_on: ap-calculus-ab` in its
`course.yaml`) instead of copying it. A week file with `reuse: [AB weeks]` puts
those AB weeks' own guide, deck and quiz rows into the BC course at BC's
faster pace (weeks 1–15, 18–19, 21–22), and a unit with `reuse_unit_exam:
true` reuses AB's exam and summary (units 1–8). BC writes only its own weeks
(16–17, 20, 23–32: 6.11–6.13, 7.5, 7.9, 8.13, Units 9–10), Unit 9 and 10
exams and summaries, an exam-prep guide and a practice final in the May 2027
BC shape. Because a course may hold only its owner's own tests,
`CurriculumSeeder` seeds the base course first for the same teacher (no
student), so seeding BC also (re)seeds AB and `--teacher` moves both; the
BC demo teacher is AB's. It refuses, before writing, when AB belongs to
anyone but the named teacher or BC's current owner (seed AB for that
teacher first), and the quota check counts AB's files with BC's. A demo run
with no admin cap raises the default for that process only, so the demo
teacher ends above the stored cap (about 102 files). `Course::ownWeeks()` is what the content rules
check; `topicFirstWeek()` counts a reuse week's AB topics as taught that week,
and flashcard fronts may not repeat AB's. The lint also fails a guide or
summary table row whose cell count differs from its divider row: write an
absolute value inside a cell as `\|x\|`. BC adds about 30 files to AB's 73.

AP Statistics is **original writing** with invented data (OpenStax
*Introductory Statistics* is NC-SA with the no-LLM clause; *OpenIntro
Statistics* is CC BY-SA). It follows the **redesigned** CED (effective fall
2026): five units and 55 topics (one-variable data and collecting data;
probability, random variables and distributions, with simulation and the
Central Limit Theorem; inference for proportions, ending with chi-square
tests for homogeneity and independence; inference for means; regression),
markers `AP Statistics Course and Exam Description`, `CC BY 4.0`, site slug
`/courses/ap-statistics`. The redesign drops the geometric distribution,
combining random variables, chi-square goodness of fit, inference for slope
and transformations: keep them out. Multiple choice has four options, and
unit exams and the practice final use 10-point free-response questions. Its
practice final opens with the May 2027 shape (42 multiple choice, then four
10-point free-response questions: Practices 1–2, Practices 3–4, inference,
Practices 2–4) and adds 24 items in the other types.

AP Physics 1: Algebra-Based is **original writing** with invented lab data
(OpenStax *College Physics for AP Courses* is NC-SA with the no-LLM clause).
It follows the revised CED (effective fall 2024): eight units and 43 topics,
Fluids included and circuits and waves left out, algebra and trigonometry
only (markers `AP Physics 1: Algebra-Based Course and Exam Description`,
`CC BY 4.0`; site slug `/courses/ap-physics-1`). Multiple choice has four
options. Its free-response items use the exam's four types and 2026
points (mathematical routines 10, translation between representations 12,
experimental design and analysis 10, qualitative/quantitative translation
8); because a long answer is capped at 10 points, a 12-point TBR is an
8-point long answer followed by its 4-point part D as a short answer on the
same stimulus. Its practice final opens with the May 2027 shape (42
multiple choice, then the four free-response types) and adds 23 items in
the other types.

AP Psychology is **original writing** (OpenStax *Psychology 2e* is NC-SA with
the no-LLM clause; BCcampus *Introduction to Psychology* is NC-SA). It follows
the revised CED (effective fall 2024): five units and 35 topics, the four
science practices taught every week (research methods and statistics in every
quiz), markers `AP Psychology Course and Exam Description`, `CC BY 4.0`; site
slug `/courses/ap-psychology`. Classic studies are described in the course's
own words; every study used as a question stimulus is invented and labelled
hypothetical, never attributed to a real person or journal. Multiple choice
has four options. The two free-response types are each one 7-point
`long_answer` on a study stimulus: the Article Analysis Question (parts A–F,
one invented study) and the Evidence-Based Question (claim plus two
evidence-and-reasoning pairs, three invented studies). Unit 5 uses
person-first, DSM-5-TR language and its guides point to 988. Its practice
final opens with the May 2027 shape (75 multiple choice, then the AAQ and the
EBQ) and adds items in the other types.

Chemistry, AP Chemistry and AP World History: Modern are **original writing**
like AP U.S. History: no textbook is adapted. The two chemistry courses take
every constant and data value from public-domain U.S. government sources
(NIST Chemistry WebBook, CODATA, PubChem) and write formulas in plain Unicode
(H₂O, SO₄²⁻, ⇌, ΔH°); Chemistry is NGSS-aligned with self-designed units
(markers `written for this course`, `public domain`), AP Chemistry follows the
CED's nine units and topic codes (markers `AP Chemistry Course and Exam
Description`, `public domain`) and its practice exam has the real shape (60
Section I items, then four 4-point and three 10-point free-response items).
AP World History: Modern follows the CED's nine units (markers `AP World
History: Modern Course and Exam Description`, `public domain`) under the same
quotation rule as AP U.S. History: pre-1931 editions and translations or U.S.
government works only, each listed in its ATTRIBUTION.md; post-1930 sources
are described, never quoted. Its practice exam follows the 2027 format (55
stimulus-based multiple choice, three SAQs, a DBQ scored out of 7 and an LEQ
scored out of 6).

**Licence.** Every seeded course's own writing is © 24 Hour Classroom under
CC BY 4.0 (the owner's call, 2026-10-19), so the courses can be listed in open
educational resource directories. Each `ATTRIBUTION.md` says so under
`## Licence` (with the upstream CC BY credit for the adapted courses, and the
College Board trademark note for AP), and each `course.yaml` description ends
by saying so; `ContentLint::licence()` fails a course missing either, AP
Literature included. A new course must carry both.

Content contract the lint enforces: every option carries an
`option_explanations` entry; no rationale or explanation names an option by
letter ("option A"), because students see options shuffled; `fill_blank` prompts contain `____` and `answer` is a
list of accepted strings (`auto_grade: false` hands the item to the teacher);
`long_answer` is 4–10 points and its `explanation` is the point-by-point
acceptable-answer summary; a `stimulus` repeated verbatim across consecutive
items renders once. Flashcard decks are materials named `*.flashcards.md`
(`## front`, body back, trailing `Hint:`/`Topic:` lines); `page-material` reads
any small `.md`/`.txt` in-app through `rich-text`, a vnode-only markdown subset
with no HTML and no `innerHTML`. `MaterialWriter` is the one path that puts a
file on the materials disk, for uploads and the seeder alike.

## Seeded elementary courses (Kindergarten, Grade 1, Grade 2, Grade 3, Grade 4 and Grade 5 Math)

`Grade3MathSeeder` (`course:seed-grade-3-math`, slug `g3math`, site slug
`/courses/grade-3-math`, demo accounts `g3math@example.com` /
`g3math-student@example.com`, grade level `grade-3`) runs on the same
Curriculum classes, switched to elementary sizes by three `course.yaml`
keys that every course may use:

- `labels:` its own words for generated titles and descriptions (`topics`
  "Standards", `unit_exam` "Check" (so "Unit 4 Check"), `practice_exam` "End-of-Year
  Check", `prep_guide` "Year Review Guide", `review_section`), read by
  `Course::label()`.
- `lint:` the content sizes `ContentLint` asks for (`cards`, `quiz_items`,
  `type_mix`, `spiral_share`, `stimulus_set`, `unit_exam_items`,
  `unit_exam_needs`, `unit_exam_stimulus_sets`, `unit_exam_set_size`,
  `guide_min_words`, `figures_per_test`, `texts`, `original_sources`); each
  defaults to the AP value, and `figures_per_test` (pictures per quiz and unit
  check) and `texts` (public-domain checks) default to off.
- `topics_are_standards: true`: topic codes are curriculum standard codes
  (here CCSS Grade 3, titles paraphrased, never the standards' text), so the
  seeder tags every test (codes of its items) and material with them.

The course is **adapted** from IM K–5 Math (first edition, © 2021, CC BY 4.0),
following its eight Grade 3 units, rewritten with original examples, items and
SVG pictures (markers `Illustrative Mathematics`, `CC BY 4.0`). Never use IM
v.360 (2024), which is CC BY-NC. Guides are written for 8-year-olds and the
grown-ups helping them. Quizzes are 10–15 items with at least two pictures
and no long answers; unit checks are 15–25 items.

`Grade4MathSeeder` (`course:seed-grade-4-math`, slug `g4math`, site slug
`/courses/grade-4-math`, demo accounts `g4math@example.com` /
`g4math-student@example.com`, grade level `grade-4`) is the same kind of
course over IM Grade 4's nine units (CCSS Grade 4 codes; quizzes 12–16
items, unit checks 18–25). A numeric answer of 1,000 or more says to type the
digits without a comma (written when the answer box was a number input; a
comma is accepted now, see Math answers).

`Grade5MathSeeder` (`course:seed-grade-5-math`, slug `g5math`, site slug
`/courses/grade-5-math`, demo accounts `g5math@example.com` /
`g5math-student@example.com`, grade level `grade-5`) follows IM Grade 5's
eight units at Grade 4's sizes. Fraction answers that are not whole numbers
are multiple choice; thousandths are never numeric answers, because
`tolerance: 0.001` would accept the neighbouring thousandth.

`Grade2MathSeeder` (`course:seed-grade-2-math`, slug `g2math`, site slug
`/courses/grade-2-math`, demo accounts `g2math@example.com` /
`g2math-student@example.com`, grade level `grade-2`) follows IM Grade 2's
nine units and is the first course built for read-aloud (it opens with
"Read aloud" and "Big buttons" on). Everything is auto-graded: quizzes are
8–12 items of 3-option multiple choice, numbers, true/false and select-all,
with at least three pictures and no typed words (`type_mix`, an empty
`unit_exam_needs`); prompts are short enough to hear. No × and no fraction
notation (arrays are repeated addition, halves and thirds are words), and
money has no decimals.

`Grade1MathSeeder` (`course:seed-grade-1-math`, slug `g1math`, site slug
`/courses/grade-1-math`, demo accounts `g1math@example.com` /
`g1math-student@example.com`, grade level `grade-1`) follows IM Grade 1's
eight units with Grade 2's rules at smaller sizes: quizzes 8–10 items, unit
checks 10–15, prompts of about 20 words, all auto-graded. Grade 1 scope only:
numbers to 120, no money, no rulers or standard units (length is counted in
cubes or clips laid end to end), time to the hour and half hour, and "less
than"/"greater than" in words (a bare `<` breaks the lint's word count).

`KindergartenMathSeeder` (`course:seed-kindergarten-math`, slug `kmath`,
site slug `/courses/kindergarten-math`, demo accounts `kmath@example.com` /
`kmath-student@example.com`, grade level `kindergarten`) follows IM
Kindergarten's eight units for children who cannot read yet: a picture on
almost every item (at least four per test), prompts of about 15 words,
quizzes of 6–8 items with 3 or 5 three-option multiple choice (4 would put
one answer position at 50%), numeric answers 0–20. Adding and taking away
within 10, counting groups of at most 20, flat and solid shapes, comparing
length, weight and capacity; no signs < >, money, clocks or rulers.

## Seeded middle-school courses (Grade 6, Grade 7 and Grade 8 Math)

`Grade8MathSeeder` (`course:seed-grade-8-math`, slug `g8math`, site slug
`/courses/grade-8-math`, demo accounts `g8math@example.com` /
`g8math-student@example.com`, grade level `grade-8`) is the elementary math
courses' kind of course at middle-school sizes (quizzes 12–18 items, unit
checks 18–25, guides of at least 500 words, two pictures per test), over
CCSS Grade 8 codes. It is **adapted** from IM 6–8 Math (first edition,
originally developed by Open Up Resources, © 2017–2019, CC BY 4.0; never IM
v.360), following its eight Grade 8 units (its optional Unit 9 becomes the
year review), with original examples, items and SVG pictures (markers
`Illustrative Mathematics`, `CC BY 4.0`). It leads into Algebra 1. Answer
rules: a negative numeric answer's prompt says to type a minus sign; a
rounded answer's tolerance is a tenth of the last place kept; π answers are
multiple choice "in terms of π" or numeric "use 3.14 for π" with a tolerance
that accepts the π-key result too; fill-ins with a minus sign or a root list
both the ASCII and Unicode forms.

`Grade7MathSeeder` (`course:seed-grade-7-math`, slug `g7math`, site slug
`/courses/grade-7-math`, demo accounts `g7math@example.com` /
`g7math-student@example.com`, grade level `grade-7`) is the same kind of
course over IM Grade 7's eight units and CCSS Grade 7 codes, leading into
Grade 8 Math. Percent answers are typed without the % sign, money to the
cent (tolerance 0.001), and strict inequalities are written in words.

`Grade6MathSeeder` (`course:seed-grade-6-math`, slug `g6math`, site slug
`/courses/grade-6-math`, demo accounts `g6math@example.com` /
`g6math-student@example.com`, grade level `grade-6`) completes the IM 6–8
set over Grade 6's eight units and CCSS Grade 6 codes, leading into Grade 7
Math. Fraction answers that are not whole numbers are multiple choice; no π,
and negative numbers only from Unit 7 (no signed arithmetic, which is
Grade 7).

## Seeded middle-school science (Grade 6, Grade 7 and Grade 8 Science)

`Grade8ScienceSeeder` (`course:seed-grade-8-science`, slug `g8sci`, site
slug `/courses/grade-8-science`, demo accounts `g8sci@example.com` /
`g8sci-student@example.com`, subject `science`, grade level `grade-8`) is
Grade 5 Science's kind of course at middle-school sizes (quizzes 12–18
items, unit checks 18–25, guides of at least 600 words, two pictures per
test) over NGSS middle-school performance expectations (`MS-PS2-2`,
`MS-PS4-1`, `MS-ESS1-1`, `MS-LS3-2`, `MS-ETS1-1`...). Its six units follow
the **sequence and standards** of OpenSciEd Middle School Grade 8 (units
8.1–8.6, CC BY 4.0): contact forces and collisions, sound waves, forces at
a distance, Earth in space, genetics, and natural selection and common
ancestry, over 31 weeks. Only the sequence is taken: every article,
investigation, picture and item is original writing (markers `24 Hour
Classroom`, `CC BY 4.0`), no OpenSciEd text or media is copied, and every
footer says OpenSciEd did not review or endorse the course. OpenSciEd's
elementary and high-school units are non-commercial: never use them. Facts
come from U.S. government sources (NASA, NOAA, NIH, CDC, FDA, USDA, CPSC,
NPS) and the Smithsonian; investigation data is invented and labelled as a
class's own. Sound in air is 340 m/s throughout (NOAA's figure), Earth's
tilt 23.4°, and the footers carry the NGSS trademark notice.

`Grade7ScienceSeeder` (`course:seed-grade-7-science`, slug `g7sci`, site
slug `/courses/grade-7-science`, demo accounts `g7sci@example.com` /
`g7sci-student@example.com`, grade level `grade-7`) is the same kind of
course in OpenSciEd's Grade 7 order (units 7.1–7.6): chemical reactions and
matter, chemical reactions and energy (with the MS-ETS1 design standards),
how the body uses food, photosynthesis and matter cycling, ecosystems and
biodiversity, and Earth's resources and human impact. Molecule pictures
carry a key and the same atoms on both sides of a reaction; cold packs are
dissolving (a physical change), hand warmers a reaction; bodies and food
are treated neutrally; climate facts are given as NASA and NOAA state them.
It leads into Grade 8 Science.

`Grade6ScienceSeeder` (`course:seed-grade-6-science`, slug `g6sci`, site
slug `/courses/grade-6-science`, demo accounts `g6sci@example.com` /
`g6sci-student@example.com`, grade level `grade-6`) completes the set in
OpenSciEd's Grade 6 order (units 6.1–6.6): light and how we see, thermal
energy, weather, climate and the water cycle, plate tectonics and the rock
cycle, natural hazards, and cells and body systems. Temperature and thermal
energy stay distinct and "cold" never flows; light is about 300,000 km/s;
Earth-history numbers follow the USGS time scale; hazard safety advice is
quoted as USGS (ShakeAlert, "Drop, Cover, and Hold On"), NWS ("Turn Around
Don't Drown") and Ready.gov give it, and ShakeAlert is never called a
prediction; bodies are treated neutrally with no organ-system count. It
leads into Grade 7 Science.

## Seeded high-school Biology

`BiologySeeder` (`course:seed-biology`, slug `bio`, site slug
`/courses/biology`, demo accounts `bio@example.com` /
`bio-student@example.com`, subject `science`, grade level `9-12`) is the
middle-school science courses' kind of course at a first high-school
course's sizes (quizzes 15–20 items, 18–30 cards, unit exams 25–35 items
with a short answer and a 6–8-point long answer, guides of at least 800
words, two pictures per test), over the NGSS high-school life-science
performance expectations (`HS-LS1-1` … `HS-LS4-6`, plus `HS-ETS1-3`) as
standards. Seven units over 32 weeks: the molecules and cells of life,
energy in organisms, body systems and homeostasis, cell growth and DNA,
inheritance and variation, evolution, and ecosystems and human impact; then
a final exam prep guide (week 33) and a practice final (week 34). It is
**original writing** (markers `24 Hour Classroom`, `CC BY 4.0`): no open
high-school biology text is usable (OpenStax is NC-SA with the no-LLM
clause, OpenSciEd High School is non-commercial, inquiryHub carries no open
licence). Facts come from NIH (NHGRI, NCI, MedlinePlus, NIDDK, NHLBI), the
CDC, FDA, USGS, NOAA, NASA, NPS, FWS and EPA and the Smithsonian; experiment
data is invented and labelled as a class's or research team's own. Plants
respire too, a plant's mass comes mostly from CO₂, populations (not
individuals) evolve, Punnett squares give probabilities, the 10% rule is a
rule of thumb, race is never treated as genetic, and health wording is
person-first. It sits between Grade 8 Science and AP Biology.

## Seeded elementary reading and science (Grade 3–5 Reading, Grade 3–5 Science)

`Grade3ReadingSeeder` (`course:seed-grade-3-reading`, slug `g3read`, site
slug `/courses/grade-3-reading`, demo accounts `g3read@example.com` /
`g3read-student@example.com`, subject `english-language-arts`, grade level
`grade-3`) is the elementary math courses' kind of course for reading: CCSS
ELA Grade 3 codes as standards (`RL.3.1`, `RI.3.5`, `RF.3.3`, `L.3.4`...),
eight units alternating stories and nonfiction over 31 weeks, a year review
guide and an end-of-year check. Quizzes are 10–14 items on two passage sets
(the passage is the `stimulus`), with one hand-graded two-part short answer
(answer plus evidence); pictures only where the skill is reading a diagram or
map (weeks 13–16).

No open K–5 reading curriculum is usable (EL Education 2025, CKLA and
OpenSciEd are non-commercial), so it is **original writing** (markers `24 Hour
Classroom`, `CC BY 4.0`) around **public-domain literature**: Aesop, Grimm
(Taylor and Edwardes), Kipling, Potter, Burgess, Stevenson, Lear, Baum,
Sewell, Helen Keller, all 1930 or earlier, quoted word for word from the
Project Gutenberg texts named in each week's `texts:` and `ATTRIBUTION.md`,
cut only with " … ", and screened for dated or hurtful content (left out, not
reworded). Nonfiction facts come from U.S. government sources. The lint's
`texts: true` setting (`ContentLint::texts()`, with `original_sources`)
requires `texts:` on every week and a `(year)` in every quoting item's
`source`; the words themselves are checked against the full texts by the
build's quote checker, outside the suite, because the texts are not in the
repo.

`Grade4ReadingSeeder` (`course:seed-grade-4-reading`, slug `g4read`, site
slug `/courses/grade-4-reading`, demo accounts `g4read@example.com` /
`g4read-student@example.com`, grade level `grade-4`) is Grade 3 Reading's
kind of course at Grade 4 sizes (quizzes 12–15 items, unit checks 16–24, CCSS
ELA Grade 4 codes): eight units on inference and character, explaining
nonfiction, myths and legends, text structure and data (pictures in weeks
13–16), poetry and drama, firsthand and secondhand accounts, narrators, and
words and research. Its public-domain texts include Grahame, Spyri (the
Marian Edwardes translation in Gutenberg ebook 1448), Nesbit, Hawthorne,
Pyle, Longfellow, Dickinson, Frost's *Mountain Interval* (1916), Muir,
Kipling, Sewell, Carroll, Collodi (Della Chiesa, 1926) and Frederick
Douglass, quoted only from his chapters on learning to read and write with
every slur and whipping left out.

`Grade5ReadingSeeder` (`course:seed-grade-5-reading`, slug `g5read`, site
slug `/courses/grade-5-reading`, demo accounts `g5read@example.com` /
`g5read-student@example.com`, grade level `grade-5`) is the same kind of
course at Grade 4 sizes over CCSS ELA Grade 5: quoting and inferring,
relationships in nonfiction, theme and comparing characters, structure and
points of view, poetry and figurative language, many sources and an
author's reasons (pictures in week 21), narrators, pictures and genres
(pictures in week 26), and words and research. Its public-domain texts
include Alcott, Montgomery, Twain, Burnett, Franklin, Ozaki, Colum,
Bulfinch, Shackleton's *South!*, the Lewis and Clark journals, Whitman,
*American Poetry 1922*, *Rootabaga Stories*, Barrie, Stevenson and Booker
T. Washington (only his passages on learning and school).

`Grade3ScienceSeeder` (`course:seed-grade-3-science`, slug `g3sci`, site
slug `/courses/grade-3-science`, demo accounts `g3sci@example.com` /
`g3sci-student@example.com`, subject `science`) is the same kind of course
for science: NGSS Grade 3 performance expectations as standards (`3-PS2-1`,
`3-LS1-1`, `3-ESS2-1`, `3-5-ETS1-1`...), eight units over 31 weeks, two or
more pictures in every quiz and check, a numeric data item and a written
claim-and-evidence answer every week. Original writing (markers `24 Hour
Classroom`, `CC BY 4.0`; OpenSciEd elementary is non-commercial), facts from
U.S. government sources, investigation data invented and labelled as a
class's own; ATTRIBUTION.md and every footer carry the NGSS trademark notice.

`Grade4ScienceSeeder` (`course:seed-grade-4-science`, slug `g4sci`, site
slug `/courses/grade-4-science`, demo accounts `g4sci@example.com` /
`g4sci-student@example.com`, grade level `grade-4`) is Grade 3 Science's
kind of course at Grade 4 sizes (quizzes 12–15 items, unit checks 16–24),
over NGSS Grade 4 (`4-PS3-1` … `4-ESS3-2`, plus `3-5-ETS1-*`): energy and
motion, energy transfer, energy resources (every source with its benefits
and costs, U.S. figures from the EIA), waves and information, light and the
senses, plant and animal structures, Earth's changing surface, and designing
for natural hazards (safety advice from NWS and Ready.gov).

`Grade5ScienceSeeder` (`course:seed-grade-5-science`, slug `g5sci`, site
slug `/courses/grade-5-science`, demo accounts `g5sci@example.com` /
`g5sci-student@example.com`, grade level `grade-5`) is the same kind of
course at Grade 4 sizes over NGSS Grade 5 (`5-PS1-1` … `5-ESS1-2`, plus
`3-5-ETS1-*`): matter and its particles (weight is conserved, shown on
scales in closed containers), properties and mixtures, plants and energy
from the Sun, ecosystems and food webs (arrows point from food to eater),
Earth's systems and water (USGS shares of salt and fresh water), protecting
resources (EPA, WaterSense, NOAA), gravity, the Sun and stars, shadows and
Moon phases (NASA; shadow lengths computed for about 40° N), and
engineering solutions.

## Seeded AP Literature and AP English Language courses

`php artisan db:seed --class=ApLiteratureSeeder` (also called from
`DatabaseSeeder`) and `php artisan course:seed-ap-literature --teacher=EMAIL
[--student=EMAIL|--no-student] --force` work exactly like their AP Biology
twins (same owner checks, quota check, idempotent slugs, private course row,
slug `aplit`, demo accounts `aplit@example.com` / `aplit-student@example.com`).
It runs on the shared Curriculum classes like the other ten
(`ApLiteratureSeeder extends CurriculumSeeder`, `SeedApLiterature extends
SeedCurriculum`, `prefix`/`slug`/`attribution_markers` in its `course.yaml`),
but keeps its own lint. Data lives under
`apps/api/database/seeders/data/ap-literature/`, same layout as AP Biology,
nine units in the CED order (Short Fiction / Poetry / Longer Fiction or Drama,
three times) over 32 weeks plus an exam-prep guide (week 33) and a practice
exam shaped like the real one (55 MC in five passage sets, then three 6-point
essays). It is 74 files against the per-teacher cap, so one teacher owning
it and another seeded course needs the cap raised accordingly (147 with AP
Biology).

Two differences from biology. The literature CED has skills, not numbered
topics, so a `topic_code` is a CED skill code (`1.A` ... `7.E`, listed once
under `skills` in `course.yaml`; each unit lists the skills the CED gives it;
each week's `topics` are its focus skills). A top-level `skills` key is what
switches `Curriculum\Course` into this mode (`bySkill()`: `topics()` returns
the skills, `unitTopics()` the unit's skills, descriptions say "CED skills"). And every quoted text must be in
the US public domain: week files list their `texts` with year and a link, an
item's `source` carries the work's year in parentheses (or is `general
knowledge`), and the lint rejects anything after
`Lint::PUBLIC_DOMAIN_THROUGH` (1930; bump it each January). The lint lives in
`Database\Seeders\ApLiterature\Lint`, not the test, so it can run on one
unit (`(new Lint($course))->run([3])`); `ApLiteratureContentTest` runs it over
everything.

**AP English Language and Composition** (`ApEnglishLanguageSeeder`,
`course:seed-ap-english-language`, slug `aplang`, site slug
`/courses/ap-english-language`, demo accounts `aplang@example.com` /
`aplang-student@example.com`) is the same kind of course: skills mode (the
CED's 22 skills, `1.A` ... `8.C`), nine units with this course's own titles
(the CED leaves them to the teacher), 32 weeks, an exam-prep guide and a
practice exam in the May 2027 shape (45 MC in five sets, reading and
revision, then synthesis, rhetorical analysis and argument, each out of 6).
It is original writing around public-domain arguments, linted by the same
`ApLiterature\Lint` through the `lint:` block of its `course.yaml`, which
overrides AP Literature's defaults: `practice_exam` (the exam's shape),
`original_sources` (`written for this course`, for invented revision drafts
and synthesis sources, which must never pose as real people or
publications), `us_government_works: true` (a post-1930 federal work is
allowed when its `texts` entry says `us_government_work: true` and its
`source` says `U.S. government work`) and `text_hosts`. Martin Luther King
Jr.'s speeches and other copyrighted modern writing are described, never
quoted. `ApEnglishLanguageContentTest` runs the lint and tests those
settings. Every quotation was checked word for word against the Project
Gutenberg text named in `ATTRIBUTION.md`. It is 74 files against the cap;
on a server, `php artisan course:seed-ap-english-language
--teacher=you@example.com --no-student --force`.

## Usage analytics

First-party and cookieless, for a K-12 audience: nothing is stored that
names or follows a person. `App\Support\Metrics` keeps only daily counters
in `daily_metrics` (day, metric, dim, count): no IP, user id, visitor id,
cookie, query string or full referrer. The SPA (`services/analytics.ts`,
called from `app-root` on load and every navigation) posts the settled
path to `POST /api/analytics/view` (own `analytics` limiter, always 204)
with credentials omitted, so a signed-in visitor is counted anonymously
too. Only the first page of a tab carries `visit` (a sessionStorage flag
that never leaves the browser), the referrer (kept as its site, never
this one) and `utm_source`. Nothing is sent under Do Not Track, Global
Privacy Control or `navigator.webdriver`; the API drops bot user agents.
The route skips Sanctum's stateful pipeline (`withoutMiddleware`), which
would demand a CSRF token and write a `sessions` row (IP, user agent) per
view. `Metrics::classify` keeps only shapes the SPA routes (anything else is
`(other)`): a page a guest can open is counted at its canonical address,
any other id becomes `:id` (`/attempts/:id`, a private `/courses/:id`), and
any course address also bumps `course_view` by course id. Referrers and
campaigns go through `bumpCapped` (200 a day, then `(other)`). The limiter
is generous (1,200/min per IP: a school shares one address). There is no
scheduler: `php artisan analytics:prune [--days=400]` from cron or by hand.
`CoursePracticeController::check` bumps `practice_check` and a branch
bumps `branch`, per course. Sign-ups are read from `users`.
`/admin/analytics` shows the last 7, 30 or 90 days. Never add a counter
keyed on a person.

## Math in text

Author text (prompts, stimuli, choices, explanations, guides) may carry LaTeX
between `\(` and `\)` inline or `\[` and `\]` on its own line;
`services/math.ts` and `App\Support\MathText` agree on that and must change
together. **Dollar signs are never delimiters**: the elementary courses write
money as $5. Temml (MIT, pinned) turns the LaTeX into a MathML *tree*, which
`drawMath` builds with `createElementNS` through an allowlist of MathML Core
elements and layout-only attributes (no `\href`, colour, class or style), so
rich-text's no-HTML rule holds; the vdom never owns a formula's children
(`mathNode` renders an empty span the service fills). Temml (~170 KB) is a
lazy chunk: `rich-text` awaits `loadMath()` in `componentWillLoad` only when
its text has math, and shows the source until then or when the LaTeX does not
parse. Answer choices go through `textWithMath` (plain text unless they have
math, then `<rich-text inline>`, which reads no `*` marks) and their inputs
take `mathLabel` as `aria-label`, because a label's name cannot reach into a
shadow root. A displayed formula scrolls sideways on a phone and so takes
`tabindex=0`. Read-aloud speaks formulas as words (`speakMath`: "x squared
plus 1"); screen readers read the MathML. The question editor previews any
question with math and flags unclosed delimiters, and `ContentLint` fails a
seeded item or guide with one. Fonts: `--font-math` in `tokens.css`.

## Math answers

An `expression` question (`QuestionType::Expression`, "Math expression")
takes a math answer and marks it right when it is *equal* to the key, not
when it looks the same. Its `answer` is `{kind, value, latex?, vars?,
domain?, form?, tolerance?}`: `kind` is `expression`, `equation`, `point`
or `list` (solutions such as `x = 2, x = -3`, or `none`), mirrored as
`EXPRESSION_KINDS` with `EXPRESSION_FORMS` (`exact`, `factored`,
`expanded`, `lowest_terms`, expression kind only). `App\Support\Math\MathExpr`
is our own parser and evaluator (no `eval`, no computer-algebra system:
the hosts are shared PHP): it reads the ASCII that MathLive sends and what
a person types (`2(x+3)`, `sqrt(x)`, `x^2`, `≤`, implicit multiplication,
`sin(x)^2`), and `App\Support\Math\Equivalence` compares by evaluating both
sides at 12 seeded random points in `domain` (default −10..10), relative
tolerance 1e-7 plus the item's `tolerance`; an equation matches a nonzero
multiple of the key. `QuestionRules::expressionError` refuses a key that
does not parse or cannot be evaluated. The type allows a manual grade, so a
teacher can overrule the checker.

Students answer in `math-input`: MathLive's `<math-field>` (MIT, pinned,
~800 KB, a lazy chunk loaded by `services/math-keyboard.ts`; fonts copied
to `/assets/mathlive/fonts`, sounds and the menu off) with its on-screen
keyboard on touch screens, or a plain text box until it loads. A response
is `{ascii, latex}`: the server grades `ascii` and views draw `latex`
(`answerView` in `rich-text.tsx`). The field is never written while it
has focus (an echo of an earlier keystroke would drop newer ones).

A `numeric` answer box is a text input (`numericResponse`): a plain number
is sent as a number, and anything else (`3/4`, `2 1/2`, `1,000`) as text
that `AttemptGrader::numberFrom` reads.

## Randomized numbers

Any question may carry `params` (`questions.params`, `App\Support\Math\Params`,
`QuestionParams` in `@24hc/shared`): `{vars: {a: {min, max, step?} |
{choices: [...]}}, let?: {c: "a*b"}, when?: ["a != b"]}`, one-letter names
(never e). Text fields write `{a}` for a value and `{+a}` for a signed term
("+ 3" / "- 3"); only declared names are replaced, and braces stay where
LaTeX needs them (`\frac{a}{b}`, `x^{n}`). A numeric answer's `value` may
be a formula over the names, an expression answer and fill-in accepted
answers may use `{a}`. `QuestionRules::shapeError` checks the params (200
seeded draws must each meet `when` within 100 tries) and the question as
drawn on five samples.

**Only the server draws**, with xorshift32 from a seed, so a draw is the
same on reload and on every PHP build: an attempt uses
`attempt-<id>-q<question>` (`AttemptGrader::seed`; grading keeps the values
in `answers.drawn` and the drawn key in `graded_answer`, so the review keeps
its numbers after the author edits), a practice run the seed its page picks
(`?seed=` on show, `seed` on check; "Try again" draws a new run), a print
version `view-<test>-<A..Z>` (`GET /api/tests/{id}?version=B`; the print
page offers A–D and starts at A), and any other non-author view
`view-<test>`. Only the author's own view carries `params` and the text as
written (`QuestionPayload` `withParams`); `{a}` never reaches a student.
The editor's "Random numbers" section edits them and asks
`POST /api/questions/preview` (authors only, writes nothing) for three
sample draws.

## Shown work and rubrics

A question's `work` (`{required, check}`, null = none) gives students a
`work-steps` list of `math-input` steps under their answer (at most 30,
`ResponseRules::STEPS_MAX`), saved with the attempt as `work` beside
`responses` (`answers.work`; payload `steps`). With `check`, each step is
compared with the student's own step before it, never with the key, through
`POST /api/math/step` (`MathStepController`: equal expressions, or
equations whose difference changes only by a nonzero factor; own
`math-step` limiter, guests too since it reveals nothing) and marked equal
or not. Practice keeps steps on the page only; print leaves lined space.

A `rubric` (`[{text, points}]`, at most 10 rows, adding up to the question's
points: `QuestionRules`) makes the question **hand-graded**:
`AttemptGrader::score` returns null for it (practice says to compare), the
grader ticks rows (`rubric_marks` on `PUT /api/attempts/{a}/answers/{x}`,
summed by the server; typed `awarded` wins), and the review shows which
rows were given. The rubric is snapshotted into `graded_answer` and sent
only with answers. `Question::gradableByHand()` (the type allows it, or the
question has work or a rubric) gates hand grading; the payload's
`gradable_by_hand` tells the grading views. Photos of paper work and AI
feedback are not built (open decisions in the plan).

## Proofs

Two question types for proofs (`QuestionType::ProofOrder`/`ProofTable`,
"Proof blocks" and "Two-column proof"; `maxOptions()` 20 for both).

- **`proof_order`** (proof blocks, after Illinois's PrairieLearn Proof
  Blocks): `options` are the blocks, each a statement with its reason;
  `answer` is `[{block, after: [...]}]` for the blocks that belong (any
  other block is a distractor). Grading is by dependency, not one order:
  any order in which each block comes after its `after` blocks is right
  (`AttemptGrader::scoreProofOrder`). With `partial_credit`, points ×
  max(0, 1 − mistakes/needed), a mistake being a distractor used, a needed
  block missing, or a block placed before one it needs. `QuestionRules`
  refuses duplicate blocks, `after` pointing outside the proof and cycles.
  The response is the list of block indices; the student builds it in
  `proof-builder` with buttons only (Add, ↑, ↓, Remove, and a status line),
  so the keyboard and switch path is the only path; the bank is shuffled
  like options. Views show the key as one valid order (`proofOrder()` in
  `question-format.ts`).
- **`proof_table`** (two-column proof): `options` are the reason bank,
  `answer` the model proof `[{statement, reason}]` (1–20 rows). Students
  write rows in `proof-table-input` (reasons offered through a datalist,
  their own allowed); always hand-graded (`score` returns null); print
  draws an empty two-column table with the reason bank above it.

## Graphs

A `graph` question (`QuestionType::Graph`, "Graph") is answered by
plotting. Its `questions.graph` (`GraphConfig`, sent to students) is
`{kind, x: [min, max], y?: [min, max], step?}`, `kind` one of `points`,
`line`, `number_line` (`GRAPH_KINDS`, mirrored from
`App\Support\Math\Graph::KINDS`); every value is a multiple of `step`
(default 1) inside the window, at most 40 steps an axis. The `answer` has
the shape of a right response: points `[[x, y], ...]` (1–10, any order),
a line's two points (any two different points on the same line are
right), or number-line marks `[{from, to, from_closed, to_closed}]`
(1–5, any order; a null end is an arrow, `from = to` closed is a dot).
`Graph::matches` grades exactly (no partial credit); a teacher may
overrule by hand. No random numbers on graph questions yet.

Students plot in `graph-input`, our own SVG (no chart library): a click or
tap snaps to the step and plots or removes, and everything can also be
done with the form controls under it (typed x and y with "Plot point";
per mark, each end's closed dot, open dot or arrow and its value), so the
drawing is never the only way. The SVG is `role="img"` with the plot read
out (`formatGraph` in `services/graph.ts`, the same words as
`Graph::format`). It sits on `--color-figure-surface` and draws with the
fixed `--color-figure-ink`/`-line`/`-accent` from `tokens.css`, since
figures are light in every palette. Print draws the empty window
(`blank`); the editor plots the key in the same component.

## Shuffled options

Wherever a student answers, multiple-choice and select-all options are shown
in a shuffled order (`services/option-order.ts`): seeded per attempt
(`attempt-<id>`: the same on reload and in the review, new on a retake) and
per practice run. It is purely presentational. Responses, answers and
`option_explanations` stay in authored indices, so `AttemptGrader` and every
teacher view (editor, `page-test`, results, print and its answer key) are
unchanged. A question whose options point at each other ("All of the
above", "Both A and B", "A and C only") keeps its authored order, and so do
true/false items.

## Gotchas

**Denylist over the `Role` enum — the recurring defect class.** Writing
`role === Student ? … : public` has broken three times, twice *after* the lesson
was applied elsewhere; `Role::Admin` is what grew the enum. **Always allowlist.**
Regression tests iterate `Role::cases()` so a fourth role is invalid-by-default.

**Both `throttle:60,1` groups share one limiter bucket.** `ThrottleRequests`
keys an authenticated request on `sha1(user id)` alone, so a signed-in user has
a single 60/min budget spanning the public directory *and* the authenticated
endpoints. Tuning either number tunes both.

**All guest requests share one per-IP throttle bucket.** `ThrottleRequests`
keys a guest on `sha1(domain|ip)` with no route component, and the limit is
not part of the key, so `GET /api/site` (60/min) and the four `throttle:6,1`
auth routes (`/api/auth/register`, `forgot-password`, `reset-password`,
`oauth/complete`) increment one counter: six page loads can spend the
registration budget. The web `POST /register` and `POST /login` carry no
throttle middleware. In Pest, keep any one test under six guest requests
through throttled routes.

**Notification payloads are frozen at write time.** Redaction is read-time, not
retroactive — a promoted teacher's old `ConnectionRequested` still carries
`role: teacher`. Matters before any feature re-renders historical payloads.

**404, not 422/403, for student<->student and deactivated connection targets.** A
distinguishable 422 let a caller walk the id space.

## Conventions

- Conventional commits with optional scope: `feat(web):`, `fix:`, `test(api):`.
- Feature branches start from `dev` and PR into `dev`; `master` only ever
  receives `dev`, through a dev -> master PR merged with **a merge commit, never
  squash** — a squash leaves `master` with commits `dev` lacks, and the next
  dev -> master PR reports conflicts on identical trees.
- Don't commit into `docs/` or `.superpowers/` expecting them to travel; both
  are gitignored.

## Deploys

Push to `dev` -> staging, push to `master` -> production. Both gated on CI
(`needs: [api, web]` in the single `.github/workflows/ci.yml`). The deploy job
first checks that its commit is still the branch's head and skips itself if
not, so back-to-back merges deploy only the newest commit (runs can finish
their tests out of order; `concurrency` only serializes them). There is no
manual trigger — a push is the only way to deploy, and merging a PR into either
branch is a push.

The deploy runs migrations (`migrate --force`) and recreates the
`public/storage` symlink (`storage:link --force`, deliberately not `|| true` —
a permissions failure there 404s every avatar behind an otherwise green deploy).

**Deploys have been on hold by standing instruction. Confirm with the user
before pushing or merging into either branch.** Check `git log
origin/master..origin/dev` first — that is what production is missing, and it
has accumulated in large batches before.
