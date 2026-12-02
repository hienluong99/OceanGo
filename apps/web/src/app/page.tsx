"use client";

import { useEffect, useMemo, useState } from "react";
import { useRouter } from "next/navigation";
import {
  fetchMasterDataSummary,
  fetchMe,
  getStoredToken,
  logout,
  MasterDataSummary,
  UserProfile,
} from "@/lib/api";

type TabKey = "ports" | "ranks" | "countries" | "certs" | "fleet";

export default function DashboardPage() {
  const router = useRouter();
  const [user, setUser] = useState<UserProfile | null>(null);
  const [data, setData] = useState<MasterDataSummary | null>(null);
  const [tab, setTab] = useState<TabKey>("ports");
  const [search, setSearch] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const token = getStoredToken();
    if (!token) {
      router.replace("/login");
      return;
    }

    async function load() {
      try {
        const [meRes, masterRes] = await Promise.all([
          fetchMe(),
          fetchMasterDataSummary(),
        ]);
        setUser(meRes.user);
        setData(masterRes);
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
      (data?.ports ?? []).filter(
        (p) =>
          p.unlocode.toLowerCase().includes(query) ||
          p.name.toLowerCase().includes(query) ||
          p.country_iso2.toLowerCase().includes(query)
      ),
    [data, query]
  );

  const filteredRanks = useMemo(
    () =>
      (data?.ranks ?? []).filter(
        (r) =>
          r.code.toLowerCase().includes(query) ||
          r.name.toLowerCase().includes(query) ||
          r.department.toLowerCase().includes(query)
      ),
    [data, query]
  );

  const filteredCountries = useMemo(
    () =>
      (data?.countries ?? []).filter(
        (c) =>
          c.iso2.toLowerCase().includes(query) ||
          c.iso3.toLowerCase().includes(query) ||
          c.name.toLowerCase().includes(query)
      ),
    [data, query]
  );

  const filteredCerts = useMemo(
    () =>
      (data?.certificate_types ?? []).filter(
        (c) =>
          c.code.toLowerCase().includes(query) ||
          c.name.toLowerCase().includes(query) ||
          c.category.toLowerCase().includes(query) ||
          (c.stcw_regulation ?? "").toLowerCase().includes(query)
      ),
    [data, query]
  );

  async function handleLogout() {
    await logout();
    router.replace("/login");
  }

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-300">
        Loading OceanGo Maritime ERP...
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-slate-950 text-slate-100">
      <header className="border-b border-slate-800 bg-slate-900/80 backdrop-blur">
        <div className="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
          <div className="flex items-center gap-3">
            <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-600 font-bold text-white">
              OG
            </span>
            <div>
              <h1 className="text-lg font-bold text-white">
                OceanGo Maritime ERP
              </h1>
              <p className="text-xs text-slate-400">
                Phase 0 — Master Data &amp; Access Control
              </p>
            </div>
          </div>

          <div className="flex items-center gap-4">
            {user && (
              <div className="text-right">
                <div className="text-sm font-medium text-white">
                  {user.name}
                </div>
                <div className="text-xs text-sky-400">
                  {user.roles.map((r) => r.name).join(", ")}
                </div>
              </div>
            )}
            <button
              onClick={handleLogout}
              className="rounded-lg border border-slate-700 bg-slate-800 px-3 py-1.5 text-xs font-medium text-slate-200 hover:bg-slate-700"
            >
              Sign Out
            </button>
          </div>
        </div>
      </header>

      <main className="mx-auto max-w-7xl px-6 py-8 space-y-6">
        {error && (
          <div className="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-300">
            {error}
          </div>
        )}

        {data && (
          <>
            <section className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
              <StatCard label="UN/LOCODE Ports" value={data.ports.length} />
              <StatCard label="Crew Ranks" value={data.ranks.length} />
              <StatCard
                label="Flag States"
                value={data.countries.filter((c) => c.is_flag_state).length}
              />
              <StatCard
                label="STCW Cert Types"
                value={data.certificate_types.length}
              />
              <StatCard
                label="Vessel Types"
                value={data.vessel_types.length}
              />
              <StatCard label="Currencies" value={data.currencies.length} />
            </section>

            <section className="rounded-2xl border border-slate-800 bg-slate-900 overflow-hidden">
              <div className="flex flex-col gap-4 border-b border-slate-800 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex flex-wrap gap-2">
                  {(
                    [
                      ["ports", "Ports (UN/LOCODE)"],
                      ["ranks", "Crew Ranks"],
                      ["countries", "Countries & Flags"],
                      ["certs", "STCW Certificates"],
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
                          : "bg-slate-800 text-slate-300 hover:bg-slate-700"
                      }`}
                    >
                      {label}
                    </button>
                  ))}
                </div>

                <input
                  type="text"
                  value={search}
                  onChange={(e) => setSearch(e.target.value)}
                  placeholder="Search code, name, STCW..."
                  className="w-full sm:w-64 rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white placeholder-slate-500 focus:border-sky-500 focus:outline-none"
                />
              </div>

              <div className="overflow-x-auto">
                {tab === "ports" && (
                  <table className="w-full text-left text-sm">
                    <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                      <tr>
                        <th className="px-4 py-3">UN/LOCODE</th>
                        <th className="px-4 py-3">Port Name</th>
                        <th className="px-4 py-3">Country</th>
                        <th className="px-4 py-3">Timezone</th>
                        <th className="px-4 py-3">Coordinates</th>
                        <th className="px-4 py-3">ECA Zone</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800">
                      {filteredPorts.map((p) => (
                        <tr key={p.id} className="hover:bg-slate-800/40">
                          <td className="px-4 py-2.5 font-mono font-semibold text-sky-400">
                            {p.unlocode}
                          </td>
                          <td className="px-4 py-2.5">{p.name}</td>
                          <td className="px-4 py-2.5 font-mono">
                            {p.country_iso2}
                          </td>
                          <td className="px-4 py-2.5 text-slate-400">
                            {p.timezone}
                          </td>
                          <td className="px-4 py-2.5 font-mono text-xs text-slate-400">
                            {p.latitude?.toFixed(2)}, {p.longitude?.toFixed(2)}
                          </td>
                          <td className="px-4 py-2.5">
                            {p.is_eca_zone ? (
                              <span className="rounded bg-amber-500/15 px-2 py-0.5 text-xs font-medium text-amber-300">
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
                    <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                      <tr>
                        <th className="px-4 py-3">Code</th>
                        <th className="px-4 py-3">Rank Name</th>
                        <th className="px-4 py-3">Department</th>
                        <th className="px-4 py-3">Level</th>
                        <th className="px-4 py-3">Officer</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800">
                      {filteredRanks.map((r) => (
                        <tr key={r.id} className="hover:bg-slate-800/40">
                          <td className="px-4 py-2.5 font-mono font-semibold text-sky-400">
                            {r.code}
                          </td>
                          <td className="px-4 py-2.5">{r.name}</td>
                          <td className="px-4 py-2.5 capitalize">
                            {r.department}
                          </td>
                          <td className="px-4 py-2.5 capitalize text-slate-400">
                            {r.level}
                          </td>
                          <td className="px-4 py-2.5">
                            {r.is_officer ? (
                              <span className="rounded bg-emerald-500/15 px-2 py-0.5 text-xs text-emerald-300">
                                Officer
                              </span>
                            ) : (
                              <span className="text-xs text-slate-400">
                                Rating
                              </span>
                            )}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                )}

                {tab === "countries" && (
                  <table className="w-full text-left text-sm">
                    <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                      <tr>
                        <th className="px-4 py-3">ISO</th>
                        <th className="px-4 py-3">Country Name</th>
                        <th className="px-4 py-3">Flag State</th>
                        <th className="px-4 py-3">Paris MOU</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800">
                      {filteredCountries.map((c) => (
                        <tr key={c.id} className="hover:bg-slate-800/40">
                          <td className="px-4 py-2.5 font-mono text-sky-400">
                            {c.iso2} / {c.iso3}
                          </td>
                          <td className="px-4 py-2.5">{c.name}</td>
                          <td className="px-4 py-2.5">
                            {c.is_flag_state ? "Yes" : "No"}
                          </td>
                          <td className="px-4 py-2.5 uppercase text-xs">
                            {c.paris_mou_status ?? "—"}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                )}

                {tab === "certs" && (
                  <table className="w-full text-left text-sm">
                    <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                      <tr>
                        <th className="px-4 py-3">Code</th>
                        <th className="px-4 py-3">Certificate Name</th>
                        <th className="px-4 py-3">Category</th>
                        <th className="px-4 py-3">STCW Reg</th>
                        <th className="px-4 py-3">Alert (Days)</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800">
                      {filteredCerts.map((c) => (
                        <tr key={c.id} className="hover:bg-slate-800/40">
                          <td className="px-4 py-2.5 font-mono text-sky-400">
                            {c.code}
                          </td>
                          <td className="px-4 py-2.5">{c.name}</td>
                          <td className="px-4 py-2.5 uppercase text-xs">
                            {c.category}
                          </td>
                          <td className="px-4 py-2.5 font-mono text-xs text-slate-300">
                            {c.stcw_regulation ?? "—"}
                          </td>
                          <td className="px-4 py-2.5 text-slate-400">
                            {c.alert_days_before}d
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                )}

                {tab === "fleet" && (
                  <div className="grid gap-6 p-6 md:grid-cols-2">
                    <div>
                      <h3 className="mb-3 text-sm font-semibold text-slate-200">
                        Vessel Types
                      </h3>
                      <div className="space-y-2">
                        {data.vessel_types.map((v) => (
                          <div
                            key={v.id}
                            className="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/50 px-3 py-2 text-sm"
                          >
                            <div>
                              <span className="font-mono text-sky-400 mr-2">
                                {v.code}
                              </span>
                              <span>{v.name}</span>
                            </div>
                            {v.requires_tanker_endorsement && (
                              <span className="rounded bg-rose-500/15 px-2 py-0.5 text-xs text-rose-300">
                                Tanker Endorsement
                              </span>
                            )}
                          </div>
                        ))}
                      </div>
                    </div>

                    <div>
                      <h3 className="mb-3 text-sm font-semibold text-slate-200">
                        Supported Currencies (Payroll &amp; Disbursements)
                      </h3>
                      <div className="space-y-2">
                        {data.currencies.map((cur) => (
                          <div
                            key={cur.id}
                            className="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/50 px-3 py-2 text-sm"
                          >
                            <div>
                              <span className="font-mono font-semibold text-sky-400 mr-2">
                                {cur.code}
                              </span>
                              <span>{cur.name}</span>
                            </div>
                            <span className="font-mono text-slate-300">
                              {cur.symbol} ({cur.decimal_places} dec)
                            </span>
                          </div>
                        ))}
                      </div>
                    </div>
                  </div>
                )}
              </div>
            </section>
          </>
        )}
      </main>
    </div>
  );
}

function StatCard({ label, value }: { label: string; value: number }) {
  return (
    <div className="rounded-xl border border-slate-800 bg-slate-900 p-4">
      <div className="text-xs text-slate-400">{label}</div>
      <div className="mt-1 text-2xl font-bold text-white">{value}</div>
    </div>
  );
}
