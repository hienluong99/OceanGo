export const API_BASE_URL =
  process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";

const TOKEN_KEY = "oceango_token";

export interface RoleSummary {
  slug: string;
  name: string;
}

export interface UserProfile {
  id: number;
  name: string;
  email: string;
  roles: RoleSummary[];
  permissions?: string[];
}

export interface Country {
  id: number;
  iso2: string;
  iso3: string;
  name: string;
  dial_code: string | null;
  is_flag_state: boolean;
  paris_mou_status: "white" | "grey" | "black" | null;
}

export interface Port {
  id: number;
  unlocode: string;
  country_iso2: string;
  name: string;
  timezone: string;
  latitude: number | null;
  longitude: number | null;
  is_eca_zone: boolean;
}

export interface Rank {
  id: number;
  code: string;
  name: string;
  department: "deck" | "engine" | "catering";
  level: "management" | "operational" | "support";
  is_officer: boolean;
  sort_order: number;
}

export interface VesselType {
  id: number;
  code: string;
  name: string;
  category: string;
  requires_tanker_endorsement: boolean;
}

export interface CertificateType {
  id: number;
  code: string;
  name: string;
  category: string;
  stcw_regulation: string | null;
  is_mandatory_all: boolean;
  default_validity_months: number | null;
  alert_days_before: number;
}

export interface Currency {
  id: number;
  code: string;
  name: string;
  symbol: string;
  decimal_places: number;
}

export interface MasterDataSummary {
  countries: Country[];
  ports: Port[];
  ranks: Rank[];
  vessel_types: VesselType[];
  certificate_types: CertificateType[];
  currencies: Currency[];
}

export interface SeafarerSeaService {
  id: number;
  vessel_name: string;
  imo_number: string | null;
  vessel_type?: { id: number; code: string; name: string };
  rank?: { id: number; code: string; name: string };
  flag_iso2: string | null;
  gross_tonnage: number | null;
  engine_kw: number | null;
  sign_on_date: string;
  sign_off_date: string | null;
  sign_off_reason: string | null;
  duration_days: number;
}

export interface SeafarerCertificate {
  id: number;
  seafarer_id: number;
  certificate_type_id: number;
  certificate_type?: CertificateType;
  certificate_number: string;
  issuing_country_iso2: string | null;
  issuing_authority: string | null;
  issue_date: string | null;
  expiry_date: string | null;
  is_lifetime: boolean;
  s3_key: string | null;
  file_name: string | null;
  version: number;
  is_current: boolean;
  status: "valid" | "expiring_soon" | "expired" | "pending_ocr";
  days_remaining: number | null;
  alert_level: "green" | "amber" | "red";
  seafarer?: {
    id: number;
    seafarer_code: string;
    full_name: string;
    status: string;
    rank?: { id: number; code: string; name: string };
  };
}

export interface Seafarer {
  id: number;
  seafarer_code: string;
  first_name: string;
  last_name: string;
  full_name: string;
  date_of_birth: string;
  nationality_iso2: string;
  nationality?: { iso2: string; name: string };
  rank_id: number;
  rank?: { id: number; code: string; name: string; department: string };
  seaman_book_number: string | null;
  passport_number: string | null;
  home_airport: string | null;
  phone: string | null;
  email: string | null;
  next_of_kin_name: string | null;
  next_of_kin_phone: string | null;
  next_of_kin_relation: string | null;
  status: string;
  certificates_count?: number;
  sea_services?: SeafarerSeaService[];
  certificates?: SeafarerCertificate[];
}

export interface ExpiringCertificatesResponse {
  data: SeafarerCertificate[];
  summary: {
    total: number;
    expired: number;
    red_30d: number;
    amber_90d: number;
  };
}

export interface ManningBreakdownRow {
  rank_id: number;
  rank_code: string;
  rank_name: string;
  department: string;
  min_required_count: number;
  target_complement_count: number;
  onboard_count: number;
  shortfall: number;
  is_satisfied: boolean;
}

