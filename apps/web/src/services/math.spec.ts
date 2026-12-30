import temml from 'temml';
import { drawMath, hasMath, loadMath, mathReady, setMathConverter, speakMath, speakMathIn, splitMath, unclosedMath } from './math';

describe('math', () => {
  afterEach(() => setMathConverter(null));

  it('finds \\( \\) and \\[ \\] math but never dollar signs', () => {
    expect(hasMath('Solve \\(x^2 = 9\\).')).toBe(true);
    expect(hasMath('\\[\\frac{1}{2}\\]')).toBe(true);
    expect(hasMath('It costs $3 and $4.')).toBe(false);
    expect(hasMath('A lone \\( stays text')).toBe(false);
    expect(hasMath(null)).toBe(false);
  });

  it('splits text into plain runs and formulas', () => {
    expect(splitMath('If \\( x = 2 \\), then \\[x^2\\] done')).toEqual([
      { kind: 'text', text: 'If ' },
      { kind: 'math', tex: 'x = 2', display: false },
      { kind: 'text', text: ', then ' },
      { kind: 'math', tex: 'x^2', display: true },
      { kind: 'text', text: ' done' },
    ]);
  });

  it('reports unclosed delimiters', () => {
    expect(unclosedMath('\\(x\\) and \\[y\\]')).toEqual([]);
    expect(unclosedMath('\\(x')).toEqual(['A \\( has no matching \\).']);
    expect(unclosedMath('y\\]')).toEqual(['A \\] has no matching \\[.']);
  });

  it('loads the converter once', async () => {
    expect(mathReady()).toBe(false);
    await loadMath();
    expect(mathReady()).toBe(true);
  });

  it('draws MathML elements in the MathML namespace', () => {
    setMathConverter(temml as any);
    const host = document.createElement('span');
    drawMath(host, '\\frac{x^2+1}{\\sqrt{3}}', false);
    const math = host.firstElementChild;
    expect(math.namespaceURI).toBe('http://www.w3.org/1998/Math/MathML');
    expect(math.nodeName.toLowerCase()).toBe('math');
    expect(host.querySelector('mfrac')).not.toBeNull();
    expect(host.querySelector('msqrt')).not.toBeNull();
    expect(host.classList.contains('math-source')).toBe(false);
  });

  it('drops links, colours and styles', () => {
    setMathConverter(temml as any);
    const host = document.createElement('span');
    drawMath(host, '\\href{javascript:alert(1)}{x} + \\color{red}{y}', false);
    const all = Array.from(host.querySelectorAll('*'));
    for (const el of all) {
      for (const attr of Array.from(el.attributes)) {
        expect(['href', 'style', 'class', 'id', 'mathcolor']).not.toContain(attr.name);
        expect(attr.name.startsWith('on')).toBe(false);
      }
    }
    expect(host.querySelector('a')).toBeNull();
  });

  it('shows the source while loading and for LaTeX that does not parse', () => {
    const host = document.createElement('span');
    drawMath(host, 'x^2', false);
    expect(host.textContent).toBe('x^2');
    expect(host.classList.contains('math-source')).toBe(true);

    setMathConverter(temml as any);
    drawMath(host, 'x^2', false);
    expect(host.querySelector('msup')).not.toBeNull();

    drawMath(host, '\\frac{', false);
    expect(host.textContent).toBe('\\frac{');
    expect(host.classList.contains('math-source')).toBe(true);
  });

  it('speaks formulas as words', () => {
    setMathConverter(temml as any);
    expect(speakMath('x^2 + 1')).toBe('x squared plus 1');
    expect(speakMath('\\frac{a}{b}')).toBe('a, over b,');
    expect(speakMath('\\sqrt{9} = 3')).toBe('the square root of 9, equals 3');
    expect(speakMath('2\\pi r')).toContain('pi');
    expect(speakMathIn('Solve \\(x \\le 4\\).')).toBe('Solve x is less than or equal to 4.');
  });

  it('speaks something sensible before the converter arrives', () => {
    expect(speakMath('\\frac{1}{2}')).toBe('1 over 2');
  });
});
