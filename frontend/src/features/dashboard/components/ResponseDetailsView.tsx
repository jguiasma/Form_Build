const parseAnswerValue = (value: any) => {
  if (typeof value !== "string") return value;

  try {
    return JSON.parse(value);
  } catch {
    return value;
  }
};

const formatEmptyValue = (value: any) => {
  if (value === "" || value === null || value === undefined) return "--";
  return String(value);
};

const renderAnswerValue = (answer: any) => {
  const value = parseAnswerValue(answer.value);

  if (value && typeof value === "object") {
    return (
      <pre className="text-xs font-mono text-indigo-600 leading-relaxed whitespace-pre-wrap">
        {JSON.stringify(value, null, 2)}
      </pre>
    );
  }

  return formatEmptyValue(value);
};

export const ResponseDetailsView = ({ response, onBack }: { response: any; onBack: () => void }) => {
  if (!response) return null;

  const formattedDate = new Date(response.submitted_at || response.created_at).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
  const formattedTime = new Date(response.submitted_at || response.created_at).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });

  return (
    <div className="max-w-7xl mx-auto space-y-6 pb-12 animate-in fade-in slide-in-from-bottom-8 duration-1000">
      {/* Header with Breadcrumbs */}
      <div className="flex flex-col xl:flex-row justify-between items-start xl:items-center gap-5">
        <div className="animate-in slide-in-from-left duration-700">
          <div className="flex items-center gap-3 text-[11px] font-black uppercase tracking-[0.25em] text-slate-400 mb-4">
             <button onClick={onBack} className="hover:text-[#1148ad] transition-all flex items-center gap-1.5 group">
               <span className="material-symbols-outlined text-sm group-hover:-translate-x-1 transition-transform">arrow_back</span>
               Submissions
             </button>
             <span className="material-symbols-outlined text-[10px] opacity-30">chevron_right</span>
             <span className="text-[#1148ad] bg-blue-50 px-2 py-0.5 rounded font-black">#SUB-{response.id}</span>
          </div>
          <div className="flex flex-wrap items-center gap-4">
            <h2 className="text-4xl sm:text-5xl font-black text-slate-900 tracking-tight">
              Submission Details: <span className="text-[#1148ad]">{response.account?.name || "Guest User"}</span>
            </h2>
            <span className={`px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-widest border shadow-sm flex items-center gap-1.5 ${
              response.status === 'completed' 
                ? 'bg-emerald-50 text-emerald-600 border-[#64748b]' 
                : 'bg-amber-50 text-amber-600 border-[#64748b]'
            }`}>
               {response.status === 'completed' ? 'REVIEWED & VERIFIED' : 'PENDING REVIEW'}
            </span>
            {response.account && (
              <div className="flex items-center gap-2 px-3 py-1 bg-blue-50 text-[#1148ad] rounded-lg text-[10px] font-black uppercase tracking-widest border border-[#64748b]">
                <span className="material-symbols-outlined text-xs">person</span>
                Registered User
              </div>
            )}
          </div>
          <div className="flex items-center gap-4 text-slate-400 text-sm font-bold mt-4">
             <div className="flex items-center gap-2 px-3 py-1.5 bg-slate-50 rounded-xl border border-[#94a3b8]/50">
                <span className="material-symbols-outlined text-sm text-[#1148ad]">calendar_today</span>
                <span>{formattedDate}</span>
             </div>
             <div className="flex items-center gap-2 px-3 py-1.5 bg-slate-50 rounded-xl border border-[#94a3b8]/50">
                <span className="material-symbols-outlined text-sm text-[#1148ad]">schedule</span>
                <span>{formattedTime}</span>
             </div>
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-3 animate-in slide-in-from-right duration-700">
           <button className="px-5 py-4 bg-white border border-[#64748b] rounded-lg text-xs font-black text-slate-900 hover:bg-slate-50 transition-all flex items-center gap-2 shadow-sm active:scale-95">
             <span className="material-symbols-outlined text-xl text-slate-400">download</span>
             Download PDF
           </button>
           <button className="px-5 py-4 bg-white border border-[#64748b] rounded-lg text-xs font-black text-slate-900 hover:bg-slate-50 transition-all flex items-center gap-2 shadow-sm active:scale-95">
             <span className="material-symbols-outlined text-xl text-slate-400">archive</span>
             Archive
           </button>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div className="lg:col-span-8 space-y-6">
          {/* Accurate Form Data Card */}
          <div className="bg-white p-5 rounded-lg border border-[#94a3b8] shadow-sm relative overflow-hidden group">
            <div className="absolute top-0 left-0 w-2 h-full bg-indigo-500"></div>
            <div className="flex items-center justify-between mb-8">
               <div className="flex items-center gap-4">
                  <div className="h-12 w-36 rounded-lg bg-white flex items-center justify-center ring-1 ring-indigo-100 p-2">
                     <img src="/logo.png" alt="FormBuilder" className="h-full w-full object-contain" />
                  </div>
                  <h3 className="text-2xl font-black text-slate-900 tracking-tight">Accurate Form Submission Data</h3>
               </div>
               <span className="px-3 py-1 bg-slate-50 text-slate-400 rounded-lg text-[9px] font-black uppercase tracking-widest border border-[#94a3b8]">
                 {response.answers?.length || 0} Fields Captured
               </span>
            </div>
            
            <div className="grid grid-cols-1 gap-5">
               {response.answers?.map((ans: any) => (
                  <div key={ans.id} className="space-y-3 group/ans">
                    <div className="flex items-center gap-2">
                       <span className="size-2 rounded-full bg-indigo-100 group-hover/ans:bg-indigo-500 transition-all"></span>
                       <p className="text-[11px] font-black uppercase tracking-[0.15em] text-slate-400 group-hover/ans:text-indigo-600 transition-all">
                        {ans.field?.label || `Field ${ans.field_id}`}
                       </p>
                    </div>
                    <div className="text-sm font-bold text-slate-800 bg-slate-50/50 p-6 rounded-xl border border-[#94a3b8] group-hover/ans:border-[#64748b] group-hover/ans:bg-white transition-all shadow-sm group-hover/ans:shadow-md">
                      {renderAnswerValue(ans)}
                    </div>
                  </div>
               ))}
               {(!response.answers || response.answers.length === 0) && (
                 <div className="py-20 text-center bg-slate-50 rounded-xl border-2 border-dashed border-[#94a3b8]">
                    <span className="material-symbols-outlined text-4xl text-slate-200 mb-4 block">receipt_long</span>
                    <p className="text-slate-400 font-bold italic text-sm">No recorded answers found.</p>
                 </div>
               )}
            </div>
          </div>

        </div>

        {/* Sidebar */}
        <div className="lg:col-span-4 space-y-6">
           {/* Metadata Card */}
           <div className="bg-white p-6 rounded-lg border border-[#94a3b8] shadow-sm group hover:shadow-md transition-all">
              <div className="flex items-center gap-3 mb-6 text-slate-900">
                 <div className="size-8 rounded-lg bg-blue-50 flex items-center justify-center text-[#1148ad]">
                    <span className="material-symbols-outlined text-lg">info</span>
                 </div>
                 <h4 className="text-sm font-black uppercase tracking-widest">System Metadata</h4>
              </div>
              <div className="space-y-6">
                 <div className="flex justify-between items-center text-xs font-bold border-b border-[#94a3b8] pb-4">
                    <span className="text-slate-400">Submission ID</span>
                    <span className="text-slate-900 font-black">#SUB-{response.id}</span>
                 </div>
                 <div className="flex justify-between items-center text-xs font-bold border-b border-[#94a3b8] pb-4">
                    <span className="text-slate-400">Date/Time</span>
                    <span className="text-slate-900">{formattedDate} {formattedTime}</span>
                 </div>
                 <div className="flex justify-between items-center text-xs font-bold border-b border-[#94a3b8] pb-4">
                    <span className="text-slate-400">Version</span>
                    <span className="text-slate-900">
                      {response.version?.version ? `v${response.version.version}` : "N/A"}
                    </span>
                 </div>
                 <div className="flex justify-between items-center text-xs font-bold border-b border-[#94a3b8] pb-4">
                    <span className="text-slate-400">Device</span>
                    <span className="text-slate-900">iPad Pro (VA-M02)</span>
                 </div>
                 <div className="flex justify-between items-center text-xs font-bold">
                    <span className="text-slate-400">OS Version</span>
                    <span className="text-slate-900">iPadOS 17.1</span>
                 </div>
              </div>
           </div>

           {/* History Card */}
           <div className="bg-white p-6 rounded-lg border border-[#94a3b8] shadow-sm group hover:shadow-md transition-all">
              <div className="flex items-center gap-3 mb-6 text-slate-900">
                 <div className="size-8 rounded-lg bg-blue-50 flex items-center justify-center text-[#1148ad]">
                    <span className="material-symbols-outlined text-lg">history</span>
                 </div>
                 <h4 className="text-sm font-black uppercase tracking-widest">Submission History</h4>
              </div>
              <div className="space-y-6 relative before:absolute before:left-[11px] before:top-2 before:bottom-2 before:w-px before:bg-slate-100">
                 <div className="flex gap-5 relative">
                    <div className="size-6 rounded-full bg-emerald-500 border-4 border-[#64748b] shadow-sm shrink-0 z-10 ring-4 ring-slate-100"></div>
                    <div>
                      <p className="text-[13px] font-black text-slate-900">Review Completed</p>
                      <p className="text-[10px] font-bold text-slate-400 mt-1">by Admin • Just now</p>
                    </div>
                 </div>
                 <div className="flex gap-5 relative opacity-50">
                    <div className="size-6 rounded-full bg-slate-300 border-4 border-[#64748b] shadow-sm shrink-0 z-10 ring-4 ring-slate-100"></div>
                    <div>
                      <p className="text-[13px] font-black text-slate-900">Form Submitted</p>
                      <p className="text-[10px] font-bold text-slate-400 mt-1">by {response.account?.name || "Guest User"}</p>
                    </div>
                 </div>
              </div>
           </div>
        </div>
      </div>
    </div>
  );
};
