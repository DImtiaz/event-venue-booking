import {
    Bar,
    BarChart as RechartsBarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { cn } from '@/lib/utils';

export type BarDatum = { label: string; value: number };

/**
 * Single-series bar chart. One brand hue (rose-800 light, rose-600 dark,
 * both checked for contrast against the card surface), no legend: the card
 * title names the series. Hover shows the exact value.
 */
export function BarChart({
    data,
    format,
    label,
    className,
}: {
    data: BarDatum[];
    format: (value: number) => string;
    /** Accessible name for the chart, also used in the tooltip. */
    label: string;
    className?: string;
}) {
    return (
        <div
            role="img"
            aria-label={`${label}: ${data.map((d) => `${d.label} ${format(d.value)}`).join(', ')}`}
            className={cn(
                'h-64 w-full [--bar:#9f1239] dark:[--bar:#e11d48]',
                className,
            )}
        >
            <ResponsiveContainer width="100%" height="100%">
                <RechartsBarChart
                    data={data}
                    margin={{ top: 8, right: 8, bottom: 0, left: 0 }}
                    barCategoryGap="28%"
                >
                    <CartesianGrid
                        vertical={false}
                        stroke="currentColor"
                        strokeOpacity={0.1}
                    />
                    <XAxis
                        dataKey="label"
                        tickLine={false}
                        axisLine={false}
                        tick={{ fill: 'currentColor', fontSize: 12 }}
                        className="text-muted-foreground"
                        interval={0}
                    />
                    <YAxis
                        tickLine={false}
                        axisLine={false}
                        width={64}
                        tick={{ fill: 'currentColor', fontSize: 12 }}
                        className="text-muted-foreground"
                        tickFormatter={(v: number) => format(v)}
                    />
                    <Tooltip
                        cursor={{ fill: 'currentColor', fillOpacity: 0.06 }}
                        content={({ active, payload }) => {
                            const datum = payload?.[0]?.payload as
                                | BarDatum
                                | undefined;

                            if (!active || !datum) {
                                return null;
                            }

                            return (
                                <div className="rounded-md border bg-popover px-3 py-2 text-sm text-popover-foreground shadow-md">
                                    <p className="text-muted-foreground">
                                        {datum.label}
                                    </p>
                                    <p className="font-medium tabular-nums">
                                        {format(datum.value)}
                                    </p>
                                </div>
                            );
                        }}
                    />
                    <Bar
                        dataKey="value"
                        name={label}
                        fill="var(--bar)"
                        radius={[4, 4, 0, 0]}
                        maxBarSize={48}
                    />
                </RechartsBarChart>
            </ResponsiveContainer>
        </div>
    );
}
