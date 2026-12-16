// API responses for a11y/audit.cjs: just enough of each payload for the page to render fully.

const author = { id: 1, name: 'Ms K' };
const student = { id: 9, name: 'Ada', email: 'ada@example.com', email_verified_at: '2026-01-01', role: 'student' };
const day = (o) => { const d = new Date(); d.setDate(d.getDate() + o); return d.toISOString().slice(0, 10) + 'T00:00:00.000000Z'; };
const test = {
  id: 9, title: 'AP Biology · Week 01 · Quiz · Water', description: 'Five questions on water.', subject: 'science', grade_level: '9-12', visibility: 'public',
  published_at: '2026-09-01', comments_enabled: true, copied_from_id: null, question_count: 10, author, created_at: '', updated_at: '',
  questions: [
    { id: 10, position: 0, type: 'multiple_choice', prompt: 'Which organelle makes ATP?', stimulus: null, options: ['Nucleus', 'Mitochondria', 'Ribosome', 'Golgi'], points: 2, partial_credit: false, auto_grade: true, answer: 1, explanation: 'Makes ATP.', option_explanations: ['Holds DNA.', 'Right.', 'Makes protein.', 'Packages.'] },
    { id: 11, position: 1, type: 'true_false', prompt: 'Cells divide.', stimulus: null, options: null, points: 1, partial_credit: false, auto_grade: true, answer: true, explanation: null },
    { id: 13, position: 3, type: 'multiple_choice', prompt: 'Which is equal to \\(\\frac{x^2 - 9}{x + 3}\\) when \\(x \\ne -3\\)?', stimulus: null, options: ['\\(x - 3\\)', '\\(x + 3\\)', '\\(\\sqrt{x^2 - 9}\\)', '\\(x^2 - 3\\)'], points: 1, partial_credit: false, auto_grade: true, answer: 0, explanation: 'Factor the top: \\[x^2 - 9 = (x - 3)(x + 3)\\]', option_explanations: ['Right.', 'Sign.', 'No root.', 'Wrong.'] },
    { id: 14, position: 4, type: 'expression', prompt: 'Factor \\(x^2 - 9\\).', stimulus: null, options: null, points: 1, partial_credit: false, auto_grade: true, answer: { kind: 'expression', value: '(x-3)(x+3)', latex: '(x-3)(x+3)', form: 'factored' }, explanation: 'A difference of squares.', work: { required: false, check: true } },
    { id: 15, position: 5, type: 'numeric', prompt: 'What is half of 3? A fraction is fine.', stimulus: null, options: null, points: 1, partial_credit: false, auto_grade: true, answer: { value: 1.5, tolerance: 0 }, explanation: null },
    { id: 16, position: 6, type: 'proof_order', prompt: 'Put the proof that \\(\\angle 1 = \\angle 3\\) in order.', stimulus: null, options: ['\\(\\angle 1\\) and \\(\\angle 2\\) are a linear pair (given)', '\\(\\angle 1 + \\angle 2 = 180^\\circ\\) (linear pairs are supplementary)', '\\(\\angle 2 + \\angle 3 = 180^\\circ\\) (linear pairs are supplementary)', '\\(\\angle 1 = \\angle 3\\) (subtraction)', '\\(\\angle 1 = \\angle 2\\) (vertical angles)'], points: 4, partial_credit: true, auto_grade: true, answer: [{ block: 0, after: [] }, { block: 1, after: [0] }, { block: 2, after: [0] }, { block: 3, after: [1, 2] }], explanation: null },
    { id: 17, position: 7, type: 'proof_table', prompt: 'M is the midpoint of AB. Prove AM = MB.', stimulus: null, options: ['Given', 'Definition of midpoint'], points: 2, partial_credit: false, auto_grade: true, answer: [{ statement: 'M is the midpoint of AB', reason: 'Given' }, { statement: 'AM = MB', reason: 'Definition of midpoint' }], explanation: null },
    { id: 18, position: 8, type: 'graph', prompt: 'Graph the line \\(y = 2x + 1\\).', stimulus: null, options: null, points: 1, partial_credit: false, auto_grade: true, graph: { kind: 'line', x: [-5, 5], y: [-5, 5], step: 1 }, answer: [[0, 1], [1, 3]], explanation: null },
    { id: 19, position: 9, type: 'graph', prompt: 'Graph \\(x \\ge 2\\).', stimulus: null, options: null, points: 1, partial_credit: false, auto_grade: true, graph: { kind: 'number_line', x: [-5, 5], step: 1 }, answer: [{ from: 2, to: null, from_closed: true, to_closed: false }], explanation: null },
    { id: 12, position: 2, type: 'short_answer', prompt: 'Why is water polar?', stimulus: null, options: null, points: 3, partial_credit: false, auto_grade: true, answer: 'Electronegativity.', explanation: null, rubric: [{ text: 'Names electronegativity', points: 2 }, { text: 'Says oxygen pulls electrons', points: 1 }] },
  ],
};
const material = { id: 1, title: 'AP Biology · Week 01 · Study Guide', subject: 'science', grade_level: '9-12', visibility: 'public', published_at: '2026-09-01', original_name: 'guide.md', mime_type: 'text/plain', size_bytes: 900, author };
const items = [
  { id: 5, position: 0, section: 'Unit 1 · Chemistry of Life', kind: 'material', material },
  { id: 6, position: 1, section: 'Unit 1 · Chemistry of Life', kind: 'test', test: { id: 9, title: test.title, visibility: 'public', question_count: 3 } },
  { id: 7, position: 2, section: 'Unit 2 · Cells', kind: 'test', test: { id: 8, title: 'AP Biology · Week 02 · Quiz · Cells', visibility: 'public', question_count: 12 } },
];
const course = (who) => ({
  id: 3, title: 'AP Biology', subject: 'science', grade_level: '9-12', visibility: 'public', published_at: '2026-09-01', test_count: 2, material_count: 1, author,
  description: 'A full year of AP Biology.', created_at: '', updated_at: '', is_author: false, branched_from: null, can_branch: false, my_branch_id: null,
  comment_reactions: false, path: '/courses/3', items,
  progress: who === 'student' ? { items: { 5: { done_at: day(-1), best_score: null, best_max: null }, 6: { done_at: day(-1), best_score: 2, best_max: 3 } } } : null,
});
const paged = (data) => ({ data, meta: { current_page: 1, last_page: 1, per_page: 20, total: data.length } });
const summary = (submitted_at) => ({ id: 70, test_id: 9, assignment_id: 1, started_at: day(-2), submitted_at, score: submitted_at ? '8.00' : null, max_score: '10.00', graded_at: null, ungraded_count: 0 });
const assignment = (id, due, latest) => ({ id, due_at: due, latest, best: latest, test: { id, title: `Quiz ${id}`, subject: 'science', grade_level: '9-12', question_count: 10, author } });

