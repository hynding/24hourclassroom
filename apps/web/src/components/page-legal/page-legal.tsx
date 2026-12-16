import { Component, h, Listen, Prop, State } from '@stencil/core';
import type { SiteConfig } from '@24hc/shared';
import { navigate } from '../../services/navigate';
import { siteStore } from '../../services/site-store';

/** The date at the top of both documents; change it with their words. */
const LEGAL_UPDATED = '16 December 2026';

/**
 * /privacy and /terms. Every statement here describes what the code does
 * today (CLAUDE.md: Usage analytics, Roles `screensAge`, Study progress,
 * Comments). Change the words when the behaviour changes, and the date.
 */
@Component({ tag: 'page-legal', styleUrl: 'page-legal.css', shadow: true })
export class PageLegal {
  @Prop() kind: 'privacy' | 'terms' = 'privacy';
  @State() site: SiteConfig = siteStore.config;

  @Listen('site:changed', { target: 'window' })
  onSiteChanged() {
    this.site = siteStore.config;
  }

  private link(path: string, text: string) {
    return <a href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>{text}</a>;
  }

  private contact(what: string) {
    const email = this.site.contact?.email;
    return email ? <p>{what} <a href={`mailto:${email}`}>{email}</a>.</p> : null;
  }

  private privacy(name: string) {
    return (
      <article>
        <h1>Privacy policy</h1>
        <p class="small">Last updated {LEGAL_UPDATED}</p>
        <p class="lede">
          {name} is used by children and teenagers, so it collects as little as it can, keeps it to run the site, and never sells it.
        </p>

        <h2>Without an account</h2>
        <p>
          Anyone can open public courses, read study materials and practise without signing up. When you check a practice quiz, your
          answers are sent to the site to be marked and are not kept.
        </p>
        <p>
          Visits are counted without cookies: the site keeps daily totals of pages viewed and the website a visit came from (only its
          name), never your IP address, an identifier or anything that could follow you. Nothing is counted when your browser sends Do
          Not Track or Global Privacy Control.
        </p>
        <p>
          If you answer the home page's "Who's visiting?" question, the answer (for example "Student, grades 3-5") is kept in your own
          browser to choose the site's look, and the site adds one to that day's total for the answer, without knowing who gave it. Your
          browser also remembers your look and reading settings. None of this leaves your device except that one anonymous count.
        </p>

        <h2>With an account</h2>
        <ul>
          <li><strong>Your account:</strong> name, email address, a scrambled form of your password (never the password itself), your role, and your Google account's id if you sign in with Google.</li>
          <li><strong>Age:</strong> students and teaching assistants are asked their birth month and year when they sign up. Anyone who may be under 13 is turned away, and the answer is checked and thrown away, never stored.</li>
          <li><strong>Your profile:</strong> teachers and tutors may add a bio, school, subjects, grade levels and a picture. Their profiles are public; nobody else has one.</li>
          <li><strong>Your work:</strong> tests, materials, courses and comments you write; your answers and scores on assigned work; and your own study progress, which only you can see.</li>
          <li><strong>Signing in:</strong> a cookie keeps you signed in and protects your forms. It is not used for anything else.</li>
        </ul>

        <h2>Who sees what</h2>
        <ul>
          <li>A student's name and work are shown only to the people they have connected with (their teachers, a parent or guardian, a tutor or teaching assistant), to the student, and to the site's administrators.</li>
          <li>A teacher's public tests, materials, courses and profile can be seen by anyone. Private ones are seen only by their author and the people they are assigned or shared with.</li>
          <li>In discussions, only teachers and tutors are named to everyone; anyone else is shown as their role ("A student") except to their own connections.</li>
          <li>Nothing is sold or given to advertisers.</li>
        </ul>

        <h2>Services that help run the site</h2>
        <p>
          The site runs on a rented web host, and sends account emails (such as checking your address or resetting a password) through an
          email service. Signing in with Google shares your name and email with the site, as Google shows you. A teacher who uses the
          test generator with their own AI key sends the prompt and source material they give it to that AI provider.
        </p>

        <h2>Your choices</h2>
        <ul>
          <li>Change your name, profile and look at any time from your profile.</li>
          <li>Ask for a copy of your data, or for your account and everything in it to be deleted.</li>
          <li>Disconnect from any teacher, parent or tutor; they stop seeing your work.</li>
          <li>Clear the site's settings from your browser at any time; signing out also clears your look and the home page answer.</li>
        </ul>
        <p>
          A parent or guardian of a student under 18 may ask to see or delete that student's information. If we learn that a child under
          13 made an account, we delete it.
        </p>
        {this.contact('Write to us about privacy, data requests or anything on this page at')}

        <h2>Changes</h2>
        <p>If this policy changes, the new version is posted here with a new date before it applies.</p>
      </article>
    );
  }

  private terms(name: string) {
    return (
      <article>
        <h1>Terms of use</h1>
        <p class="small">Last updated {LEGAL_UPDATED}</p>
        <p class="lede">By using {name} you agree to these terms. They are short on purpose.</p>

        <h2>Accounts</h2>
        <ul>
          <li>Student and teaching assistant accounts are for people 13 and over. Younger children may use the site without an account, ideally with a grown-up.</li>
          <li>Give your real name and an email address you can read, keep your password to yourself, and tell us if someone else gets into your account.</li>
          <li>Pick the role that is true for you. Teachers' and tutors' profiles are public.</li>
        </ul>

        <h2>What you share</h2>
        <ul>
          <li>You keep what you write. Publishing a test, material or course lets anyone view and practise with it on the site, and lets other teachers copy it into private courses of their own here.</li>
          <li>Share only what you have the right to share. Do not upload other people's copyrighted work without permission, or anything about a student that is not theirs to have.</li>
          <li>Be kind in discussions. No bullying, hate, personal information, spam or answers posted to spoil a classmate's test. Administrators may hide or remove anything that breaks these rules, and close accounts that keep breaking them.</li>
        </ul>

        <h2>The site's own courses</h2>
        <p>
          The courses written for the site are © 24 Hour Classroom under{' '}
          <a href="https://creativecommons.org/licenses/by/4.0/" rel="license noopener" target="_blank">CC BY 4.0</a>: copy, adapt and
          share them for any purpose, crediting "24 Hour Classroom" and saying what you changed. Each course's attribution notes list the
          open sources it draws on. AP® and NGSS are trademarks of their owners, who do not endorse the site.
        </p>

        <h2>No guarantees</h2>
        <p>
          The site is free and offered as it is. Courses are checked carefully but may still hold mistakes, and the site may change, pause
          or lose data. Keep your own copies of anything important, and check grades that matter. To the extent the law allows, the site
          and the people who run it are not liable for losses from using it.
        </p>

        <h2>Privacy</h2>
        <p>How the site treats your information is in the {this.link('/privacy', 'privacy policy')}, which is part of these terms.</p>

        <h2>Changes</h2>
        <p>These terms may change; the new version is posted here with a new date before it applies.</p>
        {this.contact('Questions about these terms:')}
      </article>
    );
  }

  render() {
    const name = this.site.identity.name;
    return this.kind === 'terms' ? this.terms(name) : this.privacy(name);
  }
}
