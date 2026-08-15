import type { DashboardProfile } from "../types/dashboard.types";

type DashboardHeaderProps = {
  profile?: DashboardProfile;
  onOpenSidebar: () => void;
  onNewForm: () => void;
};

export const DashboardHeader = ({ profile, onOpenSidebar, onNewForm }: DashboardHeaderProps) => (
  <header className="h-16 bg-white border-b border-[#64748b] flex items-center justify-between px-4 sm:px-6 sticky top-0 z-40">
    <div className="flex items-center gap-4 flex-1 min-w-0">
      <button
        onClick={onOpenSidebar}
        className="p-2 -ml-2 hover:bg-slate-50 rounded-xl text-slate-500 lg:hidden"
      >
        <span className="material-symbols-outlined text-2xl">menu</span>
      </button>
    </div>
    <div className="flex items-center gap-3 shrink-0">
      <button
        onClick={onNewForm}
        className="hidden sm:inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-[#1148ad] text-white text-sm font-black hover:bg-[#0033cc] transition-all shadow-lg shadow-blue-500/20 active:scale-95"
      >
        <span className="material-symbols-outlined text-xl">add_circle</span>
        New Form
      </button>
      <button className="p-1 rounded-xl hover:bg-slate-50 transition-all border border-[#64748b]" title={profile?.name || "Profile"}>
        <div className="size-9 rounded-lg bg-[#1148ad] flex items-center justify-center text-sm font-black text-white overflow-hidden relative">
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
            {profile?.name?.[0] || "U"}
          </span>
        </div>
      </button>
    </div>
  </header>
);
