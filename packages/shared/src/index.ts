export type Role = 'teacher' | 'student' | 'admin' | 'tutor' | 'assistant' | 'guardian';

/** Roles a user may choose for themselves. Admin is assigned, never requested. */
export type RegistrationRole = Exclude<Role, 'admin'>;

/**
 * Mirrors `App\Enums\Role`: every case, its label, in enum order. The three
 * capability lists below mirror the enum's allowlists of the same names; an
 * API test asserts both directions. Branch on these, never on a role literal
 * compared with `===` or `!==`: a role added later should be refused by
 * default (the recurring defect class in CLAUDE.md).
 */
export const ROLES: TaxonomyOption<Role>[] = [
  { value: 'teacher', label: 'Teacher' },
  { value: 'student', label: 'Student' },
  { value: 'admin', label: 'Admin' },
  { value: 'tutor', label: 'Tutor' },
  { value: 'assistant', label: 'Teacher assistant' },
  { value: 'guardian', label: 'Parent or guardian' },
];

/** `Role::selfAssignable()`, in the order registration offers them. */
export const REGISTRATION_ROLES: RegistrationRole[] = ['teacher', 'student', 'tutor', 'assistant', 'guardian'];

/** `Role::authors()`: writes, assigns and grades tests, materials and courses. */
export const AUTHOR_ROLES: Role[] = ['teacher', 'tutor'];

/** `Role::isPublic()`: in the directory, with a public profile. */
export const PUBLIC_ROLES: Role[] = ['teacher', 'tutor'];

/** `Role::supportsStudents()`: reads a connected student's assignments. */
export const SUPPORTER_ROLES: Role[] = ['tutor', 'assistant', 'guardian'];

/** `Role::seesConnectedStudentAnswers()`: opens a connected student's submitted assigned attempts. */
export const STUDENT_ANSWER_VIEWER_ROLES: Role[] = ['guardian'];

/** `Role::receivesShares()`: may be shared a material by a connected author. */
export const SHARE_RECIPIENT_ROLES: Role[] = ['teacher', 'student', 'tutor', 'assistant'];

/** `Role::gradesForConnectedTeachers()`: hand-grades a connected teacher's assignments. */
export const CONNECTED_GRADER_ROLES: Role[] = ['assistant'];

/** `Role::comments()`: may comment on anything they can see. */
export const COMMENTER_ROLES: Role[] = ['teacher', 'student', 'tutor', 'assistant', 'guardian'];

/** `Role::moderatesComments()`: may delete anyone's comment. */
export const COMMENT_MODERATOR_ROLES: Role[] = ['admin'];

/** Mirrors `Role::tracksStudyProgress()`: keeps their own course progress. */
export const STUDY_PROGRESS_ROLES: Role[] = ['teacher', 'student', 'tutor', 'assistant', 'guardian'];

/** Mirrors `Role::screensAge()`: sign-up asks birth month and year, never stored. */
export const AGE_SCREEN_ROLES: Role[] = ['student', 'assistant'];

/** Mirrors `Role::joinsClasses()`: joins a class with its code. Classes belong to AUTHOR_ROLES. */
export const CLASS_MEMBER_ROLES: Role[] = ['student'];
/** May choose a look for a connected student (Role::setsLooksForStudents). */
export const LOOK_SETTER_ROLES: Role[] = ['guardian'];

/** Absent or unknown roles answer false. */
export function hasRole(list: readonly Role[], role: Role | null | undefined): boolean {
  return role !== null && role !== undefined && list.includes(role);
}

export function roleLabel(role: Role | null | undefined): string {
  return ROLES.find((r) => r.value === role)?.label ?? 'Member';
}

export interface User {
  id: number;
  name: string;
  email: string;
  email_verified_at: string | null;
  role: Role;
  /** Their own look (a Palette value); null or absent follows the site. */
  look?: Palette | null;
  /** A look someone else set for them, shown while they have none of their own. */
  assigned_look?: AssignedLook | null;
}

/** GET /api/user `assigned_look`: a guardian's pick, else their latest class's. */
export interface AssignedLook {
  look: Palette;
  from: 'guardian' | 'class';
  /** The guardian's name or the class's name. */
  name: string;
}

/** GET|PUT /api/students/{id}/look, for a connected guardian. */
export interface StudentLook {
  look: Palette | null;
  chosen_by_you: boolean;
  student_has_own: boolean;
}

export type Subject =
  | 'math'
  | 'science'
  | 'english-language-arts'
  | 'social-studies'
  | 'art'
  | 'music'
  | 'pe'
  | 'world-languages'
  | 'computer-science'
  | 'special-education'
  | 'other';

export type GradeLevel =
  | 'kindergarten'
  | 'grade-1'
  | 'grade-2'
  | 'k-2'
  | 'grade-3'
  | 'grade-4'
  | 'grade-5'
  | '3-5'
  | 'grade-6'
  | 'grade-7'
  | 'grade-8'
  | '6-8'
  | '9-12'
  | 'higher-ed';

export interface TaxonomyOption<T> {
  value: T;
  label: string;
}

export const SUBJECTS: TaxonomyOption<Subject>[] = [
  { value: 'math', label: 'Math' },
  { value: 'science', label: 'Science' },
  { value: 'english-language-arts', label: 'English/Language Arts' },
  { value: 'social-studies', label: 'Social Studies' },
  { value: 'art', label: 'Art' },
  { value: 'music', label: 'Music' },
  { value: 'pe', label: 'PE' },
  { value: 'world-languages', label: 'World Languages' },
  { value: 'computer-science', label: 'Computer Science' },
  { value: 'special-education', label: 'Special Education' },
  { value: 'other', label: 'Other' },
];

