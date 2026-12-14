<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

/**
 * ReportRange - turns ?range=daily|weekly|monthly|custom&from=&to= into a date window.
 * Queries use:  created_at >= from AND created_at < toExclusive
 */
final class ReportRange
{
    private function __construct(
        public readonly string $type,
        public readonly string $label,
        private readonly DateTimeImmutable $from,
        private readonly DateTimeImmutable $to,
    ) {
    }

    public static function fromQuery(array $query): self
    {
        $type  = (string) ($query['range'] ?? 'monthly');
        $today = new DateTimeImmutable('today');

        switch ($type) {
            case 'daily':
                return new self('daily', 'Today', $today, $today);
            case 'weekly':
                return new self('weekly', 'Last 7 days', $today->modify('-6 days'), $today);
            case 'custom':
                $f = DateTimeImmutable::createFromFormat('Y-m-d', (string) ($query['from'] ?? ''));
                $t = DateTimeImmutable::createFromFormat('Y-m-d', (string) ($query['to'] ?? ''));
                $from = $f ?: $today->modify('-29 days');
                $to   = $t ?: $today;
                if ($from > $to) {
                    [$from, $to] = [$to, $from];
                }
                return new self('custom', 'Custom range', $from, $to);
            default:
                return new self('monthly', 'Last 30 days', $today->modify('-29 days'), $today);
        }
    }

    /** [from, toExclusive] bound parameters for a created_at window. */
    public function window(): array
    {
        return [$this->from->format('Y-m-d 00:00:00'), $this->to->modify('+1 day')->format('Y-m-d 00:00:00')];
    }

    /** Array form used by the views (filter form + captions). */
    public function toArray(): array
    {
        [$from, $toEx] = $this->window();
        return [
            'type'         => $this->type,
            'label'        => $this->label,
            'from'         => $from,
            'to_exclusive' => $toEx,
            'from_date'    => $this->from->format('Y-m-d'),
            'to_date'      => $this->to->format('Y-m-d'),
        ];
    }
}
