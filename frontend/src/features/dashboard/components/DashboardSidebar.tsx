import { SidebarLink } from "./DashboardUI";
import type { DashboardProfile, DashboardTab } from "../types/dashboard.types";

type DashboardSidebarProps = {
  activeTab: DashboardTab;
  selectedFormId: number | null;
  email: string;
  profile?: DashboardProfile;
  onTabChange: (tab: DashboardTab, formId?: number | null) => void;
  onLogout: () => void;
};

export const DashboardSidebar = ({
  activeTab,
  selectedFormId,
  email,
  profile,
  onTabChange,
  onLogout,
}: DashboardSidebarProps) => (
  <div className="h-full flex flex-col">
    <div className="h-24 px-6 flex items-center border-b border-[#64748b]">
      <img src="/logo.png" alt="FormBuilder" className="h-14 w-auto object-contain" />
    </div>

    <nav className="flex-1 px-4 space-y-2 mt-6 overflow-y-auto custom-scrollbar">
      <div className="px-3 text-[11px] font-black text-slate-400 uppercase tracking-[0.16em] mb-3">Workspace</div>
      <SidebarLink icon="dashboard" label="Dashboard" active={activeTab === "dashboard"} onClick={() => onTabChange("dashboard", null)} />
      <SidebarLink icon="description" label="My Forms" active={activeTab === "my-forms"} onClick={() => onTabChange("my-forms", null)} />
      {(selectedFormId || activeTab === "submissions") && (
        <SidebarLink icon="group" label="Submissions" active={activeTab === "submissions"} onClick={() => onTabChange("submissions")} />
      )}
      <SidebarLink icon="person" label="Profile" active={activeTab === "settings"} onClick={() => onTabChange("settings", null)} />
    </nav>

    <div className="p-4 mt-auto border-t border-[#64748b]">
      <div className="bg-white rounded-xl p-4 border border-[#64748b]">
        <div className="flex items-center gap-3 mb-3">
          <div className="size-12 rounded-xl bg-[#1148ad] flex items-center justify-center text-sm font-black text-white overflow-hidden relative">
            {profile?.avatar ? (
              <img
                src={profile.avatar}
                alt="Avatar"
                className="w-full h-full object-cover"
                onError={(event) => {
                  (event.target as HTMLImageElement).style.display = "none";
                  const fallback = (event.target as HTMLImageElement).nextElementSibling as HTMLElement;
                  if (fallback) fallback.style.display = "flex";
                }}
              />
            ) : null}
            <span className={`${profile?.avatar ? "hidden" : "flex"} items-center justify-center w-full h-full`}>
              {profile?.name?.[0] || email?.[0] || "U"}
            </span>
          </div>
          <div className="overflow-hidden min-w-0">
            <p className="text-sm font-black truncate text-slate-950">{profile?.name || "User Account"}</p>
            <p className="text-[12px] text-slate-400 truncate font-semibold">{email}</p>
          </div>
        </div>
        <button
          onClick={onLogout}
          className="w-full py-3 hover:bg-slate-100 rounded-lg text-xs font-black transition-all bg-slate-50 text-slate-700 flex items-center justify-center gap-2"
        >
          <span className="material-symbols-outlined text-sm">logout</span>
          Exit Dashboard
        </button>
      </div>
    </div>
  </div>
);
