import React from "react";
import { AnimatePresence, motion } from "framer-motion";
import {
  Lightbulb,
  Loader2,
  Mic,
  PencilLine,
  PlusCircle,
  SparklesIcon,
  Wand2,
  X,
} from "lucide-react";

type AiMagicModalProps = {
  isOpen: boolean;
  prompt: string;
  isGenerating: boolean;
  errorMessage?: string;
  successMessage?: string;
  onClose: () => void;
  onPromptChange: (value: string) => void;
  onGenerateNew: () => void;
  onModifyCurrent: () => void;
};

const promptSuggestions = [
  "Create a student registration form",
  "Generate a medical appointment form with file upload",
  "Add a signature and payment section",
];

type BrowserSpeechRecognition = {
  continuous: boolean;
  interimResults: boolean;
  lang: string;
  start: () => void;
  stop: () => void;
  abort: () => void;
  onresult: ((event: any) => void) | null;
  onerror: ((event: any) => void) | null;
  onend: (() => void) | null;
};

const getSpeechRecognition = () => {
  if (typeof window === "undefined") return null;

  const SpeechRecognition =
    (window as any).SpeechRecognition || (window as any).webkitSpeechRecognition;

  return SpeechRecognition ? new SpeechRecognition() as BrowserSpeechRecognition : null;
};

