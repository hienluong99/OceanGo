"use client";

import Link from "next/link";
import { useEffect, useMemo, useState } from "react";
import { useRouter } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import {
  CrewRotation,
  ExpiringCertificatesResponse,
  fetchExpiringCertificates,
  fetchFleetReadiness,
  fetchMasterDataSummary,
  fetchMe,
  fetchRotations,
  fetchSeafarers,
  FleetReadinessResponse,
  getStoredToken,
  MasterDataSummary,
  Seafarer,
  UserProfile,
} from "@/lib/api";

type TabKey = "ports" | "ranks" | "countries" | "certs" | "fleet";

export default function CommandCenterPage() {
  const router = useRouter();
  const [user, setUser] = useState<UserProfile | null>(null);
  const [master, setMaster] = useState<MasterDataSummary | null>(null);
  const [fleet, setFleet] = useState<FleetReadinessResponse | null>(null);
  const [seafarers, setSeafarers] = useState<Seafarer[]>([]);
  const [expiring, setExpiring] = useState<ExpiringCertificatesResponse | null>(
    null
  );
  const [rotations, setRotations] = useState<CrewRotation[]>([]);
  const [tab, setTab] = useState<TabKey>("ports");
  const [search, setSearch] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    if (!getStoredToken()) {
      router.replace("/login");
      return;
    }

    async function load() {
      try {
        const [meRes, masterRes, fleetRes, sfRes, expRes, rotRes] =
          await Promise.all([
            fetchMe(),
            fetchMasterDataSummary(),
            fetchFleetReadiness(),
            fetchSeafarers(),
            fetchExpiringCertificates(90),
            fetchRotations(),
          ]);
        setUser(meRes.user);
        setMaster(masterRes);
        setFleet(fleetRes);
        setSeafarers(sfRes.data);
        setExpiring(expRes);
        setRotations(rotRes.data);
      } catch (err) {
        if (err instanceof Error && err.message === "UNAUTHORIZED") {
          router.replace("/login");
          return;
        }
        setError(
          err instanceof Error
            ? err.message
            : "Cannot connect to Core API (http://localhost:8000)"
        );
      } finally {
        setLoading(false);
      }
    }

    load();
  }, [router]);

  const query = search.trim().toLowerCase();

  const filteredPorts = useMemo(
    () =>
      (master?.ports ?? []).filter(
        (p) =>
          p.unlocode.toLowerCase().includes(query) ||
          p.name.toLowerCase().includes(query) ||
          p.country_iso2.toLowerCase().includes(query)
      ),
    [master, query]
  );

  const filteredRanks = useMemo(
    () =>
      (master?.ranks ?? []).filter(
        (r) =>
          r.code.toLowerCase().includes(query) ||
          r.name.toLowerCase().includes(query) ||
          r.department.toLowerCase().includes(query)
      ),
    [master, query]
  );

  const filteredCountries = useMemo(
    () =>
      (master?.countries ?? []).filter(
        (c) =>
          c.iso2.toLowerCase().includes(query) ||
          c.iso3.toLowerCase().includes(query) ||
          c.name.toLowerCase().includes(query)
      ),
    [master, query]
  );

  const filteredCerts = useMemo(
    () =>
      (master?.certificate_types ?? []).filter(
        (c) =>
          c.code.toLowerCase().includes(query) ||
          c.name.toLowerCase().includes(query) ||
          c.category.toLowerCase().includes(query) ||
          (c.stcw_regulation ?? "").toLowerCase().includes(query)
      ),
    [master, query]
  );

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-300">
        Loading OceanGo Command Center...
      </div>
    );
  }

  const onboardCount = seafarers.filter((s) => s.status === "onboard").length;
  const criticalCertCount =
    (expiring?.summary.expired ?? 0) + (expiring?.summary.red_30d ?? 0);
  const pendingRotations = rotations.filter(
    (r) => r.status === "draft" || r.status === "approved"
  );

  return (
    <AppShell
      user={user}
      title="Maritime Operations Command Center"
      subtitle="Live overview across Fleet Readiness, Crewing Pool, STCW Alerts & Rotations"
      actions={
        <div className="flex gap-2">
          <Link
            href="/crewing"
            className="rounded-xl border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-800"
          >
            + Seafarer
          </Link>
          <Link
            href="/rotation"
            className="rounded-xl bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-500"
          >
            + Plan Rotation
          </Link>
        </div>
      }
    >
      {error && (
        <div className="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-300">
          {error}
        </div>
      )}

      {/* 4 Live Operational KPIs */}
      <section className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <Link
          href="/fleet"
          className="group rounded-2xl border border-slate-800 bg-slate-900/90 p-5 hover:border-sky-500/40 transition"
        >
          <div className="flex items-center justify-between text-xs text-slate-400">
            <span>Fleet Safe to Sail</span>
            <span className="text-sky-400 group-hover:translate-x-0.5 transition">
              Fleet &rarr;
            </span>
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-3xl font-bold text-white">
              {fleet?.summary.safe_to_sail ?? 0}
            </span>
            <span className="text-sm text-slate-400">
              / {fleet?.summary.total_vessels ?? 0} vessels
            </span>
          </div>
          <div className="mt-3 h-1.5 w-full rounded-full bg-slate-800 overflow-hidden">
            <div
              className="h-full rounded-full bg-emerald-500"
              style={{
                width: `${
                  fleet?.summary.total_vessels
                    ? Math.round(
                        (fleet.summary.safe_to_sail /
                          fleet.summary.total_vessels) *
                          100
                      )
                    : 0
                }%`,
              }}
            />
          </div>
        </Link>

        <Link
          href="/crewing"
          className="group rounded-2xl border border-slate-800 bg-slate-900/90 p-5 hover:border-sky-500/40 transition"
        >
          <div className="flex items-center justify-between text-xs text-slate-400">
            <span>Seafarer Pool</span>
            <span className="text-sky-400 group-hover:translate-x-0.5 transition">
              Crewing &rarr;
            </span>
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-3xl font-bold text-white">
              {seafarers.length}
            </span>
            <span className="text-sm text-emerald-400">
              {onboardCount} onboard
            </span>
          </div>
          <div className="mt-2 text-xs text-slate-400">
            {seafarers.length - onboardCount} in pool / planned / leave
          </div>
        </Link>

        <Link
          href="/crewing"
          className="group rounded-2xl border border-slate-800 bg-slate-900/90 p-5 hover:border-rose-500/40 transition"
        >
          <div className="flex items-center justify-between text-xs text-slate-400">
            <span>Critical STCW Alerts</span>
            <span className="text-rose-400 group-hover:translate-x-0.5 transition">
              Radar &rarr;
            </span>
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span
              className={`text-3xl font-bold ${
                criticalCertCount > 0 ? "text-rose-400" : "text-emerald-400"
              }`}
            >
              {criticalCertCount}
            </span>
            <span className="text-sm text-slate-400">
              expired or &le;30d
            </span>
          </div>
          <div className="mt-2 text-xs text-amber-400">
            +{expiring?.summary.amber_90d ?? 0} expiring in 31–90 days
          </div>
        </Link>

        <Link
          href="/rotation"
          className="group rounded-2xl border border-slate-800 bg-slate-900/90 p-5 hover:border-sky-500/40 transition"
        >
          <div className="flex items-center justify-between text-xs text-slate-400">
            <span>Upcoming Crew Changes</span>
            <span className="text-sky-400 group-hover:translate-x-0.5 transition">
              Rotation &rarr;
            </span>
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-3xl font-bold text-white">
              {pendingRotations.length}
            </span>
            <span className="text-sm text-slate-400">scheduled</span>
          </div>
          <div className="mt-2 text-xs text-slate-400">
            {pendingRotations.filter((r) => r.status === "approved").length}{" "}
            approved &bull;{" "}
            {pendingRotations.filter((r) => r.status === "draft").length} draft
          </div>
        </Link>
      </section>

      {/* Split Operational Radar */}
      <section className="grid gap-6 lg:grid-cols-2">
        {/* Left: Critical STCW Alerts */}
        <div className="rounded-2xl border border-slate-800 bg-slate-900/90 p-5 space-y-4">
          <div className="flex items-center justify-between">
            <div>
              <h2 className="text-sm font-semibold text-white">
                Urgent STCW Certificate Radar
              </h2>
              <p className="text-xs text-slate-400">
                Action required to prevent Port State Control detention
              </p>
            </div>
            <Link
              href="/crewing"
              className="text-xs font-semibold text-sky-400 hover:underline"
            >
              View All
            </Link>
          </div>

          <div className="space-y-2">
            {(expiring?.data ?? []).slice(0, 5).map((cert) => (
              <Link
                key={cert.id}
                href={`/crewing/${cert.seafarer_id}`}
                className="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/70 px-3.5 py-2.5 hover:border-sky-500/40 transition"
              >
                <div className="min-w-0">
                  <div className="truncate text-sm font-medium text-white">
                    {cert.seafarer?.full_name}{" "}
                    <span className="text-xs font-mono text-slate-400">
                      ({cert.seafarer?.rank?.code})
                    </span>
                  </div>
                  <div className="truncate text-xs text-slate-400">
                    {cert.certificate_type?.code} &bull; {cert.certificate_number}
                  </div>
                </div>
                <span
                  className={`ml-3 shrink-0 rounded-lg px-2 py-0.5 text-xs font-mono font-semibold ${
                    (cert.days_remaining ?? 0) < 0
                      ? "bg-rose-500/20 text-rose-300"
                      : cert.alert_level === "red"
                      ? "bg-orange-500/20 text-orange-300"
                      : "bg-amber-500/20 text-amber-300"
                  }`}
                >
                  {(cert.days_remaining ?? 0) < 0
                    ? `${Math.abs(cert.days_remaining ?? 0)}d expired`
                    : `${cert.days_remaining}d left`}
                </span>
              </Link>
            ))}
            {(expiring?.data ?? []).length === 0 && (
              <div className="rounded-xl border border-slate-800 bg-slate-950/40 p-6 text-center text-xs text-slate-400">
                All certificates are valid beyond 90 days.
              </div>
            )}
          </div>
        </div>

        {/* Right: Upcoming Rotations & Fleet MSMC */}
        <div className="rounded-2xl border border-slate-800 bg-slate-900/90 p-5 space-y-4">
          <div className="flex items-center justify-between">
            <div>
              <h2 className="text-sm font-semibold text-white">
                Fleet Readiness &amp; Next Crew Changes
              </h2>
              <p className="text-xs text-slate-400">
                MSMC complement status &amp; scheduled port reliefs
              </p>
            </div>
            <Link
              href="/rotation"
              className="text-xs font-semibold text-sky-400 hover:underline"
            >
              Manage Rotations
            </Link>
          </div>

          <div className="space-y-2">
            {(fleet?.data ?? []).map((v) => (
              <Link
                key={v.vessel_id}
                href={`/fleet/${v.vessel_id}`}
                className="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/70 px-3.5 py-2.5 hover:border-sky-500/40 transition"
              >
                <div>
                  <div className="text-sm font-medium text-white">{v.name}</div>
                  <div className="text-xs text-slate-400 font-mono">
                    IMO {v.imo_number} &bull; Flag {v.flag_iso2} &bull; Onboard{" "}
                    {v.onboard_total}/{v.min_required_total}
                  </div>
                </div>
                <span
                  className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                    v.is_safe_to_sail
                      ? "bg-emerald-500/20 text-emerald-300"
                      : "bg-rose-500/20 text-rose-300"
                  }`}
                >
                  {v.is_safe_to_sail
                    ? "Safe to Sail"
                    : `Shortfall -${v.shortfall_total}`}
                </span>
              </Link>
            ))}

            {pendingRotations.slice(0, 2).map((r) => (
              <Link
                key={r.id}
                href="/rotation"
                className="flex items-center justify-between rounded-xl border border-sky-500/20 bg-sky-500/5 px-3.5 py-2.5 hover:border-sky-500/40 transition"
              >
                <div className="min-w-0">
                  <div className="truncate text-xs font-semibold text-sky-300">
                    {r.rotation_code} &bull; {r.vessel?.name} ({r.rank?.code})
                  </div>
                  <div className="truncate text-xs text-slate-300">
                    Join: {r.joining_seafarer?.full_name} at{" "}
                    {r.port_unlocode ?? "TBD"}
                  </div>
                </div>
                <span className="ml-2 shrink-0 font-mono text-xs text-slate-300">
                  {r.planned_date}
                </span>
              </Link>
            ))}
          </div>
        </div>
      </section>

      {/* Master Data Explorer */}
      {master && (
        <section className="rounded-2xl border border-slate-800 bg-slate-900/90 overflow-hidden">
          <div className="flex flex-col gap-4 border-b border-slate-800 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h2 className="text-sm font-semibold text-white">
                Maritime Master Data Reference
              </h2>
              <p className="text-xs text-slate-400">
                UN/LOCODE Ports, Crew Ranks, Flag States, STCW Certs &amp; Currencies
              </p>
            </div>
            <input
              type="text"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Filter master data..."
              className="w-full sm:w-64 rounded-xl border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white placeholder-slate-500 focus:border-sky-500 focus:outline-none"
            />
          </div>

          <div className="flex flex-wrap gap-2 border-b border-slate-800 bg-slate-950/40 px-4 py-2.5">
            {(
              [
                ["ports", `Ports (${master.ports.length})`],
                ["ranks", `Ranks (${master.ranks.length})`],
                ["countries", `Flags & Countries (${master.countries.length})`],
                ["certs", `STCW Certs (${master.certificate_types.length})`],
                ["fleet", "Vessel Types & Currencies"],
              ] as [TabKey, string][]
            ).map(([key, label]) => (
              <button
                key={key}
                onClick={() => {
                  setTab(key);
                  setSearch("");
                }}
                className={`rounded-lg px-3 py-1.5 text-xs font-semibold transition ${
                  tab === key
                    ? "bg-sky-600 text-white"
                    : "bg-slate-800/80 text-slate-300 hover:bg-slate-700"
                }`}
              >
                {label}
              </button>
            ))}
          </div>

          <div className="overflow-x-auto max-h-96">
            {tab === "ports" && (
              <table className="w-full text-left text-sm">
                <thead className="sticky top-0 bg-slate-950 text-xs uppercase text-slate-400">
                  <tr>
                    <th className="px-4 py-2.5">UN/LOCODE</th>
                    <th className="px-4 py-2.5">Port Name</th>
                    <th className="px-4 py-2.5">Country</th>
                    <th className="px-4 py-2.5">Timezone</th>
                    <th className="px-4 py-2.5">ECA Zone</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-800">
                  {filteredPorts.map((p) => (
                    <tr key={p.id} className="hover:bg-slate-800/40">
                      <td className="px-4 py-2 font-mono font-semibold text-sky-400">
                        {p.unlocode}
                      </td>
                      <td className="px-4 py-2">{p.name}</td>
                      <td className="px-4 py-2 font-mono">{p.country_iso2}</td>
                      <td className="px-4 py-2 text-slate-400">{p.timezone}</td>
                      <td className="px-4 py-2">
                        {p.is_eca_zone ? (
                          <span className="rounded bg-amber-500/15 px-2 py-0.5 text-xs text-amber-300">
                            ECA
                          </span>
                        ) : (
                          <span className="text-xs text-slate-500">—</span>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}

            {tab === "ranks" && (
              <table className="w-full text-left text-sm">
                <thead className="sticky top-0 bg-slate-950 text-xs uppercase text-slate-400">
                  <tr>
                    <th className="px-4 py-2.5">Code</th>
                    <th className="px-4 py-2.5">Rank Name</th>
                    <th className="px-4 py-2.5">Department</th>
                    <th className="px-4 py-2.5">Level</th>
                    <th className="px-4 py-2.5">Officer</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-800">
                  {filteredRanks.map((r) => (
                    <tr key={r.id} className="hover:bg-slate-800/40">
                      <td className="px-4 py-2 font-mono font-semibold text-sky-400">
                        {r.code}
                      </td>
                      <td className="px-4 py-2">{r.name}</td>
                      <td className="px-4 py-2 capitalize">{r.department}</td>
                      <td className="px-4 py-2 capitalize text-slate-400">
                        {r.level}
                      </td>
                      <td className="px-4 py-2">
                        {r.is_officer ? "Officer" : "Rating"}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}

            {tab === "countries" && (
              <table className="w-full text-left text-sm">
                <thead className="sticky top-0 bg-slate-950 text-xs uppercase text-slate-400">
                  <tr>
                    <th className="px-4 py-2.5">ISO</th>
                    <th className="px-4 py-2.5">Country</th>
                    <th className="px-4 py-2.5">Flag State</th>
                    <th className="px-4 py-2.5">Paris MOU</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-800">
                  {filteredCountries.map((c) => (
                    <tr key={c.id} className="hover:bg-slate-800/40">
                      <td className="px-4 py-2 font-mono text-sky-400">
                        {c.iso2} / {c.iso3}
                      </td>
                      <td className="px-4 py-2">{c.name}</td>
                      <td className="px-4 py-2">
                        {c.is_flag_state ? "Yes" : "No"}
                      </td>
                      <td className="px-4 py-2 uppercase text-xs">
                        {c.paris_mou_status ?? "—"}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}

            {tab === "certs" && (
              <table className="w-full text-left text-sm">
                <thead className="sticky top-0 bg-slate-950 text-xs uppercase text-slate-400">
                  <tr>
                    <th className="px-4 py-2.5">Code</th>
                    <th className="px-4 py-2.5">Certificate</th>
                    <th className="px-4 py-2.5">Category</th>
                    <th className="px-4 py-2.5">STCW Reg</th>
                    <th className="px-4 py-2.5">Alert</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-800">
                  {filteredCerts.map((c) => (
                    <tr key={c.id} className="hover:bg-slate-800/40">
                      <td className="px-4 py-2 font-mono text-sky-400">
                        {c.code}
                      </td>
                      <td className="px-4 py-2">{c.name}</td>
                      <td className="px-4 py-2 uppercase text-xs">
                        {c.category}
                      </td>
                      <td className="px-4 py-2 font-mono text-xs text-slate-300">
                        {c.stcw_regulation ?? "—"}
                      </td>
                      <td className="px-4 py-2 text-slate-400">
                        {c.alert_days_before}d
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}

            {tab === "fleet" && (
              <div className="grid gap-6 p-5 md:grid-cols-2">
                <div className="space-y-2">
                  <h3 className="text-xs font-semibold uppercase text-slate-400">
                    Vessel Types
                  </h3>
                  {master.vessel_types.map((v) => (
                    <div
                      key={v.id}
                      className="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm"
                    >
                      <span>
                        <span className="font-mono text-sky-400 mr-2">
                          {v.code}
                        </span>
                        {v.name}
                      </span>
                      {v.requires_tanker_endorsement && (
                        <span className="rounded bg-rose-500/15 px-2 py-0.5 text-xs text-rose-300">
                          Tanker
                        </span>
                      )}
                    </div>
                  ))}
                </div>
                <div className="space-y-2">
                  <h3 className="text-xs font-semibold uppercase text-slate-400">
                    Currencies
                  </h3>
                  {master.currencies.map((cur) => (
                    <div
                      key={cur.id}
                      className="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm"
                    >
                      <span>
                        <span className="font-mono font-semibold text-sky-400 mr-2">
                          {cur.code}
                        </span>
                        {cur.name}
                      </span>
                      <span className="font-mono text-slate-300">
                        {cur.symbol}
                      </span>
                    </div>
                  ))}
                </div>
              </div>
            )}
          </div>
        </section>
      )}
    </AppShell>
  );
}
