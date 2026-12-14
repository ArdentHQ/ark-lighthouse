import { useId } from 'react';
import type { ReactNode } from 'react';
import {
    Area,
    CartesianGrid,
    ComposedChart,
    usePlotArea,
    useXAxisScale,
    useYAxisScale,
    XAxis,
    Tooltip,
    YAxis,
    ZIndexLayer,
} from 'recharts';
import ArrowRightSmallIcon from '@/../images/icons/arrow-right-small.svg?react';
import LineMarkerIcon from '@/../images/icons/line-marker.svg?react';
import { ValueSkeleton } from '@/components/value-skeleton';
import { useAppearance } from '@/hooks/use-appearance';
import { useElementWidth } from '@/hooks/use-element-width';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatActivationDate } from '@/lib/dates';
import { cn, formatNumber, formatPercentage } from '@/lib/utils';
import type { ConfirmationHistory } from '@/types';

type ConfirmationsSincePublicationProperties = {
    version: string;
    history?: ConfirmationHistory;
    activeTotal?: number;
    majorityThreshold?: number;
};

type ConfirmationsOverviewProperties = {
    history: ConfirmationHistory;
    activeTotal: number;
    majorityThreshold: number;
};

type ConfirmationsChartProperties = ConfirmationsOverviewProperties & {
    width: number;
};

type ChartPoint = {
    day: number;
    confirmed: number;
    peersUpgraded: number | null;
};

type DayMarkerProperties = {
    day: number;
    label: string;
    tone: keyof typeof dayMarkerTones;
};

type EstimatedActivationColumnProperties = {
    day: number;
};

type ConfirmationsTooltipProperties = {
    point?: ChartPoint;
    firstDate: string;
    activeTotal: number;
};

type MajorityLineProperties = {
    majorityThreshold: number;
    untilDay: number;
};

type ChartPillProperties = {
    x: number;
    y: number;
    align: 'start' | 'center';
    className?: string;
    children: ReactNode;
};

type ConfirmationsRangeProperties = {
    history: ConfirmationHistory;
};

type PeersUpgradedLegendProperties = {
    peersUpgraded: number | null;
};

const CHART_HEIGHT = 210;
const MIN_LAYOUT_WIDTH = 480;
const CHART_TOP = 26;
const Y_AXIS_WIDTH = 40;
const PEERS_AXIS_ID = 'peers';
const PEERS_AXIS_WIDTH = 44;
const PEERS_TICKS = [0, 25, 50, 75, 100];
const PEERS_COLOR = 'var(--color-yellow-600)';
const X_AXIS_HEIGHT = 24;
const PLOT_PADDING = { left: 20, right: 25 };
const MARKER_TOP_OFFSET = 6;
const PILL_HEIGHT = 22;
const MIN_TICK_SPACING = 60;
const MIN_DOT_SPACING = 12;
const DAY_IN_MILLISECONDS = 86_400_000;
const LOADING_Y_TICKS = [4, 3, 2, 1, 0];
const LOADING_X_TICKS = [0, 1, 2, 3, 4, 5];

const dayFormatter = new Intl.DateTimeFormat('en-US', {
    day: 'numeric',
    month: 'short',
    timeZone: 'UTC',
});

const dayMarkerTones = {
    neutral: {
        line: 'text-gray-700 dark:text-dark-300',
        pill: 'border-gray-200 bg-gray-100 text-gray-700 dark:border-dark-600 dark:bg-dark-800 dark:text-dark-200',
    },
    accent: {
        line: 'text-blue-600 dark:text-dark-blue-400',
        pill: 'border-blue-200 bg-blue-50 text-blue-600 dark:border-dark-blue-700 dark:bg-dark-blue-800 dark:text-dark-blue-300',
    },
};

function parseDay(date: string): number {
    return Date.parse(`${date.slice(0, 10)}T00:00:00Z`);
}

function daysBetween(from: string, to: string): number {
    return Math.round((parseDay(to) - parseDay(from)) / DAY_IN_MILLISECONDS);
}

function formatDayMonth(timestamp: number): string {
    const parts = Object.fromEntries(
        dayFormatter
            .formatToParts(timestamp)
            .map((part) => [part.type, part.value]),
    );

    return `${parts.day} ${parts.month}`;
}

