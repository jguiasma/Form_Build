import { useState } from "react";
import { useMutation } from "@tanstack/react-query";
import { profileApi, type UpdateProfilePayload } from "../../profile/api/profile.api";
import { useAuthStore } from "../../auth/store/authStore";
import type { DashboardProfile } from "../types/dashboard.types";

type ProfileSettingsViewProps = {
  profile: DashboardProfile;
};

export const ProfileSettingsView = ({ profile }: ProfileSettingsViewProps) => {
  const { setAccount } = useAuthStore();
  const [formData, setFormData] = useState<UpdateProfilePayload>({
    name: profile.name || "",
    phone_number: profile.phone_number || "",
    specialty: profile.specialty || "",
    avatar: profile.avatar || "",
  });

  const updateMutation = useMutation({
    mutationFn: profileApi.updateProfile,
    onSuccess: (data) => {
      if (data.account) {
        setAccount(data.account);
      }
    },
  });

  const updateField = (field: keyof UpdateProfilePayload, value: string) => {
    setFormData((current) => ({ ...current, [field]: value }));
  };

  const handleSubmit = (event: React.FormEvent) => {
    event.preventDefault();
    updateMutation.mutate({
      name: formData.name.trim(),
      phone_number: formData.phone_number?.trim(),
      specialty: formData.specialty?.trim(),
      avatar: formData.avatar?.trim(),
    });
  };

  return (
    <div className="max-w-3xl mx-auto animate-in fade-in slide-in-from-top-4 duration-500">
      <div className="bg-white rounded-2xl border border-[#64748b] shadow-sm overflow-hidden">
        <div className="p-6 border-b border-slate-100">
          <p className="text-[11px] font-black uppercase tracking-[0.18em] text-[#1148ad] mb-2">
            Profile
          </p>
          <h2 className="text-2xl font-black text-slate-950">Edit your profile</h2>
          <p className="text-sm font-medium text-slate-400 mt-1">
            Update the information shown in your dashboard.
          </p>
        </div>

        <form onSubmit={handleSubmit} className="p-6 space-y-5">
          <div className="flex items-center gap-4 p-4 bg-slate-50 rounded-2xl border border-slate-100">
            <div className="size-16 rounded-2xl bg-[#1148ad] text-white flex items-center justify-center overflow-hidden font-black text-xl">
              {formData.avatar ? (
                <img src={formData.avatar} alt="Avatar preview" className="w-full h-full object-cover" />
              ) : (
                formData.name?.[0] || "U"
              )}
            </div>
            <div className="min-w-0">
              <p className="font-black text-slate-900 truncate">{formData.name || "User Account"}</p>
              <p className="text-sm font-semibold text-slate-400 truncate">{profile.email}</p>
            </div>
          </div>

          <div className="grid sm:grid-cols-2 gap-4">
            <label className="space-y-2">
              <span className="text-xs font-black uppercase tracking-widest text-slate-500">Name</span>
              <input
                value={formData.name}
                onChange={(event) => updateField("name", event.target.value)}
                className="w-full h-12 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-800 outline-none focus:border-[#1148ad] focus:bg-white"
                required
              />
            </label>

            <label className="space-y-2">
              <span className="text-xs font-black uppercase tracking-widest text-slate-500">Phone</span>
              <input
                value={formData.phone_number}
                onChange={(event) => updateField("phone_number", event.target.value)}
                className="w-full h-12 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-800 outline-none focus:border-[#1148ad] focus:bg-white"
                placeholder="Phone number"
              />
            </label>
          </div>

          <label className="space-y-2 block">
            <span className="text-xs font-black uppercase tracking-widest text-slate-500">Specialty</span>
            <input
              value={formData.specialty}
              onChange={(event) => updateField("specialty", event.target.value)}
              className="w-full h-12 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-800 outline-none focus:border-[#1148ad] focus:bg-white"
              placeholder="Example: HealthTech, HR, Data collection"
            />
          </label>

          <label className="space-y-2 block">
            <span className="text-xs font-black uppercase tracking-widest text-slate-500">Avatar URL</span>
            <input
              value={formData.avatar}
              onChange={(event) => updateField("avatar", event.target.value)}
              className="w-full h-12 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-800 outline-none focus:border-[#1148ad] focus:bg-white"
              placeholder="https://..."
            />
          </label>

          {updateMutation.isError && (
            <p className="rounded-xl border border-rose-100 bg-rose-50 p-3 text-sm font-bold text-rose-600">
              {(updateMutation.error as any)?.response?.data?.message || "Profile update failed."}
            </p>
          )}

          {updateMutation.isSuccess && (
            <p className="rounded-xl border border-emerald-100 bg-emerald-50 p-3 text-sm font-bold text-emerald-600">
              Profile updated successfully.
            </p>
          )}

          <div className="flex justify-end">
            <button
              type="submit"
              disabled={updateMutation.isPending}
              className="rounded-xl bg-[#1148ad] px-6 py-3 text-sm font-black text-white shadow-md shadow-blue-500/20 transition-all hover:bg-[#0033cc] disabled:opacity-60"
            >
              {updateMutation.isPending ? "Saving..." : "Save profile"}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};