export const GRADE_LEVELS: TaxonomyOption<GradeLevel>[] = [
  { value: 'kindergarten', label: 'Kindergarten' },
  { value: 'grade-1', label: 'Grade 1' },
  { value: 'grade-2', label: 'Grade 2' },
  { value: 'k-2', label: 'K-2' },
  { value: 'grade-3', label: 'Grade 3' },
  { value: 'grade-4', label: 'Grade 4' },
  { value: 'grade-5', label: 'Grade 5' },
  { value: '3-5', label: '3-5' },
  { value: 'grade-6', label: 'Grade 6' },
  { value: 'grade-7', label: 'Grade 7' },
  { value: 'grade-8', label: 'Grade 8' },
  { value: '6-8', label: '6-8' },
  { value: '9-12', label: '9-12' },
  { value: 'higher-ed', label: 'Higher Ed' },
];

/** Shared by tests (C1), materials (C2) and courses. Mirrors App\Enums\Visibility. */
export type Visibility = 'private' | 'public';

export const VISIBILITIES: TaxonomyOption<Visibility>[] = [
  { value: 'private', label: 'Private' },
  { value: 'public', label: 'Public' },
];

export type QuestionType =
  | 'multiple_choice'
  | 'multi_select'
  | 'true_false'
  | 'short_answer'
  | 'numeric'
  | 'fill_blank'
  | 'long_answer'
  | 'expression'
  | 'proof_order'
  | 'proof_table'
  | 'graph';

export const QUESTION_TYPES: TaxonomyOption<QuestionType>[] = [
  { value: 'multiple_choice', label: 'Multiple choice' },
  { value: 'multi_select', label: 'Select all that apply' },
  { value: 'true_false', label: 'True / false' },
  { value: 'short_answer', label: 'Short answer' },
  { value: 'numeric', label: 'Numeric' },
  { value: 'fill_blank', label: 'Fill in the blank' },
  { value: 'long_answer', label: 'Long answer' },
  { value: 'expression', label: 'Math expression' },
  { value: 'proof_order', label: 'Proof blocks' },
  { value: 'proof_table', label: 'Two-column proof' },
  { value: 'graph', label: 'Graph' },
];

/** The marker a `fill_blank` prompt must contain; the attempt view replaces it with an input. */
export const BLANK_MARKER = '____';

/** Types a teacher may grade by hand. Mirrors QuestionType::allowsManualGrade(). */
export const MANUAL_GRADE_TYPES: QuestionType[] = ['short_answer', 'fill_blank', 'long_answer', 'expression', 'proof_order', 'proof_table', 'graph'];

/** Types whose `options` are required (QuestionType::hasOptions). */
export const OPTION_TYPES: QuestionType[] = ['multiple_choice', 'multi_select', 'proof_order', 'proof_table'];

/**
 * A proof_order answer row: a block (option index) that belongs in the proof
 * and the blocks that must come before it. Blocks not listed are distractors.
 */
export interface ProofBlockRule {
  block: number;
  after: number[];
}

/** What a graph question plots (App\\Support\\Math\\Graph::KINDS). */
export type GraphKind = 'points' | 'line' | 'number_line';
export const GRAPH_KINDS: TaxonomyOption<GraphKind>[] = [
  { value: 'points', label: 'Points on a grid' },
  { value: 'line', label: 'A line on a grid' },
  { value: 'number_line', label: 'A number line' },
];

/** A graph question's window, sent to students: every value is a multiple of `step` inside it. */
export interface GraphConfig {
  kind: GraphKind;
  x: [number, number];
  /** Grids only. */
  y?: [number, number];
  step?: number;
}

export type GraphPoint = [number, number];

/** A number-line mark: an end of null runs off the line (an arrow); from = to is a dot. */
export interface NumberLineMark {
  from: number | null;
  to: number | null;
  from_closed: boolean;
  to_closed: boolean;
}

/** One row of a two-column proof: the model proof's, or a student's. */
export interface ProofRow {
  statement: string;
  reason: string;
}

export interface TestAuthor {
  id: number;
  name: string;
}

export interface NumericAnswer {
  value: number;
  tolerance?: number;
}

/** What an `expression` answer is compared as. Mirrors App\Support\Math\Equivalence::KINDS. */
export type ExpressionKind = 'expression' | 'equation' | 'point' | 'list';
export const EXPRESSION_KINDS: TaxonomyOption<ExpressionKind>[] = [
  { value: 'expression', label: 'Expression (any equal form)' },
  { value: 'equation', label: 'Equation' },
  { value: 'point', label: 'Point or ordered pair' },
  { value: 'list', label: 'List of solutions (any order)' },
];

/** A way of writing the answer the teacher may require. Mirrors Equivalence::FORMS. */
export type ExpressionForm = 'exact' | 'factored' | 'expanded' | 'lowest_terms';
export const EXPRESSION_FORMS: TaxonomyOption<ExpressionForm>[] = [
  { value: 'exact', label: 'Exact (no decimals)' },
  { value: 'factored', label: 'Factored' },
  { value: 'expanded', label: 'Expanded' },
  { value: 'lowest_terms', label: 'Fraction in lowest terms' },
];

/**
 * An `expression` question's answer. `value` is plain math (2x + 6,
 * y = 2x + 1, (2, -5), x = 2 or x = -3, none) and is what the server
 * grades; `latex` is the same answer for display. Graded by evaluating
 * both at random points in `domain` (default [-10, 10]).
 */
export interface ExpressionAnswer {
  kind: ExpressionKind;
  value: string;
  latex?: string | null;
  vars?: string[];
  domain?: [number, number];
  form?: ExpressionForm | null;
  tolerance?: number;
}

/** A student's answer from the math keyboard: `ascii` is graded, `latex` is shown back. */
export interface MathResponse {
  ascii: string;
  latex?: string;
}

