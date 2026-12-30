import { Env } from '@stencil/core';
import { VISITOR_TYPES, type Palette, type VisitorType } from '@24hc/shared';
import { optedOut } from './analytics';

/**
 * What a visitor told the home page about themselves ("Who's visiting?"),
 * remembered in this browser only so the next visit starts from it. No
 * name, age or anything else that could identify a child: a role and,
 * for a student, a grade band. The API is told only that one more person
 * gave this answer today (POST /api/analytics/visitor, the same anonymous,
 * cookieless rules as page views); it never learns which browser did.
 *
 * Cleared on log out (app-header), like the looks: school computers pass
 * from child to child. Bump the suffix on any change to the stored shape.
 */
export const VISITOR_KEY = '24hc.visitor.v1';

/** The audiences the site's own pages speak to. */
export type Audience = 'teacher' | 'student' | 'parent';

/** The four grade bands a student picks from, as library grade-level filters. */
export type Band = 'k-2' | '3-5' | '6-8' | '9-12';

export const BANDS: { value: Band; label: string; short: string }[] = [
  { value: 'k-2', label: 'Grades K–2', short: 'K–2' },
  { value: '3-5', label: 'Grades 3–5', short: '3–5' },
  { value: '6-8', label: 'Grades 6–8', short: '6–8' },
  { value: '9-12', label: 'Grades 9–12', short: '9–12' },
];

/**
 * The look a young student's answer brings: the grade band's own (LOOKS in
 * packages/shared), so the site greets them in pictures they can read. A
 * high-school student, a teacher and a parent keep the site's look.
 */
const BAND_LOOKS: Record<Band, Palette | null> = {
  'k-2': 'crayon',
  '3-5': 'field-trip',
  '6-8': 'graph-paper',
  '9-12': null,
};

export const isVisitorType = (v: unknown): v is VisitorType => VISITOR_TYPES.some((o) => o.value === v);

export function audienceOf(type: VisitorType): Audience | null {
  if (type === 'teacher' || type === 'parent') return type;
  return type.startsWith('student-') ? 'student' : null;
}

export function bandOf(type: VisitorType): Band | null {
  return type.startsWith('student-') ? (type.slice('student-'.length) as Band) : null;
}

export function lookFor(type: VisitorType | null): Palette | null {
  const band = type ? bandOf(type) : null;
  return band ? BAND_LOOKS[band] : null;
}

export function visitorLabel(type: VisitorType): string {
  return VISITOR_TYPES.find((o) => o.value === type)!.label;
}

export function storedVisitor(): VisitorType | null {
  try {
    const raw = JSON.parse(window.localStorage.getItem(VISITOR_KEY) ?? 'null');
    return raw && isVisitorType(raw.type) ? raw.type : null;
  } catch {
    return null;
  }
}

/** Remembers the answer (or forgets it, for null) and tells the page. */
export function setVisitor(type: VisitorType | null): void {
  try {
    if (type === null) {
      window.localStorage.removeItem(VISITOR_KEY);
    } else {
      window.localStorage.setItem(VISITOR_KEY, JSON.stringify({ type }));
    }
  } catch {
    // Private mode: the answer still applies to this page, it just won't be remembered.
  }
  window.dispatchEvent(new CustomEvent('visitor:changed', { detail: type }));
}

/** One anonymous count of this answer; nothing under Do Not Track, GPC or automation. */
export function countVisitor(type: VisitorType): void {
  if (optedOut() || typeof fetch !== 'function') {
    return;
  }
  const api = (Env?.apiBaseUrl ?? 'http://localhost:8000').replace(/\/+$/, '');
  fetch(`${api}/api/analytics/visitor`, {
    method: 'POST',
    credentials: 'omit',
    keepalive: true,
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify({ type }),
  }).catch(() => undefined);
}
