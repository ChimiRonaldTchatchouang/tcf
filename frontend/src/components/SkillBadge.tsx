import { useTranslation } from 'react-i18next';
import { SKILLS, type SkillCode } from '../lib/skills';

/** Puce d'épreuve : icône colorée, libellé toujours en `ink`. */
export function SkillBadge({ skill, full = false }: { skill: SkillCode; full?: boolean }) {
  const { t } = useTranslation();
  const { icon: Icon, colorClass } = SKILLS[skill];
  return (
    <span className="inline-flex items-center gap-1 rounded-sm bg-surface px-2 py-1 text-caption text-ink">
      <Icon size={20} strokeWidth={1.75} className={colorClass} aria-hidden="true" />
      {full ? t(`skills.${skill}.name`) : t(`skills.${skill}.short`)}
    </span>
  );
}
