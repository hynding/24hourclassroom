import type {
  AnthropicIntegration,
  AppNotification,
  AssignResult,
  AssignmentResult,
  AssignmentRow,
  Attempt,
  ClassAssignResult,
  ClassDetail,
  ClassInput,
  JoinedClass,
  StudentClass,
  TeacherClass,
  Comment,
  CommentReaction,
  CommentTargetType,
  CommentThread,
  Connection,
  CatalogCourse,
  CourseCandidates,
  CourseInput,
  CourseSummary,
  CourseView,
  Generation,
  GenerationInput,
  GradeLevel,
  HandleState,
  Integrations,
  LibraryFilters,
  MaterialShare,
  MaterialSummary,
  MaterialUpdate,
  MaterialUpload,
  MaterialView,
  McpTokenCreated,
  MyAssignment,
  MyAttempt,
  Paginated,
  ResolvedPath,
  PendingConnections,
  PracticeResult,
  Gradebook,
  MaterialProgress,
  PracticeTest,
  QuestionInput,
  QuestionSample,
  MathResponse,
  StepVerdict,
  Profile,
  PublicProfile,
  RegistrationRole,
  SharedMaterial,
  ShareResult,
  SiteConfig,
  GradingQueueItem,
  StudentAssignments,
  Subject,
  TeacherSummary,
  Test,
  TestInput,
  TestSummary,
  TestView,
  User,
  Palette,
  StudentLook,
} from '@24hc/shared';

export interface ApiClientOptions {
  baseUrl: string;
  fetchFn?: typeof fetch;
  /**
   * How a signed-in browser is known. `session` (the default): the old API's Sanctum cookie
   * session, with its CSRF cookie. `token`: the API rebuilt on camis (apps/camis-api): a short
   * access token kept in memory, renewed from an httpOnly refresh cookie the browser holds.
   */
  auth?: 'session' | 'token';
}

/** What a sign-in by a provider (Google) answers in token mode. */
export type ProviderSignIn = 'signed-in' | 'finish-sign-up';

interface TokenSession {
  jwt: string | null;
  refreshing: Promise<boolean> | null;
}

/**
 * One access token per API, shared by every client of it on the page (the stores each make their
 * own ApiClient), never written to storage: a reload renews it from the refresh cookie.
 */
const tokenSessions = new Map<string, TokenSession>();

/** Forgets every access token (tests). */
export const resetTokenSessions = (): void => tokenSessions.clear();

/** camis's field names in its error paths, as the old API named them. */
const OLD_FIELD_NAMES: Record<string, string> = {
  birthMonth: 'birth_month',
  birthYear: 'birth_year',
  identifier: 'email',
  passwordConfirmation: 'password_confirmation',
  code: 'token',
};

interface StrapiErrorBody {
  data?: null;
  error?: {
    status?: number;
    name?: string;
    message?: string;
    details?: { errors?: { path?: (string | number)[]; message?: string }[]; signUp?: unknown };
  };
}

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    message: string,
    public readonly errors?: Record<string, string[]>,
    /** A provider sign-in that waits for the sign-up's fields (camis's "Finish signing up"). */
    public readonly signUp?: unknown,
  ) {
    super(message);
    this.name = 'ApiError';
  }

  /**
   * The error a body says: the old API's `{message, errors}`, or Strapi's `{data, error}` from
   * camis's own routes (sign-in), whose ValidationError reads as the old 422 with its fields.
   */
  static from(status: number, body: unknown, fallback: string): ApiError {
    const strapi = (body as StrapiErrorBody | null)?.error;
    if (strapi !== undefined && strapi !== null && typeof strapi === 'object') {
      const errors: Record<string, string[]> = {};
      for (const e of strapi.details?.errors ?? []) {
        const [first, ...rest] = (e.path ?? []).map(String);
        if (first === undefined || e.message === undefined) continue;
        const key = [OLD_FIELD_NAMES[first] ?? first, ...rest].join('.');
        (errors[key] ??= []).push(e.message);
      }
      const validation = strapi.name === 'ValidationError';
      return new ApiError(
        validation && status === 400 ? 422 : status,
        strapi.message ?? fallback,
        Object.keys(errors).length > 0 ? errors : undefined,
        strapi.details?.signUp,
      );
    }
    const old = body as { message?: string; errors?: Record<string, string[]> } | null;
    return new ApiError(status, old?.message ?? fallback, old?.errors);
  }
}

export interface RegisterData {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
  role: RegistrationRole;
  /** Asked only for AGE_SCREEN_ROLES; checked by the server, never stored. */
  birth_month?: number;
  birth_year?: number;
}

export interface BirthMonthYear {
  birth_month: number;
  birth_year: number;
}

export interface ResetPasswordData {
  token: string;
  email: string;
  password: string;
  password_confirmation: string;
}

