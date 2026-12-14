import { readFileSync } from 'fs';
import { join } from 'path';
import { config } from '../../stencil.config';

describe('ads.txt', () => {
  it('names the AdSense publisher account exactly', () => {
    const body = readFileSync(join(__dirname, '..', 'assets', 'ads.txt'), 'utf8');
    expect(body).toBe('google.com, pub-9595206542671869, DIRECT, f08c47fec0942fa0\n');
  });

  it('is copied to the root of the built site', () => {
    const www = config.outputTargets?.find((t) => t.type === 'www') as { copy?: { src: string; dest?: string }[] };
    expect(www.copy).toContainEqual({ src: 'assets/ads.txt', dest: 'ads.txt' });
  });
});