function formatDay(date: string): string {
    return formatDayMonth(parseDay(date));
}

function formatDayAfter(date: string, days: number): string {
    return formatDayMonth(parseDay(date) + days * DAY_IN_MILLISECONDS);
}

function formatPeersUpgraded(percentage: number): string {
    return formatPercentage(percentage / 100);
}

/**
 * A day whose neighbours have no value has no line segment to draw, so it
 * keeps its dot even when the days are too close together for dots.
 */
function hasPeersDot(
    points: ChartPoint[],
    index: number,
    daySpacing: number,
): boolean {
    if ((points[index]?.peersUpgraded ?? null) === null) {
        return false;
    }

    return (
        daySpacing >= MIN_DOT_SPACING ||
        ((points[index - 1]?.peersUpgraded ?? null) === null &&
            (points[index + 1]?.peersUpgraded ?? null) === null)
    );
}

function quarterTicks(maximum: number): number[] {
    return [0, 0.25, 0.5, 0.75, 1].map((share) => Math.round(maximum * share));
}

/**
 * Spread the day ticks so their labels never overlap, always keeping a tick
 * on the last day and on the marked days (today, the estimated activation)
 * that are not too close to it.
 */
function dayTicks(
    lastDay: number,
    plotWidth: number,
    markedDays: number[],
): number[] {
    const usableWidth = plotWidth - PLOT_PADDING.left - PLOT_PADDING.right;
    const maximumTicks = Math.max(
        Math.floor(usableWidth / MIN_TICK_SPACING) + 1,
        2,
    );
    const step = Math.max(Math.ceil(lastDay / (maximumTicks - 1)), 1);
    const anchors = [lastDay, ...markedDays]
        .sort((first, second) => second - first)
        .filter(
            (anchor, index, sorted) =>
                index === 0 || sorted[index - 1] - anchor >= step,
        );
    const spaced = Array.from({ length: lastDay + 1 }, (_, day) => day).filter(
        (day) =>
            (lastDay - day) % step === 0 &&
            anchors.every(
                (anchor) => anchor === day || Math.abs(anchor - day) >= step,
            ),
    );

    return [...new Set([...spaced, ...anchors])].sort(
        (first, second) => first - second,
    );
}

function ChartPill({ x, y, align, className, children }: ChartPillProperties) {
    const width = 320;

    return (
        <foreignObject
            x={align === 'center' ? x - width / 2 : x}
            y={y}
            width={width}
            height={PILL_HEIGHT}
        >
            <div
                className={cn(
                    'flex',
                    align === 'center' ? 'justify-center' : 'justify-start',
                )}
            >
                <span
                    className={cn(
                        'flex items-center gap-2 overflow-hidden rounded border px-[5px] py-0.5 text-xs leading-4 font-semibold whitespace-nowrap',
                        className,
                    )}
                >
                    {children}
                </span>
            </div>
        </foreignObject>
    );
}

function DayMarker({ day, label, tone }: DayMarkerProperties) {
    const xScale = useXAxisScale();
    const plotArea = usePlotArea();
    const x = xScale?.(day);

    if (x === undefined || plotArea === undefined) {
        return null;
    }

    const lineX = Math.round(x) + 0.5;

    return (
        <ZIndexLayer zIndex={2000}>
            <line
                x1={lineX}
                x2={lineX}
                y1={plotArea.y - MARKER_TOP_OFFSET}
                y2={plotArea.y + plotArea.height}
                stroke="currentColor"
                strokeDasharray="1 2"
                className={dayMarkerTones[tone].line}
            />
            <ChartPill
                x={lineX}
                y={0}
                align="center"
                className={dayMarkerTones[tone].pill}
            >
                {label}
            </ChartPill>
        </ZIndexLayer>
    );
}

function EstimatedActivationColumn({
    day,
}: EstimatedActivationColumnProperties) {
    const xScale = useXAxisScale();
    const plotArea = usePlotArea();
    const x = xScale?.(day);

    if (x === undefined || plotArea === undefined) {
        return null;
    }

    return (
        <ZIndexLayer zIndex={-200}>
            <rect
                x={Math.round(x)}
                y={plotArea.y}
                width={plotArea.x + plotArea.width - Math.round(x)}
                height={plotArea.height}
                className="fill-gray-200 dark:fill-dark-950"
            />
        </ZIndexLayer>
    );
}

