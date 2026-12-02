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
