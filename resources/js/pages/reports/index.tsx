import { Head, router } from '@inertiajs/react';
import { FileDown, FileSpreadsheet, FileText } from 'lucide-react';
import { useState } from 'react';
import { BarChart } from '@/components/bar-chart';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableFooter,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { formatNumber, formatTaka, formatTakaShort } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { formatDate } from '@/lib/labels';
import { cn } from '@/lib/utils';
import { exportMethod, index } from '@/routes/admin/reports';
import type { Report, ReportCell, ReportColumn, ReportType } from '@/types';

type Filters = { type: ReportType; from: string; to: string };

type Props = { report: Report; filters: Filters };

const TYPES: { value: ReportType; label: string }[] = [
    { value: 'bookings', label: 'Bookings' },
    { value: 'revenue-month', label: 'Revenue by month' },
    { value: 'revenue-hall', label: 'Revenue by hall' },
    { value: 'dues', label: 'Dues' },
    { value: 'occupancy', label: 'Occupancy' },
];

/** Which column each chartable report plots, against its first column. */
const CHART: Partial<Record<ReportType, string>> = {
    'revenue-month': 'revenue',
    'revenue-hall': 'revenue',
    occupancy: 'occupancy',
};

const NUMERIC: ReportColumn['type'][] = ['number', 'money', 'percent'];

export default function ReportsIndex({ report, filters }: Props) {
    const { t, locale } = useTranslation();
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);

    const apply = (next: Partial<Filters>) =>
        router.get(
            index.url(),
            { ...filters, ...next },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const cell = (
        value: ReportCell | undefined,
        type: ReportColumn['type'],
    ) => {
        if (value === null || value === undefined || value === '') {
            return '';
        }

        switch (type) {
            case 'money':
                return formatTaka(Number(value));
            case 'number':
                return formatNumber(Number(value));
            case 'percent':
                return `${Number(value).toFixed(1)}%`;
            case 'date':
                return formatDate(String(value), locale);
            default:
                return typeof value === 'string' ? t(value) : String(value);
        }
    };

    const chartKey = CHART[report.type];
    const chartColumn = report.columns.find((c) => c.key === chartKey);
    const first = report.columns[0].key;

    const exportUrl = (format: 'csv' | 'pdf') =>
        exportMethod.url({ query: { ...filters, format } });

    return (
        <>
            <Head title={t('Reports')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Reports')}
                    description={t(
                        'Bookings, revenue, dues and occupancy for any date range.',
                    )}
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <a href={exportUrl('csv')}>
                                    <FileSpreadsheet /> CSV
                                </a>
                            </Button>
                            <Button variant="outline" asChild>
                                <a
                                    href={exportUrl('pdf')}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <FileDown /> PDF
                                </a>
                            </Button>
                        </>
                    }
                />

                <div className="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                    <ToggleGroup
                        type="single"
                        variant="outline"
                        value={filters.type}
                        onValueChange={(v) =>
                            v && apply({ type: v as ReportType })
                        }
                        className="flex-wrap"
                    >
                        {TYPES.map((type) => (
                            <ToggleGroupItem
                                key={type.value}
                                value={type.value}
                                className="px-3"
                            >
                                {t(type.label)}
                            </ToggleGroupItem>
                        ))}
                    </ToggleGroup>

                    <form
                        className="flex flex-wrap items-end gap-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            apply({ from, to });
                        }}
                    >
                        <div className="grid gap-1.5">
                            <Label htmlFor="from">{t('From')}</Label>
                            <Input
                                id="from"
                                type="date"
                                value={from}
                                max={to}
                                onChange={(e) => setFrom(e.target.value)}
                                required
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="to">{t('To')}</Label>
                            <Input
                                id="to"
                                type="date"
                                value={to}
                                min={from}
                                onChange={(e) => setTo(e.target.value)}
                                required
                            />
                        </div>
                        <Button type="submit" variant="secondary">
                            {t('Apply')}
                        </Button>
                    </form>
                </div>

                {chartColumn && report.rows.length > 0 && (
                    <Card className="py-4">
                        <CardContent className="px-3">
                            <BarChart
                                label={t(report.title)}
                                data={report.rows.map((row) => ({
                                    label: String(row[first] ?? ''),
                                    value: Number(row[chartColumn.key] ?? 0),
                                }))}
                                format={
                                    chartColumn.type === 'money'
                                        ? formatTakaShort
                                        : (v) => `${Math.round(v)}%`
                                }
                            />
                        </CardContent>
                    </Card>
                )}

                {report.rows.length === 0 ? (
                    <EmptyState
                        icon={FileText}
                        title={t('Nothing in this date range.')}
                    />
                ) : (
                    <Card className="overflow-hidden py-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    {report.columns.map((c) => (
                                        <TableHead
                                            key={c.key}
                                            className={cn(
                                                NUMERIC.includes(c.type) &&
                                                    'text-right',
                                            )}
                                        >
                                            {t(c.label)}
                                        </TableHead>
                                    ))}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {report.rows.map((row, n) => (
                                    <TableRow key={n}>
                                        {report.columns.map((c) => (
                                            <TableCell
                                                key={c.key}
                                                className={cn(
                                                    NUMERIC.includes(c.type) &&
                                                        'text-right tabular-nums',
                                                    c.key === 'overdue' &&
                                                        'text-red-700 dark:text-red-400',
                                                )}
                                            >
                                                {cell(row[c.key], c.type)}
                                            </TableCell>
                                        ))}
                                    </TableRow>
                                ))}
                            </TableBody>
                            {report.totals && (
                                <TableFooter>
                                    <TableRow>
                                        {report.columns.map((c) => (
                                            <TableCell
                                                key={c.key}
                                                className={cn(
                                                    'font-semibold',
                                                    NUMERIC.includes(c.type) &&
                                                        'text-right tabular-nums',
                                                )}
                                            >
                                                {c.key === 'booking_no'
                                                    ? t(':count bookings', {
                                                          count: formatNumber(
                                                              report.rows
                                                                  .length,
                                                          ),
                                                      })
                                                    : cell(
                                                          report.totals?.[
                                                              c.key
                                                          ],
                                                          c.type,
                                                      )}
                                            </TableCell>
                                        ))}
                                    </TableRow>
                                </TableFooter>
                            )}
                        </Table>
                    </Card>
                )}
            </div>
        </>
    );
}

ReportsIndex.layout = {
    breadcrumbs: [{ title: 'Reports', href: index() }],
};
