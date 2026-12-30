import type { CatalogCourse } from '@24hc/shared';
import { coursesStore } from './courses-store';

/**
 * Every public course (GET /api/library/catalog), fetched once per page
 * load and shared by every course-catalog on screen: a school shares one IP
 * and one guest throttle bucket. A failure is forgotten so the next page
 * can try again.
 */
let catalog: Promise<CatalogCourse[]> | null = null;

export function loadCatalog(): Promise<CatalogCourse[]> {
  catalog ??= coursesStore.courseCatalog().then((r) => r.data).catch((e) => {
    catalog = null;
    throw e;
  });
  return catalog;
}

/** Test seam: forget the shared request. */
export function resetCatalog(): void {
  catalog = null;
}