/**
 * `answer`, `explanation` and `option_explanations` are ABSENT (not null)
 * unless the viewer may see answers: each per-option rationale says whether
 * its option is the right one. `stimulus` is shared context (a passage or
 * data table) repeated verbatim across a set of consecutive questions; views
 * collapse identical neighbours into one block.
 */
export interface Question {
  id: number;
  position: number;
  type: QuestionType;
  prompt: string;
  stimulus: string | null;
  /** A picture the question shows; `url` is a signed link, valid for hours. */
  figure?: QuestionFigure | null;
  options: string[] | null;
  points: number;
  partial_credit: boolean;
  /** fill_blank only: false means the teacher grades it by hand. */
  auto_grade: boolean;
  answer?: unknown;
  explanation?: string | null;
  option_explanations?: (string | null)[] | null;
  /** Randomized numbers; sent to the test's author only (everyone else gets a draw). */
  params?: QuestionParams | null;
  /** The student writes steps; null when not. */
  work?: QuestionWork | null;
  /** Graph questions: the grid or number line. */
  graph?: GraphConfig | null;
  /** How a grader shares out the points; sent with the answers. */
  rubric?: RubricRow[] | null;
}

/** Shown work: `required` asks for it, `check` marks each step against the one before. */
export interface QuestionWork {
  required: boolean;
  check: boolean;
}

/** One rubric row: what the answer shows, and its points (the rows add up to the question's). */
export interface RubricRow {
  text: string;
  points: number;
}

/** `POST /api/math/step`: is a step equal to the one before it? */
export type StepVerdict = 'equal' | 'different' | 'unknown';

/** One random value: a range (with an optional step) or a list to pick from. */
export type ParamVar = { min: number; max: number; step?: number } | { choices: number[] };

/**
 * Randomized numbers (App\Support\Math\Params): one-letter names, written
 * `{a}` (or `{+a}` for a signed term) in the question's text. `let` works
 * values out from earlier ones; `when` lists conditions every draw meets.
 */
export interface QuestionParams {
  vars: Record<string, ParamVar>;
  let?: Record<string, string>;
  when?: string[];
}

/** One preview draw from `POST /api/questions/preview`. */
export interface QuestionSample {
  values: Record<string, string>;
  prompt: string;
  stimulus: string | null;
  options: string[] | null;
  answer: unknown;
}

export interface QuestionFigure {
  id: number;
  url: string;
  /** What a screen reader says in the picture's place. */
  alt: string;
}

export interface QuestionInput {
  id?: number;
  type: QuestionType;
  prompt: string;
  stimulus?: string | null;
  /** One of the author's uploaded pictures, or one the test already shows. */
  figure_id?: number | null;
  figure_alt?: string | null;
  options?: string[];
  option_explanations?: (string | null)[] | null;
  answer: unknown;
  points?: number;
  partial_credit?: boolean;
  auto_grade?: boolean;
  explanation?: string | null;
  params?: QuestionParams | null;
  work?: QuestionWork | null;
  /** Graph questions: the grid or number line. */
  graph?: GraphConfig | null;
  rubric?: RubricRow[] | null;
}

export interface TestSummary {
  id: number;
  title: string;
  subject: Subject;
  grade_level: GradeLevel;
  /** Curriculum standard codes ("3.NF.A.1"); empty when untagged. */
  standards: string[];
  visibility: Visibility;
  published_at: string | null;
  question_count: number;
  author: TestAuthor;
  /** Only on GET /api/tests (the author's own list). */
  assignment_count?: number;
}

export interface Test extends TestSummary {
  description: string | null;
  /** The author's switch for the test's discussion and its questions' threads. */
  comments_enabled: boolean;
  copied_from_id: number | null;
  questions: Question[];
  created_at: string;
  updated_at: string;
}

/** GET /api/tests/{id}: the test plus the viewer's relationship to it. */
export interface TestView extends Test {
  is_author: boolean;
  assignment: { id: number; due_at: string | null } | null;
  open_attempt_id: number | null;
  can_copy: boolean;
}

export interface TestInput {
  title: string;
  description?: string | null;
  subject: Subject;
  grade_level: GradeLevel;
  /** Omit to leave a test's codes unchanged; [] clears them. */
  standards?: string[];
  questions: QuestionInput[];
}

/** Decimals arrive as strings ("2.00") from Laravel's decimal cast. */
export interface AttemptSummary {
  id: number;
  test_id: number;
  assignment_id: number | null;
  started_at: string;
  submitted_at: string | null;
  score: string | null;
  max_score: string | null;
  graded_at: string | null;
  ungraded_count: number;
}

export interface AttemptQuestion extends Question {
  response: unknown;
  /** Present after submit. */
  answer_id?: number;
  awarded?: string | null;
  graded_answer?: { answer: unknown; points: number; rubric?: RubricRow[] } | null;
  /** The student's written steps. */
  steps?: MathResponse[] | null;
  /** Rubric rows the grader ticked (indices). */
  rubric_marks?: number[] | null;
  /** After submit: whether a grader may set the points by hand. */
  gradable_by_hand?: boolean;
}

export interface AttemptTestRef {
  id: number;
  title: string;
  subject: Subject;
  grade_level: GradeLevel;
}

export interface Attempt extends AttemptSummary {
  student: TestAuthor;
  test: AttemptTestRef;
  questions: AttemptQuestion[];
}

export interface MyAttempt extends AttemptSummary {
  test: AttemptTestRef;
}

export interface MyAssignment {
  id: number;
  due_at: string | null;
  test: AttemptTestRef & { question_count: number; author: TestAuthor };
  latest: AttemptSummary | null;
  best: AttemptSummary | null;
}

/**
 * GET /api/tests/{id}/gradebook and /api/courses/{id}/gradebook: the
 * author's scores as a table, which the SPA saves as CSV. Cells are numbers
 * (null: nothing submitted) or text (names, dates).
 */