export interface ProfileInput {
  bio?: string | null;
  school?: string | null;
  specialties?: string | null;
  subjects?: Subject[];
  grade_levels?: GradeLevel[];
}

export interface TeacherFilters {
  subject?: Subject;
  grade?: GradeLevel;
  q?: string;
  page?: number;
}

export class ApiClient {
  private csrfReady = false;

  constructor(private readonly opts: ApiClientOptions) {}

  /** Whether this client signs in with camis's tokens (see ApiClientOptions.auth). */
  get usesTokens(): boolean {
    return this.tokenMode;
  }

  private get tokenMode(): boolean {
    return this.opts.auth === 'token';
  }

  private get session(): TokenSession {
    let session = tokenSessions.get(this.opts.baseUrl);
    if (session === undefined) {
      session = { jwt: null, refreshing: null };
      tokenSessions.set(this.opts.baseUrl, session);
    }
    return session;
  }

  /** Where the Google button sends the browser. */
  googleSignInUrl(): string {
    return this.tokenMode ? `${this.opts.baseUrl}/api/connect/google` : `${this.opts.baseUrl}/auth/google/redirect`;
  }

  private get fetchFn(): typeof fetch {
    return this.opts.fetchFn ?? fetch.bind(globalThis);
  }

  async get<T>(path: string): Promise<T> {
    return this.request<T>('GET', path);
  }

  async post<T>(path: string, body?: unknown): Promise<T> {
    await this.ensureCsrf();
    return this.request<T>('POST', path, body);
  }

  async put<T>(path: string, body?: unknown): Promise<T> {
    await this.ensureCsrf();
    return this.request<T>('PUT', path, body);
  }

  async patch<T>(path: string, body?: unknown): Promise<T> {
    await this.ensureCsrf();
    return this.request<T>('PATCH', path, body);
  }

  async delete<T>(path: string): Promise<T> {
    await this.ensureCsrf();
    return this.request<T>('DELETE', path);
  }

  async postForm<T>(path: string, form: FormData): Promise<T> {
    await this.ensureCsrf();
    return this.request<T>('POST', path, form);
  }

  async currentUser(): Promise<User | null> {
    if (this.tokenMode && this.session.jwt === null && !(await this.refresh())) {
      return null;
    }
    try {
      return await this.get<User>('/api/user');
    } catch (e) {
      if (e instanceof ApiError && (e.status === 401 || e.status === 419)) {
        return null;
      }
      throw e;
    }
  }

  async register(data: RegisterData): Promise<void> {
    if (!this.tokenMode) {
      await this.post('/api/auth/register', data);
      return;
    }
    // The old API checked the confirmation; camis's sign-up takes one password.
    if (data.password !== data.password_confirmation) {
      const message = 'The password field confirmation does not match.';
      throw new ApiError(422, message, { password: [message] });
    }
    const body: Record<string, unknown> = {
      // An account's username is its address: the site signs in by address and never shows one.
      username: data.email,
      email: data.email,
      password: data.password,
      name: data.name,
      role: data.role,
    };
    if (data.birth_month !== undefined) body.birthMonth = data.birth_month;
    if (data.birth_year !== undefined) body.birthYear = data.birth_year;
    this.signedIn(await this.post<{ jwt: string }>('/api/auth/local/register', body));
  }

  async login(data: { email: string; password: string }): Promise<void> {
    if (!this.tokenMode) {
      await this.post('/api/auth/login', data);
      return;
    }
    this.signedIn(await this.post<{ jwt: string }>('/api/auth/local', { identifier: data.email, password: data.password }));
  }

  async logout(): Promise<void> {
    if (!this.tokenMode) {
      await this.post('/api/auth/logout');
      return;
    }
    try {
      await this.post('/api/auth/logout', {});
    } finally {
      this.session.jwt = null;
    }
  }

  async forgotPassword(email: string): Promise<{ message: string }> {
    if (!this.tokenMode) {
      return this.post('/api/auth/forgot-password', { email });
    }
    await this.post('/api/auth/forgot-password', { email });
    // The old API's sentence: camis answers every address alike, with no words of its own.
    return { message: 'A reset link will be sent if the account exists.' };
  }

  async resetPassword(data: ResetPasswordData): Promise<void> {
    if (!this.tokenMode) {
      await this.post('/api/auth/reset-password', data);
      return;
    }
    this.signedIn(
      await this.post<{ jwt: string }>('/api/auth/reset-password', {
        code: data.token,
        password: data.password,
        passwordConfirmation: data.password_confirmation,
      }),
    );
  }

  async resendVerification(): Promise<void> {
    await this.post('/api/auth/verification-notification');
  }