const AiMagicModal: React.FC<AiMagicModalProps> = ({
  isOpen,
  prompt,
  isGenerating,
  errorMessage,
  successMessage,
  onClose,
  onPromptChange,
  onGenerateNew,
  onModifyCurrent,
}) => {
  const isPromptEmpty = !prompt.trim();
  const recognitionRef = React.useRef<BrowserSpeechRecognition | null>(null);
  const [isListening, setIsListening] = React.useState(false);
  const [voiceError, setVoiceError] = React.useState("");

  React.useEffect(() => {
    return () => {
      recognitionRef.current?.abort();
    };
  }, []);

  React.useEffect(() => {
    if (!isOpen || isGenerating) {
      recognitionRef.current?.stop();
      setIsListening(false);
    }
  }, [isOpen, isGenerating]);

  const appendVoiceText = (text: string) => {
    const cleanText = text.trim();
    if (!cleanText) return;

    const separator = prompt.trim() ? " " : "";
    onPromptChange(`${prompt.trim()}${separator}${cleanText}`);
  };

  const toggleVoicePrompt = () => {
    if (isGenerating) return;

    if (isListening) {
      recognitionRef.current?.stop();
      setIsListening(false);
      return;
    }

    const recognition = getSpeechRecognition();
    if (!recognition) {
      setVoiceError("Voice input is not supported in this browser.");
      return;
    }

    setVoiceError("");
    recognitionRef.current = recognition;
    recognition.lang = navigator.language || "en-US";
    recognition.continuous = false;
    recognition.interimResults = false;

    recognition.onresult = (event: any) => {
      const transcript = Array.from(event.results)
        .map((result: any) => result[0]?.transcript || "")
        .join(" ");

      appendVoiceText(transcript);
    };

    recognition.onerror = (event: any) => {
      const errorMessages: Record<string, string> = {
        "not-allowed": "Microphone permission was blocked. Please allow microphone access in your browser.",
        "service-not-allowed": "Voice recognition is blocked by the browser or this connection.",
        "no-speech": "No voice was detected. Please click the microphone and speak again.",
        "audio-capture": "No microphone was found. Please check your microphone.",
        "network": "Voice recognition needs an available browser speech service. Please check your connection or try Chrome/Edge.",
        "aborted": "Voice input was stopped.",
      };

      setVoiceError(errorMessages[event.error] || `Voice input failed: ${event.error || "unknown error"}.`);
      setIsListening(false);
    };

    recognition.onend = () => {
      setIsListening(false);
    };

    try {
      recognition.start();
      setIsListening(true);
    } catch {
      setVoiceError("Voice input could not start. Please close the modal and try again.");
      setIsListening(false);
    }
  };

  return (
    <AnimatePresence>
      {isOpen && (
        <motion.div
          className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 px-4 py-6 backdrop-blur-md"
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
        >
          <motion.div
            className="relative w-full max-w-2xl overflow-hidden rounded-2xl border border-white/70 bg-white shadow-2xl shadow-slate-950/20"
            initial={{ opacity: 0, scale: 0.96, y: 24 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.96, y: 24 }}
            transition={{ type: "spring", duration: 0.5, bounce: 0.18 }}
          >
            <div className="absolute inset-x-0 top-0 h-28 bg-[radial-gradient(circle_at_25%_20%,rgba(17,72,173,0.22),transparent_34%),radial-gradient(circle_at_70%_20%,rgba(20,184,166,0.18),transparent_32%)]" />

            <button
              type="button"
              onClick={onClose}
              className="absolute right-5 top-5 z-10 rounded-full border border-slate-200 bg-white/80 p-2 text-slate-400 shadow-sm transition-colors hover:text-slate-900"
              aria-label="Close AI Magic"
            >
              <X className="h-4 w-4" />
            </button>

            <div className="relative p-6 sm:p-8">
              <div className="mb-6 flex items-start gap-4">
                <div className="relative flex size-12 shrink-0 items-center justify-center rounded-2xl bg-[#1148ad] text-white shadow-lg shadow-blue-500/25">
                  <Wand2 className="h-5 w-5" />
                  <span className="absolute -right-1 -top-1 flex size-5 items-center justify-center rounded-full bg-cyan-400 text-[#1148ad]">
                    <SparklesIcon className="h-3 w-3" />
                  </span>
                </div>
                <div>
                  <p className="text-xs font-black uppercase tracking-widest text-[#1148ad]">
                    AI Magic
                  </p>
                  <h2 className="mt-1 text-2xl font-black tracking-tight text-slate-950">
                    Build or refine your form with AI
                  </h2>
                  <p className="mt-2 text-sm font-medium text-slate-500">
                    Describe what you need. AI may take a few seconds.
                  </p>
                </div>
              </div>

              <div className="mb-4 flex flex-wrap gap-2">
                {promptSuggestions.map((suggestion) => (
                  <button
                    key={suggestion}
                    type="button"
                    onClick={() => onPromptChange(suggestion)}
                    disabled={isGenerating}
                    className="rounded-full border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-600 transition-all hover:border-[#1148ad]/30 hover:bg-blue-50 hover:text-[#1148ad] disabled:opacity-50"
                  >
                    {suggestion}
                  </button>
                ))}
              </div>

              <div className="rounded-xl border border-slate-200 bg-slate-50/80 p-3 shadow-inner">
                <div className="relative">
                <textarea
                  value={prompt}
                  onChange={(event) => onPromptChange(event.target.value)}
                  disabled={isGenerating}
                  placeholder="Example: Create a student registration form with personal info, guardian contact, documents, and consent."
                  className="min-h-36 w-full resize-none rounded-lg border border-slate-200 bg-white p-4 pr-14 text-sm font-medium leading-6 text-slate-800 outline-none transition focus:border-[#1148ad] focus:ring-4 focus:ring-[#1148ad]/10 disabled:opacity-60"
                />
                  <button
                    type="button"
                    onClick={toggleVoicePrompt}
                    disabled={isGenerating}
                    title={isListening ? "Stop voice prompt" : "Start voice prompt"}
                    className={`absolute bottom-3 right-3 flex size-9 items-center justify-center rounded-full border transition-all disabled:cursor-not-allowed disabled:opacity-50 ${
                      isListening
                        ? "border-rose-200 bg-rose-50 text-rose-600 shadow-sm shadow-rose-100"
                        : "border-slate-200 bg-slate-50 text-slate-500 hover:border-[#1148ad]/30 hover:bg-blue-50 hover:text-[#1148ad]"
                    }`}
                  >
                    <Mic className={`h-4 w-4 ${isListening ? "animate-pulse" : ""}`} />
                  </button>
                </div>

                <div className="mt-3 flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-xs font-semibold text-slate-500">
                  <Lightbulb className="h-4 w-4 text-amber-500" />
                  {isListening
                    ? "Listening... speak your prompt, then wait for it to appear."
                    : "Use Generate New to replace the form, or Modify Current to preserve and improve it."}
                </div>
                {voiceError && (
                  <p className="mt-2 text-xs font-bold text-rose-500">
                    {voiceError}
                  </p>
                )}
              </div>

              <AnimatePresence mode="wait">
                {isGenerating && (
                  <motion.div
                    key="loading"
                    className="mt-4 flex items-center gap-3 rounded-2xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm font-bold text-[#1148ad]"
                    initial={{ opacity: 0, y: -6 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: -6 }}
                  >
                    <Loader2 className="h-4 w-4 animate-spin" />
                    Thinking through the best form structure
                    <span className="inline-flex gap-1">
                      <span className="size-1.5 animate-bounce rounded-full bg-[#1148ad]" />
                      <span className="size-1.5 animate-bounce rounded-full bg-[#1148ad] [animation-delay:120ms]" />
                      <span className="size-1.5 animate-bounce rounded-full bg-[#1148ad] [animation-delay:240ms]" />
                    </span>
                  </motion.div>
                )}

                {!isGenerating && successMessage && (
                  <motion.div
                    key="success"
                    className="mt-4 rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-700"
                    initial={{ opacity: 0, y: -6 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: -6 }}
                  >
                    {successMessage}
                  </motion.div>
                )}

                {!isGenerating && errorMessage && (
                  <motion.div
                    key="error"
                    className="mt-4 rounded-2xl border border-rose-100 bg-rose-50 px-4 py-3 text-sm font-bold text-rose-600"
                    initial={{ opacity: 0, y: -6 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: -6 }}
                  >
                    {errorMessage}
                  </motion.div>
                )}
              </AnimatePresence>

              <div className="mt-6 grid gap-3 sm:grid-cols-2">
                <button
                  type="button"
                  onClick={onGenerateNew}
                  disabled={isPromptEmpty || isGenerating}
                  className="group flex items-center justify-center gap-2 rounded-2xl border border-[#1148ad]/20 bg-white px-4 py-3 text-sm font-black text-[#1148ad] shadow-sm transition-all hover:-translate-y-0.5 hover:bg-blue-50 disabled:translate-y-0 disabled:cursor-not-allowed disabled:opacity-50"
                >
                  <PlusCircle className="h-4 w-4 transition-transform group-hover:scale-110" />
                  Generate New Form
                </button>

                <button
                  type="button"
                  onClick={onModifyCurrent}
                  disabled={isPromptEmpty || isGenerating}
                  className="group flex items-center justify-center gap-2 rounded-2xl bg-[#1148ad] px-4 py-3 text-sm font-black text-white shadow-lg shadow-blue-500/25 transition-all hover:-translate-y-0.5 hover:bg-[#0033cc] disabled:translate-y-0 disabled:cursor-not-allowed disabled:opacity-50"
                >
                  {isGenerating ? (
                    <Loader2 className="h-4 w-4 animate-spin" />
                  ) : (
                    <PencilLine className="h-4 w-4 transition-transform group-hover:scale-110" />
                  )}
                  Modify Current Form
                </button>
              </div>
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
};

export default AiMagicModal;