export interface Gradebook {
  title: string;
  columns: string[];
  rows: (string | number | null)[][];
}

/** `GET /api/students/{id}/assignments`, for a connected supporter. */
/** One row of `GET /api/grading`: a submitted attempt with answers still to grade. */
export interface GradingQueueItem extends AttemptSummary {
  student: TestAuthor;
  test: { id: number; title: string };
  /** The assigning teacher: the caller themselves, or a teacher they assist. */
  teacher: TestAuthor;
}

export interface StudentAssignments {
  student: TestAuthor;
  data: MyAssignment[];
}

/** A class as everyone who can see it sees it (`App\Support\Classrooms`). */
export interface ClassSummary {
  id: number;
  name: string;
  grade_level: GradeLevel | null;
  /** The look its students see until they pick their own; null follows the site. */
  look: Palette | null;
}

/** `GET /api/classes` for an author: the classes they teach. */
export interface TeacherClass extends ClassSummary {
  join_code: string;
  join_open: boolean;
  student_count: number;
  assignment_count: number;
}

/** `GET /api/classes` for a student: the classes they joined. Never the roster. */
export interface StudentClass extends ClassSummary {
  teacher: { id: number; name: string };
  joined_at: string;
}

/** `POST /api/classes/join`: `joined` is false when they were already in it. */
export interface JoinedClass extends ClassSummary {
  teacher: { id: number; name: string };
  joined: boolean;
}

export interface ClassStudent {
  id: number;
  name: string;
  joined_at: string;
}

/** One test assigned to the whole class; `course` when it came in with a course. */
export interface ClassAssignment {
  id: number;
  test: { id: number; title: string; question_count: number };
  course: { id: number; title: string } | null;
  due_at: string | null;
  /** Students on the roster who have submitted it. */
  submitted_count: number;
}

/** `GET /api/classes/{id}`, the owner's view. */
export interface ClassDetail extends ClassSummary {
  join_code: string;
  join_open: boolean;
  students: ClassStudent[];
  assignments: ClassAssignment[];
}

export interface ClassInput {
  name: string;
  grade_level: GradeLevel | null;
  join_open?: boolean;
  look?: Palette | null;
}

/** `POST /api/classes/{id}/assignments`: tests newly assigned, students given new work. */
export interface ClassAssignResult {
  tests: number;
  students: number;
}

export interface AssignmentRow {
  id: number;
  student: TestAuthor;
  due_at: string | null;
  latest: AttemptSummary | null;
  best: AttemptSummary | null;
}

export interface AssignmentResult {
  assignment_id: number;
  student: TestAuthor;
  due_at: string | null;
  attempts: AttemptSummary[];
  latest: AttemptSummary | null;
  best: AttemptSummary | null;
}

export interface AssignResult {
  id: number;
  status: 'assigned' | 'not_found';
}

export type LibrarySort = 'recent' | 'title';

export interface LibraryFilters {
  /** A standard code or its start ("3.NF"); tests and materials only. */
  standard?: string;
  subject?: Subject;
  grade?: GradeLevel;
  q?: string;
  /** `title` sorts A→Z so a zero-padded course title reads in course order. Default `recent`. */
  sort?: LibrarySort;
  /** Only this teacher's public work (their profile page). An unknown id is an empty page. */
  author?: number;
  page?: number;
}

/**
 * The per-file upload cap, in bytes. A LITERAL, not `10 * 1024 * 1024`:
 * TaxonomyMirrorTest reads it with a digit-capturing regex, the same way it
 * reads enum `value:` entries, and asserts it equals
 * `config('materials.max_file_kb') * 1024` on the PHP side. 10 MB.
 */
export const MAX_MATERIAL_BYTES = 10485760;

/** A material as it appears in any list (own, shared-with-me, library). */
export interface MaterialSummary {
  id: number;
  title: string;
  subject: Subject;
  grade_level: GradeLevel;
  standards: string[];
  visibility: Visibility;
  published_at: string | null;
  /** The client filename, basenamed and truncated to 255 by the server. */
  original_name: string;
  /** Server-detected, never the client's claim. */
  mime_type: string;
  size_bytes: number;
  author: TestAuthor;
}

export interface Material extends MaterialSummary {
  description: string | null;
  created_at: string;
  updated_at: string;
}

/**
 * The shape of EVERY single-material response: show, create, update, publish
 * and unpublish all return this, so a spread-merge after an action can never
 * drop `download_url`. That URL is a 15-minute signed link.
 */
export interface MaterialView extends Material {
  is_author: boolean;
  shared_with_me: boolean;
  download_url: string;
  /** The viewer's own "done" mark; null when no progress is kept for them (guest, admin, author). */
  progress: MaterialProgress | null;
}

/** PUT|DELETE /api/materials/{id}/done, and MaterialView.progress. */
export interface MaterialProgress {
  done_at: string | null;
  /** A flashcard deck's cards the learner knows, as card keys (flashcards.ts cardKey). */
  known_cards: string[];
}

/**
 * The viewer's own progress on a test's practice runs. `best_max` is the
 * points the scorer could mark (short and long answers are left out), so
 * a best of 8 / 8 means every marked point; 0 when nothing could be.
 */
export interface PracticeProgress {
  best_score: number | null;
  best_max: number | null;
  runs: number;
  /** The latest finished run; null before the first. */
  done_at: string | null;
}

/** One item's entry in CourseView.progress: a finished practice run, or a material marked done. */
export interface CourseItemProgress {
  done_at: string | null;
  best_score: number | null;
  best_max: number | null;
}

/** An item of GET /api/materials/shared: a summary plus when it was shared. */
export interface SharedMaterial extends MaterialSummary {
  /** Null when the share-time alias is absent from the row. */
  shared_at: string | null;
}

