"use client";

import Link from "next/link";
import { FormEvent, Suspense, useCallback, useEffect, useState } from "react";
import { useParams, useRouter } from "next/navigation";
import { AppHeader } from "@/components/AppHeader";
import {
  assignCrewToVessel,
  fetchMasterDataSummary,
  fetchMe,
  fetchSeafarers,
  fetchVesselDetail,
  getStoredToken,
  MasterDataSummary,
  Seafarer,
  upsertVesselSafeManning,
  UserProfile,
  Vessel,
  VesselReadiness,
} from "@/lib/api";

export default function VesselDetailPage() {
  return (
    <Suspense
      fallback={
        <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-300">
          Loading Vessel Particulars...
        </div>
      }
    >
      <VesselDetailContent />
    </Suspense>
  );
}

function VesselDetailContent() {
  const { id } = useParams<{ id: string }>();
  const router = useRouter();

  const [user, setUser] = useState<UserProfile | null>(null);
  const [master, setMaster] = useState<MasterDataSummary | null>(null);
  const [vessel, setVessel] = useState<Vessel | null>(null);
  const [readiness, setReadiness] = useState<VesselReadiness | null>(null);
  const [poolSeafarers, setPoolSeafarers] = useState<Seafarer[]>([]);
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  // Assign Crew State
  const [selectedSeafarerId, setSelectedSeafarerId] = useState("");
  const [selectedRankId, setSelectedRankId] = useState("");
  const [signOnDate, setSignOnDate] = useState(
    new Date().toISOString().slice(0, 10)
  );
  const [bypassCompliance, setBypassCompliance] = useState(false);

  // Upsert MSMC State
  const [msmcRankId, setMsmcRankId] = useState("");
  const [msmcMin, setMsmcMin] = useState("1");
  const [msmcTarget, setMsmcTarget] = useState("1");

  const reload = useCallback(async () => {
    const [vRes, sfRes] = await Promise.all([
      fetchVesselDetail(id),
      fetchSeafarers(),
    ]);
    setVessel(vRes.data);
    setReadiness(vRes.readiness);
    const available = sfRes.data.filter((s) => s.status !== "onboard");
    setPoolSeafarers(available);
    if (available.length > 0) {
      setSelectedSeafarerId(String(available[0].id));
    }
  }, [id]);

  useEffect(() => {
    if (!getStoredToken()) {
      router.replace("/login");
      return;
    }

    async function init() {
      try {
        const [meRes, masterRes] = await Promise.all([
          fetchMe(),
          fetchMasterDataSummary(),
        ]);
        setUser(meRes.user);
        setMaster(masterRes);
        if (masterRes.ranks.length > 0) {
          setSelectedRankId(String(masterRes.ranks[0].id));
          setMsmcRankId(String(masterRes.ranks[0].id));
        }
        await reload();
      } catch (err) {
        if (err instanceof Error && err.message === "UNAUTHORIZED") {
          router.replace("/login");
          return;
        }
        setError(err instanceof Error ? err.message : "Failed to load vessel");
      } finally {
        setLoading(false);
      }
    }

    init();
  }, [reload, router]);

  async function handleAssignCrew(e: FormEvent) {
    e.preventDefault();
    setError(null);
    setMessage(null);
    try {
      await assignCrewToVessel(id, {
        seafarer_id: Number(selectedSeafarerId),
        rank_id: Number(selectedRankId),
        sign_on_date: signOnDate,
        bypass_compliance: bypassCompliance,
      });
      setMessage("Seafarer signed on and assigned to vessel successfully.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Assignment blocked");
    }
  }

  async function handleUpsertMsmc(e: FormEvent) {
    e.preventDefault();
    setError(null);
    setMessage(null);
    try {
      await upsertVesselSafeManning(id, {
        rank_id: Number(msmcRankId),
        min_required_count: Number(msmcMin),
        target_complement_count: Number(msmcTarget),
      });
      setMessage("Updated Minimum Safe Manning requirement.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to update MSMC");
    }
  }

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-300">
        Loading Vessel Particulars...
      </div>
    );
  }

  if (!vessel || !readiness) {
    return (
      <div className="min-h-screen bg-slate-950 text-slate-100">
        <AppHeader user={user} />
        <div className="p-8 text-rose-300">Vessel not found.</div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-slate-950 text-slate-100">
      <AppHeader user={user} />

      <main className="mx-auto max-w-7xl px-6 py-8 space-y-6">
        <Link href="/fleet" className="text-sm text-sky-400 hover:underline">
          &larr; Back to Fleet Readiness
        </Link>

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

        {/* Vessel Header & Particulars */}
        <section className="rounded-2xl border border-slate-800 bg-slate-900 p-6">
          <div className="flex flex-wrap items-center justify-between gap-4">
            <div>
              <div className="font-mono text-xs text-sky-400">
                IMO {vessel.imo_number} &bull; MMSI {vessel.mmsi ?? "N/A"} &bull;
                Call Sign {vessel.call_sign ?? "N/A"}
              </div>
              <h1 className="mt-1 text-2xl font-bold text-white">
                {vessel.name}
              </h1>
              <p className="text-sm text-slate-400">
                {vessel.vessel_type?.name} &bull; Flag:{" "}
                {vessel.flag?.name ?? vessel.flag_iso2} &bull; Class:{" "}
                {vessel.class_society ?? "—"} ({vessel.year_built ?? "—"})
              </p>
            </div>
            <span
              className={`rounded-full px-4 py-1.5 text-xs font-bold ${
                readiness.is_safe_to_sail
                  ? "bg-emerald-500/20 text-emerald-300"
                  : "bg-rose-500/20 text-rose-300"
              }`}
            >
              {readiness.is_safe_to_sail
                ? "SAFE TO SAIL (MSMC MET)"
                : `MSMC SHORTFALL: ${readiness.shortfall_total} POSITION(S)`}
            </span>
          </div>

          <div className="mt-6 grid grid-cols-2 gap-4 border-t border-slate-800 pt-4 text-sm sm:grid-cols-4">
            <div>
              <div className="text-xs text-slate-400">Deadweight (DWT)</div>
              <div className="font-mono">
                {vessel.dwt.toLocaleString()} MT
              </div>
            </div>
            <div>
              <div className="text-xs text-slate-400">Gross Tonnage (GT)</div>
              <div className="font-mono">
                {vessel.gross_tonnage.toLocaleString()} GT
              </div>
            </div>
            <div>
              <div className="text-xs text-slate-400">Main Engine Power</div>
              <div className="font-mono">
                {vessel.main_engine_kw.toLocaleString()} kW
              </div>
            </div>
            <div>
              <div className="text-xs text-slate-400">Engine Model</div>
              <div>{vessel.main_engine_model ?? "—"}</div>
            </div>
          </div>
        </section>

        {/* Minimum Safe Manning Breakdown + Upsert */}
        <section className="rounded-2xl border border-slate-800 bg-slate-900 overflow-hidden">
          <div className="border-b border-slate-800 p-5">
            <h2 className="text-lg font-semibold text-white">
              Minimum Safe Manning Certificate (MSMC) Matrix
            </h2>
          </div>

          {master && (
            <form
              onSubmit={handleUpsertMsmc}
              className="border-b border-slate-800 bg-slate-950/60 p-4 flex flex-wrap items-end gap-3"
            >
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Rank
                </label>
                <select
                  value={msmcRankId}
                  onChange={(e) => setMsmcRankId(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm text-white"
                >
                  {master.ranks.map((r) => (
                    <option key={r.id} value={r.id}>
                      {r.code} — {r.name}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  MSMC Min
                </label>
                <input
                  type="number"
                  min={0}
                  value={msmcMin}
                  onChange={(e) => setMsmcMin(e.target.value)}
                  className="w-24 rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Owner Target
                </label>
                <input
                  type="number"
                  min={0}
                  value={msmcTarget}
                  onChange={(e) => setMsmcTarget(e.target.value)}
                  className="w-24 rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm text-white"
                />
              </div>
              <button
                type="submit"
                className="rounded-lg bg-slate-800 px-4 py-1.5 text-xs font-semibold text-sky-400 hover:bg-slate-700"
              >
                Save MSMC Row
              </button>
            </form>
          )}

          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                <tr>
                  <th className="px-4 py-3">Rank</th>
                  <th className="px-4 py-3">Department</th>
                  <th className="px-4 py-3">MSMC Min</th>
                  <th className="px-4 py-3">Target</th>
                  <th className="px-4 py-3">Onboard</th>
                  <th className="px-4 py-3">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {readiness.manning_breakdown.map((row) => (
                  <tr key={row.rank_id}>
                    <td className="px-4 py-2.5">
                      <span className="font-mono text-sky-400 mr-2">
                        {row.rank_code}
                      </span>
                      {row.rank_name}
                    </td>
                    <td className="px-4 py-2.5 capitalize text-slate-400">
                      {row.department}
                    </td>
                    <td className="px-4 py-2.5 font-mono">
                      {row.min_required_count}
                    </td>
                    <td className="px-4 py-2.5 font-mono text-slate-400">
                      {row.target_complement_count}
                    </td>
                    <td className="px-4 py-2.5 font-mono font-semibold">
                      {row.onboard_count}
                    </td>
                    <td className="px-4 py-2.5">
                      {row.is_satisfied ? (
                        <span className="rounded bg-emerald-500/20 px-2 py-0.5 text-xs text-emerald-300">
                          Met
                        </span>
                      ) : (
                        <span className="rounded bg-rose-500/20 px-2 py-0.5 text-xs text-rose-300">
                          Shortfall -{row.shortfall}
                        </span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>

        {/* Onboard Crew & Sign-On Guard */}
        <section className="rounded-2xl border border-slate-800 bg-slate-900 overflow-hidden">
          <div className="border-b border-slate-800 p-5">
            <h2 className="text-lg font-semibold text-white">
              Onboard Crew List &amp; Compliance-Guarded Sign-On
            </h2>
          </div>

          {master && poolSeafarers.length > 0 && (
            <form
              onSubmit={handleAssignCrew}
              className="border-b border-slate-800 bg-slate-950/60 p-4 flex flex-wrap items-end gap-3"
            >
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Available Seafarer
                </label>
                <select
                  value={selectedSeafarerId}
                  onChange={(e) => setSelectedSeafarerId(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm text-white"
                >
                  {poolSeafarers.map((s) => (
                    <option key={s.id} value={s.id}>
                      {s.seafarer_code} — {s.full_name} ({s.rank?.code})
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Assigned Rank
                </label>
                <select
                  value={selectedRankId}
                  onChange={(e) => setSelectedRankId(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm text-white"
                >
                  {master.ranks.map((r) => (
                    <option key={r.id} value={r.id}>
                      {r.code} — {r.name}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Sign-On Date
                </label>
                <input
                  type="date"
                  required
                  value={signOnDate}
                  onChange={(e) => setSignOnDate(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm text-white"
                />
              </div>
              <label className="flex items-center gap-2 text-xs text-slate-300 pb-2">
                <input
                  type="checkbox"
                  checked={bypassCompliance}
                  onChange={(e) => setBypassCompliance(e.target.checked)}
                />
                Flag Dispensation (Bypass Gap Block)
              </label>
              <button
                type="submit"
                className="rounded-lg bg-sky-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-sky-500"
              >
                Sign On Crew
              </button>
            </form>
          )}

          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                <tr>
                  <th className="px-4 py-3">Rank</th>
                  <th className="px-4 py-3">Seafarer</th>
                  <th className="px-4 py-3">Nationality</th>
                  <th className="px-4 py-3">Sign-On Date</th>
                  <th className="px-4 py-3">Expected Relief</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {(vessel.onboard_assignments ?? []).map((a) => (
                  <tr key={a.id}>
                    <td className="px-4 py-2.5 font-mono text-sky-400">
                      {a.rank?.code}
                    </td>
                    <td className="px-4 py-2.5">
                      <Link
                        href={`/crewing/${a.seafarer_id}`}
                        className="font-medium text-white hover:underline"
                      >
                        {a.seafarer?.full_name}
                      </Link>
                    </td>
                    <td className="px-4 py-2.5">
                      {a.seafarer?.nationality_iso2}
                    </td>
                    <td className="px-4 py-2.5 font-mono text-xs">
                      {a.sign_on_date}
                    </td>
                    <td className="px-4 py-2.5 font-mono text-xs text-slate-400">
                      {a.expected_relief_date ?? "—"}
                    </td>
                  </tr>
                ))}
                {(vessel.onboard_assignments ?? []).length === 0 && (
                  <tr>
                    <td
                      colSpan={5}
                      className="px-4 py-6 text-center text-slate-400"
                    >
                      No crew currently onboard.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </section>

        {/* Statutory Certificates */}
        <section className="rounded-2xl border border-slate-800 bg-slate-900 overflow-hidden">
          <div className="border-b border-slate-800 p-5">
            <h2 className="text-lg font-semibold text-white">
              Vessel Statutory Certificates &amp; Class Surveys
            </h2>
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                <tr>
                  <th className="px-4 py-3">Code</th>
                  <th className="px-4 py-3">Certificate</th>
                  <th className="px-4 py-3">Number</th>
                  <th className="px-4 py-3">Next Survey</th>
                  <th className="px-4 py-3">Expiry</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {(vessel.statutory_certificates ?? []).map((sc) => (
                  <tr key={sc.id}>
                    <td className="px-4 py-2.5 font-mono text-sky-400">
                      {sc.code}
                    </td>
                    <td className="px-4 py-2.5">{sc.name}</td>
                    <td className="px-4 py-2.5 font-mono text-xs">
                      {sc.certificate_number}
                    </td>
                    <td className="px-4 py-2.5 text-xs capitalize text-slate-300">
                      {sc.next_survey_date ?? "—"}{" "}
                      {sc.survey_type ? `(${sc.survey_type})` : ""}
                    </td>
                    <td className="px-4 py-2.5 font-mono text-xs">
                      {sc.expiry_date ?? "—"} ({sc.days_remaining}d)
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>
  );
}