export interface VesselStatutoryCertificate {
  id: number;
  code: string;
  name: string;
  certificate_number: string;
  issuing_authority: string | null;
  issue_date: string | null;
  expiry_date: string | null;
  next_survey_date: string | null;
  survey_type: string | null;
  days_remaining: number | null;
  alert_level: "green" | "amber" | "red";
}

export interface OnboardAssignment {
  id: number;
  seafarer_id: number;
  rank_id: number;
  sign_on_date: string;
  expected_relief_date: string | null;
  status: string;
  seafarer?: {
    id: number;
    seafarer_code: string;
    first_name: string;
    last_name: string;
    full_name: string;
    nationality_iso2: string;
  };
  rank?: { id: number; code: string; name: string };
}

export interface Vessel {
  id: number;
  imo_number: string;
  mmsi: string | null;
  call_sign: string | null;
  name: string;
  vessel_type_id: number;
  vessel_type?: VesselType;
  flag_iso2: string;
  flag?: { iso2: string; name: string };
  class_society: string | null;
  year_built: number | null;
  dwt: number;
  gross_tonnage: number;
  net_tonnage: number | null;
  main_engine_kw: number;
  main_engine_model: string | null;
  status: string;
  statutory_certificates?: VesselStatutoryCertificate[];
  onboard_assignments?: OnboardAssignment[];
}

export interface VesselReadiness {
  vessel_id: number;
  imo_number: string;
  name: string;
  status: string;
  flag_iso2: string;
  vessel_type?: VesselType;
  gross_tonnage: number;
  dwt: number;
  main_engine_kw: number;
  is_safe_to_sail: boolean;
  min_required_total: number;
  target_complement_total: number;
  onboard_total: number;
  shortfall_total: number;
  expired_statutory_count: number;
  expiring_statutory_count: number;
  manning_breakdown: ManningBreakdownRow[];
}

export interface FleetReadinessResponse {
  data: VesselReadiness[];
  summary: {
    total_vessels: number;
    safe_to_sail: number;
    with_shortfalls: number;
    total_shortfall_positions: number;
    expired_statutory_certs: number;
  };
}

export interface ComplianceRequirementResult {
  certificate_type_id: number;
  code: string;
  name: string;
  stcw_regulation: string | null;
  is_mandatory: boolean;
  rule_name: string;
  min_validity_days_on_join: number;
  status: "satisfied" | "insufficient_validity" | "expired" | "missing";
  reason: string;
  held_certificate_number: string | null;
  held_expiry_date: string | null;
  days_remaining: number | null;
}

export interface ComplianceEvaluation {
  is_compliant: boolean;
  score_percent: number;
  mandatory_total: number;
  mandatory_passed: number;
  gaps_count: number;
  seafarer: { id: number; seafarer_code: string; full_name: string; nationality_iso2: string };
  vessel: { id: number; name: string; imo_number: string; flag_iso2: string };
  rank: { id: number; code: string; name: string };
  requirements: ComplianceRequirementResult[];
}

export interface SeafarerContract {
  id: number;
  contract_number: string;
  seafarer_id: number;
  vessel_id: number;
  rank_id: number;
  contract_start_date: string;
  duration_months: number;
  contract_end_date: string;
  basic_wage: number;
  currency_code: string;
  repatriation_port_unlocode: string | null;
  cba_reference: string | null;
  status: "draft" | "signed" | "active" | "completed" | "terminated";
  seafarer?: { id: number; seafarer_code: string; full_name: string };
  vessel?: { id: number; imo_number: string; name: string };
  rank?: { id: number; code: string; name: string };
}

export interface CrewChangeChecklist {
  id: number;
  crew_rotation_id: number;
  item_code: string;
  title: string;
  is_completed: boolean;
  completed_at: string | null;
}

