import { countWords, limitWords } from '../src/lib/words';

describe('limitWords', () => {
  it('laisse passer une saisie dans la limite', () => {
    expect(limitWords('un deux', 'un deux trois', 3)).toEqual({
      text: 'un deux trois',
      blocked: false,
      caret: -1,
    });
  });
  it('refuse le mot de trop et coupe un collage', () => {
    expect(limitWords('un deux ', 'un deux t', 2).text).toBe('un deux ');
    const res = limitWords('a  z', 'a b c d z', 3);
    expect(res).toEqual({ text: 'a b  z', blocked: true, caret: 4 });
    expect(countWords(res.text)).toBe(3);
  });
  it('autorise à raccourcir un texte déjà trop long', () => {
    expect(limitWords('a b c d', 'a b c', 2).blocked).toBe(false);
  });
});
