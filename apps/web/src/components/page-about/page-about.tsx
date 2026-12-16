import { Component, h, Listen, State } from '@stencil/core';
import type { SiteConfig } from '@24hc/shared';
import { navigate } from '../../services/navigate';
import { siteStore } from '../../services/site-store';

/**
 * /about: what the site is, who it is for, where its courses come from and
 * how it treats data, in plain words; the page search engines and
 * curious parents read to decide whether to trust the rest. Carries the
 * AboutPage JSON-LD (page-meta.ts listingJsonLd).
 */
@Component({ tag: 'page-about', styleUrl: '../page-legal/page-legal.css', shadow: true })
export class PageAbout {
  @State() site: SiteConfig = siteStore.config;

  @Listen('site:changed', { target: 'window' })
  onSiteChanged() {
    this.site = siteStore.config;
  }

  private link(path: string, text: string) {
    return <a href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>{text}</a>;
  }

  render() {
    const name = this.site.identity.name;
    const email = this.site.contact?.email;
    return (
      <article>
        <h1>About {name}</h1>
        <p class="lede">
          {name} is a free place for teachers and students to share lesson plans, homework, study materials and practice tests, with
          full-year courses anyone can open, from kindergarten math to AP.
        </p>

        <h2>Who it is for</h2>
        <ul>
          <li><strong>Teachers and tutors</strong> copy a course, change it, assign it to a class and let the quizzes grade themselves. {this.link('/for-teachers', 'More for teachers')}</li>
          <li><strong>Students</strong> practise with answers and explanations, with or without an account. {this.link('/for-students', 'More for students')}</li>
          <li><strong>Parents and guardians</strong> find practice for any grade and, for a teen with an account, follow their assignments and scores. {this.link('/for-parents', 'More for parents')}</li>
        </ul>

        <h2>Where the courses come from</h2>
        <p>
          The site's own courses are written for it, week by week: a study guide, a flashcard deck and a quiz, then a unit exam and a
          practice final. Some follow the order of open curricula published under the Creative Commons Attribution licence, such as
          Illustrative Mathematics, and say so on every guide. Reading courses quote only books in the U.S. public domain, checked word
          for word, and science facts come from U.S. government sources such as NASA, NOAA and the USGS.
        </p>
        <p>
          That writing is © 24 Hour Classroom and shared under{' '}
          <a href="https://creativecommons.org/licenses/by/4.0/" rel="license noopener" target="_blank">CC BY 4.0</a>: anyone may copy,
          adapt and share it, for any purpose, with credit. Teachers' own tests and materials belong to them.
        </p>
        <p class="small">
          AP® is a trademark registered by the College Board, which is not affiliated with this site and does not endorse it. NGSS is a
          registered trademark of WestEd; neither WestEd nor the lead states and partners that developed the NGSS were involved in
          producing these courses, and they do not endorse them.
        </p>

        <h2>Privacy, in short</h2>
        <p>
          Visits are counted without cookies or anything that identifies a visitor. Personal data is never sold. Student accounts are for
          13 and over; younger children practise without one and are never asked for a name. {this.link('/privacy', 'Read the privacy policy')}{' '}
          and the {this.link('/terms', 'terms of use')}.
        </p>

        {email && [
          <h2>Contact</h2>,
          <p>Questions, corrections and data requests: <a href={`mailto:${email}`}>{email}</a>.</p>,
        ]}
      </article>
    );
  }
}
