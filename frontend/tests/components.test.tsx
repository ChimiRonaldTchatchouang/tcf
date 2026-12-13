import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { AnswerOption } from '../src/components/AnswerOption';
import { ProgressRing } from '../src/components/ProgressRing';
import { StatusBanner } from '../src/components/StatusBanner';
import { Catalogue } from '../src/screens/Catalogue';
import { setLocale } from '../src/i18n';

describe('AnswerOption', () => {
  it('accompagne une bonne réponse du mot « Juste »', () => {
    render(<AnswerOption letter="A" text="Réponse" state="correct" />);
    expect(screen.getByText('Juste')).toBeInTheDocument();
  });

  it('ne dit jamais « Faux » pour une mauvaise réponse', () => {
    render(<AnswerOption letter="B" text="Réponse" state="wrong" />);
    expect(screen.getByText('Pas tout à fait')).toBeInTheDocument();
    expect(screen.queryByText(/faux/i)).not.toBeInTheDocument();
  });

  it('signale la sélection aux lecteurs d’écran', async () => {
    const onSelect = vi.fn();
    render(<AnswerOption letter="C" text="Réponse" onSelect={onSelect} />);
    await userEvent.click(screen.getByRole('button'));
    expect(onSelect).toHaveBeenCalledOnce();
  });
});

describe('ProgressRing', () => {
  it('décrit le NCLC estimé et l’objectif', () => {
    render(<ProgressRing skill="ce" value={6} goal={7} />);
    expect(screen.getByRole('img')).toHaveAccessibleName('CE : NCLC estimé 6 sur un objectif de 7');
  });
});

describe('StatusBanner', () => {
  it('propose de réessayer en cas d’erreur', async () => {
    const onRetry = vi.fn();
    render(<StatusBanner kind="error" onRetry={onRetry} />);
    expect(screen.getByRole('alert')).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Réessayer' }));
    expect(onRetry).toHaveBeenCalledOnce();
  });
});

describe('Catalogue', () => {
  afterEach(() => setLocale('fr'));

  it('affiche les sections et passe en anglais', async () => {
    render(<Catalogue />);
    expect(
      screen.getByRole('heading', { level: 1, name: 'Catalogue de composants' }),
    ).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'EN' }));
    expect(
      screen.getByRole('heading', { level: 1, name: 'Component catalogue' }),
    ).toBeInTheDocument();
    expect(localStorage.getItem('cap7.locale')).toBe('en');
  });

  it('bascule le thème sombre', async () => {
    render(<Catalogue />);
    await userEvent.click(screen.getByRole('button', { name: 'Sombre' }));
    expect(document.documentElement.dataset.theme).toBe('dark');
  });
});

describe('i18n', () => {
  it('a les mêmes clés en français et en anglais', async () => {
    const fr = (await import('../src/i18n/fr.json')).default;
    const en = (await import('../src/i18n/en.json')).default;
    const keys = (o: object, p = ''): string[] =>
      Object.entries(o).flatMap(([k, v]) =>
        typeof v === 'object' ? keys(v as object, `${p}${k}.`) : [`${p}${k}`],
      );
    expect(keys(en).sort()).toEqual(keys(fr).sort());
  });
});

describe('Thème jour / nuit', () => {
  it('reste clair par défaut et garde le choix de nuit', async () => {
    const { getTheme, setTheme } = await import('../src/lib/theme');
    delete document.documentElement.dataset.theme;
    expect(getTheme()).toBe('light');
    setTheme('dark');
    expect(document.documentElement.dataset.theme).toBe('dark');
    expect(localStorage.getItem('cap7.theme')).toBe('dark');
    setTheme('light');
    expect(document.documentElement.dataset.theme).toBeUndefined();
    expect(localStorage.getItem('cap7.theme')).toBe('light');
  });
});
