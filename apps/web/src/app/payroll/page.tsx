"use client";

import { FormEvent, useCallback, useEffect, useMemo, useState } from "react";
import { useRouter } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import {
  approvePayrollRun,
  fetchFleetReadiness,
  fetchMe,
  fetchPayrollRuns,
  fetchRestHours,
  fetchSeafarers,
  fetchWageScales,
  generatePortageBill,
  getStoredToken,
  lockRestRecord,
  PayrollRun,
  saveRestHours,
  Seafarer,
  storeCashAdvance,
  UserProfile,
  VesselReadiness,
  WageScale,
  WorkRestRecord,
} from "@/lib/api";

function evaluateSlotsPreview(slots: number[]) {
  const restCount = slots.reduce((s, v) => s + (v ? 1 : 0), 0);
  let periods = 0;
  let longestBlock = 0;
  let cur = 0;

  for (const s of slots) {
    if (s === 1) {
      if (cur === 0) periods++;
      cur++;
      if (cur > longestBlock) longestBlock = cur;
    } else {
      cur = 0;
    }
  }

  const issues: string[] = [];
  if (restCount < 20) issues.push(`Rest ${restCount * 0.5}h < 10h minimum`);
  if (periods > 2) issues.push(`Split into ${periods} periods (max 2)`);
  if (longestBlock < 12) issues.push(`Longest block ${longestBlock * 0.5}h < 6h`);

  return {
    restHours: restCount * 0.5,
    workHours: 24 - restCount * 0.5,
    periods,
    longestHours: longestBlock * 0.5,
    isCompliant: issues.length === 0,
    issues,
  };
}

