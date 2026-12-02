"use client";

import Link from "next/link";
import { FormEvent, useCallback, useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { AppHeader } from "@/components/AppHeader";
import {
  checkCompliance,
  ComplianceEvaluation,
  createVessel,
  fetchFleetReadiness,
  fetchMasterDataSummary,
  fetchMe,
  fetchSeafarers,
  FleetReadinessResponse,
  getStoredToken,
  MasterDataSummary,
  Seafarer,
  UserProfile,
} from "@/lib/api";

export default function FleetPage() {
  const router = useRouter();
  const [user, setUser] = useState<UserProfile | null>(null);
  const [master, setMaster] = useState<MasterDataSummary | null>(null);
  const [fleet, setFleet] = useState<FleetReadinessResponse | null>(null);
  const [seafarers, setSeafarers] = useState<Seafarer[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  // Add Vessel Form
  const [showAddVessel, setShowAddVessel] = useState(false);
  const [imoNumber, setImoNumber] = useState("");
  const [vesselName, setVesselName] = useState("");
  const [vesselTypeId, setVesselTypeId] = useState("");
  const [flagIso2, setFlagIso2] = useState("PA");
  const [classSociety, setClassSociety] = useState("DNV");
  const [dwt, setDwt] = useState("45000");
  const [gt, setGt] = useState("28000");
  const [engineKw, setEngineKw] = useState("8500");

  // Compliance Checker Form
  const [chkSeafarerId, setChkSeafarerId] = useState("");
  const [chkVesselId, setChkVesselId] = useState("");
  const [chkRankId, setChkRankId] = useState("");
  const [checking, setChecking] = useState(false);
  const [evalResult, setEvalResult] = useState<ComplianceEvaluation | null>(
    null
  );

  const loadFleet = useCallback(async () => {
    const res = await fetchFleetReadiness();
    setFleet(res);
    return res;
  }, []);

  useEffect(() => {
    if (!getStoredToken()) {
      router.replace("/login");
      return;
    }

    async function init() {
      try {
        const [meRes, masterRes, sfRes, fleetRes] = await Promise.all([
          fetchMe(),
          fetchMasterDataSummary(),
          fetchSeafarers(),
          loadFleet(),
        ]);
        setUser(meRes.user);
        setMaster(masterRes);
        setSeafarers(sfRes.data);

        if (masterRes.vessel_types.length > 0) {
          setVesselTypeId(String(masterRes.vessel_types[0].id));
        }
        if (masterRes.ranks.length > 0) {
          setChkRankId(String(masterRes.ranks[0].id));
        }
        if (sfRes.data.length > 0) {
          setChkSeafarerId(String(sfRes.data[0].id));
        }
        if (fleetRes.data.length > 0) {
          setChkVesselId(String(fleetRes.data[0].vessel_id));
        }
      } catch (err) {
        if (err instanceof Error && err.message === "UNAUTHORIZED") {
          router.replace("/login");
          return;
        }
        setError(err instanceof Error ? err.message : "Failed to load fleet");
      } finally {
        setLoading(false);
      }
    }

    init();
  }, [loadFleet, router]);

  async function handleCreateVessel(e: FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      await createVessel({
        imo_number: imoNumber,
        name: vesselName,
        vessel_type_id: Number(vesselTypeId),
        flag_iso2: flagIso2,
        class_society: classSociety,
        dwt: Number(dwt),
        gross_tonnage: Number(gt),
        main_engine_kw: Number(engineKw),
      });
      setShowAddVessel(false);
      setImoNumber("");
      setVesselName("");
      await loadFleet();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to create vessel");
    }
  }

  async function handleRunComplianceCheck(e: FormEvent) {
    e.preventDefault();
    setChecking(true);
    setError(null);
    try {
      const res = await checkCompliance({
        seafarer_id: Number(chkSeafarerId),
        vessel_id: Number(chkVesselId),
        rank_id: Number(chkRankId),
      });
      setEvalResult(res.data);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Compliance check failed");
    } finally {
      setChecking(false);
    }
  }

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-300">
        Loading Fleet Readiness &amp; Safe Manning...
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-slate-950 text-slate-100">
      <AppHeader user={user} />

      <main className="mx-auto max-w-7xl px-6 py-8 space-y-6">
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h1 className="text-2xl font-bold text-white">
              Fleet &amp; Minimum Safe Manning (MSMC)
            </h1>
            <p className="text-sm text-slate-400">
              Vessel Particulars, Statutory Readiness &amp; STCW Compliance Matrix
            </p>
          </div>
          <button
            onClick={() => setShowAddVessel((v) => !v)}
            className="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500"
          >
            {showAddVessel ? "Close Form" : "+ Add Vessel"}
          </button>
        </div>

        {error && (
          <div className="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-300">
            {error}
          </div>
        )}

        {/* Fleet KPI Summary */}
        {fleet && (
          <section className="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <KpiCard
              label="Total Fleet Vessels"
              value={fleet.summary.total_vessels}
              tone="slate"
            />
            <KpiCard
              label="Safe to Sail (MSMC Met)"
              value={fleet.summary.safe_to_sail}
              tone="emerald"
            />
            <KpiCard
              label="Vessels w/ Manning Shortfall"
              value={fleet.summary.with_shortfalls}
              tone="amber"
            />
            <KpiCard
              label="Missing Mandatory Positions"
              value={fleet.summary.total_shortfall_positions}
              tone="rose"
            />
          </section>
        )}

        {/* Add Vessel Form */}
        {showAddVessel && master && (
          <form
            onSubmit={handleCreateVessel}
            className="rounded-2xl border border-sky-500/30 bg-slate-900 p-6 space-y-4"
          >
            <h2 className="text-base font-semibold text-white">
              Register New Vessel
            </h2>
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  IMO Number (7 digits) *
                </label>
                <input
                  required
                  pattern="\d{7}"
                  placeholder="9812345"
                  value={imoNumber}
                  onChange={(e) => setImoNumber(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Vessel Name *
                </label>
                <input
                  required
                  placeholder="MV OCEAN STAR"
                  value={vesselName}
                  onChange={(e) => setVesselName(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Vessel Type *
                </label>
                <select
                  value={vesselTypeId}
                  onChange={(e) => setVesselTypeId(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                >
                  {master.vessel_types.map((vt) => (
                    <option key={vt.id} value={vt.id}>
                      {vt.name}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Flag State *
                </label>
                <select
                  value={flagIso2}
                  onChange={(e) => setFlagIso2(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                >
                  {master.countries
                    .filter((c) => c.is_flag_state)
                    .map((c) => (
                      <option key={c.iso2} value={c.iso2}>
                        {c.iso2} — {c.name}
                      </option>
                    ))}
                </select>
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Class Society
                </label>
                <input
                  value={classSociety}
                  onChange={(e) => setClassSociety(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  DWT (MT) *
                </label>
                <input
                  type="number"
                  required
                  value={dwt}
                  onChange={(e) => setDwt(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Gross Tonnage (GT) *
                </label>
                <input
                  type="number"
                  required
                  value={gt}
                  onChange={(e) => setGt(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Main Engine (kW) *
                </label>
                <div className="flex gap-2">
                  <input
                    type="number"
                    required
                    value={engineKw}
                    onChange={(e) => setEngineKw(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                  />
                  <button
                    type="submit"
                    className="rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-500"
                  >
                    Save
                  </button>
                </div>
              </div>
            </div>
          </form>
        )}

        {/* Fleet Readiness Cards */}
        <section className="grid gap-4 md:grid-cols-3">
          {(fleet?.data ?? []).map((v) => (
            <div
              key={v.vessel_id}
              className="rounded-2xl border border-slate-800 bg-slate-900 p-5 flex flex-col justify-between space-y-4"
            >
              <div>
                <div className="flex items-center justify-between gap-2">
                  <span className="font-mono text-xs text-sky-400">
                    IMO {v.imo_number} &bull; Flag {v.flag_iso2}
                  </span>
                  <span
                    className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                      v.is_safe_to_sail
                        ? "bg-emerald-500/20 text-emerald-300"
                        : "bg-rose-500/20 text-rose-300"
                    }`}
                  >
                    {v.is_safe_to_sail ? "Safe to Sail" : "MSMC Shortfall"}
                  </span>
                </div>
                <h3 className="mt-2 text-lg font-bold text-white">{v.name}</h3>
                <p className="text-xs text-slate-400">
                  {v.vessel_type?.name} &bull; {v.gross_tonnage.toLocaleString()}{" "}
                  GT &bull; {v.main_engine_kw.toLocaleString()} kW
                </p>
              </div>

              <div className="rounded-xl bg-slate-950/70 p-3 text-xs space-y-1.5 border border-slate-800">
                <div className="flex justify-between">
                  <span className="text-slate-400">Onboard / MSMC Min:</span>
                  <span className="font-mono font-semibold text-white">
                    {v.onboard_total} / {v.min_required_total}
                  </span>
                </div>
                <div className="flex justify-between">
                  <span className="text-slate-400">Position Shortfalls:</span>
                  <span
                    className={`font-mono font-semibold ${
                      v.shortfall_total > 0 ? "text-rose-400" : "text-emerald-400"
                    }`}
                  >
                    {v.shortfall_total}
                  </span>
                </div>
              </div>

              <Link
                href={`/fleet/${v.vessel_id}`}
                className="block w-full rounded-lg bg-slate-800 py-2 text-center text-xs font-semibold text-sky-400 hover:bg-slate-700"
              >
                Manage MSMC &amp; Crew Complement &rarr;
              </Link>
            </div>
          ))}
        </section>

        {/* Interactive STCW Compliance Matrix Checker */}
        {master && fleet && (
          <section className="rounded-2xl border border-slate-800 bg-slate-900 p-6 space-y-5">
            <div>
              <h2 className="text-lg font-semibold text-white">
                Pre-Joining STCW Compliance Matrix &amp; Gap Analyzer
              </h2>
              <p className="text-xs text-slate-400">
                Evaluates STCW CoC/CoP, Tanker Endorsements (Reg V/1-1), and
                Foreign Flag Endorsements (Reg I/10) against Vessel GT/kW &amp; Flag
              </p>
            </div>

            <form
              onSubmit={handleRunComplianceCheck}
              className="grid gap-4 sm:grid-cols-4"
            >
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Candidate Seafarer
                </label>
                <select
                  value={chkSeafarerId}
                  onChange={(e) => setChkSeafarerId(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                >
                  {seafarers.map((sf) => (
                    <option key={sf.id} value={sf.id}>
                      {sf.seafarer_code} — {sf.full_name} ({sf.nationality_iso2})
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Target Vessel
                </label>
                <select
                  value={chkVesselId}
                  onChange={(e) => setChkVesselId(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                >
                  {fleet.data.map((v) => (
                    <option key={v.vessel_id} value={v.vessel_id}>
                      {v.name} ({v.flag_iso2} / {v.vessel_type?.code})
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Target Rank
                </label>
                <select
                  value={chkRankId}
                  onChange={(e) => setChkRankId(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                >
                  {master.ranks.map((r) => (
                    <option key={r.id} value={r.id}>
                      {r.code} — {r.name}
                    </option>
                  ))}
                </select>
              </div>
              <div className="flex items-end">
                <button
                  type="submit"
                  disabled={checking}
                  className="w-full rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500 disabled:opacity-50"
                >
                  {checking ? "Evaluating..." : "Run Gap Analysis"}
                </button>
              </div>
            </form>

            {evalResult && (
              <div className="rounded-xl border border-slate-800 bg-slate-950/70 overflow-hidden">
                <div className="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 p-4">
                  <div>
                    <span className="font-semibold text-white">
                      {evalResult.seafarer.full_name}
                    </span>{" "}
                    <span className="text-slate-400 text-sm">
                      as {evalResult.rank.code} on {evalResult.vessel.name} (Flag{" "}
                      {evalResult.vessel.flag_iso2})
                    </span>
                  </div>
                  <div className="flex items-center gap-3">
                    <span className="font-mono text-sm text-slate-300">
                      Score: {evalResult.score_percent}% (
                      {evalResult.mandatory_passed}/{evalResult.mandatory_total})
                    </span>
                    <span
                      className={`rounded-full px-3 py-1 text-xs font-bold ${
                        evalResult.is_compliant
                          ? "bg-emerald-500/20 text-emerald-300"
                          : "bg-rose-500/20 text-rose-300"
                      }`}
                    >
                      {evalResult.is_compliant
                        ? "APPROVED TO JOIN"
                        : `${evalResult.gaps_count} GAP(S) DETECTED`}
                    </span>
                  </div>
                </div>

                <div className="overflow-x-auto">
                  <table className="w-full text-left text-sm">
                    <thead className="bg-slate-900 text-xs uppercase text-slate-400">
                      <tr>
                        <th className="px-4 py-2.5">Certificate</th>
                        <th className="px-4 py-2.5">Rule Source</th>
                        <th className="px-4 py-2.5">Held Document</th>
                        <th className="px-4 py-2.5">Status</th>
                        <th className="px-4 py-2.5">Remarks</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800">
                      {evalResult.requirements.map((req) => (
                        <tr key={req.certificate_type_id}>
                          <td className="px-4 py-2.5">
                            <div className="font-medium text-white">
                              {req.name}
                            </div>
                            <div className="text-xs text-slate-400 font-mono">
                              {req.code}{" "}
                              {req.stcw_regulation
                                ? `(STCW ${req.stcw_regulation})`
                                : ""}
                            </div>
                          </td>
                          <td className="px-4 py-2.5 text-xs text-slate-400">
                            {req.rule_name}
                          </td>
                          <td className="px-4 py-2.5 font-mono text-xs">
                            {req.held_certificate_number
                              ? `${req.held_certificate_number} (${req.held_expiry_date})`
                              : "—"}
                          </td>
                          <td className="px-4 py-2.5">
                            <span
                              className={`rounded px-2 py-0.5 text-xs font-semibold uppercase ${
                                req.status === "satisfied"
                                  ? "bg-emerald-500/20 text-emerald-300"
                                  : req.status === "insufficient_validity"
                                  ? "bg-amber-500/20 text-amber-300"
                                  : "bg-rose-500/20 text-rose-300"
                              }`}
                            >
                              {req.status.replace("_", " ")}
                            </span>
                          </td>
                          <td className="px-4 py-2.5 text-xs text-slate-300">
                            {req.reason}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            )}
          </section>
        )}
      </main>
    </div>
  );
}

function KpiCard({
  label,
  value,
  tone,
}: {
  label: string;
  value: number;
  tone: "slate" | "emerald" | "amber" | "rose";
}) {
  const color =
    tone === "emerald"
      ? "text-emerald-400"
      : tone === "amber"
      ? "text-amber-400"
      : tone === "rose"
      ? "text-rose-400"
      : "text-white";

  return (
    <div className="rounded-xl border border-slate-800 bg-slate-900 p-4">
      <div className="text-xs text-slate-400">{label}</div>
      <div className={`mt-1 text-2xl font-bold ${color}`}>{value}</div>
    </div>
  );
}