  /**
   * Token mode: the browser is back from Google with its access token; camis signs the account
   * in, or, for an address it has no account for, waits for the sign-up's role
   * (`completeOauth`).
   */
  async finishProviderSignIn(provider: string, accessToken: string): Promise<ProviderSignIn> {
    try {
      this.signedIn(
        await this.get<{ jwt: string }>(
          `/api/auth/${encodeURIComponent(provider)}/callback?access_token=${encodeURIComponent(accessToken)}`,
        ),
      );
      return 'signed-in';
    } catch (e) {
      if (e instanceof ApiError && e.signUp !== undefined) {
        return 'finish-sign-up';
      }
      throw e;
    }
  }

  async completeOauth(role: RegistrationRole, birth?: Partial<BirthMonthYear>): Promise<void> {
    if (!this.tokenMode) {
      await this.post('/api/auth/oauth/complete', { role, ...(birth ?? {}) });
      return;
    }
    const body: Record<string, unknown> = { role };
    if (birth?.birth_month !== undefined) body.birthMonth = birth.birth_month;
    if (birth?.birth_year !== undefined) body.birthYear = birth.birth_year;
    this.signedIn(await this.post<{ jwt: string }>('/api/auth/google/sign-up', body));
  }

  private signedIn(answer: { jwt?: string } | undefined): void {
    this.session.jwt = typeof answer?.jwt === 'string' ? answer.jwt : null;
  }

