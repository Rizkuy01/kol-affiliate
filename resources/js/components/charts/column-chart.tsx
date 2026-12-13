import { CHART_COLORS, formatRupiahCompact } from '@/lib/chart';
import { formatRupiah } from '@/lib/format';
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';

export interface ColumnSeries {
    key: string;
    label: string;
    color: string;
}

/** `month` berformat "2026-12"; `label` nama bulan lengkap untuk tooltip. */
type Datum = { month: string; label: string } & Record<string, number | string>;

interface ColumnChartProps {
    data: Datum[];
    /** Lebih dari satu seri ditumpuk; seri pertama di dasar batang. */
    series: ColumnSeries[];
    /** Teks tambahan di tooltip per bulan, mis. "5 termin". */
    detail?: (datum: Datum) => string | null;
    height?: number;
}

const GAP = 2;
const RADIUS = 4;
const MAX_BAR = 24;

/**
 * Grafik kolom nominal rupiah per periode. Batang setebal maksimal 24px, ujung data membulat
 * 4px dan rata di garis dasar; segmen tumpukan dipisah celah 2px warna latar.
 */
export default function ColumnChart({ data, series, detail, height = 240 }: ColumnChartProps) {
    const stacked = series.length > 1;
    const multiYear = new Set(data.map((d) => String(d.month).slice(0, 4))).size > 1;

    return (
        <div>
            {stacked && <ChartLegend series={series} />}
            <ResponsiveContainer width="100%" height={height}>
                <BarChart data={data} margin={{ top: 8, right: 4, bottom: 0, left: 0 }} barCategoryGap="30%">
                    <CartesianGrid vertical={false} stroke={CHART_COLORS.grid} />
                    <XAxis
                        dataKey="month"
                        tickFormatter={(month: string) => shortMonth(month, multiYear)}
                        tickLine={false}
                        axisLine={{ stroke: CHART_COLORS.grid }}
                        tick={{ fill: CHART_COLORS.axisText, fontSize: 12 }}
                        interval="preserveStartEnd"
                        minTickGap={4}
                    />
                    <YAxis
                        tickLine={false}
                        axisLine={false}
                        tick={{ fill: CHART_COLORS.axisText, fontSize: 12 }}
                        tickFormatter={(v: number) => (v === 0 ? '0' : formatRupiahCompact(v))}
                        width={72}
                        allowDecimals={false}
                    />
                    <Tooltip
                        cursor={{ fill: CHART_COLORS.grid, fillOpacity: 0.5, stroke: 'none' }}
                        content={(props) => (
                            <ColumnTooltip
                                active={props.active}
                                payload={props.payload as unknown as { payload: Datum }[] | undefined}
                                series={series}
                                detail={detail}
                                stacked={stacked}
                            />
                        )}
                        isAnimationActive={false}
                    />
                    {series.map((s, index) => (
                        <Bar
                            key={s.key}
                            dataKey={s.key}
                            name={s.label}
                            fill={s.color}
                            stackId={stacked ? 'total' : undefined}
                            maxBarSize={MAX_BAR}
                            isAnimationActive={false}
                            shape={(props: unknown) => <ColumnShape {...(props as ShapeProps)} isTop={isTopSegment(series, index)} />}
                        />
                    ))}
                </BarChart>
            </ResponsiveContainer>
        </div>
    );
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];

/** "2026-12" → "Des", atau "Des '26" bila rentang melewati pergantian tahun. */
function shortMonth(month: string, withYear: boolean): string {
    const name = MONTHS[Number(month.slice(5, 7)) - 1] ?? month;
    return withYear ? `${name} '${month.slice(2, 4)}` : name;
}

/** Seri di indeks ini adalah segmen teratas bila semua seri di atasnya bernilai nol. */
function isTopSegment(series: ColumnSeries[], index: number) {
    return (payload: Datum) => series.slice(index + 1).every((s) => !Number(payload[s.key]));
}

interface ShapeProps {
    x: number;
    y: number;
    width: number;
    height: number;
    fill: string;
    payload: Datum;
}

function ColumnShape({ x, y, width, height, fill, payload, isTop }: ShapeProps & { isTop: (payload: Datum) => boolean }) {
    if (!height || height <= 0 || !width) return null;

    if (!isTop(payload)) {
        // Celah 2px di atas segmen bawah memisahkannya dari segmen di atasnya.
        const h = Math.max(0, height - GAP);
        return h > 0 ? <rect x={x} y={y + GAP} width={width} height={h} fill={fill} /> : null;
    }

    const r = Math.min(RADIUS, width / 2, height);
    const path = `M${x},${y + height} V${y + r} Q${x},${y} ${x + r},${y} H${x + width - r} Q${x + width},${y} ${x + width},${y + r} V${y + height} Z`;
    return <path d={path} fill={fill} />;
}

export function ChartLegend({ series }: { series: { label: string; color: string }[] }) {
    return (
        <ul className="text-body-sm text-on-surface-variant mb-3 flex flex-wrap gap-x-4 gap-y-1">
            {series.map((s) => (
                <li key={s.label} className="flex items-center gap-1.5">
                    <span className="size-2.5 rounded-[3px]" style={{ backgroundColor: s.color }} aria-hidden="true" />
                    {s.label}
                </li>
            ))}
        </ul>
    );
}

function ColumnTooltip({
    active,
    payload,
    series,
    detail,
    stacked,
}: {
    active?: boolean;
    payload?: { payload: Datum }[];
    series: ColumnSeries[];
    detail?: (datum: Datum) => string | null;
    stacked: boolean;
}) {
    if (!active || !payload?.length) return null;
    const datum = payload[0].payload;
    const total = series.reduce((sum, s) => sum + Number(datum[s.key] || 0), 0);
    const extra = detail?.(datum);

    return (
        <div className="border-outline-variant bg-surface-container-lowest text-body-sm min-w-44 rounded-lg border px-3 py-2 shadow-md">
            <p className="text-on-surface-variant mb-1.5">{datum.label}</p>
            <ul className="space-y-1">
                {[...series].reverse().map((s) => (
                    <li key={s.key} className="flex items-center gap-2">
                        <span className="h-0.5 w-3 rounded-full" style={{ backgroundColor: s.color }} aria-hidden="true" />
                        <span className="text-on-surface tabular font-semibold">{formatRupiah(Number(datum[s.key] || 0))}</span>
                        {stacked && <span className="text-on-surface-variant">{s.label}</span>}
                    </li>
                ))}
            </ul>
            {stacked && (
                <p className="border-outline-variant text-on-surface-variant mt-1.5 border-t pt-1.5">
                    Total <span className="text-on-surface tabular font-semibold">{formatRupiah(total)}</span>
                </p>
            )}
            {extra && <p className="text-on-surface-variant mt-1">{extra}</p>}
        </div>
    );
}