function MajorityLine({ majorityThreshold, untilDay }: MajorityLineProperties) {
    const xScale = useXAxisScale();
    const yScale = useYAxisScale();
    const plotArea = usePlotArea();
    const untilX = xScale?.(untilDay);
    const y = yScale?.(majorityThreshold);

    if (untilX === undefined || y === undefined || plotArea === undefined) {
        return null;
    }

    const lineY = Math.round(y) + 0.5;

    return (
        <ZIndexLayer zIndex={450}>
            <line
                x1={plotArea.x}
                x2={untilX}
                y1={lineY}
                y2={lineY}
                stroke="currentColor"
                strokeDasharray="1 1"
                className="text-gray-700 dark:text-dark-300"
            />
            <ChartPill
                x={plotArea.x + 30}
                y={lineY - 4.5 - PILL_HEIGHT}
                align="start"
                className="border-gray-200 bg-gray-100 text-gray-700 dark:border-dark-600 dark:bg-dark-800 dark:text-dark-200"
            >
                {formatNumber(majorityThreshold)}
                <span className="h-3 w-px bg-gray-300 dark:bg-dark-600" />
                majority of the active set
            </ChartPill>
        </ZIndexLayer>
    );
}

function ConfirmationsTooltip({
    point,
    firstDate,
    activeTotal,
}: ConfirmationsTooltipProperties) {
    if (point === undefined) {
        return null;
    }

    return (
        <div className="flex flex-col gap-1 rounded-[5px] bg-gray-900 px-3 py-2 text-xs leading-4 whitespace-nowrap text-gray-50 shadow-sm dark:bg-dark-700 dark:text-dark-50">
            <p className="font-semibold">
                {formatDayAfter(firstDate, point.day)}
            </p>
            <p className="flex items-center gap-2">
                <span className="size-2 rounded-full bg-blue-600" />
                Confirmed {formatNumber(point.confirmed)} of{' '}
                {formatNumber(activeTotal)}
            </p>
            <p className="flex items-center gap-2">
                <span className="size-2 rounded-full bg-yellow-600" />
                Peers upgraded{' '}
                {point.peersUpgraded === null
                    ? '-'
                    : formatPeersUpgraded(point.peersUpgraded)}
            </p>
        </div>
    );
}

