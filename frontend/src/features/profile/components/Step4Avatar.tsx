import React from "react";
import { ArrowLeft, Check } from "lucide-react";

interface Step4AvatarProps {
  value: string;
  onChange: (avatar: string) => void;
  onSubmit: () => void;
  onPrev: () => void;
  isPending: boolean;
}

export const Step4Avatar: React.FC<Step4AvatarProps> = ({ 
  value, 
  onChange, 
  onSubmit, 
  onPrev, 
  isPending,
}) => {
  const avatars = [
    "https://api.dicebear.com/7.x/avataaars/svg?seed=Maria",
    "https://api.dicebear.com/7.x/avataaars/svg?seed=Aneka",
    "https://api.dicebear.com/7.x/avataaars/svg?seed=Milo",
    "https://api.dicebear.com/7.x/avataaars/svg?seed=Zoe",
    "https://api.dicebear.com/7.x/avataaars/svg?seed=Max",
    "https://api.dicebear.com/7.x/avataaars/svg?seed=Luna",
  ];

  return (
    <div className="space-y-8 animate-in fade-in slide-in-from-right-4 duration-500">
      <div className="space-y-2">
        <h2 className="text-3xl font-black tracking-tight text-slate-900">Choose your avatar</h2>
        <p className="text-slate-500 font-medium">Pick a style that represents your profile.</p>
      </div>

      <div className="space-y-6">
        <div className="grid grid-cols-3 gap-4">
          {avatars.map((avatar) => (
            <button
              key={avatar}
              type="button"
              onClick={() => onChange(avatar)}
              className={`relative aspect-square rounded-2xl overflow-hidden border-2 transition-all duration-300 hover:scale-105 ${
                value === avatar ? "border-blue-600 ring-4 ring-blue-50" : "border-slate-100 grayscale hover:grayscale-0"
              }`}
            >
              <img src={avatar} alt="Avatar option" className="w-full h-full object-cover" />
              {value === avatar && (
                <div className="absolute inset-0 bg-blue-600/10 flex items-center justify-center">
                  <div className="bg-blue-600 text-white p-1 rounded-full shadow-lg">
                    <Check className="w-4 h-4" />
                  </div>
                </div>
              )}
            </button>
          ))}
        </div>
      </div>

      <div className="flex gap-4 pt-4">
        <button
          onClick={onPrev}
          disabled={isPending}
          className="flex-1 h-14 rounded-2xl border border-slate-200 text-slate-600 font-bold flex items-center justify-center gap-2 hover:bg-slate-50 transition-all active:scale-95 disabled:opacity-50"
        >
          <ArrowLeft className="w-5 h-5" />
          Back
        </button>
        <button
          onClick={onSubmit}
          disabled={isPending || !value}
          className="flex-[2] h-14 bg-blue-600 hover:bg-blue-700 text-white font-black rounded-2xl shadow-xl shadow-blue-200 transition-all hover:scale-[1.02] active:scale-[0.98] disabled:opacity-50 flex items-center justify-center gap-3"
        >
          {isPending ? (
            <>
              <div className="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin" />
              Creating account...
            </>
          ) : (
            "Complete & Start Building"
          )}
        </button>
      </div>
    </div>
  );
};
