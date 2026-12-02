"use client";

import Link from "next/link";
import { FormEvent, useCallback, useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { AppHeader } from "@/components/AppHeader";
import {
  createSeafarer,
  ExpiringCertificatesResponse,
  fetchExpiringCertificates,
  fetchMasterDataSummary,
  fetchMe,
  fetchSeafarers,
  getStoredToken,
  MasterDataSummary,
  Seafarer,
  UserProfile,
} from "@/lib/api";

const STATUS_BADGE: Record<string, string> = {
  applicant: "bg-slate-500/20 text-slate-300",
  pool: "bg-emerald-500/15 text-emerald-300",
  planned: "bg-sky-500/15 text-sky-300",
  onboard: "bg-indigo-500/20 text-indigo-300",
  on_leave: "bg-amber-500/15 text-amber-300",
  terminated: "bg-rose-500/15 text-rose-300",
};

export default function CrewingPage() {
  const router = useRouter();
  const [user, setUser] = useState<UserProfile | null>(null);
  const [master, setMaster] = useState<MasterDataSummary | null>(null);
  const [seafarers, setSeafarers] = useState<Seafarer[]>([]);
  const [expiring, setExpiring] = useState<ExpiringCertificatesResponse | null>(
    null
  );
  const [statusFilter, setStatusFilter] = useState("");
  const [search, setSearch] = useState("");
  const [showCreate, setShowCreate] = useState(false);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  // Create form state
  const [firstName, setFirstName] = useState("");
  const [lastName, setLastName] = useState("");
  const [dob, setDob] = useState("1992-01-15");
  const [nationality, setNationality] = useState("VN");
  const [rankId, setRankId] = useState("");
  const [seamanBook, setSeamanBook] = useState("");
  const [passport, setPassport] = useState("");
  const [submitting, setSubmitting] = useState(false);

  const loadData = useCallback(async () => {
    try {
      const [sfRes, expRes] = await Promise.all([
        fetchSeafarers({ status: statusFilter || undefined, q: search || undefined }),
        fetchExpiringCertificates(90),
      ]);
      setSeafarers(sfRes.data);
      setExpiring(expRes);
    } catch (err) {
      if (err instanceof Error && err.message === "UNAUTHORIZED") {
        router.replace("/login");
        return;
      }
      setError(err instanceof Error ? err.message : "Failed to load crewing data");
    }
  }, [router, search, statusFilter]);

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
          setRankId(String(masterRes.ranks[0].id));
        }
        await loadData();
      } catch (err) {
        if (err instanceof Error && err.message === "UNAUTHORIZED") {
          router.replace("/login");
          return;
        }
        setError(err instanceof Error ? err.message : "Initialization failed");
      } finally {
        setLoading(false);
      }
    }

    init();
  }, [loadData, router]);

  async function handleCreate(e: FormEvent) {
    e.preventDefault();
    setSubmitting(true);
    setError(null);
    try {
      await createSeafarer({
        first_name: firstName,
        last_name: lastName,
        date_of_birth: dob,
        nationality_iso2: nationality,
        rank_id: Number(rankId),
        seaman_book_number: seamanBook || null,
        passport_number: passport || null,
        status: "applicant",
      });
      setShowCreate(false);
      setFirstName("");
      setLastName("");
      setSeamanBook("");
      setPassport("");
      await loadData();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Create failed");
    } finally {
      setSubmitting(false);
    }
  }

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-300">
        Loading Crewing &amp; STCW Compliance...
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
              Crewing &amp; STCW Certificates
            </h1>
            <p className="text-sm text-slate-400">
              Seafarer Pool, Lifecycle State Machine &amp; Expiry Alert Radar
            </p>
          </div>
          <button
            onClick={() => setShowCreate((v) => !v)}
            className="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500"
          >
            {showCreate ? "Close Form" : "+ Add Seafarer"}
          </button>
        </div>

        {error && (
          <div className="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-300">
            {error}
          </div>
        )}

        {/* Expiring Certificates Radar */}
        {expiring && (
          <section className="rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-4">
              <h2 className="text-base font-semibold text-white">
                STCW Expiry Alert Radar (Next 90 Days)
              </h2>
              <div className="flex gap-3 text-xs font-semibold">
                <span className="rounded-full bg-rose-500/20 px-3 py-1 text-rose-300">
                  Expired: {expiring.summary.expired}
                </span>
                <span className="rounded-full bg-orange-500/20 px-3 py-1 text-orange-300">
                  Red (&le;30d): {expiring.summary.red_30d}
                </span>
                <span className="rounded-full bg-amber-500/20 px-3 py-1 text-amber-300">
                  Amber (&le;90d): {expiring.summary.amber_90d}
                </span>
              </div>
            </div>

            {expiring.data.length > 0 && (
              <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                {expiring.data.slice(0, 6).map((cert) => (
                  <Link
                    key={cert.id}
                    href={`/crewing/${cert.seafarer_id}`}
                    className="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/70 p-3 hover:border-sky-500/50 transition"
                  >
                    <div className="min-w-0">
                      <div className="truncate text-sm font-medium text-white">
                        {cert.seafarer?.full_name} ({cert.seafarer?.rank?.code})
                      </div>
                      <div className="truncate text-xs text-slate-400">
                        {cert.certificate_type?.code} — {cert.certificate_number}
                      </div>
                    </div>
                    <span
                      className={`ml-2 shrink-0 rounded px-2 py-0.5 text-xs font-mono font-semibold ${
                        (cert.days_remaining ?? 0) < 0
                          ? "bg-rose-500/20 text-rose-300"
                          : cert.alert_level === "red"
                          ? "bg-orange-500/20 text-orange-300"
                          : "bg-amber-500/20 text-amber-300"
                      }`}
                    >
                      {(cert.days_remaining ?? 0) < 0
                        ? `${Math.abs(cert.days_remaining ?? 0)}d ago`
                        : `${cert.days_remaining}d left`}
                    </span>
                  </Link>
                ))}
              </div>
            )}
          </section>
        )}

        {/* Create Seafarer Form */}
        {showCreate && master && (
          <form
            onSubmit={handleCreate}
            className="rounded-2xl border border-sky-500/30 bg-slate-900 p-6 space-y-4"
          >
            <h2 className="text-base font-semibold text-white">
              Register New Seafarer
            </h2>
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  First Name *
                </label>
                <input
                  required
                  value={firstName}
                  onChange={(e) => setFirstName(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Last Name *
                </label>
                <input
                  required
                  value={lastName}
                  onChange={(e) => setLastName(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Date of Birth *
                </label>
                <input
                  type="date"
                  required
                  value={dob}
                  onChange={(e) => setDob(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Rank *
                </label>
                <select
                  value={rankId}
                  onChange={(e) => setRankId(e.target.value)}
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
                  Nationality *
                </label>
                <select
                  value={nationality}
                  onChange={(e) => setNationality(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                >
                  {master.countries.map((c) => (
                    <option key={c.iso2} value={c.iso2}>
                      {c.iso2} — {c.name}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Seaman Book No.
                </label>
                <input
                  value={seamanBook}
                  onChange={(e) => setSeamanBook(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Passport No.
                </label>
                <input
                  value={passport}
                  onChange={(e) => setPassport(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                />
              </div>
              <div className="flex items-end">
                <button
                  type="submit"
                  disabled={submitting}
                  className="w-full rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500 disabled:opacity-50"
                >
                  {submitting ? "Saving..." : "Save Seafarer"}
                </button>
              </div>
            </div>
          </form>
        )}

        {/* Seafarer Pool Table */}
        <section className="rounded-2xl border border-slate-800 bg-slate-900 overflow-hidden">
          <div className="flex flex-col gap-3 border-b border-slate-800 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex flex-wrap gap-2">
              {[
                ["", "All"],
                ["applicant", "Applicant"],
                ["pool", "Pool"],
                ["planned", "Planned"],
                ["onboard", "Onboard"],
                ["on_leave", "On Leave"],
              ].map(([val, label]) => (
                <button
                  key={val}
                  onClick={() => setStatusFilter(val)}
                  className={`rounded-lg px-3 py-1.5 text-xs font-semibold transition ${
                    statusFilter === val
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
              placeholder="Search name, code, seaman book..."
              className="w-full sm:w-64 rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white placeholder-slate-500 focus:border-sky-500 focus:outline-none"
            />
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                <tr>
                  <th className="px-4 py-3">Code</th>
                  <th className="px-4 py-3">Full Name</th>
                  <th className="px-4 py-3">Rank</th>
                  <th className="px-4 py-3">Nationality</th>
                  <th className="px-4 py-3">Seaman Book</th>
                  <th className="px-4 py-3">Certs</th>
                  <th className="px-4 py-3">Status</th>
                  <th className="px-4 py-3 text-right">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {seafarers.map((sf) => (
                  <tr key={sf.id} className="hover:bg-slate-800/40">
                    <td className="px-4 py-3 font-mono text-sky-400">
                      {sf.seafarer_code}
                    </td>
                    <td className="px-4 py-3 font-medium text-white">
                      {sf.full_name}
                    </td>
                    <td className="px-4 py-3">
                      <span className="font-mono text-xs text-slate-300">
                        {sf.rank?.code}
                      </span>{" "}
                      <span className="text-slate-400">{sf.rank?.name}</span>
                    </td>
                    <td className="px-4 py-3">{sf.nationality_iso2}</td>
                    <td className="px-4 py-3 font-mono text-xs text-slate-300">
                      {sf.seaman_book_number ?? "—"}
                    </td>
                    <td className="px-4 py-3">{sf.certificates_count ?? 0}</td>
                    <td className="px-4 py-3">
                      <span
                        className={`rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize ${
                          STATUS_BADGE[sf.status] ?? "bg-slate-700 text-slate-200"
                        }`}
                      >
                        {sf.status.replace("_", " ")}
                      </span>
                    </td>
                    <td className="px-4 py-3 text-right">
                      <Link
                        href={`/crewing/${sf.id}`}
                        className="rounded-lg bg-slate-800 px-3 py-1 text-xs font-semibold text-sky-400 hover:bg-slate-700"
                      >
                        Open Profile
                      </Link>
                    </td>
                  </tr>
                ))}
                {seafarers.length === 0 && (
                  <tr>
                    <td
                      colSpan={8}
                      className="px-4 py-8 text-center text-slate-400"
                    >
                      No seafarers match the current filter.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>
  );
}
