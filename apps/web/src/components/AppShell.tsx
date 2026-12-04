"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { ReactNode, useEffect, useState } from "react";
import { logout, UserProfile } from "@/lib/api";

interface NavItem {
  href: string;
  label: string;
  badge?: string;
  match: (path: string) => boolean;
  icon: ReactNode;
}

const NAV_GROUPS: { title: string; items: NavItem[] }[] = [
  {
    title: "Operations",
    items: [
      {
        href: "/",
        label: "Command Center",
        match: (p) => p === "/",
        icon: (
          <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <rect x="3" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="14" width="7" height="7" rx="1" />
            <rect x="3" y="14" width="7" height="7" rx="1" />
          </svg>
        ),
      },
      {
        href: "/fleet",
        label: "Fleet & MSMC",
        match: (p) => p.startsWith("/fleet"),
        icon: (
          <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1 .6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1" />
            <path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.76" />
            <path d="M19 13V7a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v6" />
            <path d="M12 10v4" />
            <path d="M12 2v3" />
          </svg>
        ),
      },
    ],
  },
  {
    title: "Crewing & Compliance",
    items: [
      {
        href: "/crewing",
        label: "Seafarer Pool",
        match: (p) => p.startsWith("/crewing"),
        icon: (
          <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
        ),
      },
      {
        href: "/rotation",
        label: "Rotation & SEA",
        match: (p) => p.startsWith("/rotation"),
        icon: (
          <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
            <path d="M3 3v5h5" />
            <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16" />
            <path d="M16 16h5v5" />
          </svg>
        ),
      },
      {
        href: "/payroll",
        label: "Payroll & MLC Rest",
        match: (p) => p.startsWith("/payroll"),
        icon: (
          <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <rect x="2" y="5" width="20" height="14" rx="2" />
            <line x1="2" y1="10" x2="22" y2="10" />
          </svg>
        ),
      },
    ],
  },
];

const UPCOMING_MODULES = [
  { label: "Voyage & Laytime", phase: "Phase 5" },
  { label: "Live AIS & CII", phase: "Phase 6" },
];

