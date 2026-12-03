"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { logout, UserProfile } from "@/lib/api";

export function AppHeader({ user }: { user: UserProfile | null }) {
  const pathname = usePathname();
  const router = useRouter();

  async function handleLogout() {
    await logout();
    router.replace("/login");
  }

  const navItems = [
    { href: "/", label: "Master Data", active: pathname === "/" },
    {
      href: "/crewing",
      label: "Crewing & STCW",
      active: pathname.startsWith("/crewing"),
    },
    {
      href: "/fleet",
      label: "Fleet & MSMC",
      active: pathname.startsWith("/fleet"),
    },
    {
      href: "/rotation",
      label: "Rotation & SEA",
      active: pathname.startsWith("/rotation"),
    },
  ];

  return (
    <header className="border-b border-slate-800 bg-slate-900/80 backdrop-blur">
      <div className="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
        <div className="flex items-center gap-6">
          <Link href="/" className="flex items-center gap-3">
            <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-600 font-bold text-white">
              OG
            </span>
            <div>
              <div className="text-base font-bold text-white leading-tight">
                OceanGo ERP
              </div>
              <div className="text-xs text-slate-400">
                Maritime Fleet &amp; Crew
              </div>
            </div>
          </Link>

          <nav className="flex items-center gap-2">
            {navItems.map((item) => (
              <Link
                key={item.href}
                href={item.href}
                className={`rounded-lg px-3 py-1.5 text-sm font-medium transition ${
                  item.active
                    ? "bg-sky-600 text-white"
                    : "text-slate-300 hover:bg-slate-800 hover:text-white"
                }`}
              >
                {item.label}
              </Link>
            ))}
          </nav>
        </div>

        <div className="flex items-center gap-4">
          {user && (
            <div className="hidden sm:block text-right">
              <div className="text-sm font-medium text-white">{user.name}</div>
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
  );
}