/** A row of GET /api/materials/{id}/shares. `id` is the SHARE id, not the user's. */
export interface MaterialShare {
  id: number;
  user: TestAuthor & { role: Role };
  created_at: string;
}

/** Per-id outcome of POST /api/materials/{id}/shares. Never says why. */
export interface ShareResult {
  id: number;
  status: 'shared' | 'not_found';
}

/** Multipart create. `title` absent => the server uses the filename stem. */
export interface MaterialUpload {
  file: File;
  title?: string;
  description?: string | null;
  subject: Subject;
  grade_level: GradeLevel;
  standards?: string[];
}

/** Metadata-only update. The file itself is never replaceable. */
export interface MaterialUpdate {
  title: string;
  description?: string | null;
  subject: Subject;
  grade_level: GradeLevel;
  standards?: string[];
}

/**
 * A course's author and its row in any list (the author's shelf, the course
 * library). The counts are of what the VIEWER can see: on the shelf every
 * item, in the library only the public ones.
 */
/**
 * One public course in GET /api/library/catalog: every course a guest can
 * open, unpaginated, at its canonical address (the home page's course list).
 */
export interface CatalogCourse {
  id: number;
  title: string;
  subject: Subject;
  grade_level: GradeLevel;
  path: string;
  test_count: number;
  material_count: number;
}

/**
 * What a visitor tells the home page about themselves. Kept in their own
 * browser only; the API is sent one anonymous count per answer. Mirrors
 * App\Enums\VisitorType.
 */
export type VisitorType = 'teacher' | 'student-k-2' | 'student-3-5' | 'student-6-8' | 'student-9-12' | 'parent' | 'browsing';

export const VISITOR_TYPES: TaxonomyOption<VisitorType>[] = [
  { value: 'teacher', label: 'Teacher or tutor' },
  { value: 'student-k-2', label: 'Student, grades K-2' },
  { value: 'student-3-5', label: 'Student, grades 3-5' },
  { value: 'student-6-8', label: 'Student, grades 6-8' },
  { value: 'student-9-12', label: 'Student, grades 9-12' },
  { value: 'parent', label: 'Parent or guardian' },
  { value: 'browsing', label: 'Just looking' },
];

export interface CourseSummary {
  id: number;
  title: string;
  subject: Subject;
  grade_level: GradeLevel;
  visibility: Visibility;
  published_at: string | null;
  test_count: number;
  material_count: number;
  author: TestAuthor;
}

export type CourseItemKind = 'test' | 'material';

export interface CourseTestRef {
  id: number;
  title: string;
  visibility: Visibility;
  question_count: number;
}

export interface CourseMaterialRef {
  id: number;
  title: string;
  visibility: Visibility;
  original_name: string;
  mime_type: string;
  size_bytes: number;
  /** Not always the course's author: a branch keeps its original's materials. */
  author: TestAuthor;
}

/**
 * One entry of a course, in display order. `section` is a heading repeated
 * verbatim on every item of its group; views collapse identical neighbours,
 * the same way they collapse a question's stimulus. Exactly one of `test`
 * and `material` is present, as `kind` says.
 */
export interface CourseItem {
  id: number;
  position: number;
  section: string | null;
  kind: CourseItemKind;
  test?: CourseTestRef;
  material?: CourseMaterialRef;
}

/**
 * GET /api/courses/{id}, and every single-course write. A visitor sees only
 * the items that are themselves public; the author sees all of their own.
 */
export interface CourseView extends CourseSummary {
  description: string | null;
  created_at: string;
  updated_at: string;
  is_author: boolean;
  /** The public course this one was branched from; null when there is none the viewer can open. */
  branched_from: { id: number; title: string; author: TestAuthor } | null;
  /** Another teacher, on a public course. */
  can_branch: boolean;
  /** The viewer's latest branch of this course, if they have one. */
  my_branch_id: number | null;
  /** Thumbs up and down on the course discussion's approved comments. */
  comment_reactions: boolean;
  /** The look its pages show visitors with no look of their own; null follows the site. */
  look: Palette | null;
  items: CourseItem[];
  /** Where the course lives: `/courses/<slug>`, `/teachers/<handle>/<slug>` or `/courses/<id>`. */
  path: string;
  /**
   * The viewer's own progress, keyed by CourseItem id (only items with
   * any); null for a guest, an admin, an unverified account or the author.
   */
  progress: { items: Record<string, CourseItemProgress> } | null;
  /** Author only: the course's name under their handle, and its review state. */
  slug?: SlugState | null;
  /** Author only: the site-wide `/courses/<slug>` an admin gave it. */
  site_slug?: string | null;
  /** Author only: their approved handle, if any. */
  handle?: string | null;
}

/** Mirrors `App\Enums\SlugKind`, in enum order. */
export const SLUG_KINDS = ['teacher', 'teacher_course', 'site_course'] as const;
export type SlugKind = (typeof SLUG_KINDS)[number];

/** Mirrors `App\Enums\SlugStatus`, in enum order. */
export const SLUG_STATUSES = ['pending', 'approved', 'rejected', 'retired'] as const;
export type SlugStatus = (typeof SLUG_STATUSES)[number];

export interface SlugState {
  slug: string;
  status: SlugStatus;
}

/** GET|PUT /api/profile/handle. */
export interface HandleState {
  /** The approved handle, if any. */
  handle: string | null;
  /** The teacher's public page: `/teachers/<handle>` or `/teachers/<id>`. */
  path: string;
  /** The newest request: pending, rejected, or the approved handle itself. */
  request: SlugState | null;
}

/** GET /api/resolve: a vanity path to the id path the SPA routes on, and where the address bar belongs. */
export interface ResolvedPath {
  target: string;
  canonical: string;
}

export interface CourseItemInput {
  kind: CourseItemKind;
  /** The id of the TEST or MATERIAL, which must be the author's own. */
  id: number;
  section?: string | null;
}