function ConfirmationsChart({
    history,
    activeTotal,
    majorityThreshold,
    width,
}: ConfirmationsChartProperties) {
    const gradientId = useId();
    const peersGradientId = useId();
    const { resolvedAppearance } = useAppearance();
    const isDark = resolvedAppearance === 'dark';
    const { days, today, estimatedActivation } = history;
    const firstDate = days[0].date;
    const historyLastDay = days.length - 1;
    const todayDay =
        days[historyLastDay].date === today ? historyLastDay : null;
    const activationDay =
        estimatedActivation === null
            ? null
            : Math.max(
                  daysBetween(firstDate, estimatedActivation),
                  historyLastDay,
              );
    const lastDay = Math.max(activationDay ?? historyLastDay, 1);
    const plotWidth = width - Y_AXIS_WIDTH - PEERS_AXIS_WIDTH;
    const markedDays = [todayDay, activationDay].filter(
        (day): day is number => day !== null,
    );
    const ticks = dayTicks(lastDay, plotWidth, markedDays);
    const daySpacing =
        (plotWidth - PLOT_PADDING.left - PLOT_PADDING.right) / lastDay;
    const yMaximum = Math.max(activeTotal, 4);
    const points: ChartPoint[] = days.map((day, index) => ({
        day: index,
        confirmed: day.confirmed,
        peersUpgraded: day.peersUpgraded,
    }));

    const gridColor = isDark
        ? 'var(--color-dark-700)'
        : 'var(--color-gray-300)';
    const tickFill = isDark ? 'var(--color-dark-200)' : 'var(--color-gray-700)';
    const gradientEndColor = isDark ? 'var(--color-dark-900)' : 'white';
    const dotFill = isDark ? 'var(--color-dark-900)' : 'white';

    const tickStyle = {
        fill: tickFill,
        fontSize: 12,
        fontWeight: 500,
    };

    return (
        <ComposedChart
            width={width}
            height={CHART_HEIGHT}
            data={points}
            margin={{ top: CHART_TOP, right: 0, bottom: 0, left: 0 }}
            accessibilityLayer={false}
        >
            <defs>
                <linearGradient id={gradientId} x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stopColor="var(--color-blue-600)" />
                    <stop
                        offset="1"
                        stopColor={gradientEndColor}
                        stopOpacity={0}
                    />
                </linearGradient>
                <linearGradient
                    id={peersGradientId}
                    x1="0"
                    y1="0"
                    x2="0"
                    y2="1"
                >
                    <stop offset="0" stopColor={PEERS_COLOR} />
                    <stop
                        offset="1"
                        stopColor={gradientEndColor}
                        stopOpacity={0}
                    />
                </linearGradient>
            </defs>
            {activationDay !== null && (
                <EstimatedActivationColumn day={activationDay} />
            )}
            <CartesianGrid stroke={gridColor} />
            <XAxis
                dataKey="day"
                type="number"
                domain={[0, lastDay]}
                ticks={ticks}
                interval={0}
                padding={PLOT_PADDING}
                height={X_AXIS_HEIGHT}
                axisLine={false}
                tickLine={false}
                tickSize={0}
                tickMargin={12}
                tick={tickStyle}
                tickFormatter={(day: number) => formatDayAfter(firstDate, day)}
            />
            <YAxis
                type="number"
                domain={[0, yMaximum]}
                ticks={quarterTicks(yMaximum)}
                interval={0}
                width={Y_AXIS_WIDTH}
                axisLine={false}
                tickLine={false}
                tickSize={0}
                tickMargin={8}
                tick={tickStyle}
                tickFormatter={(value: number) => formatNumber(value)}
            />
            <YAxis
                yAxisId={PEERS_AXIS_ID}
                orientation="right"
                type="number"
                domain={[0, 100]}
                ticks={PEERS_TICKS}
                interval={0}
                width={PEERS_AXIS_WIDTH}
                axisLine={false}
                tickLine={false}
                tickSize={0}
                tickMargin={8}
                tick={tickStyle}
                tickFormatter={(value: number) => `${value}%`}
            />
            <Area
                dataKey="confirmed"
                type="linear"
                stroke="var(--color-blue-600)"
                strokeWidth={2}
                fill={`url(#${gradientId})`}
                fillOpacity={isDark ? 0.4 : 0.6}
                dot={
                    daySpacing >= MIN_DOT_SPACING
                        ? {
                              r: 3,
                              fill: dotFill,
                              stroke: 'var(--color-blue-600)',
                              strokeWidth: 2,
                          }
                        : false
                }
                activeDot={{
                    r: 4,
                    fill: dotFill,
                    stroke: 'var(--color-blue-600)',
                    strokeWidth: 2,
                }}
                isAnimationActive={false}
            />
            <Area
                yAxisId={PEERS_AXIS_ID}
                dataKey="peersUpgraded"
                type="linear"
                stroke={PEERS_COLOR}
                strokeWidth={2}
                fill={`url(#${peersGradientId})`}
                fillOpacity={isDark ? 0.4 : 0.6}
                dot={({ cx, cy, index }) =>
                    hasPeersDot(points, index, daySpacing) ? (
                        <circle
                            key={index}
                            cx={cx}
                            cy={cy}
                            r={3}
                            fill={dotFill}
                            stroke={PEERS_COLOR}
                            strokeWidth={2}
                        />
                    ) : null
                }
                activeDot={{
                    r: 4,
                    fill: dotFill,
                    stroke: PEERS_COLOR,
                    strokeWidth: 2,
                }}
                isAnimationActive={false}
            />
            <Tooltip
                cursor={{ stroke: tickFill, strokeDasharray: '1 2' }}
                isAnimationActive={false}
                content={({ payload }) => (
                    <ConfirmationsTooltip
                        point={payload?.[0]?.payload as ChartPoint | undefined}
                        firstDate={firstDate}
                        activeTotal={activeTotal}
                    />
                )}
            />
            <MajorityLine
                majorityThreshold={majorityThreshold}
                untilDay={historyLastDay}
            />
            {todayDay !== null && (
                <DayMarker day={todayDay} label="Today" tone="neutral" />
            )}
            {activationDay !== null && (
                <DayMarker day={activationDay} label="ETA" tone="accent" />
            )}
        </ComposedChart>
    );
}

