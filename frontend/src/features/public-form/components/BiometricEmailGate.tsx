import React from "react";
import { Loader2, Mail, ShieldCheck } from "lucide-react";

type Props = {
  isPending: boolean;
  message?: string | null;
  error?: string | null;
  onSend: (payload: {
    email: string;
    name?: string;
    action: "signin" | "signup";
    biometric_consent: boolean;
  }) => void;
};

export const BiometricEmailGate = ({ isPending, message, error, onSend }: Props) => {
  const [action, setAction] = React.useState<"signin" | "signup">("signin");
  const [name, setName] = React.useState("");
  const [email, setEmail] = React.useState("");
  const [biometricConsent, setBiometricConsent] = React.useState(false);
  const isSignup = action === "signup";
  const isDisabled = isPending || !email.trim() || (isSignup && !name.trim()) || !biometricConsent;

  return (
    <div className="min-h-screen bg-[#f8fbfe] flex items-center justify-center px-4">
      <div className="w-full max-w-md bg-white border border-slate-100 rounded-2xl shadow-xl p-8 text-center">
        <div className="mx-auto mb-4 size-12 rounded-xl bg-[#1148ad] text-white flex items-center justify-center">
          <ShieldCheck className="w-6 h-6" />
        </div>

        <h1 className="text-xl font-black text-slate-900">Secure biometric access</h1>
        <p className="mt-2 text-sm font-bold text-slate-400">
          Sign up to register your face, or sign in with a private Face ID link.
        </p>

        <div className="mt-6 grid grid-cols-2 rounded-xl bg-slate-100 p-1">
          <button
            type="button"
            onClick={() => setAction("signin")}
            className={`rounded-lg px-4 py-2 text-xs font-black uppercase tracking-widest transition ${
              action === "signin"
                ? "bg-white text-[#1148ad] shadow-sm"
                : "text-slate-400 hover:text-slate-600"
            }`}
          >
            Sign in
          </button>
          <button
            type="button"
            onClick={() => setAction("signup")}
            className={`rounded-lg px-4 py-2 text-xs font-black uppercase tracking-widest transition ${
              action === "signup"
                ? "bg-white text-[#1148ad] shadow-sm"
                : "text-slate-400 hover:text-slate-600"
            }`}
          >
            Sign up
          </button>
        </div>

        <form
          className="mt-6 space-y-4"
          onSubmit={(event) => {
            event.preventDefault();
            if (!isDisabled) {
              onSend({
                email,
                name: name || undefined,
                action,
                biometric_consent: biometricConsent,
              });
            }
          }}
        >
          {isSignup && (
            <input
              type="text"
              value={name}
              onChange={(event) => setName(event.target.value)}
              placeholder="Full name"
              className="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-bold text-slate-700 outline-none focus:border-[#1148ad] focus:ring-4 focus:ring-blue-100"
            />
          )}

          <div className="relative">
            <Mail className="absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input
              type="email"
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              placeholder="you@example.com"
              className="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-11 pr-4 text-sm font-bold text-slate-700 outline-none focus:border-[#1148ad] focus:ring-4 focus:ring-blue-100"
            />
          </div>

          <label className="flex gap-3 rounded-xl border border-slate-200 bg-white p-4 text-left">
            <input
              type="checkbox"
              checked={biometricConsent}
              onChange={(event) => setBiometricConsent(event.target.checked)}
              className="mt-0.5 size-4 rounded border-slate-300 text-[#1148ad] focus:ring-[#1148ad]"
            />
            <span className="text-xs font-bold leading-relaxed text-slate-500">
              {isSignup
                ? "I consent to register my facial biometric template for this form."
                : "I consent to use facial biometric verification for this form. My face data will be used to verify my identity before I can submit."}
            </span>
          </label>

          <button
            type="submit"
            disabled={isDisabled}
            className="w-full rounded-xl bg-[#1148ad] px-4 py-3 text-sm font-black text-white disabled:opacity-50 flex items-center justify-center gap-2"
          >
            {isPending && <Loader2 className="h-4 w-4 animate-spin" />}
            {isSignup ? "Create account and register face" : "Send sign in link"}
          </button>
        </form>

        {message && <p className="mt-4 text-xs font-bold text-emerald-600">{message}</p>}
        {error && <p className="mt-4 text-xs font-bold text-rose-500">{error}</p>}

        <p className="mt-5 text-[10px] font-black uppercase tracking-widest text-slate-300">
          {isSignup ? "Signup registers your face once" : "The link opens the camera verification step"}
        </p>
      </div>
    </div>
  );
};
