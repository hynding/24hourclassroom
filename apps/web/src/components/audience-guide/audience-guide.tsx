import { Component, h, Prop } from '@stencil/core';
import type { Audience, Band } from '../../services/visitor-store';

interface Point {
  title: string;
  text: string;
}

interface Guide {
  points: Point[];
  steps: string[];
}

/**
 * What the site offers one audience, in its own words: the home page shows
 * it once a visitor says who they are, and /for-teachers, /for-students
 * and /for-parents are built around it. Every claim here is something the
 * site does today; keep it that way when features change.
 */
const GUIDES: Record<Audience, Guide> = {
  teacher: {
    points: [
      { title: 'Full-year courses, free', text: 'Weekly study guides, flashcard decks, quizzes, unit exams and a practice final, in teaching order, from kindergarten math to AP.' },
      { title: 'Make a course your own', text: 'Copy any public course into a private one with one click. The tests are yours to rewrite, reorder and assign, and their answers stay private.' },
      { title: 'Classes with a join code', text: 'Students join with an eight-character code. Assign a test with a due date, or a whole course, to everyone in the class at once.' },
      { title: 'Grading done for you', text: 'Multiple choice, numbers, true/false and fill-ins grade themselves. Written answers wait in one "To grade" list, which a teaching assistant can share.' },
      { title: 'Scores you can take with you', text: 'Download a gradebook as a spreadsheet for a test, a course or a whole class, and print any test with its answer key.' },
      { title: 'Write and share your own', text: 'Build tests with pictures, upload study materials, and publish them to the library with a public profile page of your own.' },
    ],
    steps: [
      'Create a free teacher account.',
      'Open a course from the list below and copy it, or start a test of your own.',
      'Make a class, share its join code, and assign the work.',
    ],
  },
  student: {
    points: [
      { title: 'Practise with answers', text: 'Every practice test in a public course shows the right answer and why, as soon as you check your work.' },
      { title: 'Study guides and flashcards', text: 'Each week has a short guide and a deck of flashcards. Mark the cards you know and the rest come back first.' },
      { title: 'No account needed', text: 'Open a course and start. An account (13 and over) remembers your best scores and what you have finished.' },
      { title: 'Your class, in one place', text: 'With an account, join your teacher\'s class with its code to see what is due this week and how you did.' },
    ],
    steps: [
      'Pick your grade below.',
      'Open a course and choose this week\'s quiz or flashcards.',
      'Check your answers and read the explanations.',
    ],
  },
  parent: {
    points: [
      { title: 'Free practice for any grade', text: 'Courses from kindergarten to AP, with quizzes that show the right answer and why. Your child can practise without an account.' },
      { title: 'Read-aloud for early readers', text: 'On kindergarten to grade 2 work, a button reads each question and choice aloud, and big buttons make tapping easy. Speech stays on your device.' },
      { title: 'Follow your teen\'s work', text: 'With a parent account and your child\'s connect code, see their assignments, scores and, once submitted, their answers.' },
      { title: 'Private by design', text: 'Visits are counted without cookies, personal data is never sold, and student accounts are for 13 and over. Younger children practise without one.' },
    ],
    steps: [
      'Find your child\'s grade in the course list below.',
      'Sit with them for a week\'s guide and quiz, with read-aloud on for young readers.',
      'For a teen with an account, create a parent account and connect with their code.',
    ],
  },
};

/** What a young student sees instead: short words, one job each. */
const YOUNG: Point[] = [
  { title: 'Pick a course', text: 'Find your grade and tap a course.' },
  { title: 'Try a quiz', text: 'Answer the questions. A grown-up can help with tricky words.' },
  { title: 'Check your answers', text: 'See what you got right, and why.' },
];

/** Kindergarten to grade 2 work starts with read-aloud on. */
const YOUNGEST: Point[] = [
  YOUNG[0],
  { title: 'Try a quiz', text: 'Tap the speaker to hear each question.' },
  YOUNG[2],
];

@Component({ tag: 'audience-guide', styleUrl: 'audience-guide.css', shadow: true })
export class AudienceGuide {
  @Prop() audience!: Audience;
  /** A student's grade band, when known: young readers get fewer words. */
  @Prop() band?: Band;
  /** Heading level of the guide's own headings. */
  @Prop() level: 2 | 3 = 2;
  /** Leave out the steps (the home page lists courses right after). */
  @Prop() brief = false;

  private young(): boolean {
    return this.audience === 'student' && (this.band === 'k-2' || this.band === '3-5');
  }

  render() {
    const guide = GUIDES[this.audience];
    if (!guide) {
      return null;
    }
    const Heading = `h${this.level}`;
    const Sub = Heading;
    const points = !this.young() ? guide.points : this.band === 'k-2' ? YOUNGEST : YOUNG;
    return [
      <ul class={{ points: true, young: this.young() }}>
        {points.map((p) => (
          <li>
            <Sub>{p.title}</Sub>
            <p>{p.text}</p>
          </li>
        ))}
      </ul>,
      this.young() && <p class="grown-ups">Grown-ups: children under 13 practise without an account. They are never asked for a name, and nothing they do is saved.</p>,
      !this.brief && [
        <Heading>How to start</Heading>,
        <ol class="steps">
          {guide.steps.map((s) => <li>{s}</li>)}
        </ol>,
      ],
    ];
  }
}
