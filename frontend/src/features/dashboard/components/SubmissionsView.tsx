import { useState, useEffect } from "react";

import { useQueryClient } from "@tanstack/react-query";
import { useGetForm, useGetFormResponses } from "../../form-editor/hooks/useFormApi";
import { QRCodeCanvas } from "qrcode.react";
import { ResponseDetailsView } from "./ResponseDetailsView";
import { AnimatePresence, motion } from "framer-motion";

export const SubmissionsView = ({ formId, onEdit, onBack }: { formId: number | null; onEdit: (id: any) => void; onBack: () => void }) => {
  const queryClient = useQueryClient();
  const { data: form, isLoading: isLoadingForm } = useGetForm(formId || 0);
  const { data: responses, isLoading: isLoadingResponses, refetch: refetchResponses } = useGetFormResponses(formId || 0);
  const [selectedResponseId, setSelectedResponseId] = useState<number | null>(null);
  const [viewingResponseId, setViewingResponseId] = useState<number | null>(null);
  const [showQR, setShowQR] = useState(false);
  const [selectedVersion, setSelectedVersion] = useState<any>(null);

  const [logSearch, setLogSearch] = useState("");
  const [logStatusFilter, setLogStatusFilter] = useState("");
  const [logSortBy, setLogSortBy] = useState("latest");
  const [logPage, setLogPage] = useState(1);
  const [toast, setToast] = useState<{ message: string; visible: boolean }>({ message: "", visible: false });

  const triggerToast = (message: string) => {
    setToast({ message, visible: true });
    setTimeout(() => setToast(prev => ({ ...prev, visible: false })), 3000);
  };

  useEffect(() => {
    setLogPage(1);
  }, [logSearch, logStatusFilter, logSortBy, selectedVersion]);

  const selectedResponse = responses?.find((r: any) => r.id === selectedResponseId) || responses?.[0];
  const latestShareLink = form?.versions?.[form.versions.length - 1]?.share_link;
  const publicUrl = `${import.meta.env.VITE_FRONTEND_URL || window.location.origin}/f/${latestShareLink || ""}`;
  const apiBaseUrl = `http://${window.location.hostname}:8000/api`;
  const firstStepId = form?.steps?.[0]?.id || "{step_id}";
  const biometricFormTypes = ["require_biometrics_and_signup", "require_biometrics"];
  const formTypeSlug = form?.type?.slug || "";
  const requiresBiometricFlow = biometricFormTypes.includes(formTypeSlug);

  const handleRefresh = async () => {
    await Promise.all([
      queryClient.invalidateQueries({ queryKey: ['form', formId] }),
      refetchResponses()
    ]);
  };

  const copyToClipboard = (text: string) => {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(() => {
        triggerToast("Copied to clipboard!");
      }).catch(() => {
        fallbackCopy(text);
      });
    } else {
      fallbackCopy(text);
    }
  };

  const fallbackCopy = (text: string) => {
    const textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.position = "fixed";
    textArea.style.left = "-9999px";
    textArea.style.top = "0";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
      document.execCommand('copy');
      triggerToast("Copied to clipboard!");
    } catch (err) {
      console.error('Fallback copy failed', err);
    }
    document.body.removeChild(textArea);
  };

  const downloadQR = () => {
    const canvas = document.getElementById("modal-qr") as HTMLCanvasElement;
    if (canvas) {
      const url = canvas.toDataURL("image/png");
      const link = document.createElement("a");
      link.href = url;
      link.download = `${form?.title || 'form'}-qr.png`;
      link.click();
    }
  };

  const sortedVersions = [...(form?.versions || [])].sort((a: any, b: any) => new Date(a.created_at).getTime() - new Date(b.created_at).getTime());
  const defaultVersion = sortedVersions.length > 0 ? sortedVersions[sortedVersions.length - 1] : { id: 'default', version: '1.0.0', created_at: new Date(0).toISOString() };

  useEffect(() => {
    if (sortedVersions.length > 0 && !selectedVersion) {
      setSelectedVersion(sortedVersions[sortedVersions.length - 1]);
    }
  }, [form?.versions]);
  
  if (isLoadingForm || isLoadingResponses) {
    return (
      <div className="flex flex-col items-center justify-center min-h-[400px] gap-4">
        <div className="size-10 border-4 border-[#64748b] border-t-[#1148ad] rounded-full animate-spin"></div>
        <p className="text-xs font-black text-slate-400 uppercase tracking-widest">Aggregating Statistics...</p>
      </div>
    );
  }

  const currentVersion = selectedVersion || defaultVersion;

  const getResponsesForVersion = (version: any) => {
    if (!responses) return [];

    return responses.filter((response: any) =>
      String(response.form_version_id || response.version?.id || '') === String(version.id)
    );
  };

  const versionResponses = getResponsesForVersion(currentVersion);

  if (viewingResponseId) {
    const response = responses?.find((r: any) => r.id === viewingResponseId);
    return <ResponseDetailsView response={response} onBack={() => setViewingResponseId(null)} />;
  }

  const totalSubmissions = responses?.length || 0;
  const completedResponses = responses?.filter((r: any) => r.status === 'completed') || [];
  const successRate = totalSubmissions > 0 ? ((completedResponses.length / totalSubmissions) * 100).toFixed(1) : "0";
  const latestVersion = form?.versions?.[form.versions.length - 1]?.version || "1.0.0";

  let avgTime = "N/A";
  const validTimeResponses = completedResponses.filter((r: any) => r.started_at && r.submitted_at);
  if (validTimeResponses.length > 0) {
    const totalMs = validTimeResponses.reduce((acc: number, r: any) => {
      return acc + (new Date(r.submitted_at).getTime() - new Date(r.started_at).getTime());
    }, 0);
    const avgMs = totalMs / validTimeResponses.length;
    avgTime = avgMs < 1000 ? `${Math.round(avgMs)}ms` : `${(avgMs / 1000).toFixed(1)}s`;
  }

  const globalStats = [
    { label: "Total Submissions", value: totalSubmissions, trend: null, icon: "analytics", color: "blue" },
    { label: "Success Rate", value: `${successRate}%`, trend: null, icon: "check_circle", color: "emerald" },
    { label: "Active Version", value: latestVersion, sub: form?.status === 'published' ? "Production" : "Draft", icon: "history", color: "amber" },
    { label: "Avg Completion", value: avgTime, trend: null, icon: "bolt", color: "blue" },
  ];

  const vTotalSubmissions = versionResponses.length;
  const vCompletedResponses = versionResponses.filter((r: any) => r.status === 'completed');
  const vSuccessRate = vTotalSubmissions > 0 ? ((vCompletedResponses.length / vTotalSubmissions) * 100).toFixed(1) : "0";

  let vAvgTime = "N/A";
  const vValidTimeResponses = vCompletedResponses.filter((r: any) => r.started_at && r.submitted_at);
  if (vValidTimeResponses.length > 0) {
    const totalMs = vValidTimeResponses.reduce((acc: number, r: any) => {
      return acc + (new Date(r.submitted_at).getTime() - new Date(r.started_at).getTime());
    }, 0);
    const avgMs = totalMs / vValidTimeResponses.length;
    vAvgTime = avgMs < 1000 ? `${Math.round(avgMs)}ms` : `${(avgMs / 1000).toFixed(1)}s`;
  }

  const versionStats = [
    { label: `v${currentVersion.version} Submissions`, value: vTotalSubmissions, icon: "analytics", color: "indigo" },
    { label: `v${currentVersion.version} Success Rate`, value: `${vSuccessRate}%`, icon: "check_circle", color: "emerald" },
    { label: `v${currentVersion.version} Avg Time`, value: vAvgTime, icon: "bolt", color: "indigo" },
  ];

  const hasBiometricVerification = (response: any) => Boolean(response?.biometric_verified_at);

  let filteredLogs = versionResponses.filter((r: any) => {
    const searchStr = logSearch.toLowerCase();
    const fullId = `#fb-${r.id}-x`;
    const searchMatch = r.id.toString().includes(searchStr) || 
                        fullId.includes(searchStr) ||
                        (r.account?.name || "").toLowerCase().includes(searchStr) || 
                        (r.account?.email || "").toLowerCase().includes(searchStr);
    
    let statusMatch = true;
    if (logStatusFilter === 'completed') {
      statusMatch = r.status === 'completed';
    } else if (logStatusFilter === 'pending') {
      statusMatch = r.status !== 'completed';
    }
    
    return searchMatch && statusMatch;
  });

  filteredLogs.sort((a: any, b: any) => {
    const timeA = new Date(a.created_at || a.submitted_at).getTime();
    const timeB = new Date(b.created_at || b.submitted_at).getTime();
    return logSortBy === "latest" ? timeB - timeA : timeA - timeB;
  });

  const logsPerPage = 10;
  const totalLogPages = Math.ceil(filteredLogs.length / logsPerPage) || 1;
  const paginatedLogs = filteredLogs.slice((logPage - 1) * logsPerPage, logPage * logsPerPage);

  const downloadCSV = () => {
    if (!filteredLogs || filteredLogs.length === 0) {
      alert("No responses to export.");
      return;
    }
    
    const allFieldKeys = new Set<string>();
    filteredLogs.forEach((r: any) => {
      r.answers?.forEach((a: any) => {
        allFieldKeys.add(a.field?.label || `Field ${a.field_id}`);
      });
    });

    const headers = ["Submission ID", "User Name", "User Email", "Status", "Date", ...Array.from(allFieldKeys)];
    
    const rows = filteredLogs.map((r: any) => {
      const rowData = [
        `FB-${r.id}-X`,
        r.account?.name || "Anonymous",
        r.account?.email || "N/A",
        r.status,
        new Date(r.created_at || r.submitted_at).toLocaleString()
      ];
      
      const answerMap = new Map();
      r.answers?.forEach((a: any) => {
        answerMap.set(a.field?.label || `Field ${a.field_id}`, a.value);
      });

      Array.from(allFieldKeys).forEach(key => {
        let val = answerMap.get(key) || "";
        if (typeof val === 'object') val = JSON.stringify(val);
        rowData.push(`"${String(val).replace(/"/g, '""')}"`);
      });

      return rowData.join(",");
    });

    const csvContent = "data:text/csv;charset=utf-8," + [headers.join(","), ...rows].join("\n");
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", `${form?.title || 'form'}-v${currentVersion.version}-responses.csv`);
    document.body.appendChild(link);
    link.click();
    link.remove();
  };

  return (
    <div className="space-y-4 animate-in fade-in slide-in-from-bottom-4 duration-700">
      {/* Header Area */}
      <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div className="flex items-center gap-4">
          <button 
            onClick={onBack}
            className="size-10 flex items-center justify-center bg-white border border-[#64748b] rounded-lg hover:bg-slate-50 transition-all shadow-sm active:scale-95"
          >
            <span className="material-symbols-outlined text-slate-400">arrow_back</span>
          </button>
          <div>
            <div className="flex items-center gap-3">
              <h2 className="text-2xl font-black text-slate-900 tracking-tight">{form?.title}</h2>
              <span className={`px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-widest border ${
                form?.status === 'published' ? 'bg-emerald-50 text-emerald-600 border-[#64748b]' : 'bg-amber-50 text-amber-600 border-[#64748b]'
              }`}>
                {form?.status === 'published' ? 'Active Production' : 'Development Mode'}
              </span>
            </div>
            <p className="text-slate-400 text-sm font-medium mt-1">Form Analytics and Response Monitoring</p>
          </div>
        </div>

        <div className="flex items-center gap-3 w-full sm:w-auto">
          <button 
            onClick={() => onEdit(form?.id)}
            className="flex items-center gap-2 px-3 py-1.5 bg-[#1148ad] text-white rounded-lg text-sm font-black hover:bg-[#0033cc] transition-all shadow-lg shadow-blue-500/20 active:scale-95"
          >
            <span className="material-symbols-outlined text-lg">add_box</span>
            Add New Version
          </button>
          <button 
            onClick={handleRefresh}
            className="flex items-center gap-2 px-3 py-1.5 bg-white border border-[#64748b] text-slate-600 rounded-lg text-sm font-black hover:bg-slate-50 transition-all shadow-sm active:scale-95"
          >
            <span className="material-symbols-outlined text-lg">refresh</span>
            Sync Data
          </button>
        </div>
      </div>

      {form?.status === 'published' ? (
        <div className="bg-[#f8faff] p-4 rounded-lg border border-[#64748b] relative overflow-hidden group">
           <AnimatePresence>
            {toast.visible && (
              <motion.div 
                initial={{ opacity: 0, y: -20, scale: 0.9 }}
                animate={{ opacity: 1, y: 0, scale: 1 }}
                exit={{ opacity: 0, y: -20, scale: 0.9 }}
                className="fixed top-4 left-1/2 -translate-x-1/2 z-[9999] px-5 py-3 bg-slate-900/90 backdrop-blur-xl text-white rounded-lg shadow-2xl flex items-center gap-3 border border-[#64748b]/20"
              >
                <div className="size-6 bg-emerald-500 rounded-full flex items-center justify-center">
                  <span className="material-symbols-outlined text-xs">check</span>
                </div>
                <span className="text-sm font-black tracking-tight">{toast.message}</span>
              </motion.div>
            )}
           </AnimatePresence>
           <div className="absolute top-0 right-0 p-4 opacity-[0.03] group-hover:opacity-[0.06] transition-all">
              <span className="material-symbols-outlined text-[10rem] rotate-12">share</span>
           </div>
           <div className="flex flex-col lg:flex-row items-center gap-4 relative z-10">
              <div className="size-16 bg-white rounded-lg shadow-sm flex items-center justify-center border border-[#64748b] shrink-0 p-3">
                 {latestShareLink && <QRCodeCanvas value={publicUrl} size={56} />}
              </div>
              <div className="flex-1 text-center lg:text-left">
                <h4 className="text-lg font-black text-slate-900">Your form is live!</h4>
                <p className="text-slate-500 font-medium text-sm mt-1">Share this link to start collecting responses and generating insights.</p>
              </div>
              <div className="flex items-center gap-4 w-full lg:w-auto">
                <div className="flex-1 lg:w-96 bg-white border border-[#64748b] rounded-lg p-2.5 flex items-center justify-between gap-4 shadow-inner">
                  <span className="text-xs font-bold text-slate-400 truncate pl-3">{publicUrl}</span>
                  <div className="flex items-center gap-1">
                    <button 
                      onClick={() => copyToClipboard(publicUrl)}
                      className="p-2 text-slate-400 hover:text-[#1148ad] transition-all"
                    >
                      <span className="material-symbols-outlined text-lg">content_copy</span>
                    </button>
                    <a 
                      href={publicUrl} 
                      target="_blank" 
                      rel="noopener noreferrer"
                      className="p-2 text-slate-400 hover:text-[#1148ad] transition-all"
                    >
                      <span className="material-symbols-outlined text-lg">open_in_new</span>
                    </a>
                  </div>
                </div>
                <button 
                  onClick={() => setShowQR(true)}
                  className="px-3 py-2 border border-[#64748b] rounded-lg text-sm font-black text-slate-900 hover:bg-slate-50 transition-all flex items-center justify-center gap-2"
                >
                  <span className="material-symbols-outlined text-lg">qr_code</span>
                  Show QR
                </button>
              </div>
           </div>
        </div>
      ) : (
        <div className="bg-slate-50/50 p-4 rounded-lg border border-dashed border-[#64748b] flex flex-col items-center justify-center text-center space-y-3">
           <div className="size-10 rounded-lg bg-amber-50 flex items-center justify-center text-amber-600 ring-1 ring-amber-100 mb-2">
              <span className="material-symbols-outlined text-2xl">visibility_off</span>
           </div>
           <h4 className="text-sm font-black text-slate-900 uppercase tracking-widest">Share Link Disabled</h4>
           <p className="text-slate-400 text-xs font-bold max-w-sm">
             This form is currently in <span className="text-amber-600">Draft</span> mode. Publish the form to generate a public share link and QR code.
           </p>
        </div>
      )}

      {/* Global Stats Grid */}
      <div>
        <div className="mb-3">
          <h3 className="text-lg font-black text-slate-900 tracking-tight">Global Form Statistics</h3>
          <p className="text-xs font-bold text-slate-400 uppercase tracking-widest">All-time data across all versions</p>
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          {globalStats.map((stat, i) => (
            <div key={i} className="bg-white p-4 rounded-lg border border-[#94a3b8] shadow-sm group hover:shadow-md transition-all">
              <div className="flex justify-between items-start mb-3">
                <div className={`p-2 bg-${stat.color}-50 rounded-lg text-${stat.color}-600`}>
                  <span className="material-symbols-outlined text-lg">{stat.icon}</span>
                </div>
              </div>
              <p className="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">{stat.label}</p>
              <div className="flex items-baseline gap-2">
                <h3 className="text-2xl font-black text-slate-900 tracking-tight">{stat.value}</h3>
                {stat.sub && <span className="text-[10px] font-bold text-slate-400">{stat.sub}</span>}
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* Version Stats Grid */}
      <div className="pt-1">
        <div className="mb-3 flex items-center gap-3">
          <h3 className="text-lg font-black text-[#1148ad] tracking-tight">Version v{currentVersion.version} Statistics</h3>
          <span className="px-2 py-0.5 rounded-md bg-blue-50 text-[#1148ad] text-[9px] font-black uppercase tracking-widest">Selected View</span>
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
          {versionStats.map((stat, i) => (
            <div key={`v-${i}`} className="bg-gradient-to-br from-[#f8fbfe] to-white p-4 rounded-lg border border-[#64748b] shadow-sm">
              <div className="flex items-center gap-3 mb-3">
                <div className={`p-2 bg-${stat.color}-50 rounded-lg text-${stat.color}-600`}>
                  <span className="material-symbols-outlined text-lg">{stat.icon}</span>
                </div>
                <p className="text-[10px] font-black uppercase tracking-widest text-slate-500">{stat.label}</p>
              </div>
              <h3 className="text-2xl font-black text-[#1148ad] tracking-tight">{stat.value}</h3>
            </div>
          ))}
        </div>
        <div className="mt-3 flex flex-wrap gap-2">
          {form?.versions?.length ? form.versions.map((v: any, idx: number) => {
            const isSelected = currentVersion?.id === v.id;
            const isLatest = idx === (form.versions?.length ?? 0) - 1;

            return (
              <button
                key={v.id}
                type="button"
                onClick={() => setSelectedVersion(v)}
                className={`px-3 py-1.5 rounded-full border text-xs font-black transition-all ${
                  isSelected
                    ? "bg-[#1148ad] text-white border-[#1148ad] shadow-md shadow-blue-500/20"
                    : "bg-white text-slate-600 border-[#64748b] hover:bg-slate-50"
                }`}
              >
                v{v.version}{isLatest ? " (Latest)" : ""}
              </button>
            );
          }) : (
            <button
              type="button"
              onClick={() => setSelectedVersion(defaultVersion)}
              className="px-3 py-1.5 rounded-full border border-[#1148ad] bg-[#1148ad] text-white text-xs font-black shadow-md shadow-blue-500/20"
            >
              v1.0.0 (Latest)
            </button>
          )}
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 pb-6">
        {/* Main Table Column */}
        <div className="lg:col-span-8 space-y-6">
          <div className="bg-white rounded-lg border border-[#94a3b8] shadow-sm overflow-hidden flex flex-col min-h-[420px]">
            <div className="p-4 border-b border-[#94a3b8] flex justify-between items-center bg-slate-50/10 flex-wrap gap-4">
              <h4 className="font-black text-lg text-slate-900 tracking-tight">Submissions Log</h4>
              <div className="flex gap-3 items-center flex-wrap">
                 <div className="relative">
                   <span className="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
                   <input 
                     type="text"
                     placeholder="Search ID or Name..."
                     value={logSearch}
                     onChange={(e) => setLogSearch(e.target.value)}
                     className="pl-9 pr-3 py-2 bg-white border border-[#64748b] rounded-lg text-xs font-bold focus:outline-none focus:ring-2 focus:ring-blue-100 shadow-sm"
                   />
                 </div>
                 <select 
                   value={logStatusFilter} 
                   onChange={(e) => setLogStatusFilter(e.target.value)}
                   className="px-3 py-2 bg-white border border-[#64748b] rounded-lg text-xs font-bold text-slate-600 focus:outline-none shadow-sm cursor-pointer"
                 >
                   <option value="">All Statuses</option>
                   <option value="completed">Success</option>
                   <option value="pending">Pending</option>
                 </select>
                 <select 
                   value={logSortBy} 
                   onChange={(e) => setLogSortBy(e.target.value)}
                   className="px-3 py-2 bg-white border border-[#64748b] rounded-lg text-xs font-bold text-slate-600 focus:outline-none shadow-sm cursor-pointer"
                 >
                   <option value="latest">Latest First</option>
                   <option value="oldest">Oldest First</option>
                 </select>
                 
                 <div className="relative group/export inline-block">
                   <button className="p-2 bg-white border border-[#64748b] hover:bg-slate-50 rounded-lg text-slate-500 transition-all shadow-sm flex items-center">
                     <span className="material-symbols-outlined text-base">more_vert</span>
                   </button>
                   <div className="absolute right-0 top-full mt-2 w-48 bg-white border border-[#94a3b8] shadow-xl rounded-lg py-2 z-[100] hidden group-hover/export:block ring-1 ring-black/5">
                     <button onClick={downloadCSV} className="w-full px-3 py-1.5 text-left text-xs font-black text-slate-600 hover:bg-slate-50 hover:text-emerald-600 flex items-center gap-3 transition-colors">
                       <span className="material-symbols-outlined text-base">table_view</span> Export CSV
                     </button>
                     <button onClick={() => window.print()} className="w-full px-3 py-1.5 text-left text-xs font-black text-slate-600 hover:bg-slate-50 hover:text-rose-600 flex items-center gap-3 transition-colors">
                       <span className="material-symbols-outlined text-base">picture_as_pdf</span> Print to PDF
                     </button>
                   </div>
                 </div>
              </div>
            </div>
            <div className="overflow-x-auto">
              <table className="w-full text-left min-w-[700px]">
                <thead className="bg-slate-50/50 text-slate-400 uppercase text-[9px] font-black tracking-[0.2em]">
                  <tr>
                    <th className="px-3 py-2">Submission ID</th>
                    <th className="px-3 py-2">Submitter</th>
                    <th className="px-3 py-2">Date/Time</th>
                    <th className="px-3 py-2">Status</th>
                    <th className="px-3 py-2">Verification</th>
                    <th className="px-3 py-2 text-right">Actions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-50">
                  {paginatedLogs.map((res: any) => (
                    <tr
                      key={res.id}
                      onClick={() => setSelectedResponseId(res.id)}
                      className={`group hover:bg-blue-50/30 transition-all cursor-pointer ${selectedResponseId === res.id ? 'bg-blue-50/50' : ''}`}
                    >
                      <td className="px-3 py-2" onClick={(e) => { e.stopPropagation(); setViewingResponseId(res.id); }}>
                        <span className="text-sm font-black text-[#1148ad] tracking-tight hover:underline">#FB-{res.id}-X</span>
                      </td>
                      <td className="px-3 py-2" onClick={(e) => { e.stopPropagation(); setViewingResponseId(res.id); }}>
                        <div className="flex items-center gap-3">
                          <div className="size-8 rounded-full bg-slate-100 flex items-center justify-center text-[10px] font-black text-slate-400">
                             {res.account?.name?.[0] || "?"}
                          </div>
                          <span className="text-sm font-bold text-slate-600 truncate max-w-[150px] group-hover:text-[#1148ad]">
                            {res.account?.name || res.account?.email || "anonymous_user"}
                          </span>
                        </div>
                      </td>
                      <td className="px-3 py-2">
                        <span className="text-xs font-bold text-slate-500 whitespace-nowrap">
                          {new Date(res.submitted_at || res.created_at).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })}
                        </span>
                      </td>
                      <td className="px-3 py-2">
                        <div className="flex flex-col gap-1">
                          <span className={`w-fit px-2 py-0.5 rounded-lg text-[9px] font-black uppercase tracking-widest ${
                            res.status === 'completed' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600'
                          }`}>
                            {res.status === 'completed' ? 'SUCCESS' : 'PENDING'}
                          </span>
                        </div>
                      </td>
                      <td className="px-3 py-2">
                        <div className="flex flex-col gap-1">
                          <span className={`w-fit inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[9px] font-black uppercase tracking-widest ${
                            hasBiometricVerification(res)
                              ? 'bg-blue-50 text-[#1148ad]'
                              : 'bg-slate-100 text-slate-500'
                          }`}>
                            <span className="material-symbols-outlined text-[12px]">
                              {hasBiometricVerification(res) ? 'verified_user' : 'block'}
                            </span>
                            {hasBiometricVerification(res) ? 'Biometric' : 'Not biometric'}
                          </span>
                        </div>
                      </td>
                      <td className="px-3 py-2 text-right">
                        <div className="relative group/menu inline-block">
                          <button 
                            onClick={(e) => { e.stopPropagation(); }}
                            className="p-2 text-slate-300 hover:text-[#1148ad] transition-all focus:outline-none"
                          >
                            <span className="material-symbols-outlined">more_vert</span>
                          </button>
                          <div className="absolute right-0 top-full mt-2 w-56 bg-white border border-[#94a3b8] shadow-2xl rounded-lg py-3 z-[100] invisible group-hover/menu:visible opacity-0 group-hover/menu:opacity-100 transition-all transform scale-95 group-hover/menu:scale-100 origin-top-right ring-1 ring-black/5">
                             <button 
                                onClick={(e) => { 
                                  e.stopPropagation(); 
                                  setViewingResponseId(res.id); 
                                }}
                                className="w-full px-5 py-3 text-left text-xs font-black text-slate-600 hover:bg-slate-50 hover:text-[#1148ad] flex items-center gap-4 transition-colors"
                             >
                                <span className="material-symbols-outlined text-lg opacity-50">visibility</span>
                                See response details
                             </button>
                             <div className="mx-3 my-2 h-px bg-slate-50"></div>
                             <button className="w-full px-5 py-3 text-left text-xs font-black text-slate-400 hover:bg-rose-50 hover:text-rose-600 flex items-center gap-4 transition-colors">
                                <span className="material-symbols-outlined text-lg opacity-50">delete</span>
                                Delete Response
                             </button>
                          </div>
                        </div>
                      </td>
                    </tr>
                  ))}
                  {paginatedLogs.length === 0 && (
                     <tr>
                        <td colSpan={6} className="px-5 py-20 text-center text-slate-400 font-bold italic">No submissions match your filters.</td>
                     </tr>
                  )}
                </tbody>
              </table>
            </div>

            {/* Pagination Controls */}
            {totalLogPages > 1 && (
              <div className="px-3 py-2 border-t border-[#94a3b8] flex items-center justify-between bg-slate-50/30">
                <div className="text-xs font-bold text-slate-400 uppercase tracking-widest">
                  Page {logPage} of {totalLogPages}
                </div>
                <div className="flex gap-2">
                  <button 
                    onClick={() => setLogPage(p => Math.max(1, p - 1))}
                    disabled={logPage === 1}
                    className="px-3 py-1.5 bg-white border border-[#64748b] rounded-lg text-xs font-black text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-sm flex items-center gap-1"
                  >
                    <span className="material-symbols-outlined text-sm">chevron_left</span> Prev
                  </button>
                  <button 
                    onClick={() => setLogPage(p => Math.min(totalLogPages, p + 1))}
                    disabled={logPage === totalLogPages}
                    className="px-3 py-1.5 bg-white border border-[#64748b] rounded-lg text-xs font-black text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-sm flex items-center gap-1"
                  >
                    Next <span className="material-symbols-outlined text-sm">chevron_right</span>
                  </button>
                </div>
              </div>
            )}
          </div>
        </div>

        {/* Right Sidebar Column */}
        <div className="lg:col-span-4 space-y-6">
          {/* API Endpoints Card */}
          <div className="bg-white p-4 rounded-lg border border-[#94a3b8] shadow-sm max-h-[420px] flex flex-col">
            <div className="flex items-center gap-2 mb-3">
              <span className="material-symbols-outlined text-[#1148ad] text-lg">terminal</span>
              <h5 className="text-[11px] font-black text-slate-900 uppercase tracking-widest">API Endpoints</h5>
            </div>
            <div className="space-y-3 overflow-y-auto pr-1 custom-scrollbar">
              <div>
                <p className="mb-1 text-[10px] font-black uppercase tracking-widest text-slate-400">1. Schema Endpoint</p>
                <div className="bg-slate-900 rounded-lg p-4 relative group">
                  <button
                    onClick={() => copyToClipboard(`${apiBaseUrl}/forms/${latestShareLink || ""}`)}
                    className="absolute right-4 top-4 p-2 text-slate-500 hover:text-white transition-all opacity-0 group-hover:opacity-100"
                    title="Copy schema endpoint"
                  >
                    <span className="material-symbols-outlined text-sm">content_copy</span>
                  </button>
                  <code className="text-[10px] text-emerald-400 font-mono break-all leading-relaxed">
                    GET {apiBaseUrl}/forms/{latestShareLink || "{share_link}"}
                  </code>
                </div>
              </div>

              {requiresBiometricFlow && (
                <>
                  <div>
                    <p className="mb-1 text-[10px] font-black uppercase tracking-widest text-slate-400">2. Biometric Link Endpoint</p>
                    <div className="bg-slate-900 rounded-lg p-4 relative group">
                      <button
                        onClick={() => copyToClipboard(`${apiBaseUrl}/forms/${form?.id}/biometric-link`)}
                        className="absolute right-4 top-4 p-2 text-slate-500 hover:text-white transition-all opacity-0 group-hover:opacity-100"
                        title="Copy biometric link endpoint"
                      >
                        <span className="material-symbols-outlined text-sm">content_copy</span>
                      </button>
                      <code className="text-[10px] text-fuchsia-400 font-mono break-all leading-relaxed">
                        POST {apiBaseUrl}/forms/{form?.id}/biometric-link
                      </code>
                    </div>
                  </div>

                  <div>
                    <p className="mb-1 text-[10px] font-black uppercase tracking-widest text-slate-400">3. Biometric Verify Endpoint</p>
                    <div className="bg-slate-900 rounded-lg p-4 relative group">
                      <button
                        onClick={() => copyToClipboard(`${apiBaseUrl}/forms/${form?.id}/biometrics/verify`)}
                        className="absolute right-4 top-4 p-2 text-slate-500 hover:text-white transition-all opacity-0 group-hover:opacity-100"
                        title="Copy biometric verify endpoint"
                      >
                        <span className="material-symbols-outlined text-sm">content_copy</span>
                      </button>
                      <code className="text-[10px] text-rose-400 font-mono break-all leading-relaxed">
                        POST {apiBaseUrl}/forms/{form?.id}/biometrics/verify
                      </code>
                    </div>
                  </div>
                </>
              )}

              <div>
                <p className="mb-1 text-[10px] font-black uppercase tracking-widest text-slate-400">
                  {requiresBiometricFlow ? "4" : "2"}. Start Response Endpoint
                </p>
                <div className="bg-slate-900 rounded-lg p-4 relative group">
                  <button
                    onClick={() => copyToClipboard(`${apiBaseUrl}/forms/${form?.id}/start`)}
                    className="absolute right-4 top-4 p-2 text-slate-500 hover:text-white transition-all opacity-0 group-hover:opacity-100"
                    title="Copy start endpoint"
                  >
                    <span className="material-symbols-outlined text-sm">content_copy</span>
                  </button>
                  <code className="text-[10px] text-cyan-400 font-mono break-all leading-relaxed">
                    POST {apiBaseUrl}/forms/{form?.id}/start
                  </code>
                </div>
              </div>

              <div>
                <p className="mb-1 text-[10px] font-black uppercase tracking-widest text-slate-400">
                  {requiresBiometricFlow ? "5" : "3"}. Save Step Answers Endpoint
                </p>
                <div className="bg-slate-900 rounded-lg p-4 relative group">
                  <button
                    onClick={() => copyToClipboard(`${apiBaseUrl}/forms/${form?.id}/steps/${firstStepId}/answers`)}
                    className="absolute right-4 top-4 p-2 text-slate-500 hover:text-white transition-all opacity-0 group-hover:opacity-100"
                    title="Copy save answers endpoint"
                  >
                    <span className="material-symbols-outlined text-sm">content_copy</span>
                  </button>
                  <code className="text-[10px] text-amber-400 font-mono break-all leading-relaxed">
                    POST {apiBaseUrl}/forms/{form?.id}/steps/{firstStepId}/answers
                  </code>
                </div>
              </div>

              <div>
                <p className="mb-1 text-[10px] font-black uppercase tracking-widest text-slate-400">
                  {requiresBiometricFlow ? "6" : "4"}. Submit Endpoint
                </p>
                <div className="bg-slate-900 rounded-lg p-4 relative group">
                  <button
                    onClick={() => copyToClipboard(`${apiBaseUrl}/forms/${form?.id}/submit`)}
                    className="absolute right-4 top-4 p-2 text-slate-500 hover:text-white transition-all opacity-0 group-hover:opacity-100"
                    title="Copy submit endpoint"
                  >
                    <span className="material-symbols-outlined text-sm">content_copy</span>
                  </button>
                  <code className="text-[10px] text-blue-400 font-mono break-all leading-relaxed">
                    POST {apiBaseUrl}/forms/{form?.id}/submit
                  </code>
                </div>
              </div>
            </div>
          </div>

          {/* Response Body Card */}
          <div className="bg-white p-4 rounded-lg border border-[#94a3b8] shadow-sm h-[360px] flex flex-col">
            <div className="flex items-center justify-between mb-3">
              <div className="flex items-center gap-2">
                <span className="material-symbols-outlined text-indigo-500 text-lg">code</span>
                <h5 className="text-[11px] font-black text-slate-900 uppercase tracking-widest">Response Body</h5>
              </div>
              <span className="text-[9px] font-black bg-blue-50 text-blue-600 px-2 py-1 rounded-md">
                #FB-{selectedResponse?.id || '?'}-X
              </span>
            </div>
            <div className="bg-slate-50/50 rounded-lg p-4 flex-1 overflow-auto custom-scrollbar border border-[#94a3b8] font-mono text-[11px]">
              <pre className="text-slate-600 leading-loose">
                {selectedResponse ? JSON.stringify({
                  submission_id: `#FB-${selectedResponse.id}-X`,
                  status: selectedResponse.status,
                  submitted_at: selectedResponse.submitted_at,
                  payload: selectedResponse.answers?.reduce((acc: any, curr: any) => ({
                    ...acc,
                    [`field_${curr.field_id}`]: curr.value
                  }), {}),
                  metadata: {
                    version: selectedResponse.version?.version ? `v${selectedResponse.version.version}` : "N/A",
                    user: selectedResponse.account?.name || "Guest",
                    email: selectedResponse.account?.email || "N/A",
                    biometric_verified: hasBiometricVerification(selectedResponse),
                    biometric_verified_at: selectedResponse.biometric_verified_at || null,
                    biometric_match_distance: selectedResponse.biometric_match_distance ?? null
                  }
                }, null, 2) : "// Select a submission to view details"}
              </pre>
            </div>
          </div>

        </div>
      </div>

      {/* QR Modal - Viewport Level */}
      {showQR && (
        <div className="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-md animate-in fade-in duration-300">
           <div 
            onClick={() => setShowQR(false)}
            className="absolute inset-0 cursor-pointer"
           />
           <div className="bg-white w-full max-w-md rounded-lg p-4 shadow-2xl relative animate-in zoom-in-95 duration-500 ring-1 ring-white/20">
              <button 
                onClick={() => setShowQR(false)}
                className="absolute right-8 top-4 p-2 text-slate-400 hover:text-slate-900 transition-all"
              >
                <span className="material-symbols-outlined">close</span>
              </button>
              
              <div className="text-center mb-8">
                <h3 className="text-2xl font-black text-slate-900 tracking-tight">Form QR Code</h3>
                <p className="text-slate-400 text-sm font-bold mt-1">Scan to open the public form</p>
              </div>

              <div className="bg-slate-50 rounded-lg p-4 flex items-center justify-center border border-[#94a3b8] mb-8">
                 {latestShareLink && <QRCodeCanvas value={publicUrl} size={200} id="modal-qr" />}
              </div>

              <div className="space-y-3">
                <button 
                  onClick={() => {
                    downloadQR();
                    triggerToast("QR Code download started!");
                  }}
                  className="w-full py-4 bg-[#1148ad] text-white rounded-lg text-sm font-black hover:bg-[#0033cc] transition-all flex items-center justify-center gap-3 shadow-lg shadow-blue-500/20"
                >
                  <span className="material-symbols-outlined text-lg">download</span>
                  Download as Image
                </button>
                <button 
                  onClick={() => setShowQR(false)}
                  className="w-full py-4 border border-[#94a3b8] text-slate-400 rounded-lg text-sm font-black hover:bg-slate-50 transition-all"
                >
                  Close Preview
                </button>
              </div>
           </div>
        </div>
      )}
    </div>
  );
};
