import { Component, h, Listen, State } from '@stencil/core';
import type { SiteConfig } from '@24hc/shared';
import { navigate } from '../../services/navigate';
import { SITE_PAGES } from '../../services/site-pages';
import { siteStore } from '../../services/site-store';

@Component({ tag: 'app-footer', styleUrl: 'app-footer.css', shadow: true })
export class AppFooter {
  @State() site: SiteConfig = siteStore.config;

  @Listen('site:changed', { target: 'window' })
  onSiteChanged() {
    this.site = siteStore.config;
  }

  render() {
    return (
      <footer>
        <nav aria-label="About this site">
          <ul>
            {SITE_PAGES.map((p) => (
              <li><a href={p.path} onClick={(e) => { e.preventDefault(); navigate(p.path); }}>{p.label}</a></li>
            ))}
          </ul>
        </nav>
        <p>© {this.site.identity.name}</p>
      </footer>
    );
  }
}
