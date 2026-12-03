"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { AppHeader } from "@/components/AppHeader";
import {
  approveRotation,
  createContract,
  createRotation,
  downloadImoCrewListCsv,
  executeRotation,
  fetchContracts,
  fetchFleetReadiness,
  fetchImoCrewList,
  fetchMasterDataSummary,
  fetchMe,
  fetchRotations,
  fetchSeafarers,
  getStoredToken,
  ImoCrewListResponse,
  MasterDataSummary,
  Seafarer,
  SeafarerContract,
  signContract,
  toggleChecklist,
  UserProfile,
  VesselReadiness,
  CrewRotation,
} from "@/lib/api";

export default function RotationPage() {
  const router = useRouter();
  const [user, setUser] = useState<UserProfile | null>(null);
  const [master, setMaster] = useState<MasterDataSummary | null>(null);
  const [vessels, setVessels] = useState<VesselReadiness[]>([]);
  const [seafarers, setSeafarers] = useState<Seafarer[]>([]);
  const [rotations, setRotations] = useState<CrewRotation[]>([]);
  const [contracts, setContracts] = useState<SeafarerContract[]>([]);
  const [imoVesselId, setImoVesselId] = useState("");
  const [imoList, setImoList] = useState<ImoCrewListResponse | null>(null);

  const [tab, setTab] = useState<"rotations" | "contracts" | "fal5">("rotations");
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  // Create Rotation Form
  const [showRotForm, setShowRotForm] = useState(false);
  const [rotVesselId, setRotVesselId] = useState("");
  const [rotRankId, setRotRankId] = useState("");
  const [rotPort, setRotPort] = useState("SGSIN");
  const [rotDate, setRotDate] = useState("");
  const [rotJoinId, setRotJoinId] = useState("");
  const [rotOffId, setRotOffId] = useState("");
  const [rotAgent, setRotAgent] = useState("");

  // Create Contract Form
  const [showSeaForm, setShowSeaForm] = useState(false);
  const [seaSeafarerId, setSeaSeafarerId] = useState("");
  const [seaVesselId, setSeaVesselId] = useState("");
  const [seaRankId, setSeaRankId] = useState("");
  const [seaStart, setSeaStart] = useState("");
  const [seaMonths, setSeaMonths] = useState("6");
  const [seaWage, setSeaWage] = useState("3500");

  const reload = useCallback(async () => {
    const [rotRes, conRes] = await Promise.all([
      fetchRotations(),
      fetchContracts(),
    ]);
    setRotations(rotRes.data);
    setContracts(conRes.data);
  }, []);

  useEffect(() => {
    if (!getStoredToken()) {
      router.replace("/login");
      return;
    }

    setRotDate(new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10));
    setSeaStart(new Date().toISOString().slice(0, 10));

    async function init() {
      try {
        const [meRes, masterRes, fleetRes, sfRes] = await Promise.all([
          fetchMe(),
          fetchMasterDataSummary(),
          fetchFleetReadiness(),
          fetchSeafarers(),
        ]);
        setUser(meRes.user);
        setMaster(masterRes);
        setVessels(fleetRes.data);
        setSeafarers(sfRes.data);

        if (fleetRes.data.length > 0) {
          const firstV = String(fleetRes.data[0].vessel_id);
          setRotVesselId(firstV);
          setSeaVesselId(firstV);
          setImoVesselId(firstV);
          const fal = await fetchImoCrewList(firstV);
          setImoList(fal.data);
        }
        if (masterRes.ranks.length > 0) {
          setRotRankId(String(masterRes.ranks[0].id));
          setSeaRankId(String(masterRes.ranks[0].id));
        }
        if (sfRes.data.length > 0) {
          setRotJoinId(String(sfRes.data[0].id));
          setSeaSeafarerId(String(sfRes.data[0].id));
        }

        await reload();
      } catch (err) {
        if (err instanceof Error && err.message === "UNAUTHORIZED") {
          router.replace("/login");
          return;
        }
        setError(err instanceof Error ? err.message : "Failed to load rotation");
      } finally {
        setLoading(false);
      }
    }

    init();
  }, [reload, router]);

  async function handleCreateRotation(e: FormEvent) {
    e.preventDefault();
    setError(null);
    setMessage(null);
    try {
      await createRotation({
        vessel_id: Number(rotVesselId),
        rank_id: Number(rotRankId),
        port_unlocode: rotPort || null,
        planned_date: rotDate,
        joining_seafarer_id: Number(rotJoinId),
        off_signing_seafarer_id: rotOffId ? Number(rotOffId) : null,
        port_agent_name: rotAgent || null,
      });
      setShowRotForm(false);
      setMessage("Created rotation plan with 5 pre-joining checklist items.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to create rotation");
    }
  }

  async function handleApprove(id: number) {
    setError(null);
    try {
      await approveRotation(id);
      setMessage("Rotation approved.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Approval failed");
    }
  }

  async function handleExecute(id: number) {
    setError(null);
    try {
      await executeRotation(id);
      setMessage(
        "Sign-On / Sign-Off executed! Vessel Crew List & Sea Service History updated."
      );
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Execution failed");
    }
  }

  async function handleToggleCheck(checklistId: number, nextState: boolean) {
    try {
      await toggleChecklist(checklistId, nextState);
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Checklist update failed");
    }
  }

  async function handleCreateContract(e: FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      await createContract({
        seafarer_id: Number(seaSeafarerId),
        vessel_id: Number(seaVesselId),
        rank_id: Number(seaRankId),
        contract_start_date: seaStart,
        duration_months: Number(seaMonths),
        basic_wage: Number(seaWage),
        currency_code: "USD",
      });
      setShowSeaForm(false);
      setMessage("Created SEA Contract (MLC 2006).");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Contract creation failed");
    }
  }

  async function handleSignContract(id: number) {
    try {
      await signContract(id);
      setMessage("SEA Contract signed.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Signing failed");
    }
  }

  async function handleLoadImoList(vesselId: string) {
    setImoVesselId(vesselId);
    try {
      const res = await fetchImoCrewList(vesselId);
      setImoList(res.data);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load FAL-5");
    }
  }

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-300">
        Loading Crew Rotation &amp; SEA Contracts...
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
              Crew Rotation, SEA Contracts &amp; IMO FAL Form 5
            </h1>
            <p className="text-sm text-slate-400">
              Key Rank Handover Guard (Master/CO &amp; CE/2E), MLC 2006 SEA &amp;
              Sign-On/Off Automation
            </p>
          </div>
          <div className="flex gap-2">
            {(
              [
                ["rotations", "Crew Change Plans"],
                ["contracts", "SEA Contracts (MLC)"],
                ["fal5", "IMO FAL Form 5"],
              ] as const
            ).map(([key, label]) => (
              <button
                key={key}
                onClick={() => setTab(key)}
                className={`rounded-lg px-3.5 py-2 text-xs font-semibold transition ${
                  tab === key
                    ? "bg-sky-600 text-white"
                    : "bg-slate-800 text-slate-300 hover:bg-slate-700"
                }`}
              >
                {label}
              </button>
            ))}
          </div>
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

        {/* TAB 1: CREW ROTATION PLANS */}
        {tab === "rotations" && (
          <div className="space-y-4">
            <div className="flex justify-end">
              <button
                onClick={() => setShowRotForm((v) => !v)}
                className="rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-500"
              >
                {showRotForm ? "Close Form" : "+ Plan Crew Change"}
              </button>
            </div>

            {showRotForm && master && (
              <form
                onSubmit={handleCreateRotation}
                className="rounded-2xl border border-sky-500/30 bg-slate-900 p-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
              >
                <div>
                  <label className="block text-xs text-slate-400 mb-1">
                    Vessel
                  </label>
                  <select
                    value={rotVesselId}
                    onChange={(e) => setRotVesselId(e.target.value)}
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
                    Rank
                  </label>
                  <select
                    value={rotRankId}
                    onChange={(e) => setRotRankId(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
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
                    Change Port
                  </label>
                  <select
                    value={rotPort}
                    onChange={(e) => setRotPort(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                  >
                    {master.ports.map((p) => (
                      <option key={p.unlocode} value={p.unlocode}>
                        {p.unlocode} — {p.name}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-xs text-slate-400 mb-1">
                    Planned Date
                  </label>
                  <input
                    type="date"
                    required
                    value={rotDate}
                    onChange={(e) => setRotDate(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                  />
                </div>
                <div>
                  <label className="block text-xs text-slate-400 mb-1">
                    Joining Seafarer
                  </label>
                  <select
                    value={rotJoinId}
                    onChange={(e) => setRotJoinId(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                  >
                    {seafarers.map((s) => (
                      <option key={s.id} value={s.id}>
                        {s.seafarer_code} — {s.full_name}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-xs text-slate-400 mb-1">
                    Off-Signing Seafarer (Optional)
                  </label>
                  <select
                    value={rotOffId}
                    onChange={(e) => setRotOffId(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                  >
                    <option value="">None (New / Vacant Position)</option>
                    {seafarers.map((s) => (
                      <option key={s.id} value={s.id}>
                        {s.seafarer_code} — {s.full_name}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-xs text-slate-400 mb-1">
                    Port Agent
                  </label>
                  <input
                    placeholder="e.g. Wilhelmsen SG"
                    value={rotAgent}
                    onChange={(e) => setRotAgent(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                  />
                </div>
                <div className="flex items-end">
                  <button
                    type="submit"
                    className="w-full rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500"
                  >
                    Save Rotation Plan
                  </button>
                </div>
              </form>
            )}

            <div className="space-y-4">
              {rotations.map((rot) => (
                <div
                  key={rot.id}
                  className="rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-4"
                >
                  <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                      <div className="flex items-center gap-3">
                        <span className="font-mono text-xs text-sky-400">
                          {rot.rotation_code}
                        </span>
                        <span className="rounded-full bg-slate-800 px-2.5 py-0.5 text-xs font-semibold uppercase text-slate-200">
                          {rot.status}
                        </span>
                        <span className="font-mono text-xs text-slate-400">
                          {rot.planned_date} &bull; {rot.port_unlocode ?? "TBD"}
                        </span>
                      </div>
                      <h3 className="mt-1 text-lg font-bold text-white">
                        {rot.vessel?.name} — {rot.rank?.code} ({rot.rank?.name})
                      </h3>
                      <p className="text-sm text-slate-300">
                        Joining:{" "}
                        <span className="font-semibold text-emerald-300">
                          {rot.joining_seafarer?.full_name}
                        </span>
                        {rot.off_signing_seafarer && (
                          <>
                            {" "}
                            &larr; Relieving:{" "}
                            <span className="text-amber-300">
                              {rot.off_signing_seafarer.full_name}
                            </span>
                          </>
                        )}
                      </p>
                      {rot.port_agent_name && (
                        <p className="text-xs text-slate-400 mt-1">
                          Agent: {rot.port_agent_name} ({rot.port_agent_contact})
                          {rot.flight_reference
                            ? ` • Flight: ${rot.flight_reference}`
                            : ""}
                        </p>
                      )}
                    </div>

                    <div className="flex gap-2">
                      {rot.status === "draft" && (
                        <button
                          onClick={() => handleApprove(rot.id)}
                          className="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-500"
                        >
                          Approve Plan
                        </button>
                      )}
                      {rot.status === "approved" && (
                        <button
                          onClick={() => handleExecute(rot.id)}
                          className="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500"
                        >
                          Execute Sign-On / Off
                        </button>
                      )}
                    </div>
                  </div>

                  {/* Pre-Joining Checklist */}
                  {rot.checklists && rot.checklists.length > 0 && (
                    <div className="border-t border-slate-800 pt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
                      {rot.checklists.map((item) => (
                        <label
                          key={item.id}
                          className={`flex items-start gap-2 rounded-lg border p-2.5 text-xs cursor-pointer transition ${
                            item.is_completed
                              ? "border-emerald-500/30 bg-emerald-500/10 text-emerald-200"
                              : "border-slate-800 bg-slate-950/60 text-slate-300"
                          }`}
                        >
                          <input
                            type="checkbox"
                            checked={item.is_completed}
                            onChange={(e) =>
                              handleToggleCheck(item.id, e.target.checked)
                            }
                            className="mt-0.5"
                          />
                          <span>{item.title}</span>
                        </label>
                      ))}
                    </div>
                  )}
                </div>
              ))}
            </div>
          </div>
        )}

        {/* TAB 2: SEA CONTRACTS */}
        {tab === "contracts" && (
          <div className="space-y-4">
            <div className="flex justify-end">
              <button
                onClick={() => setShowSeaForm((v) => !v)}
                className="rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-500"
              >
                {showSeaForm ? "Close Form" : "+ New SEA Contract"}
              </button>
            </div>

            {showSeaForm && master && (
              <form
                onSubmit={handleCreateContract}
                className="rounded-2xl border border-sky-500/30 bg-slate-900 p-6 grid gap-4 sm:grid-cols-3 lg:grid-cols-6"
              >
                <select
                  value={seaSeafarerId}
                  onChange={(e) => setSeaSeafarerId(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                >
                  {seafarers.map((s) => (
                    <option key={s.id} value={s.id}>
                      {s.full_name}
                    </option>
                  ))}
                </select>
                <select
                  value={seaVesselId}
                  onChange={(e) => setSeaVesselId(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                >
                  {vessels.map((v) => (
                    <option key={v.vessel_id} value={v.vessel_id}>
                      {v.name}
                    </option>
                  ))}
                </select>
                <select
                  value={seaRankId}
                  onChange={(e) => setSeaRankId(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                >
                  {master.ranks.map((r) => (
                    <option key={r.id} value={r.id}>
                      {r.code}
                    </option>
                  ))}
                </select>
                <input
                  type="date"
                  value={seaStart}
                  onChange={(e) => setSeaStart(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
                <input
                  type="number"
                  min={1}
                  max={11}
                  value={seaMonths}
                  onChange={(e) => setSeaMonths(e.target.value)}
                  placeholder="Months (<=11)"
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
                <div className="flex gap-2">
                  <input
                    type="number"
                    value={seaWage}
                    onChange={(e) => setSeaWage(e.target.value)}
                    placeholder="USD"
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                  />
                  <button
                    type="submit"
                    className="rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white"
                  >
                    Create
                  </button>
                </div>
              </form>
            )}

            <div className="rounded-2xl border border-slate-800 bg-slate-900 overflow-x-auto">
              <table className="w-full text-left text-sm">
                <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                  <tr>
                    <th className="px-4 py-3">Contract No</th>
                    <th className="px-4 py-3">Seafarer</th>
                    <th className="px-4 py-3">Vessel &amp; Rank</th>
                    <th className="px-4 py-3">Period</th>
                    <th className="px-4 py-3">Basic Wage</th>
                    <th className="px-4 py-3">Status</th>
                    <th className="px-4 py-3 text-right">Action</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-800">
                  {contracts.map((c) => (
                    <tr key={c.id}>
                      <td className="px-4 py-3 font-mono text-sky-400">
                        {c.contract_number}
                      </td>
                      <td className="px-4 py-3">{c.seafarer?.full_name}</td>
                      <td className="px-4 py-3">
                        {c.vessel?.name} ({c.rank?.code})
                      </td>
                      <td className="px-4 py-3 font-mono text-xs">
                        {c.contract_start_date} &rarr; {c.contract_end_date} (
                        {c.duration_months}m)
                      </td>
                      <td className="px-4 py-3 font-mono">
                        {c.currency_code} {c.basic_wage.toLocaleString()}
                      </td>
                      <td className="px-4 py-3 uppercase text-xs font-semibold">
                        {c.status}
                      </td>
                      <td className="px-4 py-3 text-right">
                        {c.status === "draft" && (
                          <button
                            onClick={() => handleSignContract(c.id)}
                            className="rounded bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-500"
                          >
                            Sign SEA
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

        {/* TAB 3: IMO FAL FORM 5 CREW LIST */}
        {tab === "fal5" && (
          <div className="rounded-2xl border border-slate-800 bg-slate-900 overflow-hidden">
            <div className="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 p-5">
              <div className="flex items-center gap-3">
                <span className="text-sm font-semibold text-white">
                  Vessel:
                </span>
                <select
                  value={imoVesselId}
                  onChange={(e) => handleLoadImoList(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white"
                >
                  {vessels.map((v) => (
                    <option key={v.vessel_id} value={v.vessel_id}>
                      {v.name} (IMO {v.imo_number})
                    </option>
                  ))}
                </select>
              </div>

              {imoList && (
                <button
                  onClick={() =>
                    downloadImoCrewListCsv(
                      imoVesselId,
                      imoList.vessel.imo_number
                    )
                  }
                  className="rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-500"
                >
                  Download IMO FAL Form 5 (CSV)
                </button>
              )}
            </div>

            {imoList && (
              <div className="p-5 space-y-4">
                <div className="flex flex-wrap gap-6 text-xs text-slate-300 bg-slate-950/60 p-4 rounded-xl border border-slate-800">
                  <div>
                    <span className="text-slate-400">Ship Name:</span>{" "}
                    <strong>{imoList.vessel.name}</strong>
                  </div>
                  <div>
                    <span className="text-slate-400">IMO:</span>{" "}
                    <strong className="font-mono">
                      {imoList.vessel.imo_number}
                    </strong>
                  </div>
                  <div>
                    <span className="text-slate-400">Flag State:</span>{" "}
                    <strong>{imoList.vessel.flag_state}</strong>
                  </div>
                  <div>
                    <span className="text-slate-400">Call Sign:</span>{" "}
                    <strong className="font-mono">
                      {imoList.vessel.call_sign ?? "—"}
                    </strong>
                  </div>
                  <div>
                    <span className="text-slate-400">Total Crew:</span>{" "}
                    <strong>{imoList.crew_count}</strong>
                  </div>
                </div>

                <div className="overflow-x-auto">
                  <table className="w-full text-left text-sm">
                    <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                      <tr>
                        <th className="px-4 py-3">No</th>
                        <th className="px-4 py-3">Family Name</th>
                        <th className="px-4 py-3">Given Names</th>
                        <th className="px-4 py-3">Rank</th>
                        <th className="px-4 py-3">Nationality</th>
                        <th className="px-4 py-3">DOB</th>
                        <th className="px-4 py-3">Seaman Book</th>
                        <th className="px-4 py-3">Passport</th>
                        <th className="px-4 py-3">Sign-On</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800">
                      {imoList.crew.map((row) => (
                        <tr key={row.no}>
                          <td className="px-4 py-2.5">{row.no}</td>
                          <td className="px-4 py-2.5 font-semibold">
                            {row.family_name}
                          </td>
                          <td className="px-4 py-2.5">{row.given_names}</td>
                          <td className="px-4 py-2.5">
                            {row.rank_code} — {row.rank}
                          </td>
                          <td className="px-4 py-2.5">{row.nationality}</td>
                          <td className="px-4 py-2.5 font-mono text-xs">
                            {row.date_of_birth}
                          </td>
                          <td className="px-4 py-2.5 font-mono text-xs">
                            {row.seaman_book_number ?? "—"}
                          </td>
                          <td className="px-4 py-2.5 font-mono text-xs">
                            {row.passport_number ?? "—"}
                          </td>
                          <td className="px-4 py-2.5 font-mono text-xs">
                            {row.sign_on_date}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            )}
          </div>
        )}
      </main>
    </div>
  );
}