function ConfirmationsRange({ history }: ConfirmationsRangeProperties) {
    const { days, today, estimatedActivation } = history;
    const firstDate = days[0].date;
    const lastDate = days[days.length - 1].date;
    const endsToday = lastDate === today;
    const hasActivation = estimatedActivation !== null;

    return (
        <div className="flex items-stretch text-xs leading-4 font-semibold text-gray-700 dark:text-dark-200">
            <span
                className={cn(
                    'flex items-center gap-1 border border-gray-300 bg-gray-200 px-2 py-[3px] whitespace-nowrap dark:border-dark-700 dark:bg-transparent',
                    hasActivation ? 'rounded-l' : 'rounded',
                )}
            >
                {firstDate === lastDate && endsToday ? (
                    'Today'
                ) : (
                    <>
                        {formatDay(firstDate)}
                        <ArrowRightSmallIcon
                            aria-label="to"
                            className="size-3"
                        />
                        {endsToday ? 'Today' : formatDay(lastDate)}
                    </>
                )}
            </span>
            {hasActivation && (
                <span className="flex items-center rounded-r border-y border-r border-gray-300 bg-gray-50 px-2 py-[3px] dark:border-dark-700 dark:bg-transparent">
                    Estimated activation{' '}
                    {formatActivationDate(estimatedActivation)} UTC
                </span>
            )}
        </div>
    );
}

function LegendDivider() {
    return (
        <span
            aria-hidden="true"
            className="h-3 w-px bg-gray-300 dark:bg-dark-700"
        />
    );
}

function PeersUpgradedLegend({ peersUpgraded }: PeersUpgradedLegendProperties) {
    return (
        <p className="flex items-center gap-2 text-sm leading-5 font-medium whitespace-nowrap">
            <LineMarkerIcon
                aria-hidden="true"
                className="size-5 text-yellow-600"
            />
            <span className="text-gray-900 dark:text-dark-50">
                Peers upgraded
            </span>
            <span className="text-gray-700 dark:text-dark-200">
                {peersUpgraded === null
                    ? '-'
                    : formatPeersUpgraded(peersUpgraded)}
            </span>
        </p>
    );
}

function ConfirmationsOverview({
    history,
    activeTotal,
    majorityThreshold,
}: ConfirmationsOverviewProperties) {
    const terms = useNetworkTerms();
    const [chartReference, chartWidth] = useElementWidth<HTMLDivElement>();
    const { version, days } = history;
    const { confirmed, peersUpgraded } = days[days.length - 1];
    const peersLabel =
        peersUpgraded === null
            ? ''
            : ` ${formatPeersUpgraded(peersUpgraded)} of peers run it.`;
    const layoutWidth = Math.max(chartWidth, MIN_LAYOUT_WIDTH);
    const scale = chartWidth > 0 ? chartWidth / layoutWidth : 1;

    return (
        <div className="flex flex-col gap-3">
            <div
                ref={chartReference}
                role="img"
                aria-label={`${formatNumber(confirmed)} of ${formatNumber(activeTotal)} active ${terms.plural} confirmed ${terms.software} ${version} since ${formatDay(days[0].date)}.${peersLabel}`}
                className="text-gray-700 dark:text-dark-200"
                style={{ height: CHART_HEIGHT * scale }}
            >
                {chartWidth > 0 && (
                    <div
                        className="origin-top-left"
                        style={{
                            width: layoutWidth,
                            transform: `scale(${scale})`,
                        }}
                    >
                        <ConfirmationsChart
                            history={history}
                            activeTotal={activeTotal}
                            majorityThreshold={majorityThreshold}
                            width={layoutWidth}
                        />
                    </div>
                )}
            </div>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <p className="flex items-center gap-2 text-sm leading-5 font-medium whitespace-nowrap">
                        <LineMarkerIcon
                            aria-hidden="true"
                            className="size-5 text-blue-600"
                        />
                        <span className="text-gray-900 dark:text-dark-50">
                            Active set confirmed
                        </span>
                        <span className="text-gray-700 dark:text-dark-200">
                            {formatNumber(confirmed)} of{' '}
                            {formatNumber(activeTotal)}
                        </span>
                    </p>
                    <LegendDivider />
                    <PeersUpgradedLegend peersUpgraded={peersUpgraded} />
                </div>
                <ConfirmationsRange history={history} />
            </div>
        </div>
    );
}