export interface CourseInput {
  title: string;
  description?: string | null;
  subject: Subject;
  grade_level: GradeLevel;
  /** Left out, the course keeps its setting. */
  comment_reactions?: boolean;
  /** Left out, the course keeps its look; null follows the site. */
  look?: Palette | null;
  items: CourseItemInput[];
}

/** GET /api/courses/candidates: everything the editor may add, unpaginated. */
export interface CourseCandidates {
  tests: { id: number; title: string; visibility: Visibility; question_count: number }[];
  materials: { id: number; title: string; visibility: Visibility; original_name: string }[];
}

/**
 * GET /api/courses/{id}/tests/{testId}: practice mode. The test WITH its
 * answers (`answer`, `explanation`, `option_explanations` on every
 * question), because a public course lets anyone reveal them.
 */
export interface PracticeTest extends Test {
  /** `path`: the course's canonical address (see CourseView.path). */
  /** `look`: the course's look, shown on its pages to visitors with none of their own. */
  course: { id: number; title: string; path: string; look: Palette | null; author: TestAuthor };
  /** The viewer's own runs; null when nothing is kept for them. */
  progress: PracticeProgress | null;
}

/**
 * POST /api/courses/{id}/tests/{testId}/check. Plain numbers, not the
 * decimal strings an Attempt carries: no attempt is stored. `awarded` is
 * null for an item no scorer can mark (short and long answers, hand-graded
 * blanks); `ungraded_count` counts those, and `score` leaves them out.
 */
export interface PracticeResult {
  score: number;
  max_score: number;
  ungraded_count: number;
  results: { question_id: number; awarded: number | null; points: number }[];
  /** The viewer's runs after saving this one; null when nothing is kept (a guest). */
  progress: PracticeProgress | null;
}

/**
 * Mirrors App\Enums\GenerationStatus. The last four are terminal: the SPA
 * stops polling on them, and nothing ever leaves a terminal state.
 * `awaiting_tool` means a draft has been accepted and committed but its tool
 * result has not been sent back to Anthropic yet, so it is still live.
 */
export type GenerationStatus =
  | 'queued'
  | 'running'
  | 'awaiting_tool'
  | 'done'
  | 'failed'
  | 'cancelled'
  | 'budget_reached';

export const GENERATION_STATUSES: TaxonomyOption<GenerationStatus>[] = [
  { value: 'queued', label: 'Queued' },
  { value: 'running', label: 'Running' },
  { value: 'awaiting_tool', label: 'Saving draft' },
  { value: 'done', label: 'Done' },
  { value: 'failed', label: 'Failed' },
  { value: 'cancelled', label: 'Cancelled' },
  { value: 'budget_reached', label: 'Budget reached' },
];

/**
 * The generation limits, mirrored from config/generation.php. LITERALS, not
 * expressions and with no type annotation, for the same reason
 * MAX_MATERIAL_BYTES is one: TaxonomyMirrorTest reads each with a
 * digit-capturing regex (`export const X = (\d+);`) and asserts it equals
 * `config('generation.*')`. A `: number` or a `2 * 100` here silently ends
 * the mirror -- and the SPA's form bounds and the server's validation rules
 * would then be free to drift apart.
 */
export const GENERATION_BUDGET_CENTS = 200;
export const GENERATION_MAX_MATERIALS = 5;
export const GENERATION_MIN_QUESTIONS = 5;
export const GENERATION_MAX_QUESTIONS = 30;

/**
 * How often page-generation polls. SPA-only -- progress is poll-driven
 * because the shared host has no queue worker, and the server has no opinion
 * about the interval, so this one has no PHP counterpart and is not mirrored.
 * On a 429 the page doubles it (10, 20, 30 s clamped) and resets on success.
 */
export const GENERATION_POLL_MS = 5000;

/** A personal access token for the MCP server. The hash is never returned. */
export interface McpToken {
  id: number;
  name: string;
  /** Null until the teacher's Claude client has actually connected. */
  last_used_at: string | null;
  created_at: string;
}

/**
 * The only payload that ever carries the plaintext token, returned once by
 * POST /api/integrations/mcp-tokens. It is not stored anywhere on the client.
 */
export interface McpTokenCreated {
  id: number;
  name: string;
  token: string;
}

/** The stored key is never returned -- only whether it exists, and its last four. */
export interface AnthropicIntegration {
  configured: boolean;
  hint: string | null;
  verified_at: string | null;
}

export interface Integrations {
  mcp_tokens: McpToken[];
  anthropic: AnthropicIntegration;
}

/**
 * One generation run. `agent_note` is the agent's latest message (earlier
 * ones are not kept), `error` is set on every failed and budget-reached row
 * and on a system-initiated cancel, and `list_cost_cents` is informational --
 * Anthropic's list price for the session, never compared with the budget.
 */
export interface Generation {
  id: number;
  title: string;
  subject: Subject;
  grade_level: GradeLevel;
  instructions: string | null;
  question_count: number;
  material_ids: number[];
  status: GenerationStatus;
  agent_note: string | null;
  error: string | null;
  list_cost_cents: number | null;
  test_id: number | null;
  started_at: string | null;
  finished_at: string | null;
  created_at: string;
}

/** POST /api/generations. Materials must be the teacher's OWN (see the spec's decision 5). */
export interface GenerationInput {
  title: string;
  subject: Subject;
  grade_level: GradeLevel;
  instructions?: string | null;
  question_count: number;
  material_ids: number[];
}

export type Layout = 'stacked' | 'rail';
export type Palette =
  | 'noon'
  | 'evening'
  | 'slate'
  | 'afternoon'
  | 'crayon'
  | 'night-sky'
  | 'field-trip'
  | 'coral-reef'
  | 'graph-paper'
  | 'arcade'
  | 'study-hall';