  /** Renews the access token from the refresh cookie; one renewal at a time per API. */
  private refresh(): Promise<boolean> {
    const session = this.session;
    session.refreshing ??= (async () => {
      try {
        const res = await this.fetchFn(`${this.opts.baseUrl}/api/auth/refresh`, {
          method: 'POST',
          credentials: 'include',
          headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'x-strapi-refresh-cookie': 'httpOnly' },
          body: '{}',
        });
        const body = res.ok ? ((await res.json().catch(() => null)) as { jwt?: string } | null) : null;
        session.jwt = typeof body?.jwt === 'string' ? body.jwt : null;
        return session.jwt !== null;
      } catch {
        session.jwt = null;
        return false;
      } finally {
        session.refreshing = null;
      }
    })();
    return session.refreshing;
  }

  async getTeachers(filters: TeacherFilters = {}): Promise<Paginated<TeacherSummary>> {
    const params = new URLSearchParams();
    if (filters.subject) params.set('subject', filters.subject);
    if (filters.grade) params.set('grade', filters.grade);
    if (filters.q) params.set('q', filters.q);
    if (filters.page != null) params.set('page', String(filters.page));
    const query = params.toString();

    return this.get<Paginated<TeacherSummary>>(`/api/teachers${query ? `?${query}` : ''}`);
  }

  async getPublicProfile(id: number): Promise<PublicProfile> {
    // The API rebuilt on camis moved it: Strapi's own users routes take /api/users/:id.
    return this.get<PublicProfile>(this.tokenMode ? `/api/profiles/${id}` : `/api/users/${id}`);
  }

  /** A vanity path (`/courses/<slug>`, `/teachers/<handle>[/<slug>]`) to what it names; 404 if nothing the viewer can open. */
  async resolvePath(path: string): Promise<ResolvedPath> {
    return this.get<ResolvedPath>(`/api/resolve?path=${encodeURIComponent(path)}`);
  }

  async getHandle(): Promise<HandleState> {
    return this.get<HandleState>('/api/profile/handle');
  }

  /** Asks for a handle (pending until an admin approves it); null withdraws a pending request. */
  async requestHandle(handle: string | null): Promise<HandleState> {
    return this.put<HandleState>('/api/profile/handle', { handle });
  }

  /** Sets or clears (null) the signed-in person's own look. */
  async updateLook(look: Palette | null): Promise<{ look: Palette | null }> {
    return this.put<{ look: Palette | null }>('/api/profile/look', { look });
  }

  async getProfile(): Promise<Profile> {
    return this.get<Profile>('/api/profile');
  }

  async updateProfile(data: ProfileInput): Promise<Profile> {
    return this.put<Profile>('/api/profile', data);
  }

  async uploadAvatar(file: File): Promise<Profile> {
    const form = new FormData();
    form.append('avatar', file);

    return this.postForm<Profile>('/api/profile/avatar', form);
  }

  async deleteAvatar(): Promise<void> {
    await this.delete('/api/profile/avatar');
  }

  async followTeacher(userId: number): Promise<void> {
    await this.post(`/api/users/${userId}/follow`);
  }

  async unfollowTeacher(userId: number): Promise<void> {
    await this.delete(`/api/users/${userId}/follow`);
  }

  async getConnections(): Promise<{ data: Connection[] }> {
    return this.get<{ data: Connection[] }>('/api/connections');
  }

  async getPendingConnections(): Promise<PendingConnections> {
    return this.get<PendingConnections>('/api/connections/pending');
  }

  /** Takes the id of the USER being asked. */
  async requestConnection(userId: number): Promise<void> {
    await this.post(`/api/connections/${userId}`);
  }

  /** The caller's own connect code, created on first read. */
  async getConnectCode(): Promise<{ code: string }> {
    return this.get<{ code: string }>('/api/connections/code');
  }

  /** Replaces the caller's connect code; the old one stops working. */
  async rotateConnectCode(): Promise<{ code: string }> {
    return this.put<{ code: string }>('/api/connections/code');
  }

  /** Sends a connection request to whoever owns `code`. */
  async requestConnectionByCode(code: string): Promise<void> {
    await this.post(`/api/connections/code/${encodeURIComponent(code.trim())}`);
  }

  /** Takes the id of the CONNECTION row, not the user. */
  async acceptConnection(connectionId: number): Promise<void> {
    await this.patch(`/api/connections/${connectionId}`);
  }

  /** Takes the id of the CONNECTION row, not the user. */
  async removeConnection(connectionId: number): Promise<void> {
    await this.delete(`/api/connections/${connectionId}`);
  }

  async getNotifications(page?: number): Promise<Paginated<AppNotification>> {
    // Page 1 sends no param, matching getTeachers.
    const query = page && page > 1 ? `?page=${page}` : '';
    return this.get<Paginated<AppNotification>>(`/api/notifications${query}`);
  }

  async getUnreadCount(): Promise<number> {
    const body = await this.get<{ count: number }>('/api/notifications/unread-count');
    return body.count;
  }

  async getSite(): Promise<SiteConfig> {
    return this.get<SiteConfig>('/api/site');
  }

  async markNotificationsRead(ids?: string[]): Promise<void> {
    await this.post('/api/notifications/read', ids ? { ids } : {});
  }

  async listTests(page?: number): Promise<Paginated<TestSummary>> {
    const query = page && page > 1 ? `?page=${page}` : '';
    return this.get<Paginated<TestSummary>>(`/api/tests${query}`);
  }

  async createTest(data: TestInput): Promise<Test> {
    return this.post<Test>('/api/tests', data);
  }

  /** `version` (a capital letter) asks the author's print version: randomized numbers drawn the same way every time. */
  async getTest(id: number, version?: string): Promise<TestView> {
    return this.get<TestView>(`/api/tests/${id}${version ? `?version=${encodeURIComponent(version)}` : ''}`);
  }

  /** Three sample draws of a question with randomized numbers (authors only; saves nothing). */
  async previewQuestion(question: QuestionInput): Promise<{ samples: QuestionSample[] }> {
    return this.post<{ samples: QuestionSample[] }>('/api/questions/preview', { questions: [question] });
  }

  async updateTest(id: number, data: TestInput): Promise<Test> {
    return this.put<Test>(`/api/tests/${id}`, data);
  }

  async deleteTest(id: number): Promise<void> {
    await this.delete(`/api/tests/${id}`);
  }

  async publishTest(id: number): Promise<Test> {
    return this.post<Test>(`/api/tests/${id}/publish`);
  }

  async unpublishTest(id: number): Promise<Test> {
    return this.post<Test>(`/api/tests/${id}/unpublish`);
  }

  /** Turns the test's discussion (its own and every question's) on or off. Author only. */
  async setTestComments(id: number, enabled: boolean): Promise<Test> {
    return this.put<Test>(`/api/tests/${id}/comments`, { enabled });
  }

  async copyTest(id: number): Promise<Test> {
    return this.post<Test>(`/api/tests/${id}/copy`);
  }

  async listAssignments(testId: number): Promise<{ data: AssignmentRow[] }> {
    return this.get<{ data: AssignmentRow[] }>(`/api/tests/${testId}/assignments`);
  }

  /**
   * Assigns a test. `dueAt` distinguishes three cases, because the server only
   * touches `due_at` when the key is present: a date sets it, `null` CLEARS an
   * existing due date, and `undefined` (omitted) leaves it untouched.
   */
  async assignTest(testId: number, studentIds: number[], dueAt?: string | null): Promise<{ results: AssignResult[] }> {
    return this.post<{ results: AssignResult[] }>(`/api/tests/${testId}/assignments`, {
      student_ids: studentIds,
      ...(dueAt !== undefined ? { due_at: dueAt } : {}),
    });
  }

  async unassign(testId: number, assignmentId: number): Promise<void> {
    await this.delete(`/api/tests/${testId}/assignments/${assignmentId}`);
  }

  async listTestAttempts(testId: number, page?: number): Promise<Paginated<AssignmentResult>> {
    const query = page && page > 1 ? `?page=${page}` : '';
    return this.get<Paginated<AssignmentResult>>(`/api/tests/${testId}/attempts${query}`);
  }

  async myAssignments(): Promise<{ data: MyAssignment[] }> {
    return this.get<{ data: MyAssignment[] }>('/api/assignments');
  }

  /** A connected student's assignments, for a tutor, assistant or guardian. */
  /** A connected guardian's choice of look for a student. */
  async getStudentLook(studentId: number): Promise<StudentLook> {
    return this.get<StudentLook>(`/api/students/${studentId}/look`);
  }

  async setStudentLook(studentId: number, look: Palette | null): Promise<StudentLook> {
    return this.put<StudentLook>(`/api/students/${studentId}/look`, { look });
  }

  async studentAssignments(studentId: number): Promise<StudentAssignments> {
    return this.get<StudentAssignments>(`/api/students/${studentId}/assignments`);
  }

  async myAttempts(): Promise<{ data: MyAttempt[] }> {
    return this.get<{ data: MyAttempt[] }>('/api/attempts');
  }

  async startAttempt(testId: number): Promise<Attempt> {
    return this.post<Attempt>(`/api/tests/${testId}/attempts`);
  }

  async getAttempt(id: number): Promise<Attempt> {
    return this.get<Attempt>(`/api/attempts/${id}`);
  }

  /** `work`: each question's written steps, when it asks for them. */
  async saveAttempt(id: number, responses: Record<number, unknown>, work?: Record<number, MathResponse[]>): Promise<Attempt> {
    return this.put<Attempt>(`/api/attempts/${id}`, work ? { responses, work } : { responses });
  }

  /** Compares two of a student's own steps (never the key). */
  async checkStep(before: string, after: string): Promise<{ verdict: StepVerdict }> {
    return this.post<{ verdict: StepVerdict }>('/api/math/step', { before, after });
  }

  async submitAttempt(id: number): Promise<Attempt> {
    return this.post<Attempt>(`/api/attempts/${id}/submit`);
  }

  /** Submitted attempts with answers still to grade, oldest first, across everything the caller may grade. */
  async gradingQueue(page?: number): Promise<Paginated<GradingQueueItem>> {
    const query = page && page > 1 ? `?page=${page}` : '';
    return this.get<Paginated<GradingQueueItem>>(`/api/grading${query}`);
  }

  /** Points typed, or rubric rows ticked (the server adds them up), or both (the typed points win). */
  async gradeAnswer(attemptId: number, answerId: number, awarded: number | null, rubricMarks?: number[]): Promise<Attempt> {
    const body: { awarded?: number; rubric_marks?: number[] } = {};
    if (awarded !== null) body.awarded = awarded;
    if (rubricMarks) body.rubric_marks = rubricMarks;
    return this.put<Attempt>(`/api/attempts/${attemptId}/answers/${answerId}`, body);
  }

  async library(filters: LibraryFilters = {}): Promise<Paginated<TestSummary>> {
    const params = new URLSearchParams();
    if (filters.subject) params.set('subject', filters.subject);
    if (filters.grade) params.set('grade', filters.grade);
    if (filters.q) params.set('q', filters.q);
    if (filters.standard) params.set('standard', filters.standard);
    // `recent` is the server default; only the other order travels.
    if (filters.sort && filters.sort !== 'recent') params.set('sort', filters.sort);
    if (filters.author) params.set('author', String(filters.author));
    if (filters.page != null && filters.page > 1) params.set('page', String(filters.page));
    const query = params.toString();
    return this.get<Paginated<TestSummary>>(`/api/library${query ? `?${query}` : ''}`);
  }

  async listMaterials(page?: number): Promise<Paginated<MaterialSummary>> {
    // Page 1 sends no param, matching listTests.
    const query = page && page > 1 ? `?page=${page}` : '';
    return this.get<Paginated<MaterialSummary>>(`/api/materials${query}`);
  }

  async sharedMaterials(page?: number): Promise<Paginated<SharedMaterial>> {
    const query = page && page > 1 ? `?page=${page}` : '';
    return this.get<Paginated<SharedMaterial>>(`/api/materials/shared${query}`);
  }

  async materialsLibrary(filters: LibraryFilters = {}): Promise<Paginated<MaterialSummary>> {
    const params = new URLSearchParams();
    if (filters.subject) params.set('subject', filters.subject);
    if (filters.grade) params.set('grade', filters.grade);
    if (filters.q) params.set('q', filters.q);
    if (filters.standard) params.set('standard', filters.standard);
    if (filters.sort && filters.sort !== 'recent') params.set('sort', filters.sort);
    if (filters.author) params.set('author', String(filters.author));
    if (filters.page != null && filters.page > 1) params.set('page', String(filters.page));
    const query = params.toString();
    return this.get<Paginated<MaterialSummary>>(`/api/library/materials${query ? `?${query}` : ''}`);
  }

  /**
   * `title` and `description` are appended ONLY when present and non-empty:
   * FormData.append(k, undefined) sends the literal string "undefined",
   * which passes the server's `nullable|string` rules and would silently
   * defeat the filename-stem default for the title.
   */
  async uploadMaterial(input: MaterialUpload): Promise<MaterialView> {
    const form = new FormData();
    form.append('file', input.file);
    form.append('subject', input.subject);
    form.append('grade_level', input.grade_level);
    if (input.title) {
      form.append('title', input.title);
    }
    if (input.description) {
      form.append('description', input.description);
    }
    // standards[] is how PHP reads an array out of multipart form data.
    for (const code of input.standards ?? []) {
      form.append('standards[]', code);
    }

    return this.postForm<MaterialView>('/api/materials', form);
  }

  /** A PNG or JPEG for a question; attach it by `id` in the test body. */
  async uploadFigure(file: File): Promise<{ id: number; url: string }> {
    const form = new FormData();
    form.append('file', file);
    return this.postForm<{ id: number; url: string }>('/api/figures', form);
  }

  async getMaterial(id: number): Promise<MaterialView> {
    return this.get<MaterialView>(`/api/materials/${id}`);
  }

  async updateMaterial(id: number, data: MaterialUpdate): Promise<MaterialView> {
    return this.put<MaterialView>(`/api/materials/${id}`, data);
  }

  async deleteMaterial(id: number): Promise<void> {
    await this.delete(`/api/materials/${id}`);
  }

  async publishMaterial(id: number): Promise<MaterialView> {
    return this.post<MaterialView>(`/api/materials/${id}/publish`);
  }

  async unpublishMaterial(id: number): Promise<MaterialView> {
    return this.post<MaterialView>(`/api/materials/${id}/unpublish`);
  }

  async listMaterialShares(id: number): Promise<{ data: MaterialShare[] }> {
    return this.get<{ data: MaterialShare[] }>(`/api/materials/${id}/shares`);
  }

  /** Takes the ids of the USERS being shared with. */
  async shareMaterial(id: number, userIds: number[]): Promise<{ results: ShareResult[] }> {
    return this.post<{ results: ShareResult[] }>(`/api/materials/${id}/shares`, { user_ids: userIds });
  }

  /** Takes the id of the SHARE row, not the user. */
  async unshareMaterial(id: number, shareId: number): Promise<void> {
    await this.delete(`/api/materials/${id}/shares/${shareId}`);
  }

  async listCourses(page?: number): Promise<Paginated<CourseSummary>> {
    // Page 1 sends no param, matching listTests.
    const query = page && page > 1 ? `?page=${page}` : '';
    return this.get<Paginated<CourseSummary>>(`/api/courses${query}`);
  }

  async coursesLibrary(filters: LibraryFilters = {}): Promise<Paginated<CourseSummary>> {
    const params = new URLSearchParams();
    if (filters.subject) params.set('subject', filters.subject);
    if (filters.grade) params.set('grade', filters.grade);
    if (filters.q) params.set('q', filters.q);
    if (filters.sort && filters.sort !== 'recent') params.set('sort', filters.sort);
    if (filters.page != null && filters.page > 1) params.set('page', String(filters.page));
    const query = params.toString();
    return this.get<Paginated<CourseSummary>>(`/api/library/courses${query ? `?${query}` : ''}`);
  }

  /** Every public course at its canonical address, unpaginated (the home page's list). */
  async courseCatalog(): Promise<{ data: CatalogCourse[] }> {
    return this.get<{ data: CatalogCourse[] }>('/api/library/catalog');
  }

  async courseCandidates(): Promise<CourseCandidates> {
    return this.get<CourseCandidates>('/api/courses/candidates');
  }

  async getCourse(id: number): Promise<CourseView> {
    return this.get<CourseView>(`/api/courses/${id}`);
  }

  async createCourse(data: CourseInput): Promise<CourseView> {
    return this.post<CourseView>('/api/courses', data);
  }

  async updateCourse(id: number, data: CourseInput): Promise<CourseView> {
    return this.put<CourseView>(`/api/courses/${id}`, data);
  }

  async deleteCourse(id: number): Promise<void> {
    await this.delete(`/api/courses/${id}`);
  }

  /** Publishes the course AND everything in it. */
  async publishCourse(id: number): Promise<CourseView> {
    return this.post<CourseView>(`/api/courses/${id}/publish`);
  }

  /** The course only; its tests and materials keep their own visibility. */
  async unpublishCourse(id: number): Promise<CourseView> {
    return this.post<CourseView>(`/api/courses/${id}/unpublish`);
  }

  /** A private copy for the caller: its tests copied as their own, materials kept from the original. Returns the BRANCH. */
  /** Names the course under the author's handle; null clears it. */
  async setCourseSlug(id: number, slug: string | null): Promise<CourseView> {
    return this.put<CourseView>(`/api/courses/${id}/slug`, { slug });
  }

  async branchCourse(id: number): Promise<CourseView> {
    return this.post<CourseView>(`/api/courses/${id}/branch`);
  }

  /** `seed` picks the run's randomized numbers; pass the same one to checkPractice. */
  async getPracticeTest(courseId: number, testId: number, seed?: string): Promise<PracticeTest> {
    return this.get<PracticeTest>(`/api/courses/${courseId}/tests/${testId}${seed ? `?seed=${encodeURIComponent(seed)}` : ''}`);
  }

  /** Grades the run; stores nothing but a signed-in learner's own progress. */
  async checkPractice(courseId: number, testId: number, responses: Record<number, unknown>, seed?: string): Promise<PracticeResult> {
    return this.post<PracticeResult>(`/api/courses/${courseId}/tests/${testId}/check`, seed ? { responses, seed } : { responses });
  }
  /** The author's scores for one test, as a table. */
  async testGradebook(testId: number): Promise<Gradebook> {
    return this.get<Gradebook>(`/api/tests/${testId}/gradebook`);
  }

  /** An author's classes, or the classes a student joined. */
  async listClasses(): Promise<{ data: TeacherClass[] | StudentClass[] }> {
    return this.get<{ data: TeacherClass[] | StudentClass[] }>('/api/classes');
  }

  async createClass(input: ClassInput): Promise<ClassDetail> {
    return this.post<ClassDetail>('/api/classes', input);
  }

  async getClass(id: number): Promise<ClassDetail> {
    return this.get<ClassDetail>(`/api/classes/${id}`);
  }

  async updateClass(id: number, input: Partial<ClassInput>): Promise<ClassDetail> {
    return this.put<ClassDetail>(`/api/classes/${id}`, input);
  }

  async deleteClass(id: number): Promise<void> {
    await this.delete(`/api/classes/${id}`);
  }

  /** A fresh join code; the old one stops working. */
  async rotateClassCode(id: number): Promise<{ join_code: string }> {
    return this.put<{ join_code: string }>(`/api/classes/${id}/code`);
  }

  /** A student joins with a class code. Every miss is a 404. */
  async joinClass(code: string): Promise<JoinedClass> {
    return this.post<JoinedClass>('/api/classes/join', { code });
  }

  async leaveClass(id: number): Promise<void> {
    await this.delete(`/api/classes/${id}/membership`);
  }

  async removeClassStudent(id: number, studentId: number): Promise<void> {
    await this.delete(`/api/classes/${id}/students/${studentId}`);
  }

  /** One test (with an optional due date) or a whole course's tests. */
  async assignToClass(id: number, target: { test_id: number; due_at?: string | null } | { course_id: number }): Promise<ClassAssignResult> {
    return this.post<ClassAssignResult>(`/api/classes/${id}/assignments`, target);
  }

  async setClassAssignmentDue(id: number, assignmentId: number, dueAt: string | null): Promise<void> {
    await this.put(`/api/classes/${id}/assignments/${assignmentId}`, { due_at: dueAt });
  }

  async unassignFromClass(id: number, assignmentId: number): Promise<void> {
    await this.delete(`/api/classes/${id}/assignments/${assignmentId}`);
  }

  async unassignCourseFromClass(id: number, courseId: number): Promise<void> {
    await this.delete(`/api/classes/${id}/courses/${courseId}`);
  }

  /** The class's roster against its tests, as a table. */
  async classGradebook(id: number): Promise<Gradebook> {
    return this.get<Gradebook>(`/api/classes/${id}/gradebook`);
  }

  /** The author's scores for a course: students against its tests. */
  async courseGradebook(courseId: number): Promise<Gradebook> {
    return this.get<Gradebook>(`/api/courses/${courseId}/gradebook`);
  }


  /** The viewer's own "done" mark on a material they can see. */
  async markMaterialDone(id: number, done: boolean): Promise<MaterialProgress> {
    return done
      ? this.put<MaterialProgress>(`/api/materials/${id}/done`)
      : this.delete<MaterialProgress>(`/api/materials/${id}/done`);
  }

  /** Replaces the deck's known cards (card keys) for the viewer. */
  async setKnownCards(id: number, known: string[]): Promise<MaterialProgress> {
    return this.put<MaterialProgress>(`/api/materials/${id}/cards`, { known });
  }

  /** The whole discussion on one target, oldest first, replies nested. */
  async getComments(targetType: CommentTargetType, targetId: number): Promise<CommentThread> {
    return this.get<CommentThread>(`/api/comments?target_type=${targetType}&target_id=${targetId}`);
  }

  /** A reply when `parentId` is given; a reply to a reply joins its thread. */
  async postComment(targetType: CommentTargetType, targetId: number, body: string, parentId?: number): Promise<Comment> {
    return this.post<Comment>('/api/comments', {
      target_type: targetType,
      target_id: targetId,
      body,
      ...(parentId ? { parent_id: parentId } : {}),
    });
  }

  async updateComment(id: number, body: string): Promise<Comment> {
    return this.patch<Comment>(`/api/comments/${id}`, { body });
  }

  /** Deletes its replies with it. */
  async deleteComment(id: number): Promise<void> {
    await this.delete(`/api/comments/${id}`);
  }

  async approveComment(id: number): Promise<Comment> {
    return this.post<Comment>(`/api/comments/${id}/approve`);
  }

  async denyComment(id: number): Promise<Comment> {
    return this.post<Comment>(`/api/comments/${id}/deny`);
  }

  /** `null` takes the viewer's thumb back. */
  async reactToComment(id: number, value: CommentReaction | null): Promise<Comment> {
    return this.put<Comment>(`/api/comments/${id}/reaction`, { value });
  }

  /**
   * The API origin this client talks to. The SPA needs it for the one string
   * it must SHOW rather than fetch: the `claude mcp add ... <base>/mcp/teacher`
   * line on the Integrations page. Under Jest it is the
   * `http://localhost:8000` fallback the stores construct with.
   */
  getBaseUrl(): string {
    return this.opts.baseUrl;
  }

  async getIntegrations(): Promise<Integrations> {
    return this.get<Integrations>('/api/integrations');
  }

  /** The response is the ONLY time the plaintext token exists client-side. */
  async createMcpToken(name: string): Promise<McpTokenCreated> {
    return this.post<McpTokenCreated>('/api/integrations/mcp-tokens', { name });
  }

  async revokeMcpToken(id: number): Promise<void> {
    await this.delete(`/api/integrations/mcp-tokens/${id}`);
  }

  /** Returns only the `anthropic` block: the key itself is never echoed back. */
  async setAnthropicKey(apiKey: string): Promise<AnthropicIntegration> {
    return this.put<AnthropicIntegration>('/api/integrations/anthropic-key', { api_key: apiKey });
  }

  async removeAnthropicKey(): Promise<void> {
    await this.delete('/api/integrations/anthropic-key');
  }

  async listGenerations(page?: number): Promise<Paginated<Generation>> {
    // Page 1 sends no param, matching listTests.
    const query = page && page > 1 ? `?page=${page}` : '';
    return this.get<Paginated<Generation>>(`/api/generations${query}`);
  }

  async createGeneration(data: GenerationInput): Promise<Generation> {
    return this.post<Generation>('/api/generations', data);
  }

  /** The poll. Each call also advances the run server-side. */
  async getGeneration(id: number): Promise<Generation> {
    return this.get<Generation>(`/api/generations/${id}`);
  }

  async cancelGeneration(id: number): Promise<Generation> {
    return this.post<Generation>(`/api/generations/${id}/cancel`);
  }

  private async ensureCsrf(): Promise<void> {
    if (this.csrfReady || this.tokenMode) {
      return;
    }
    await this.fetchFn(`${this.opts.baseUrl}/sanctum/csrf-cookie`, { credentials: 'include' });
    this.csrfReady = true;
  }

  private readXsrfToken(): string | null {
    if (typeof document === 'undefined') {
      return null;
    }
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : null;
  }

  private async request<T>(method: string, path: string, body?: unknown, retried = false): Promise<T> {
    const isForm = typeof FormData !== 'undefined' && body instanceof FormData;
    const headers: Record<string, string> = { Accept: 'application/json' };
    // FormData must set its own Content-Type so the browser can add the multipart boundary.
    if (body !== undefined && !isForm) {
      headers['Content-Type'] = 'application/json';
    }
    if (this.tokenMode) {
      if (this.session.jwt !== null) {
        headers.Authorization = `Bearer ${this.session.jwt}`;
      }
      // Sign-in and sign-out set and clear the refresh cookie rather than answer it in the body.
      if (path.startsWith('/api/auth/')) {
        headers['x-strapi-refresh-cookie'] = 'httpOnly';
      }
    } else {
      const token = this.readXsrfToken();
      if (token) {
        headers['X-XSRF-TOKEN'] = token;
      }
    }

    const res = await this.fetchFn(`${this.opts.baseUrl}${path}`, {
      method,
      credentials: 'include',
      headers,
      body: body === undefined ? undefined : isForm ? (body as FormData) : JSON.stringify(body),
    });

    // An access token lasts minutes: a refused one is renewed once and the call made again.
    if (res.status === 401 && this.tokenMode && !retried && !path.startsWith('/api/auth/') && this.session.jwt !== null) {
      if (await this.refresh()) {
        return this.request<T>(method, path, body, true);
      }
    }

    if (!res.ok) {
      throw ApiError.from(res.status, (await res.json().catch(() => null)) as unknown, `${method} ${path} failed with status ${res.status}`);
    }

    return res.status === 204 ? (undefined as T) : ((await res.json()) as T);
  }
}