export default function PayrollAndMlcPage() {
  const router = useRouter();
  const [user, setUser] = useState<UserProfile | null>(null);
  const [vessels, setVessels] = useState<VesselReadiness[]>([]);
  const [seafarers, setSeafarers] = useState<Seafarer[]>([]);
  const [runs, setRuns] = useState<PayrollRun[]>([]);
  const [scales, setScales] = useState<WageScale[]>([]);
  const [restRecords, setRestRecords] = useState<WorkRestRecord[]>([]);

  const [tab, setTab] = useState<"portage" | "mlc" | "scales">("portage");
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  // Portage Bill Generator Form
  const [genVesselId, setGenVesselId] = useState("");
  const [genMonth, setGenMonth] = useState("");
  const [warRiskDays, setWarRiskDays] = useState("4");

  // CTM / Slop Chest Form
  const [ctmSeafarerId, setCtmSeafarerId] = useState("");
  const [ctmType, setCtmType] = useState<"cash_advance" | "slop_chest">("cash_advance");
  const [ctmAmount, setCtmAmount] = useState("100");
  const [ctmDesc, setCtmDesc] = useState("Port Cash Advance (CTM)");

  // MLC 48-Slot Grid
  const [mlcVesselId, setMlcVesselId] = useState("");
  const [mlcSeafarerId, setMlcSeafarerId] = useState("");
  const [mlcDate, setMlcDate] = useState("");
  const [slots, setSlots] = useState<number[]>(() =>
    Array.from({ length: 48 }, (_, i) => (i < 14 || i >= 34 ? 1 : 0))
  );
  const [correctiveAction, setCorrectiveAction] = useState("");

  const reload = useCallback(async () => {
    const [runsRes, scalesRes, restRes] = await Promise.all([
      fetchPayrollRuns(),
      fetchWageScales(),
      fetchRestHours(),
    ]);
    setRuns(runsRes.data);
    setScales(scalesRes.data);
    setRestRecords(restRes.data);
  }, []);

  useEffect(() => {
    if (!getStoredToken()) {
      router.replace("/login");
      return;
    }

    const now = new Date();
    setGenMonth(now.toISOString().slice(0, 7));
    setMlcDate(now.toISOString().slice(0, 10));

    async function init() {
      try {
        const [meRes, fleetRes, sfRes] = await Promise.all([
          fetchMe(),
          fetchFleetReadiness(),
          fetchSeafarers(),
        ]);
        setUser(meRes.user);
        setVessels(fleetRes.data);
        setSeafarers(sfRes.data);

        if (fleetRes.data.length > 0) {
          const mekong =
            fleetRes.data.find((v) => v.imo_number === "9788021") ??
            fleetRes.data[0];
          setGenVesselId(String(mekong.vessel_id));
          setMlcVesselId(String(mekong.vessel_id));
        }
        if (sfRes.data.length > 0) {
          setCtmSeafarerId(String(sfRes.data[0].id));
          setMlcSeafarerId(String(sfRes.data[0].id));
        }
        await reload();
      } catch (err) {
        if (err instanceof Error && err.message === "UNAUTHORIZED") {
          router.replace("/login");
          return;
        }
        setError(err instanceof Error ? err.message : "Failed to load payroll");
      } finally {
        setLoading(false);
      }
    }

    init();
  }, [reload, router]);

  const mlcPreview = useMemo(() => evaluateSlotsPreview(slots), [slots]);

  async function handleGeneratePortageBill(e: FormEvent) {
    e.preventDefault();
    setError(null);
    setMessage(null);
    try {
      const res = await generatePortageBill({
        vessel_id: Number(genVesselId),
        period_month: genMonth,
        war_risk_days: Number(warRiskDays),
      });
      setMessage(`Generated Portage Bill ${res.data.run_code}.`);
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Generation failed");
    }
  }

  async function handleApproveRun(id: number) {
    setError(null);
    try {
      await approvePayrollRun(id);
      setMessage("Portage Bill approved and locked.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Approval failed");
    }
  }

  async function handleAddCtm(e: FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      await storeCashAdvance({
        vessel_id: Number(genVesselId),
        seafarer_id: Number(ctmSeafarerId),
        period_month: genMonth,
        type: ctmType,
        description: ctmDesc,
        amount: Number(ctmAmount),
        transaction_date: new Date().toISOString().slice(0, 10),
      });
      setMessage("Recorded onboard CTM / Slop Chest deduction. Re-generate draft Portage Bill to apply.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to record CTM");
    }
  }

  async function handleSaveRestHours(e: FormEvent) {
    e.preventDefault();
    setError(null);
    setMessage(null);
    try {
      const res = await saveRestHours({
        vessel_id: Number(mlcVesselId),
        seafarer_id: Number(mlcSeafarerId),
        record_date: mlcDate,
        slots,
        corrective_action: correctiveAction || null,
      });
      setMessage(
        res.data.is_compliant
          ? `Saved compliant MLC record (${res.data.total_rest_hours}h rest).`
          : `Saved with MLC Non-Conformity alert (${res.data.violations.length} rule violation).`
      );
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to save rest hours");
    }
  }

  async function handleLockRest(id: number) {
    try {
      await lockRestRecord(id);
      setMessage("Rest record locked by Vessel Master.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Lock failed");
    }
  }

  function applyPreset(kind: "normal" | "fragmented") {
    if (kind === "normal") {
      setSlots(Array.from({ length: 48 }, (_, i) => (i < 14 || i >= 34 ? 1 : 0)));
    } else {
      setSlots(
        Array.from({ length: 48 }, (_, i) =>
          (i >= 0 && i < 8) || (i >= 16 && i < 24) || (i >= 32 && i < 40) ? 1 : 0
        )
      );
    }
  }

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-300">
        Loading Payroll &amp; MLC 2006 Compliance...
      </div>
    );
  }

  return (
    <AppShell
      user={user}
      title="Payroll, Portage Bill & MLC 2006 Rest Hours"
      subtitle="Pro-rata ITF Wages, War Risk Bonus, Home Allotments, CTM & 48-Slot Sliding Window"
    >
      <div className="flex flex-wrap gap-2">
        {(
          [
            ["portage", "Portage Bill & CTM"],
            ["mlc", "MLC 2006 Work & Rest Grid"],
            ["scales", "ITF Wage Scales"],
          ] as const
        ).map(([key, label]) => (
          <button
            key={key}
            onClick={() => setTab(key)}
            className={`rounded-xl px-4 py-2 text-xs font-semibold transition ${
              tab === key
                ? "bg-sky-600 text-white"
                : "bg-slate-900 border border-slate-800 text-slate-300 hover:bg-slate-800"
            }`}
          >
            {label}
          </button>
        ))}
      </div>

      {message && (
        <div className="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-300">
          {message}
        </div>
      )}
      {error && (
        <div className="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-300">
          {error}
        </div>
      )}

      {/* TAB 1: PORTAGE BILL */}
      {tab === "portage" && (
        <div className="space-y-6">
          <div className="grid gap-6 lg:grid-cols-2">
            <form
              onSubmit={handleGeneratePortageBill}
              className="rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-4"
            >
              <h2 className="text-sm font-semibold text-white">
                Generate Monthly Portage Bill
              </h2>
              <div className="grid gap-3 sm:grid-cols-3">
                <div>
                  <label className="block text-xs text-slate-400 mb-1">
                    Vessel
                  </label>
                  <select
                    value={genVesselId}
                    onChange={(e) => setGenVesselId(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                  >
                    {vessels.map((v) => (
                      <option key={v.vessel_id} value={v.vessel_id}>
                        {v.name}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-xs text-slate-400 mb-1">
                    Period (YYYY-MM)
                  </label>
                  <input
                    type="month"
                    value={genMonth}
                    onChange={(e) => setGenMonth(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                  />
                </div>
                <div>
                  <label className="block text-xs text-slate-400 mb-1">
                    HRA War Risk Days
                  </label>
                  <input
                    type="number"
                    min={0}
                    max={31}
                    value={warRiskDays}
                    onChange={(e) => setWarRiskDays(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                  />
                </div>
              </div>
              <button
                type="submit"
                className="rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-500"
              >
                Calculate / Refresh Portage Bill
              </button>
            </form>

            <form
              onSubmit={handleAddCtm}
              className="rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-4"
            >
              <h2 className="text-sm font-semibold text-white">
                Record Onboard CTM / Slop Chest Deduction
              </h2>
              <div className="grid gap-3 sm:grid-cols-4">
                <select
                  value={ctmSeafarerId}
                  onChange={(e) => setCtmSeafarerId(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white sm:col-span-2"
                >
                  {seafarers.map((s) => (
                    <option key={s.id} value={s.id}>
                      {s.full_name}
                    </option>
                  ))}
                </select>
                <select
                  value={ctmType}
                  onChange={(e) =>
                    setCtmType(e.target.value as "cash_advance" | "slop_chest")
                  }
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                >
                  <option value="cash_advance">CTM Cash Advance</option>
                  <option value="slop_chest">Slop Chest</option>
                </select>
                <input
                  type="number"
                  min={1}
                  value={ctmAmount}
                  onChange={(e) => setCtmAmount(e.target.value)}
                  placeholder="USD"
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div className="flex gap-3">
                <input
                  value={ctmDesc}
                  onChange={(e) => setCtmDesc(e.target.value)}
                  className="flex-1 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
                <button
                  type="submit"
                  className="rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-sky-400 hover:bg-slate-700"
                >
                  Add Deduction
                </button>
              </div>
            </form>
          </div>

          {runs.map((run) => (
            <div
              key={run.id}
              className="rounded-2xl border border-slate-800 bg-slate-900 overflow-hidden"
            >
              <div className="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 p-5">
                <div>
                  <div className="flex items-center gap-3">
                    <span className="font-mono text-xs text-sky-400">
                      {run.run_code}
                    </span>
                    <span
                      className={`rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase ${
                        run.status === "approved"
                          ? "bg-emerald-500/20 text-emerald-300"
                          : "bg-amber-500/20 text-amber-300"
                      }`}
                    >
                      {run.status}
                    </span>
                  </div>
                  <h3 className="mt-1 text-lg font-bold text-white">
                    {run.vessel?.name} — {run.period_month} (HRA Days:{" "}
                    {run.war_risk_days})
                  </h3>
                </div>

                <div className="flex items-center gap-4 text-xs">
                  <div className="text-right">
                    <div className="text-slate-400">Total Gross</div>
                    <div className="font-mono font-bold text-white">
                      ${run.total_gross.toLocaleString()}
                    </div>
                  </div>
                  <div className="text-right">
                    <div className="text-slate-400">Allotments</div>
                    <div className="font-mono font-bold text-sky-400">
                      ${run.total_allotments.toLocaleString()}
                    </div>
                  </div>
                  <div className="text-right">
                    <div className="text-slate-400">Net Onboard</div>
                    <div className="font-mono font-bold text-emerald-400">
                      ${run.total_net_onboard.toLocaleString()}
                    </div>
                  </div>
                  {run.status === "draft" && (
                    <button
                      onClick={() => handleApproveRun(run.id)}
                      className="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-500"
                    >
                      Approve
                    </button>
                  )}
                </div>
              </div>

              <div className="overflow-x-auto">
                <table className="w-full text-left text-sm">
                  <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                    <tr>
                      <th className="px-4 py-3">Seafarer</th>
                      <th className="px-4 py-3">Days</th>
                      <th className="px-4 py-3">Basic+FOT+Leave</th>
                      <th className="px-4 py-3">War Risk</th>
                      <th className="px-4 py-3">Gross</th>
                      <th className="px-4 py-3">Allotment</th>
                      <th className="px-4 py-3">CTM/Slop</th>
                      <th className="px-4 py-3 text-right">Net Onboard</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-800">
                    {run.items.map((item) => (
                      <tr key={item.id}>
                        <td className="px-4 py-2.5">
                          <span className="font-mono text-xs text-sky-400 mr-2">
                            {item.rank?.code}
                          </span>
                          {item.seafarer?.full_name}
                        </td>
                        <td className="px-4 py-2.5 font-mono text-xs">
                          {item.days_onboard}/{item.days_in_month}
                        </td>
                        <td className="px-4 py-2.5 font-mono text-xs">
                          $
                          {(
                            item.pro_rata_basic +
                            item.pro_rata_fot +
                            item.leave_pay +
                            item.allowances
                          ).toLocaleString()}
                        </td>
                        <td className="px-4 py-2.5 font-mono text-xs text-amber-300">
                          ${item.war_risk_bonus.toLocaleString()} ({item.war_risk_days}d)
                        </td>
                        <td className="px-4 py-2.5 font-mono font-semibold">
                          ${item.gross_pay.toLocaleString()}
                        </td>
                        <td className="px-4 py-2.5 font-mono text-xs text-sky-300">
                          -${item.allotment_deduction.toLocaleString()}
                        </td>
                        <td className="px-4 py-2.5 font-mono text-xs text-rose-300">
                          -$
                          {(
                            item.ctm_deduction + item.slop_chest_deduction
                          ).toLocaleString()}
                        </td>
                        <td className="px-4 py-2.5 text-right font-mono font-bold text-emerald-400">
                          ${item.net_payable_onboard.toLocaleString()}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          ))}
        </div>
      )}

      {/* TAB 2: MLC 2006 48-SLOT GRID */}
      {tab === "mlc" && (
        <div className="space-y-6">
          <form
            onSubmit={handleSaveRestHours}
            className="rounded-2xl border border-slate-800 bg-slate-900 p-6 space-y-5"
          >
            <div className="flex flex-wrap items-center justify-between gap-4">
              <div>
                <h2 className="text-base font-semibold text-white">
                  Daily Work &amp; Rest Hours (48 &times; 30-min Slots)
                </h2>
                <p className="text-xs text-slate-400">
                  Click cells to toggle Rest (Green) vs Work (Orange). Evaluated
                  with MLC 2006 Sliding Window (10h/24h, max 2 periods, &ge;6h block).
                </p>
              </div>
              <div className="flex gap-2">
                <button
                  type="button"
                  onClick={() => applyPreset("normal")}
                  className="rounded-lg bg-slate-800 px-3 py-1.5 text-xs text-emerald-300 hover:bg-slate-700"
                >
                  Preset: Compliant (14h)
                </button>
                <button
                  type="button"
                  onClick={() => applyPreset("fragmented")}
                  className="rounded-lg bg-slate-800 px-3 py-1.5 text-xs text-rose-300 hover:bg-slate-700"
                >
                  Preset: Fragmented Violation
                </button>
              </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-3">
              <select
                value={mlcVesselId}
                onChange={(e) => setMlcVesselId(e.target.value)}
                className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
              >
                {vessels.map((v) => (
                  <option key={v.vessel_id} value={v.vessel_id}>
                    {v.name}
                  </option>
                ))}
              </select>
              <select
                value={mlcSeafarerId}
                onChange={(e) => setMlcSeafarerId(e.target.value)}
                className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
              >
                {seafarers.map((s) => (
                  <option key={s.id} value={s.id}>
                    {s.seafarer_code} — {s.full_name}
                  </option>
                ))}
              </select>
              <input
                type="date"
                value={mlcDate}
                onChange={(e) => setMlcDate(e.target.value)}
                className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
              />
            </div>

            {/* Interactive 48-Slot Grid */}
            <div className="grid grid-cols-12 sm:grid-cols-24 gap-1">
              {slots.map((val, idx) => {
                const hour = String(Math.floor(idx / 2)).padStart(2, "0");
                const min = idx % 2 === 0 ? "00" : "30";
                return (
                  <button
                    key={idx}
                    type="button"
                    title={`${hour}:${min} — ${val ? "Rest" : "Work"}`}
                    onClick={() =>
                      setSlots((prev) =>
                        prev.map((v, i) => (i === idx ? (v ? 0 : 1) : v))
                      )
                    }
                    className={`h-9 rounded text-[10px] font-mono transition ${
                      val
                        ? "bg-emerald-500/25 border border-emerald-500/50 text-emerald-200 hover:bg-emerald-500/40"
                        : "bg-orange-500/25 border border-orange-500/50 text-orange-200 hover:bg-orange-500/40"
                    }`}
                  >
                    {idx % 2 === 0 ? hour : ""}
                  </button>
                );
              })}
            </div>

            {/* Live Validation Banner */}
            <div
              className={`rounded-xl border p-4 flex flex-wrap items-center justify-between gap-4 ${
                mlcPreview.isCompliant
                  ? "border-emerald-500/30 bg-emerald-500/10"
                  : "border-rose-500/30 bg-rose-500/10"
              }`}
            >
              <div className="text-sm">
                <span className="font-semibold text-white">
                  Rest: {mlcPreview.restHours}h
                </span>{" "}
                &bull; Work: {mlcPreview.workHours}h &bull; Periods:{" "}
                {mlcPreview.periods} &bull; Longest Block:{" "}
                {mlcPreview.longestHours}h
                {!mlcPreview.isCompliant && (
                  <div className="mt-1 text-xs text-rose-300">
                    Violations: {mlcPreview.issues.join(" | ")}
                  </div>
                )}
              </div>
              <div className="flex items-center gap-2">
                {!mlcPreview.isCompliant && (
                  <input
                    placeholder="Corrective action / remark..."
                    value={correctiveAction}
                    onChange={(e) => setCorrectiveAction(e.target.value)}
                    className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs text-white"
                  />
                )}
                <button
                  type="submit"
                  className="rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-500"
                >
                  Save &amp; Validate (24h + 7d)
                </button>
              </div>
            </div>
          </form>

          {/* Recorded Rest Hours */}
          <div className="rounded-2xl border border-slate-800 bg-slate-900 overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                <tr>
                  <th className="px-4 py-3">Date</th>
                  <th className="px-4 py-3">Seafarer</th>
                  <th className="px-4 py-3">Vessel</th>
                  <th className="px-4 py-3">Rest / Work</th>
                  <th className="px-4 py-3">MLC Status</th>
                  <th className="px-4 py-3 text-right">Master Lock</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {restRecords.map((rec) => (
                  <tr key={rec.id}>
                    <td className="px-4 py-2.5 font-mono text-xs">
                      {rec.record_date}
                    </td>
                    <td className="px-4 py-2.5">{rec.seafarer?.full_name}</td>
                    <td className="px-4 py-2.5 text-slate-400">
                      {rec.vessel?.name}
                    </td>
                    <td className="px-4 py-2.5 font-mono text-xs">
                      {rec.total_rest_hours}h / {rec.total_work_hours}h
                    </td>
                    <td className="px-4 py-2.5">
                      {rec.is_compliant ? (
                        <span className="rounded bg-emerald-500/20 px-2 py-0.5 text-xs text-emerald-300">
                          Compliant
                        </span>
                      ) : (
                        <span className="rounded bg-rose-500/20 px-2 py-0.5 text-xs text-rose-300">
                          NC ({rec.violations.length})
                        </span>
                      )}
                    </td>
                    <td className="px-4 py-2.5 text-right">
                      {rec.master_locked_at ? (
                        <span className="text-xs text-slate-400">Locked</span>
                      ) : (
                        <button
                          onClick={() => handleLockRest(rec.id)}
                          className="rounded bg-slate-800 px-2.5 py-1 text-xs text-sky-400 hover:bg-slate-700"
                        >
                          Master Lock
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {/* TAB 3: WAGE SCALES */}
      {tab === "scales" && (
        <div className="rounded-2xl border border-slate-800 bg-slate-900 overflow-x-auto">
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
              <tr>
                <th className="px-4 py-3">Scale Name</th>
                <th className="px-4 py-3">Rank</th>
                <th className="px-4 py-3">Basic</th>
                <th className="px-4 py-3">Fixed OT</th>
                <th className="px-4 py-3">Leave Pay</th>
                <th className="px-4 py-3">Seniority</th>
                <th className="px-4 py-3 text-right">Monthly Total</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-800">
              {scales.map((s) => (
                <tr key={s.id}>
                  <td className="px-4 py-2.5 font-medium text-white">
                    {s.name}
                  </td>
                  <td className="px-4 py-2.5 font-mono text-sky-400">
                    {s.rank?.code}
                  </td>
                  <td className="px-4 py-2.5 font-mono">
                    ${s.basic_wage.toLocaleString()}
                  </td>
                  <td className="px-4 py-2.5 font-mono">
                    ${s.fixed_overtime.toLocaleString()}
                  </td>
                  <td className="px-4 py-2.5 font-mono">
                    ${s.leave_pay.toLocaleString()}
                  </td>
                  <td className="px-4 py-2.5 font-mono">
                    ${s.seniority_allowance.toLocaleString()}
                  </td>
                  <td className="px-4 py-2.5 text-right font-mono font-bold text-emerald-400">
                    $
                    {(
                      s.basic_wage +
                      s.fixed_overtime +
                      s.leave_pay +
                      s.seniority_allowance +
                      s.tanker_allowance
                    ).toLocaleString()}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </AppShell>
  );
}