export interface CrewRotation {
  id: number;
  rotation_code: string;
  vessel_id: number;
  rank_id: number;
  port_unlocode: string | null;
  planned_date: string;
  joining_seafarer_id: number;
  off_signing_seafarer_id: number | null;
  sea_contract_id: number | null;
  port_agent_name: string | null;
  port_agent_contact: string | null;
  flight_reference: string | null;
  ok_to_board_status: string;
  visa_status: string;
  status: "draft" | "approved" | "executed" | "cancelled";
  vessel?: { id: number; imo_number: string; name: string; flag_iso2?: string };
  rank?: { id: number; code: string; name: string };
  port?: { unlocode: string; name: string };
  joining_seafarer?: { id: number; seafarer_code: string; full_name: string };
  off_signing_seafarer?: { id: number; seafarer_code: string; full_name: string } | null;
  sea_contract?: { id: number; contract_number: string; status: string } | null;
  checklists?: CrewChangeChecklist[];
}

export interface ImoCrewListResponse {
  form: string;
  generated_at: string;
  vessel: {
    name: string;
    imo_number: string;
    call_sign: string | null;
    flag_state: string;
    vessel_type: string | null;
  };
  crew_count: number;
  crew: Array<{
    no: number;
    family_name: string;
    given_names: string;
    rank: string;
    rank_code: string;
    nationality: string;
    date_of_birth: string | null;
    seaman_book_number: string | null;
    passport_number: string | null;
    sign_on_date: string;
  }>;
}

export interface WageScale {
  id: number;
  name: string;
  rank?: { id: number; code: string; name: string };
  basic_wage: number;
  fixed_overtime: number;
  leave_pay: number;
  seniority_allowance: number;
  tanker_allowance: number;
  currency_code: string;
}

export interface PayrollItem {
  id: number;
  seafarer_id: number;
  days_onboard: number;
  days_in_month: number;
  pro_rata_basic: number;
  pro_rata_fot: number;
  leave_pay: number;
  allowances: number;
  war_risk_days: number;
  war_risk_bonus: number;
  gross_pay: number;
  allotment_deduction: number;
  ctm_deduction: number;
  slop_chest_deduction: number;
  net_payable_onboard: number;
  seafarer?: { id: number; seafarer_code: string; full_name: string };
  rank?: { id: number; code: string; name: string };
}

export interface PayrollRun {
  id: number;
  run_code: string;
  vessel_id: number;
  period_month: string;
  war_risk_days: number;
  currency_code: string;
  total_gross: number;
  total_allotments: number;
  total_deductions: number;
  total_net_onboard: number;
  status: "draft" | "approved" | "paid";
  vessel?: { id: number; imo_number: string; name: string };
  items: PayrollItem[];
}

export interface WorkRestRecord {
  id: number;
  vessel_id: number;
  seafarer_id: number;
  record_date: string;
  slots: number[];
  total_rest_hours: number;
  total_work_hours: number;
  is_compliant: boolean;
  violations: Array<{ rule: string; message: string }>;
  corrective_action: string | null;
  master_locked_at: string | null;
  seafarer?: { id: number; seafarer_code: string; full_name: string };
  vessel?: { id: number; imo_number: string; name: string };
}

export function getStoredToken(): string | null {
  if (typeof window === "undefined") return null;
  return localStorage.getItem(TOKEN_KEY);
}

export function setStoredToken(token: string): void {
  localStorage.setItem(TOKEN_KEY, token);
}

export function clearStoredToken(): void {
  localStorage.removeItem(TOKEN_KEY);
}

async function apiFetch<T>(
  path: string,
  options: RequestInit = {}
): Promise<T> {
  const token = getStoredToken();
  const headers: Record<string, string> = {
    Accept: "application/json",
    "Content-Type": "application/json",
    ...(options.headers as Record<string, string> | undefined),
  };

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  const res = await fetch(`${API_BASE_URL}${path}`, {
    ...options,
    headers,
  });

  if (res.status === 401) {
    clearStoredToken();
    throw new Error("UNAUTHORIZED");
  }

  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    const firstError =
      data?.message ||
      (data?.errors ? Object.values(data.errors).flat().join(", ") : null) ||
      `Request failed (${res.status})`;
    throw new Error(String(firstError));
  }

  return data as T;
}

