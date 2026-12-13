import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { NS } from '../i18n';
import { CircleButton } from './CircleButton';

export function Pager({
  page,
  pages,
  onPage,
}: {
  page: number;
  pages: number;
  onPage: (p: number) => void;
}) {
  const { t } = useTranslation(NS);
  if (pages <= 1) return null;
  return (
    <nav
      className="flex items-center justify-end gap-3"
      aria-label={t('common.page', { page, pages })}
    >
      <CircleButton
        icon={ChevronLeft}
        label={t('common.prev')}
        disabled={page <= 1}
        onClick={() => onPage(page - 1)}
      />
      <span className="text-callout text-ink-muted tabular">
        {t('common.page', { page, pages })}
      </span>
      <CircleButton
        icon={ChevronRight}
        label={t('common.next')}
        disabled={page >= pages}
        onClick={() => onPage(page + 1)}
      />
    </nav>
  );
}