export function AppShell({
  user,
  title,
  subtitle,
  actions,
  children,
}: {
  user: UserProfile | null;
  title?: string;
  subtitle?: string;
  actions?: ReactNode;
  children: ReactNode;
}) {
  const pathname = usePathname();
  const router = useRouter();
  const [collapsed, setCollapsed] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  const [paletteOpen, setPaletteOpen] = useState(false);
  const [quickQuery, setQuickQuery] = useState("");

  useEffect(() => {
    function onKeyDown(e: KeyboardEvent) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
        e.preventDefault();
        setPaletteOpen((v) => !v);
      } else if (e.key === "Escape") {
        setPaletteOpen(false);
      }
    }
    window.addEventListener("keydown", onKeyDown);
    return () => window.removeEventListener("keydown", onKeyDown);
  }, []);

  async function handleLogout() {
    await logout();
    router.replace("/login");
  }

  const quickLinks = [
    { label: "Command Center & Master Data", href: "/", tag: "Overview" },
    { label: "Seafarer Pool & STCW Certificates", href: "/crewing", tag: "Crewing" },
    { label: "Fleet Readiness & MSMC", href: "/fleet", tag: "Fleet" },
    { label: "Crew Rotation Plans & SEA Contracts", href: "/rotation", tag: "Rotation" },
    { label: "Portage Bill, Payroll & MLC Rest Hours", href: "/payroll", tag: "Payroll" },
  ].filter((q) =>
    q.label.toLowerCase().includes(quickQuery.trim().toLowerCase())
  );

  return (
    <div className="min-h-screen bg-slate-950 text-slate-100 flex">
      {/* Mobile Sidebar Backdrop */}
      {mobileOpen && (
        <div
          onClick={() => setMobileOpen(false)}
          className="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm lg:hidden"
        />
      )}

      {/* Left Navigation Sidebar */}
      <aside
        className={`fixed inset-y-0 left-0 z-50 flex flex-col border-r border-slate-800/80 bg-slate-900/95 backdrop-blur transition-all duration-200 lg:static ${
          collapsed ? "w-[72px]" : "w-64"
        } ${mobileOpen ? "translate-x-0" : "-translate-x-full lg:translate-x-0"}`}
      >
        {/* Brand */}
        <div className="flex h-16 items-center justify-between border-b border-slate-800/80 px-4">
          <Link href="/" className="flex items-center gap-3 min-w-0">
            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 font-bold text-white shadow-lg shadow-sky-500/20">
              OG
            </span>
            {!collapsed && (
              <div className="truncate">
                <div className="text-sm font-bold text-white tracking-tight">
                  OceanGo ERP
                </div>
                <div className="text-[11px] text-cyan-400 font-medium">
                  Maritime Suite
                </div>
              </div>
            )}
          </Link>
          <button
            onClick={() => setCollapsed((v) => !v)}
            title={collapsed ? "Expand sidebar" : "Collapse sidebar"}
            className="hidden lg:flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white"
          >
            <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              {collapsed ? (
                <path d="m9 18 6-6-6-6" />
              ) : (
                <path d="m15 18-6-6 6-6" />
              )}
            </svg>
          </button>
        </div>

        {/* Navigation Groups */}
        <div className="flex-1 overflow-y-auto px-3 py-4 space-y-6">
          {NAV_GROUPS.map((group) => (
            <div key={group.title} className="space-y-1">
              {!collapsed && (
                <div className="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                  {group.title}
                </div>
              )}
              {group.items.map((item) => {
                const active = item.match(pathname);
                return (
                  <Link
                    key={item.href}
                    href={item.href}
                    onClick={() => setMobileOpen(false)}
                    title={collapsed ? item.label : undefined}
                    className={`group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition ${
                      active
                        ? "bg-sky-500/15 text-sky-300 border border-sky-500/30 shadow-sm"
                        : "text-slate-400 hover:bg-slate-800/70 hover:text-slate-100 border border-transparent"
                    }`}
                  >
                    <span className={active ? "text-sky-400" : "text-slate-400 group-hover:text-slate-200"}>
                      {item.icon}
                    </span>
                    {!collapsed && <span className="truncate">{item.label}</span>}
                  </Link>
                );
              })}
            </div>
          ))}

          {/* Upcoming Roadmap Preview */}
          {!collapsed && (
            <div className="space-y-1 pt-2 border-t border-slate-800/70">
              <div className="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                Roadmap
              </div>
              {UPCOMING_MODULES.map((m) => (
                <div
                  key={m.label}
                  className="flex items-center justify-between rounded-xl px-3 py-2 text-xs text-slate-500"
                >
                  <span>{m.label}</span>
                  <span className="rounded bg-slate-800/80 px-1.5 py-0.5 text-[10px] font-mono text-slate-400">
                    {m.phase}
                  </span>
                </div>
              ))}
            </div>
          )}
        </div>

        {/* User Footer */}
        <div className="border-t border-slate-800/80 p-3">
          {user && !collapsed && (
            <div className="mb-2 rounded-xl bg-slate-950/70 px-3 py-2 border border-slate-800/80">
              <div className="truncate text-xs font-semibold text-white">
                {user.name}
              </div>
              <div className="truncate text-[11px] text-sky-400">
                {user.roles.map((r) => r.name).join(", ")}
              </div>
            </div>
          )}
          <button
            onClick={handleLogout}
            className="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-800 bg-slate-950/60 px-3 py-2 text-xs font-medium text-slate-300 hover:bg-slate-800 hover:text-white transition"
          >
            <svg className="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
              <polyline points="16 17 21 12 16 7" />
              <line x1="21" y1="12" x2="9" y2="12" />
            </svg>
            {!collapsed && <span>Sign Out</span>}
          </button>
        </div>
      </aside>

      {/* Main Content Area */}
      <div className="flex-1 flex flex-col min-w-0">
        {/* Top Command Bar */}
        <header className="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-800/80 bg-slate-950/85 px-6 backdrop-blur">
          <div className="flex items-center gap-3 min-w-0">
            <button
              onClick={() => setMobileOpen(true)}
              className="lg:hidden rounded-lg border border-slate-800 p-2 text-slate-300 hover:bg-slate-800"
            >
              <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <line x1="3" y1="6" x2="21" y2="6" />
                <line x1="3" y1="12" x2="21" y2="12" />
                <line x1="3" y1="18" x2="21" y2="18" />
              </svg>
            </button>
            <div className="truncate">
              {title && (
                <h1 className="truncate text-base font-bold text-white">
                  {title}
                </h1>
              )}
              {subtitle && (
                <p className="truncate text-xs text-slate-400">{subtitle}</p>
              )}
            </div>
          </div>

          <div className="flex items-center gap-3">
            <button
              onClick={() => setPaletteOpen(true)}
              className="hidden sm:flex items-center gap-2 rounded-xl border border-slate-800 bg-slate-900 px-3 py-1.5 text-xs text-slate-400 hover:border-slate-700 hover:text-slate-200 transition"
            >
              <svg className="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <circle cx="11" cy="11" r="8" />
                <path d="m21 21-4.3-4.3" />
              </svg>
              <span>Quick Jump</span>
              <kbd className="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-mono text-slate-300">
                Ctrl+K
              </kbd>
            </button>
            {actions}
          </div>
        </header>

        <main className="flex-1 mx-auto w-full max-w-7xl px-6 py-7 space-y-6">
          {children}
        </main>
      </div>

      {/* Ctrl+K Quick Jump Modal */}
      {paletteOpen && (
        <div
          onClick={() => setPaletteOpen(false)}
          className="fixed inset-0 z-50 flex items-start justify-center bg-black/70 pt-24 px-4 backdrop-blur-sm"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="w-full max-w-lg rounded-2xl border border-slate-700 bg-slate-900 shadow-2xl overflow-hidden"
          >
            <div className="border-b border-slate-800 p-3">
              <input
                autoFocus
                value={quickQuery}
                onChange={(e) => setQuickQuery(e.target.value)}
                placeholder="Jump to module (Fleet, Crewing, Rotation, Master Data)..."
                className="w-full bg-transparent px-2 py-1.5 text-sm text-white placeholder-slate-500 focus:outline-none"
              />
            </div>
            <div className="p-2 space-y-1">
              {quickLinks.map((item) => (
                <button
                  key={item.href}
                  onClick={() => {
                    setPaletteOpen(false);
                    setQuickQuery("");
                    router.push(item.href);
                  }}
                  className="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left text-sm text-slate-200 hover:bg-sky-500/15 hover:text-sky-300 transition"
                >
                  <span>{item.label}</span>
                  <span className="rounded bg-slate-800 px-2 py-0.5 text-[11px] font-mono text-slate-400">
                    {item.tag}
                  </span>
                </button>
              ))}
              {quickLinks.length === 0 && (
                <div className="p-4 text-center text-xs text-slate-500">
                  No matching module.
                </div>
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