exports.respond = (route, who, theme) => {
  const u = new URL(route.request().url());
  const p = u.pathname;
  const json = (body, status = 200) => route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(body) });
  if (p === '/sanctum/csrf-cookie') return route.fulfill({ status: 204 });
  if (p === '/api/site') return json({ theme: { layout: theme.layout, palette: theme.palette, typeset: theme.typeset || 'editorial' }, identity: { name: '24 Hour Classroom', tagline: 'Free courses and practice tests.' }, registration: { open: true, message: null }, banner: { enabled: false, text: null }, contact: { email: 'hello@example.org' } });
  if (p === '/api/user') return who === 'guest' ? json({ message: 'Unauthenticated.' }, 401) : json(who === 'teacher' ? { ...student, id: 1, name: 'Ms K', role: 'teacher' } : student);
  if (p === '/api/tests/9') return json({ ...test, is_author: who === 'teacher', assignment: null, open_attempt_id: null, questions: test.questions.map(({ answer, explanation, option_explanations, ...q }) => who === 'teacher' ? { ...q, answer, explanation, option_explanations } : q) });
  if (p === '/api/tests' && who === 'teacher') return json(paged([{ ...test, questions: undefined, assignment_count: 2 }]));
  if (p === '/api/generations') return json({ data: [] });
  if (p === '/api/grading') return json({ data: [{ ...summary(day(-1)), ungraded_count: 1, student: { id: 9, name: 'Ada' }, test: { id: 9, title: test.title }, teacher: author }] });
  if (p === '/api/classes') return json({ data: who === 'teacher'
    ? [{ id: 4, name: 'Period 3 Biology', grade_level: '9-12', join_code: 'ABCDEFGH', join_open: true, student_count: 2, assignment_count: 2 }]
    : [{ id: 4, name: 'Period 3 Biology', grade_level: '9-12', teacher: author, joined_at: day(-7) }] });
  if (p === '/api/classes/4') return json({
    id: 4, name: 'Period 3 Biology', grade_level: '9-12', join_code: 'ABCDEFGH', join_open: true,
    students: [{ id: 9, name: 'Ada', joined_at: day(-7) }, { id: 10, name: 'Bo', joined_at: day(-6) }],
    assignments: [
      { id: 1, test: { id: 9, title: test.title, question_count: 3 }, course: { id: 3, title: 'AP Biology' }, due_at: null, submitted_count: 1 },
      { id: 2, test: { id: 8, title: 'AP Biology · Week 02 · Quiz · Cells', question_count: 12 }, course: null, due_at: day(5), submitted_count: 0 },
    ],
  });
  if (p === '/api/materials' && who === 'teacher') return json(paged([material]));
  if (p === '/api/courses' && who === 'teacher') return json(paged([course('teacher')]));
  if (p === '/api/courses/candidates') return json({ tests: [{ id: 9, title: test.title, visibility: 'public', question_count: 3 }], materials: [{ id: 1, title: material.title, visibility: 'public', original_name: 'guide.md' }] });
  if (p === '/api/users/1') return json({ id: 1, name: 'Ms K', role: 'teacher', avatar_url: null, path: '/teachers/1', profile: { bio: 'Biology teacher.', school: 'Lincoln High', specialties: null, subjects: ['science'], grade_levels: ['9-12'] }, follower_count: 3, following_count: 1, is_following: false, connection: null, tests: [], materials: [], courses: [] });
  if (p === '/api/notifications/unread-count' || p.startsWith('/api/notifications')) return json({ count: 0, data: [], meta: { current_page: 1, last_page: 1, per_page: 20, total: 0 } });
  if (p === '/api/courses/3') return json(course(who));
  // A Grade 1 test: opens in the big view with read-aloud speakers on (Chromium has speechSynthesis).
  if (p === '/api/courses/3/tests/8') return json({ ...test, id: 8, title: 'Grade 1 Math · Week 01 · Quiz · Counting', grade_level: 'grade-1', course: { id: 3, title: 'AP Biology', path: '/courses/3', author }, progress: null });
  if (p === '/api/courses/3/tests/9') return json({ ...test, course: { id: 3, title: 'AP Biology', path: '/courses/3', author }, progress: who === 'student' ? { best_score: 2, best_max: 3, runs: 1, done_at: day(-1) } : null });
  if (p === '/api/materials/1') return json({ ...material, description: 'Week 1 reading.', created_at: '', updated_at: '', is_author: false, shared_with_me: false, download_url: 'http://localhost:8000/api/materials/1/file', progress: who === 'student' ? { done_at: null, known_cards: [] } : null });
  if (p === '/api/materials/2') return json({ ...material, id: 2, title: 'AP Biology · Week 01 · Flashcards', original_name: 'week-01.flashcards.md', mime_type: 'text/markdown', description: null, created_at: '', updated_at: '', is_author: false, shared_with_me: false, download_url: 'http://localhost:8000/api/materials/2/file', progress: who === 'student' ? { done_at: null, known_cards: [] } : null });
  if (p === '/api/materials/2/file') return route.fulfill({ status: 200, contentType: 'text/markdown', body: '# Week 1\n\n## What makes water polar?\nOxygen pulls shared electrons harder than hydrogen.\nHint: electronegativity\nTopic: 1.1\n\n## What is cohesion?\nWater molecules sticking to each other.\n' });
  if (p === '/api/materials/2/cards') return json({ done_at: null, known_cards: JSON.parse(route.request().postData()).known });
  if (p === '/api/materials/1/file') return route.fulfill({ status: 200, contentType: 'text/plain', body: '# Water\n\nWater is **polar**.\n\n- Hydrogen bonds\n- Cohesion' });
  if (p === '/api/comments') return json({ data: [], can_comment: who !== 'guest', can_moderate: false, can_approve: false, moderated: false, reactions_enabled: false, closed: false });
  if (p === '/api/connections') return json({ data: [{ id: 4, user: { id: 1, name: 'Ms K', role: 'teacher', avatar_url: null } }] });
  if (p === '/api/connections/pending') return json({ incoming: [{ id: 5, user: { id: 7, name: 'Mr T', role: 'teacher', avatar_url: null } }], outgoing: [] });
  if (p === '/api/connections/code') return json({ code: 'ABCD-1234' });
  if (p === '/api/integrations') return json({ mcp_tokens: [{ id: 1, name: 'Claude Code', last_used_at: null, created_at: day(-3) }], anthropic: { configured: false, hint: null, verified_at: null } });
  if (p.startsWith('/api/library/materials') || p === '/api/materials/shared') return json(paged([material]));
  if (p === '/api/profile') return json({ id: 9, name: 'Ada', email: 'ada@example.com', role: who === 'teacher' ? 'teacher' : 'student', avatar_url: null, profile: { bio: null, school: null, specialties: null, subjects: [], grade_levels: [] } });
  if (p === '/api/library/catalog') return json({ data: [
    { id: 3, title: 'AP Biology', subject: 'science', grade_level: '9-12', path: '/courses/3', test_count: 38, material_count: 35 },
    { id: 5, title: 'Kindergarten Math', subject: 'math', grade_level: 'kindergarten', path: '/courses/kindergarten-math', test_count: 40, material_count: 33 },
    { id: 6, title: 'Grade 4 Reading', subject: 'english-language-arts', grade_level: 'grade-4', path: '/courses/6', test_count: 40, material_count: 33 },
  ] });
  if (p.startsWith('/api/library/courses')) return json(paged([{ id: 3, title: 'AP Biology', subject: 'science', grade_level: '9-12', visibility: 'public', published_at: '2026-09-01', test_count: 38, material_count: 35, author }]));
  if (p.startsWith('/api/library')) return json(paged([{ ...test, questions: undefined }]));
  if (p.startsWith('/api/teachers')) return json(paged([{ id: 1, name: 'Ms K', role: 'teacher', avatar_url: null, profile: { bio: 'Biology teacher.', school: 'Lincoln High', specialties: null, subjects: ['science'], grade_levels: ['9-12'] }, follower_count: 3 }]));
  if (p === '/api/assignments') return json({ data: [assignment(1, day(-2), summary(null)), assignment(2, day(3), null), assignment(3, day(20), null), assignment(4, day(-6), summary(day(-1)))] });
  if (p === '/api/attempts') return json({ data: [] });
  console.log(`a11y fixtures: no mock for ${p}`);
  return json({ data: [] });
};
