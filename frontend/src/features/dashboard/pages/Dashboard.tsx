import React, { useState } from "react";
import { useNavigate } from "react-router-dom";
import { useQueryClient } from "@tanstack/react-query";
import { motion, AnimatePresence } from "framer-motion";
import { useAuthStore } from "../../auth/store/authStore";
import { useGetGlobalStats } from "../../form-editor/hooks/useFormApi";
import { FooterLink, MiniChart, StatCard, TableRow } from "../components/DashboardUI";
import { DashboardHeader } from "../components/DashboardHeader";
import { DashboardSidebar } from "../components/DashboardSidebar";
import { MyFormsView } from "../components/MyFormsView";
import { ProfileSettingsView } from "../components/ProfileSettingsView";
import { SubmissionsView } from "../components/SubmissionsView";
import { useDashboardTabs } from "../hooks/useDashboardTabs";

const Dashboard: React.FC = () => {
  const navigate = useNavigate();
  const queryClient = useQueryClient();
  const { activeTab, selectedFormId, setActiveTab } = useDashboardTabs();
  const { email, account, clearAlerts, setView } = useAuthStore();

  const [isSidebarOpen, setIsSidebarOpen] = useState(false);
  const profile = {
    email: account?.email || email,
    name: account?.name || (email ? email.split("@")[0] : "User"),
    phone_number: account?.phone_number || "",
    specialty: account?.specialty || account?.profile?.specialty || "",
    avatar: account?.avatar || null,
  };

  const { data: globalStats } = useGetGlobalStats();

  const csvValue = (value: any) => {
    const text = String(value ?? "");
    return `"${text.replace(/"/g, '""')}"`;
  };

  const downloadDashboardCSV = () => {
    if (!globalStats) return;

    const summaryRows = [
      ["Metric", "Value"],
      ["Total submissions", globalStats.total_responses || 0],
      ["Completion rate", `${globalStats.completion_rate || 0}%`],
      ["Active forms", globalStats.active_forms || 0],
      ["Published forms", globalStats.published_forms || 0],
      ["Draft forms", globalStats.draft_forms || 0],
      ["Total forms", globalStats.total_forms || 0],
    ];

    const submissionRows = [
      [],
      ["Recent submissions"],
      ["Submitter", "Email", "Form", "Status", "Date"],
      ...((globalStats.recent_submissions || []).map((response: any) => [
        response.account?.name || "Guest",
        response.account?.email || "",
        response.form?.title || "Unknown Form",
        response.status || "",
        response.created_at ? new Date(response.created_at).toLocaleString() : "",
      ])),
    ];

    const csvContent = [...summaryRows, ...submissionRows]
      .map((row) => row.map(csvValue).join(","))
      .join("\n");

    const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = `dashboard-export-${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
    URL.revokeObjectURL(url);
  };

  const handleLogout = () => {
    localStorage.removeItem("auth_token");
    clearAlerts();
    setView("login");
    navigate("/auth");
  };

  const stats = [
    { label: "Total Submissions", value: globalStats?.total_responses || "0", icon: "description", color: "blue", trend: "+12.5%", trendIcon: "trending_up" },
    { label: "Biometric Pass Rate", value: `${globalStats?.biometric_pass_rate || 0}%`, icon: "face", color: "blue", trend: "High", trendIcon: "verified" },
    { label: "Completion Rate", value: `${globalStats?.completion_rate || 0}%`, icon: "checklist_rtl", color: "emerald", trend: "+5.2%", trendIcon: "trending_up" },
    { label: "Active Forms", value: globalStats?.active_forms || "0", icon: "list_alt", color: "indigo", trend: "-2%", trendIcon: "trending_down" },
    { label: "Total Forms Created", value: globalStats?.total_forms || "0", icon: "folder", color: "amber", trend: "+18.1%", trendIcon: "trending_up" },
  ];

  const sidebar = (
    <DashboardSidebar
      activeTab={activeTab}
      selectedFormId={selectedFormId}
      email={email}
      profile={profile}
      onTabChange={setActiveTab}
      onLogout={handleLogout}
    />
  );

  return (
    <div className="flex h-screen bg-[#f8fbfe] font-['Inter'] text-slate-900 selection:bg-blue-100 overflow-hidden">
      <AnimatePresence>
        {isSidebarOpen && (
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={() => setIsSidebarOpen(false)}
            className="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-[60] lg:hidden"
          />
        )}
      </AnimatePresence>

      <aside className="hidden lg:flex w-[360px] flex-col shrink-0 bg-white border-r border-[#64748b] z-50 sticky top-0 h-screen overflow-hidden">
        {sidebar}
      </aside>

      <AnimatePresence>
        {isSidebarOpen && (
          <motion.aside
            initial={{ x: "-100%" }}
            animate={{ x: 0 }}
            exit={{ x: "-100%" }}
            transition={{ type: "spring", damping: 25, stiffness: 200 }}
            className="fixed inset-y-0 left-0 w-80 bg-white z-[70] shadow-2xl lg:hidden"
          >
            {sidebar}
          </motion.aside>
        )}
      </AnimatePresence>

      <div className="flex-1 flex flex-col min-w-0 h-screen min-h-0 overflow-hidden relative">
        <DashboardHeader
          profile={profile}
          onOpenSidebar={() => setIsSidebarOpen(true)}
          onNewForm={() => navigate("/forms/create")}
        />

        <main className="flex-1 min-h-0 overflow-y-auto overflow-x-hidden custom-scrollbar p-4 sm:p-6 space-y-4 max-w-[1600px] mx-auto w-full">
          {activeTab === "dashboard" && (
            <>
              <div className="grid gap-3 animate-in fade-in slide-in-from-top-4 duration-700">
                <div className="flex items-center gap-2">
                  <div className="flex items-center gap-2">
                  <button
                    onClick={() => queryClient.invalidateQueries({ queryKey: ["global-stats"] })}
                    className="size-10 flex items-center justify-center bg-white border border-[#64748b] rounded-lg text-slate-400 hover:text-[#1148ad] hover:bg-slate-50 transition-all shadow-sm active:scale-95"
                    title="Refresh Data"
                  >
                    <span className="material-symbols-outlined text-xl">refresh</span>
                  </button>
                  <button
                    onClick={downloadDashboardCSV}
                    disabled={!globalStats}
                    className="size-10 flex items-center justify-center bg-white border border-[#64748b] rounded-lg text-slate-400 hover:text-[#1148ad] hover:bg-slate-50 transition-all shadow-sm active:scale-95"
                    title="Export Data"
                  >
                    <span className="material-symbols-outlined text-xl">download</span>
                  </button>
                  </div>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-3">
                {stats.map((stat, i) => (
                  <StatCard key={i} {...stat} delay={i * 100} />
                ))}
              </div>

              <div className="grid grid-cols-1 xl:grid-cols-12 gap-4">
                <div className="xl:col-span-5 bg-white p-4 rounded-lg border border-[#64748b] shadow-sm flex flex-col min-h-[280px]">
                  <div className="flex items-center justify-between mb-4">
                    <div>
                      <h4 className="font-black text-lg text-slate-950 tracking-tight">Submission Trends</h4>
                      <p className="text-sm text-slate-400 font-semibold mt-1">Last 14 days activity</p>
                    </div>
                    <div className="size-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                      <span className="material-symbols-outlined">monitoring</span>
                    </div>
                  </div>
                  <div className="flex-1 flex items-end mb-4">
                    <MiniChart data={globalStats?.chart_data || []} />
                  </div>
                  <div className="space-y-3 pt-4 border-t border-[#94a3b8]">
                    <div className="flex justify-between items-center text-[11px] font-black uppercase tracking-widest text-slate-400">
                      <span>Completion Accuracy</span>
                      <span className="text-[#1148ad]">{globalStats?.completion_rate || 0}%</span>
                    </div>
                    <div className="h-1.5 bg-slate-50 rounded-full overflow-hidden">
                      <motion.div
                        initial={{ width: 0 }}
                        animate={{ width: `${globalStats?.completion_rate || 0}%` }}
                        className="h-full bg-[#1148ad]"
                      />
                    </div>
                  </div>
                </div>

                <div className="xl:col-span-7 bg-white rounded-lg border border-[#64748b] shadow-sm overflow-hidden flex flex-col min-h-[280px]">
                  <div className="p-4 border-b border-[#64748b] flex justify-between items-center bg-white">
                    <div>
                      <h4 className="font-black text-lg text-slate-950 tracking-tight">Recent Submissions</h4>
                      <p className="text-sm text-slate-400 font-semibold mt-1">Across all forms</p>
                    </div>
                    <button onClick={() => setActiveTab("my-forms")} className="inline-flex items-center gap-2 text-sm font-black text-slate-700 bg-white px-4 py-2 rounded-lg border border-[#64748b] shadow-sm hover:bg-slate-50 transition-all">
                      <span className="material-symbols-outlined text-lg">folder_open</span>
                      My Forms
                    </button>
                  </div>
                  <div className="overflow-x-auto flex-1">
                    <table className="w-full text-left min-w-[600px]">
                      <thead className="bg-slate-50/50 text-slate-400 uppercase text-[9px] font-black tracking-[0.2em]">
                        <tr>
                          <th className="px-4 py-3">Submitter</th>
                          <th className="px-4 py-3">Form</th>
                          <th className="px-4 py-3">Submitted</th>
                          <th className="px-4 py-3">Status</th>
                          <th className="px-4 py-3 text-right"></th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-50 leading-none">
                        {globalStats?.recent_submissions?.length ? globalStats.recent_submissions.map((res: any) => (
                          <TableRow
                            key={res.id}
                            initial={res.account?.name?.[0] || "?"}
                            name={res.account?.name || "Guest"}
                            form={res.form?.title || "Unknown Form"}
                            time={new Date(res.created_at).toLocaleDateString()}
                            color="blue"
                            pending={res.status !== "completed"}
                          />
                        )) : (
                          <tr>
                            <td colSpan={5} className="px-4 py-12 text-center text-slate-400 font-semibold text-lg">No submissions yet</td>
                          </tr>
                        )}
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </>
          )}

          {activeTab === "my-forms" && (
            <MyFormsView
              onEdit={(id) => navigate(`/editor/${id}`)}
              onStats={(id) => setActiveTab("submissions", id)}
            />
          )}

          {activeTab === "submissions" && (
            <SubmissionsView
              formId={selectedFormId}
              onEdit={(id) => navigate(`/editor/${id}`)}
              onBack={() => setActiveTab("my-forms", null)}
            />
          )}

          {activeTab === "settings" && (
            <ProfileSettingsView profile={profile} />
          )}
        </main>

        <footer className="mt-auto px-6 sm:px-10 py-5 bg-white border-t border-[#64748b] relative overflow-hidden shrink-0">
          <div className="max-w-[1600px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-5 text-[13px] font-bold text-slate-400">
            <div className="flex items-center gap-6">
              <p>� 2026 FormBuilder</p>
              <div className="flex items-center gap-2">
                <div className="size-2 rounded-full bg-emerald-500 animate-pulse"></div>
                <span className="text-emerald-600/70">All systems online</span>
              </div>
            </div>
            <div className="flex flex-wrap justify-center gap-x-8 gap-y-3">
              <FooterLink label="Security" />
              <FooterLink label="Privacy" />
              <FooterLink label="Terms" />
              <FooterLink label="API Docs" />
            </div>
          </div>
        </footer>
      </div>

      <style>{`
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        @keyframes fade-in { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-in { animation: fade-in 0.6s ease-out forwards; }
      `}</style>
    </div>
  );
};

export default Dashboard;