export async function login(
  email: string,
  password: string
): Promise<{ token: string; user: UserProfile }> {
  return apiFetch("/auth/login", {
    method: "POST",
    body: JSON.stringify({ email, password, device_name: "oceango-web" }),
  });
}

export async function fetchMe(): Promise<{ user: UserProfile }> {
  return apiFetch("/auth/me");
}

export async function logout(): Promise<void> {
  try {
    await apiFetch("/auth/logout", { method: "POST" });
  } finally {
    clearStoredToken();
  }
}

export async function fetchMasterDataSummary(): Promise<MasterDataSummary> {
  return apiFetch("/master-data/summary");
}

export async function fetchSeafarers(params?: {
  status?: string;
  q?: string;
}): Promise<{ data: Seafarer[] }> {
  const sp = new URLSearchParams();
  if (params?.status) sp.set("status", params.status);
  if (params?.q) sp.set("q", params.q);
  const qs = sp.toString();
  return apiFetch(`/crewing/seafarers${qs ? `?${qs}` : ""}`);
}

export async function fetchSeafarer(id: number | string): Promise<{
  data: Seafarer;
  allowed_next_statuses: string[];
}> {
  return apiFetch(`/crewing/seafarers/${id}`);
}

export async function createSeafarer(
  payload: Record<string, unknown>
): Promise<{ data: Seafarer }> {
  return apiFetch("/crewing/seafarers", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function transitionSeafarer(
  id: number | string,
  status: string
): Promise<{ data: Seafarer; allowed_next_statuses: string[] }> {
  return apiFetch(`/crewing/seafarers/${id}/transition`, {
    method: "POST",
    body: JSON.stringify({ status }),
  });
}

export async function addSeaService(
  seafarerId: number | string,
  payload: Record<string, unknown>
): Promise<{ data: SeafarerSeaService }> {
  return apiFetch(`/crewing/seafarers/${seafarerId}/sea-services`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function presignCertificateUpload(
  seafarerId: number | string,
  payload: { certificate_type_id: number; file_name: string; mime_type: string }
): Promise<{
  data: { upload_url: string; s3_key: string; bucket: string };
}> {
  return apiFetch(`/crewing/seafarers/${seafarerId}/certificates/presign-upload`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function createCertificate(
  seafarerId: number | string,
  payload: Record<string, unknown>
): Promise<{ data: SeafarerCertificate }> {
  return apiFetch(`/crewing/seafarers/${seafarerId}/certificates`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function renewCertificate(
  certId: number,
  payload: Record<string, unknown>
): Promise<{ data: SeafarerCertificate }> {
  return apiFetch(`/crewing/certificates/${certId}/renew`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function getCertificateDownloadUrl(
  certId: number
): Promise<{ data: { download_url: string; file_name: string | null } }> {
  return apiFetch(`/crewing/certificates/${certId}/download-url`);
}

export async function fetchExpiringCertificates(
  days = 90
): Promise<ExpiringCertificatesResponse> {
  return apiFetch(`/crewing/certificates/expiring?days=${days}`);
}

export async function fetchFleetReadiness(): Promise<FleetReadinessResponse> {
  return apiFetch("/fleet/readiness");
}

export async function fetchVesselDetail(
  id: number | string
): Promise<{ data: Vessel; readiness: VesselReadiness }> {
  return apiFetch(`/fleet/vessels/${id}`);
}

export async function createVessel(
  payload: Record<string, unknown>
): Promise<{ data: Vessel }> {
  return apiFetch("/fleet/vessels", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function upsertVesselSafeManning(
  vesselId: number | string,
  payload: {
    rank_id: number;
    min_required_count: number;
    target_complement_count: number;
  }
): Promise<unknown> {
  return apiFetch(`/fleet/vessels/${vesselId}/safe-manning`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function assignCrewToVessel(
  vesselId: number | string,
  payload: {
    seafarer_id: number;
    rank_id: number;
    sign_on_date: string;
    expected_relief_date?: string | null;
    bypass_compliance?: boolean;
  }
): Promise<unknown> {
  return apiFetch(`/fleet/vessels/${vesselId}/assign-crew`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function checkCompliance(payload: {
  seafarer_id: number;
  vessel_id: number;
  rank_id: number;
}): Promise<{ data: ComplianceEvaluation }> {
  return apiFetch("/fleet/compliance-check", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function fetchRotations(): Promise<{ data: CrewRotation[] }> {
  return apiFetch("/rotation/rotations");
}

export async function createRotation(
  payload: Record<string, unknown>
): Promise<{ data: CrewRotation }> {
  return apiFetch("/rotation/rotations", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function approveRotation(
  id: number
): Promise<{ data: CrewRotation }> {
  return apiFetch(`/rotation/rotations/${id}/approve`, { method: "POST" });
}

export async function executeRotation(
  id: number
): Promise<{ data: CrewRotation }> {
  return apiFetch(`/rotation/rotations/${id}/execute`, { method: "POST" });
}

export async function toggleChecklist(
  checklistId: number,
  isCompleted: boolean
): Promise<{ data: CrewChangeChecklist }> {
  return apiFetch(`/rotation/checklists/${checklistId}`, {
    method: "PATCH",
    body: JSON.stringify({ is_completed: isCompleted }),
  });
}

export async function fetchContracts(): Promise<{ data: SeafarerContract[] }> {
  return apiFetch("/rotation/contracts");
}

export async function createContract(
  payload: Record<string, unknown>
): Promise<{ data: SeafarerContract }> {
  return apiFetch("/rotation/contracts", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function signContract(
  id: number
): Promise<{ data: SeafarerContract }> {
  return apiFetch(`/rotation/contracts/${id}/sign`, { method: "POST" });
}

export async function fetchImoCrewList(
  vesselId: number | string
): Promise<{ data: ImoCrewListResponse }> {
  return apiFetch(`/rotation/vessels/${vesselId}/imo-crew-list`);
}

export async function downloadImoCrewListCsv(
  vesselId: number | string,
  imoNumber: string
): Promise<void> {
  const token = getStoredToken();
  const res = await fetch(
    `${API_BASE_URL}/rotation/vessels/${vesselId}/imo-crew-list/csv`,
    {
      headers: token ? { Authorization: `Bearer ${token}` } : {},
    }
  );
  if (!res.ok) throw new Error("Failed to export IMO FAL-5 CSV");
  const blob = await res.blob();
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = `IMO-FAL5-${imoNumber}.csv`;
  a.click();
  URL.revokeObjectURL(url);
}

export async function fetchWageScales(): Promise<{ data: WageScale[] }> {
  return apiFetch("/payroll/wage-scales");
}

export async function fetchPayrollRuns(): Promise<{ data: PayrollRun[] }> {
  return apiFetch("/payroll/runs");
}

export async function generatePortageBill(payload: {
  vessel_id: number;
  period_month: string;
  war_risk_days: number;
}): Promise<{ data: PayrollRun }> {
  return apiFetch("/payroll/runs/generate", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function approvePayrollRun(id: number): Promise<{ data: PayrollRun }> {
  return apiFetch(`/payroll/runs/${id}/approve`, { method: "POST" });
}

export async function storeCashAdvance(
  payload: Record<string, unknown>
): Promise<unknown> {
  return apiFetch("/payroll/cash-advances", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function fetchRestHours(params?: {
  seafarer_id?: number;
}): Promise<{ data: WorkRestRecord[] }> {
  const qs = params?.seafarer_id ? `?seafarer_id=${params.seafarer_id}` : "";
  return apiFetch(`/payroll/rest-hours${qs}`);
}

export async function saveRestHours(payload: {
  vessel_id: number;
  seafarer_id: number;
  record_date: string;
  slots: number[];
  corrective_action?: string | null;
}): Promise<{ data: WorkRestRecord }> {
  return apiFetch("/payroll/rest-hours", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function lockRestRecord(id: number): Promise<{ data: WorkRestRecord }> {
  return apiFetch(`/payroll/rest-hours/${id}/lock`, { method: "POST" });
}