export type Typeset = 'editorial' | 'modern' | 'storybook' | 'adventure' | 'studio';

/**
 * `scheme` and `surface` are NOT tokens. They exist so the SPA's inline boot
 * script can paint the canvas from the cache before any CSS has arrived. A
 * spec asserts each entry matches its palette file, so they cannot drift.
 */
export interface PaletteOption extends TaxonomyOption<Palette> {
  scheme: 'light' | 'dark';
  surface: string;
}

export const LAYOUTS: TaxonomyOption<Layout>[] = [
  { value: 'stacked', label: 'Stacked' },
  { value: 'rail', label: 'Rail' },
];

export const PALETTES: PaletteOption[] = [
  { value: 'noon', label: 'Noon', scheme: 'light', surface: '#fdfcf8' },
  { value: 'evening', label: 'Evening', scheme: 'dark', surface: '#15191e' },
  { value: 'slate', label: 'Slate', scheme: 'light', surface: '#ffffff' },
  { value: 'afternoon', label: 'Afternoon', scheme: 'light', surface: '#f6f9f4' },
  { value: 'crayon', label: 'Crayon Box', scheme: 'light', surface: '#fffaf0' },
  { value: 'night-sky', label: 'Night Sky', scheme: 'dark', surface: '#141a33' },
  { value: 'field-trip', label: 'Field Trip', scheme: 'light', surface: '#fbf6ea' },
  { value: 'coral-reef', label: 'Coral Reef', scheme: 'light', surface: '#f4fbfb' },
  { value: 'graph-paper', label: 'Graph Paper', scheme: 'light', surface: '#ffffff' },
  { value: 'arcade', label: 'Arcade', scheme: 'dark', surface: '#12101c' },
  { value: 'study-hall', label: 'Study Hall', scheme: 'light', surface: '#fffdf7' },
];

export const TYPESETS: TaxonomyOption<Typeset>[] = [
  { value: 'editorial', label: 'Editorial' },
  { value: 'modern', label: 'Modern' },
  { value: 'storybook', label: 'Storybook' },
  { value: 'adventure', label: 'Adventure' },
  { value: 'studio', label: 'Studio' },
];

/** The grade bands a look is suggested for (a look can be used anywhere). */
export type LookBand = 'k-2' | '3-5' | '6-8' | '9-12';

export const LOOK_BANDS: TaxonomyOption<LookBand>[] = [
  { value: 'k-2', label: 'Kindergarten to Grade 2' },
  { value: '3-5', label: 'Grades 3 to 5' },
  { value: '6-8', label: 'Grades 6 to 8' },
  { value: '9-12', label: 'High school and AP' },
];

/**
 * A look is a named palette + typeset pair, grouped by the grade band it
 * suits. Its value is its palette's (one look per palette), so a stored
 * palette always names its look. Mirrors `App\Enums\Palette::look*()`;
 * TaxonomyMirrorTest checks both directions.
 */
export interface LookOption {
  value: Palette;
  label: string;
  band: LookBand;
  typeset: Typeset;
  description: string;
}

export const LOOKS: LookOption[] = [
  { value: 'crayon', label: 'Crayon Box', band: 'k-2', typeset: 'storybook', description: 'Cream paper, crayon colours and confetti dots.' },
  { value: 'night-sky', label: 'Night Sky', band: 'k-2', typeset: 'storybook', description: 'A dark sky full of stars.' },
  { value: 'field-trip', label: 'Field Trip', band: '3-5', typeset: 'adventure', description: 'Trail maps and parchment.' },
  { value: 'coral-reef', label: 'Coral Reef', band: '3-5', typeset: 'adventure', description: 'Sea-glass blues and bubbles.' },
  { value: 'graph-paper', label: 'Graph Paper', band: '6-8', typeset: 'studio', description: 'A notebook grid in ink blue.' },
  { value: 'arcade', label: 'Arcade', band: '6-8', typeset: 'studio', description: 'Neon on a dark grid.' },
  { value: 'noon', label: 'Noon', band: '9-12', typeset: 'editorial', description: 'Warm, quiet and bookish.' },
  { value: 'study-hall', label: 'Study Hall', band: '9-12', typeset: 'editorial', description: 'Ruled lines and oxblood ink.' },
  { value: 'slate', label: 'Slate', band: '9-12', typeset: 'modern', description: 'Crisp and clean.' },
  { value: 'afternoon', label: 'Afternoon', band: '9-12', typeset: 'modern', description: 'Soft greens.' },
  { value: 'evening', label: 'Evening', band: '9-12', typeset: 'editorial', description: 'Dark and calm.' },
];

export interface SiteTheme {
  layout: Layout;
  palette: Palette;
  typeset: Typeset;
}

export const DEFAULT_THEME: SiteTheme = { layout: 'rail', palette: 'noon', typeset: 'editorial' };

export interface SiteIdentity {
  name: string;
  tagline: string | null;
}

export interface SiteRegistration {
  open: boolean;
  /** Set only while registration is closed; `/api/site` hides a draft while open. */
  message: string | null;
}

export interface SiteBanner {
  enabled: boolean;
  /** Set only while the banner is enabled. */
  text: string | null;
}

export interface SiteContact {
  /** A public address for questions about the site and privacy; set at /admin/site. */
  email: string | null;
}

export interface SiteConfig {
  theme: SiteTheme;
  identity: SiteIdentity;
  registration: SiteRegistration;
  banner: SiteBanner;
  contact: SiteContact;
}

/**
 * The pre-fetch and fallback config. `identity.name` is the original site
 * name on purpose: after a rename this is the one surface where it survives
 * (a first-ever visit with /api/site down). SiteConfigMirrorTest on the API
 * side pins every value here to SiteSetting::config() on a fresh row, so
 * keep each nested object on its own lines with `key: value` pairs.
 */
