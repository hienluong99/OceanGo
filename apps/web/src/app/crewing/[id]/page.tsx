"use client";

import Link from "next/link";
import { FormEvent, Suspense, useCallback, useEffect, useState } from "react";
import { useParams, useRouter } from "next/navigation";
import { AppHeader } from "@/components/AppHeader";
import {
  addSeaService,
  createCertificate,
  fetchMasterDataSummary,
  fetchMe,
  fetchSeafarer,
  getCertificateDownloadUrl,
  getStoredToken,
  MasterDataSummary,
  presignCertificateUpload,
  renewCertificate,
  Seafarer,
  SeafarerCertificate,
  transitionSeafarer,
  UserProfile,
} from "@/lib/api";

export default function SeafarerDetailPage() {
  return (
    <Suspense
      fallback={
        <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-300">
          Loading Seafarer Profile...
        </div>
      }
    >
      <SeafarerDetailContent />
    </Suspense>
  );
}

function SeafarerDetailContent() {
  const { id } = useParams<{ id: string }>();
  const router = useRouter();

  const [user, setUser] = useState<UserProfile | null>(null);
  const [master, setMaster] = useState<MasterDataSummary | null>(null);
  const [seafarer, setSeafarer] = useState<Seafarer | null>(null);
  const [nextStatuses, setNextStatuses] = useState<string[]>([]);
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  // Add Certificate form
  const [showCertForm, setShowCertForm] = useState(false);
  const [certTypeId, setCertTypeId] = useState("");
  const [certNumber, setCertNumber] = useState("");
  const [issueDate, setIssueDate] = useState("");
  const [expiryDate, setExpiryDate] = useState("");
  const [selectedFile, setSelectedFile] = useState<File | null>(null);
  const [savingCert, setSavingCert] = useState(false);

  // Add Sea Service form
  const [showSeaForm, setShowSeaForm] = useState(false);
  const [vesselName, setVesselName] = useState("");
  const [imoNumber, setImoNumber] = useState("");
  const [vesselTypeId, setVesselTypeId] = useState("");
  const [seaRankId, setSeaRankId] = useState("");
  const [signOnDate, setSignOnDate] = useState("");
  const [signOffDate, setSignOffDate] = useState("");

  const loadDetail = useCallback(async () => {
    const res = await fetchSeafarer(id);
    setSeafarer(res.data);
    setNextStatuses(res.allowed_next_statuses);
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
        if (masterRes.certificate_types.length > 0) {
          setCertTypeId(String(masterRes.certificate_types[0].id));
        }
        if (masterRes.vessel_types.length > 0) {
          setVesselTypeId(String(masterRes.vessel_types[0].id));
        }
        if (masterRes.ranks.length > 0) {
          setSeaRankId(String(masterRes.ranks[0].id));
        }
        await loadDetail();
      } catch (err) {
        if (err instanceof Error && err.message === "UNAUTHORIZED") {
          router.replace("/login");
          return;
        }
        setError(err instanceof Error ? err.message : "Failed to load profile");
      } finally {
        setLoading(false);
      }
    }

    init();
  }, [loadDetail, router]);

  async function handleTransition(target: string) {
    setError(null);
    setMessage(null);
    try {
      const res = await transitionSeafarer(id, target);
      setSeafarer((prev) => (prev ? { ...prev, status: res.data.status } : prev));
      setNextStatuses(res.allowed_next_statuses);
      setMessage(`Status transitioned to "${target}".`);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Transition failed");
    }
  }

  async function handleAddCertificate(e: FormEvent) {
    e.preventDefault();
    setSavingCert(true);
    setError(null);
    setMessage(null);
    try {
      let s3Key: string | null = null;
      let fileName: string | null = null;
      let mimeType: string | null = null;
      let fileSize: number | null = null;

      if (selectedFile) {
        const presign = await presignCertificateUpload(id, {
          certificate_type_id: Number(certTypeId),
          file_name: selectedFile.name,
          mime_type: selectedFile.type || "application/pdf",
        });

        try {
          const uploadRes = await fetch(presign.data.upload_url, {
            method: "PUT",
            headers: {
              "Content-Type": selectedFile.type || "application/pdf",
            },
            body: selectedFile,
          });
          if (!uploadRes.ok) {
            throw new Error(`S3 upload returned HTTP ${uploadRes.status}`);
          }
          s3Key = presign.data.s3_key;
          fileName = selectedFile.name;
          mimeType = selectedFile.type || "application/pdf";
          fileSize = selectedFile.size;
        } catch {
          // LocalStack may not be started yet; still allow metadata save with clear notice
          setMessage(
            "Saved certificate metadata (LocalStack S3 at :4566 was unreachable for binary upload)."
          );
        }
      }

      await createCertificate(id, {
        certificate_type_id: Number(certTypeId),
        certificate_number: certNumber,
        issue_date: issueDate || null,
        expiry_date: expiryDate || null,
        s3_key: s3Key,
        file_name: fileName,
        mime_type: mimeType,
        file_size: fileSize,
      });

      setShowCertForm(false);
      setCertNumber("");
      setIssueDate("");
      setExpiryDate("");
      setSelectedFile(null);
      await loadDetail();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to save certificate");
    } finally {
      setSavingCert(false);
    }
  }

  async function handleRenew(cert: SeafarerCertificate) {
    const newNumber = window.prompt(
      `Renew ${cert.certificate_type?.code} (new certificate number):`,
      `${cert.certificate_number}-R`
    );
    if (!newNumber) return;

    const newExpiry = window.prompt(
      "New expiry date (YYYY-MM-DD):",
      new Date(Date.now() + 365 * 5 * 86400000).toISOString().slice(0, 10)
    );
    if (!newExpiry) return;

    try {
      await renewCertificate(cert.id, {
        certificate_number: newNumber,
        issue_date: new Date().toISOString().slice(0, 10),
        expiry_date: newExpiry,
      });
      setMessage(`Renewed ${cert.certificate_type?.code} to v${cert.version + 1}.`);
      await loadDetail();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Renew failed");
    }
  }

  async function handleDownload(certId: number) {
    try {
      const res = await getCertificateDownloadUrl(certId);
      window.open(res.data.download_url, "_blank", "noopener,noreferrer");
    } catch (err) {
      setError(err instanceof Error ? err.message : "No file attached");
    }
  }

  async function handleAddSeaService(e: FormEvent) {
    e.preventDefault();
    try {
      await addSeaService(id, {
        vessel_name: vesselName,
        imo_number: imoNumber || null,
        vessel_type_id: Number(vesselTypeId),
        rank_id: Number(seaRankId),
        sign_on_date: signOnDate,
        sign_off_date: signOffDate || null,
      });
      setShowSeaForm(false);
      setVesselName("");
      setImoNumber("");
      setSignOnDate("");
      setSignOffDate("");
      await loadDetail();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to add sea service");
    }
  }

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-300">
        Loading Seafarer Profile...
      </div>
    );
  }

  if (!seafarer) {
    return (
      <div className="min-h-screen bg-slate-950 text-slate-100">
        <AppHeader user={user} />
        <div className="mx-auto max-w-4xl p-8 text-rose-300">
          Seafarer not found.
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-slate-950 text-slate-100">
      <AppHeader user={user} />

      <main className="mx-auto max-w-7xl px-6 py-8 space-y-6">
        <div className="flex items-center justify-between">
          <Link
            href="/crewing"
            className="text-sm text-sky-400 hover:underline"
          >
            &larr; Back to Seafarer Pool
          </Link>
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

        {/* Profile & State Machine Header */}
        <section className="rounded-2xl border border-slate-800 bg-slate-900 p-6">
          <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
              <div className="flex items-center gap-3">
                <span className="font-mono text-sm text-sky-400">
                  {seafarer.seafarer_code}
                </span>
                <span className="rounded-full bg-sky-500/15 px-3 py-0.5 text-xs font-semibold uppercase text-sky-300">
                  {seafarer.status.replace("_", " ")}
                </span>
              </div>
              <h1 className="mt-1 text-2xl font-bold text-white">
                {seafarer.full_name}
              </h1>
              <p className="text-sm text-slate-400">
                {seafarer.rank?.code} — {seafarer.rank?.name} &bull; Nationality:{" "}
                {seafarer.nationality?.name ?? seafarer.nationality_iso2} &bull;
                DOB: {seafarer.date_of_birth}
              </p>
            </div>

            <div className="flex flex-wrap items-center gap-2">
              <span className="text-xs text-slate-400 mr-1">Transition to:</span>
              {nextStatuses.map((st) => (
                <button
                  key={st}
                  onClick={() => handleTransition(st)}
                  className="rounded-lg border border-slate-700 bg-slate-800 px-3 py-1.5 text-xs font-semibold capitalize text-white hover:border-sky-500 hover:bg-slate-700"
                >
                  {st.replace("_", " ")}
                </button>
              ))}
            </div>
          </div>

          <div className="mt-6 grid gap-4 border-t border-slate-800 pt-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
              <div className="text-xs text-slate-400">Seaman Book</div>
              <div className="font-mono">
                {seafarer.seaman_book_number ?? "—"}
              </div>
            </div>
            <div>
              <div className="text-xs text-slate-400">Passport</div>
              <div className="font-mono">{seafarer.passport_number ?? "—"}</div>
            </div>
            <div>
              <div className="text-xs text-slate-400">Contact / Airport</div>
              <div>
                {seafarer.phone ?? "—"} ({seafarer.home_airport ?? "N/A"})
              </div>
            </div>
            <div>
              <div className="text-xs text-slate-400">Next of Kin</div>
              <div>
                {seafarer.next_of_kin_name
                  ? `${seafarer.next_of_kin_name} (${seafarer.next_of_kin_relation})`
                  : "—"}
              </div>
            </div>
          </div>
        </section>

        {/* STCW Certificates Section */}
        <section className="rounded-2xl border border-slate-800 bg-slate-900 overflow-hidden">
          <div className="flex items-center justify-between border-b border-slate-800 p-5">
            <div>
              <h2 className="text-lg font-semibold text-white">
                STCW &amp; Travel Certificates (Versioned)
              </h2>
              <p className="text-xs text-slate-400">
                Direct S3 Presigned Upload (LocalStack) &amp; Renewal History
              </p>
            </div>
            <button
              onClick={() => setShowCertForm((v) => !v)}
              className="rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-500"
            >
              {showCertForm ? "Cancel" : "+ Add Certificate"}
            </button>
          </div>

          {showCertForm && master && (
            <form
              onSubmit={handleAddCertificate}
              className="border-b border-slate-800 bg-slate-950/60 p-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-5"
            >
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Certificate Type
                </label>
                <select
                  value={certTypeId}
                  onChange={(e) => setCertTypeId(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
                >
                  {master.certificate_types.map((ct) => (
                    <option key={ct.id} value={ct.id}>
                      {ct.code} — {ct.name}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Certificate No. *
                </label>
                <input
                  required
                  value={certNumber}
                  onChange={(e) => setCertNumber(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Issue Date
                </label>
                <input
                  type="date"
                  value={issueDate}
                  onChange={(e) => setIssueDate(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Expiry Date
                </label>
                <input
                  type="date"
                  value={expiryDate}
                  onChange={(e) => setExpiryDate(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">
                  Scan File (PDF/Image)
                </label>
                <input
                  type="file"
                  onChange={(e) => setSelectedFile(e.target.files?.[0] ?? null)}
                  className="w-full text-xs text-slate-300"
                />
              </div>
              <div className="sm:col-span-2 lg:col-span-5 flex justify-end">
                <button
                  type="submit"
                  disabled={savingCert}
                  className="rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-500 disabled:opacity-50"
                >
                  {savingCert ? "Uploading..." : "Save Certificate"}
                </button>
              </div>
            </form>
          )}

          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                <tr>
                  <th className="px-4 py-3">Ver</th>
                  <th className="px-4 py-3">Certificate</th>
                  <th className="px-4 py-3">Number</th>
                  <th className="px-4 py-3">Expiry</th>
                  <th className="px-4 py-3">Alert</th>
                  <th className="px-4 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {(seafarer.certificates ?? []).map((cert) => (
                  <tr
                    key={cert.id}
                    className={
                      cert.is_current ? "hover:bg-slate-800/40" : "opacity-50"
                    }
                  >
                    <td className="px-4 py-3 font-mono text-xs">
                      v{cert.version}
                      {!cert.is_current && " (old)"}
                    </td>
                    <td className="px-4 py-3">
                      <div className="font-medium text-white">
                        {cert.certificate_type?.name}
                      </div>
                      <div className="text-xs text-slate-400">
                        {cert.certificate_type?.code}{" "}
                        {cert.certificate_type?.stcw_regulation
                          ? `(STCW ${cert.certificate_type.stcw_regulation})`
                          : ""}
                      </div>
                    </td>
                    <td className="px-4 py-3 font-mono text-xs">
                      {cert.certificate_number}
                    </td>
                    <td className="px-4 py-3 font-mono text-xs">
                      {cert.is_lifetime ? "Lifetime" : cert.expiry_date ?? "—"}
                    </td>
                    <td className="px-4 py-3">
                      <span
                        className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                          cert.alert_level === "red"
                            ? "bg-rose-500/20 text-rose-300"
                            : cert.alert_level === "amber"
                            ? "bg-amber-500/20 text-amber-300"
                            : "bg-emerald-500/20 text-emerald-300"
                        }`}
                      >
                        {cert.is_lifetime
                          ? "Valid"
                          : (cert.days_remaining ?? 0) < 0
                          ? `Expired (${Math.abs(cert.days_remaining ?? 0)}d)`
                          : `${cert.days_remaining}d left`}
                      </span>
                    </td>
                    <td className="px-4 py-3 text-right space-x-2">
                      {cert.s3_key && (
                        <button
                          onClick={() => handleDownload(cert.id)}
                          className="rounded bg-slate-800 px-2.5 py-1 text-xs text-sky-400 hover:bg-slate-700"
                        >
                          View
                        </button>
                      )}
                      {cert.is_current && (
                        <button
                          onClick={() => handleRenew(cert)}
                          className="rounded bg-slate-800 px-2.5 py-1 text-xs text-emerald-400 hover:bg-slate-700"
                        >
                          Renew
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>

        {/* Sea Service History */}
        <section className="rounded-2xl border border-slate-800 bg-slate-900 overflow-hidden">
          <div className="flex items-center justify-between border-b border-slate-800 p-5">
            <h2 className="text-lg font-semibold text-white">
              Sea Service History
            </h2>
            <button
              onClick={() => setShowSeaForm((v) => !v)}
              className="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-sky-400 hover:bg-slate-700"
            >
              {showSeaForm ? "Cancel" : "+ Add Sea Service"}
            </button>
          </div>

          {showSeaForm && master && (
            <form
              onSubmit={handleAddSeaService}
              className="border-b border-slate-800 bg-slate-950/60 p-5 grid gap-4 sm:grid-cols-3 lg:grid-cols-6"
            >
              <input
                required
                placeholder="Vessel Name *"
                value={vesselName}
                onChange={(e) => setVesselName(e.target.value)}
                className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
              />
              <input
                placeholder="IMO (7 digits)"
                value={imoNumber}
                onChange={(e) => setImoNumber(e.target.value)}
                className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
              />
              <select
                value={vesselTypeId}
                onChange={(e) => setVesselTypeId(e.target.value)}
                className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
              >
                {master.vessel_types.map((vt) => (
                  <option key={vt.id} value={vt.id}>
                    {vt.name}
                  </option>
                ))}
              </select>
              <select
                value={seaRankId}
                onChange={(e) => setSeaRankId(e.target.value)}
                className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
              >
                {master.ranks.map((r) => (
                  <option key={r.id} value={r.id}>
                    {r.code}
                  </option>
                ))}
              </select>
              <input
                type="date"
                required
                value={signOnDate}
                onChange={(e) => setSignOnDate(e.target.value)}
                className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
              />
              <div className="flex gap-2">
                <input
                  type="date"
                  value={signOffDate}
                  onChange={(e) => setSignOffDate(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
                />
                <button
                  type="submit"
                  className="rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white hover:bg-sky-500"
                >
                  Add
                </button>
              </div>
            </form>
          )}

          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-950/60 text-xs uppercase text-slate-400">
                <tr>
                  <th className="px-4 py-3">Vessel</th>
                  <th className="px-4 py-3">IMO</th>
                  <th className="px-4 py-3">Type</th>
                  <th className="px-4 py-3">Rank</th>
                  <th className="px-4 py-3">Sign On</th>
                  <th className="px-4 py-3">Sign Off</th>
                  <th className="px-4 py-3">Duration</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {(seafarer.sea_services ?? []).map((ss) => (
                  <tr key={ss.id} className="hover:bg-slate-800/40">
                    <td className="px-4 py-3 font-medium text-white">
                      {ss.vessel_name}
                    </td>
                    <td className="px-4 py-3 font-mono text-xs">
                      {ss.imo_number ?? "—"}
                    </td>
                    <td className="px-4 py-3">{ss.vessel_type?.name}</td>
                    <td className="px-4 py-3 font-mono">{ss.rank?.code}</td>
                    <td className="px-4 py-3 font-mono text-xs">
                      {ss.sign_on_date}
                    </td>
                    <td className="px-4 py-3 font-mono text-xs">
                      {ss.sign_off_date ?? "Onboard"}
                    </td>
                    <td className="px-4 py-3 text-slate-300">
                      {ss.duration_days} days
                    </td>
                  </tr>
                ))}
                {(seafarer.sea_services ?? []).length === 0 && (
                  <tr>
                    <td
                      colSpan={7}
                      className="px-4 py-6 text-center text-slate-400"
                    >
                      No sea service records yet.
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
