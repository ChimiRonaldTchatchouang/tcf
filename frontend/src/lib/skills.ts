import { BookOpen, Headphones, Mic, PenLine, type LucideIcon } from 'lucide-react';

export type SkillCode = 'co' | 'ce' | 'ee' | 'eo';

export const SKILLS: Record<
  SkillCode,
  { icon: LucideIcon; colorClass: string; strokeClass: string }
> = {
  co: { icon: Headphones, colorClass: 'text-skill-co', strokeClass: 'stroke-skill-co' },
  ce: { icon: BookOpen, colorClass: 'text-skill-ce', strokeClass: 'stroke-skill-ce' },
  ee: { icon: PenLine, colorClass: 'text-skill-ee', strokeClass: 'stroke-skill-ee' },
  eo: { icon: Mic, colorClass: 'text-skill-eo', strokeClass: 'stroke-skill-eo' },
};