export const DEFAULT_SITE: SiteConfig = {
  theme: DEFAULT_THEME,
  identity: { name: '24 Hour Classroom', tagline: 'A place for teachers to connect with other teachers and students — creating and sharing lesson plans, homework, study materials, practice tests, and reports.' },
  registration: { open: true, message: null },
  banner: { enabled: false, text: null },
  contact: { email: null },
};

export interface Profile {
  bio: string | null;
  school: string | null;
  specialties: string | null;
  subjects: Subject[];
  grade_levels: GradeLevel[];
  avatar_url: string | null;
}

export interface TeacherSummary {
  id: number;
  name: string;
  school: string | null;
  subjects: Subject[];
  grade_levels: GradeLevel[];
  avatar_url: string | null;
}

export interface PublicProfile {
  id: number;
  name: string;
  role: Role;
  /** Absent entirely for a student seen by an accepted connection. */
  profile?: Profile;
  /** The public page's address: `/teachers/<handle>` or `/teachers/<id>`. Present with `profile`. */
  path?: string;
  /** Absent (not null) on the same name-only student payload as `profile`. */
  is_following?: boolean | null;
  /** Absent (not null) on the same name-only student payload as `profile`. */
  connection?: ViewerConnectionState | null;
}

export interface Paginated<T> {
  data: T[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
}

/**
 * The counterpart in a connection or notification.
 *
 * Everything but `id` is OPTIONAL because the server genuinely omits it:
 * `GET /api/connections/pending` reduces an OUTGOING request addressed to a
 * student to `{ id }` alone, so a teacher cannot harvest student identities
 * by walking the id space with connection requests (decision 5 -- student
 * identity is revealed to an ACCEPTED connection, and a pending request is
 * not one).
 *
 * Declaring them required would be the type lying about the payload, which
 * is how the `profile` and `is_following` bugs got onto this branch.
 * apps/web sets no `"strict"`, so the compiler will NOT flag an unguarded
 * dereference of these -- guard them by hand.
 */
export interface UserSummary {
  id: number;
  name?: string;
  role?: Role;
  avatar_url?: string | null;
}

export type ConnectionStatus = 'pending' | 'accepted';

/** From the viewer's point of view: did they ask, or were they asked? */
export type ConnectionDirection = 'incoming' | 'outgoing';

export interface Connection {
  id: number;
  user: UserSummary;
}

export interface PendingConnections {
  incoming: Connection[];
  outgoing: Connection[];
}

export interface ViewerConnectionState {
  id: number;
  status: ConnectionStatus;
  direction: ConnectionDirection;
}

export interface AppNotification {
  id: string;
  type: string;
  read_at: string | null;
  created_at: string;
  data: {
    user?: UserSummary;
    message?: string;
    test_id?: number;
    test_title?: string;
    assignment_id?: number;
    attempt_id?: number;
    due_at?: string | null;
    score?: string | null;
    max_score?: string | null;
    ungraded_count?: number;
    material_id?: number;
    material_title?: string;
    course_id?: number;
    course_title?: string;
    // CommentPosted. `user` is absent when the commenter is not named to
    // this recipient; `commenter_role` is always there for "A student".
    comment_id?: number;
    commenter_role?: Role;
    target_type?: CommentTargetType;
    target_id?: number;
    target_title?: string;
    is_reply?: boolean;
    // ClassJoined (to the teacher) and CourseAssigned (to a student).
    classroom_id?: number;
    classroom_name?: string;
    test_count?: number;
  };
}

/** Mirrors `App\Enums\CommentTarget`, in enum order. */
export const COMMENT_TARGETS = ['test', 'question', 'material', 'course'] as const;
export type CommentTargetType = (typeof COMMENT_TARGETS)[number];

/** Mirrors `App\Enums\CommentStatus`, in enum order. Deleted is not a status: see `Comment.deleted_at`. */
export const COMMENT_STATUSES = ['pending', 'approved', 'denied'] as const;
export type CommentStatus = (typeof COMMENT_STATUSES)[number];

/** Mirrors `App\Enums\CommentReaction`, in enum order. */
export const COMMENT_REACTIONS = ['up', 'down'] as const;
export type CommentReaction = (typeof COMMENT_REACTIONS)[number];

/** `CommentController::MAX_BODY`. */
export const COMMENT_MAX_LENGTH = 2000;

/**
 * A commenter as this viewer may see them: a UserSummary, or -- when the
 * viewer may not know who they are (decision 5) -- the role alone with
 * `id` and `name` null.
 */
export interface CommentAuthor {
  id: number | null;
  name: string | null;
  role: Role;
  avatar_url: string | null;
}

export interface Comment {
  id: number;
  parent_id: number | null;
  body: string;
  /** Anything but approved is shown only to its writer and the approvers. */
  status: CommentStatus;
  /** Set only on what an administrator is shown: nobody else sees a deleted comment. */
  deleted_at: string | null;
  created_at: string;
  edited_at: string | null;
  author: CommentAuthor;
  is_mine: boolean;
  can_edit: boolean;
  can_delete: boolean;
  /** Null unless the course has thumbs switched on and the comment is approved. */
  reactions: { up: number; down: number; mine: CommentReaction | null } | null;
  can_react: boolean;
  /** Top-level comments only; replies are one level deep. */
  replies?: Comment[];
}

export interface CommentThread {
  data: Comment[];
  /** The viewer's role takes part and they can see the target. */
  can_comment: boolean;
  /** The target is theirs, or they are an administrator. */
  can_moderate: boolean;
  /** Approves and denies: the course's author, a connected teacher assistant, an administrator. */
  can_approve: boolean;
  /** A public course's discussion: new comments wait for approval. */
  moderated: boolean;
  reactions_enabled: boolean;
  /** The test's author turned comments off: no new ones, and only they and administrators see what was said. */
  closed: boolean;
}