function ConfirmationsLoading() {
    const [chartReference, chartWidth] = useElementWidth<HTMLDivElement>();
    const scale =
        chartWidth > 0 ? Math.min(chartWidth / MIN_LAYOUT_WIDTH, 1) : 1;

    return (
        <div className="flex flex-col gap-3">
            <div
                ref={chartReference}
                aria-hidden="true"
                className="flex flex-col"
                style={{
                    height: CHART_HEIGHT * scale,
                    paddingTop: CHART_TOP * scale,
                }}
            >
                <div className="flex flex-1 flex-col justify-between">
                    {LOADING_Y_TICKS.map((tick) => (
                        <div key={tick} className="flex h-0 items-center">
                            <span
                                className="flex shrink-0 justify-end pr-2"
                                style={{ width: Y_AXIS_WIDTH }}
                            >
                                <ValueSkeleton className="h-3 w-4" />
                            </span>
                            <span className="h-px flex-1 bg-gray-300 dark:bg-dark-700" />
                            <span
                                className="flex shrink-0 pl-2"
                                style={{ width: PEERS_AXIS_WIDTH }}
                            >
                                <ValueSkeleton className="h-3 w-6" />
                            </span>
                        </div>
                    ))}
                </div>
                <div
                    className="flex items-end justify-between"
                    style={{
                        height: X_AXIS_HEIGHT * scale,
                        paddingLeft: (Y_AXIS_WIDTH + PLOT_PADDING.left) * scale,
                        paddingRight:
                            (PLOT_PADDING.right + PEERS_AXIS_WIDTH) * scale,
                    }}
                >
                    {LOADING_X_TICKS.map((tick) => (
                        <ValueSkeleton key={tick} className="h-3 w-8" />
                    ))}
                </div>
            </div>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <p className="flex items-center gap-2 text-sm leading-5 font-medium whitespace-nowrap">
                        <LineMarkerIcon
                            aria-hidden="true"
                            className="size-5 text-blue-600"
                        />
                        <span className="text-gray-900 dark:text-dark-50">
                            Active set confirmed
                        </span>
                        <ValueSkeleton className="h-3.5 w-8" />
                    </p>
                    <LegendDivider />
                    <p className="flex items-center gap-2 text-sm leading-5 font-medium whitespace-nowrap">
                        <LineMarkerIcon
                            aria-hidden="true"
                            className="size-5 text-yellow-600"
                        />
                        <span className="text-gray-900 dark:text-dark-50">
                            Peers upgraded
                        </span>
                        <ValueSkeleton className="h-3.5 w-8" />
                    </p>
                </div>
                <ValueSkeleton className="h-6 w-28" />
            </div>
        </div>
    );
}

export function ConfirmationsSincePublication({
    version,
    history,
    activeTotal,
    majorityThreshold,
}: ConfirmationsSincePublicationProperties) {
    const terms = useNetworkTerms();
    const isLoading =
        history === undefined ||
        activeTotal === undefined ||
        majorityThreshold === undefined;

    return (
        <section
            aria-labelledby="confirmations-since-publication-heading"
            aria-busy={isLoading}
            className="flex flex-col gap-2 rounded-xl border border-gray-300 bg-white px-6 pt-4 pb-6 dark:border-dark-700 dark:bg-dark-900"
        >
            <div className="flex flex-col gap-0.5">
                <h2
                    id="confirmations-since-publication-heading"
                    className="text-lg leading-7.5 font-semibold text-gray-900 dark:text-dark-50"
                >
                    Confirmations since publication
                </h2>
                <p className="text-sm leading-5 text-gray-700 dark:text-dark-300">
                    Cumulative active-set confirmations for {terms.software}{' '}
                    {version}.
                </p>
            </div>
            {isLoading ? (
                <ConfirmationsLoading />
            ) : (
                <ConfirmationsOverview
                    history={history}
                    activeTotal={activeTotal}
                    majorityThreshold={majorityThreshold}
                />
            )}
        </section>
    );
}
