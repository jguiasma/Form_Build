import React from "react";
import * as faceapi from "face-api.js";
import { AlertTriangle, Camera, CheckCircle2, Loader2, ShieldCheck } from "lucide-react";

type Props = {
  isPending: boolean;
  error?: string;
  blockedUntil?: string | null;
  success?: string;
  mode?: "verify" | "enroll";
  onVerified: (descriptor: number[], livenessPassed: boolean) => void;
};

const faceDetectorOptions = new faceapi.TinyFaceDetectorOptions({
  inputSize: 416,
  scoreThreshold: 0.35,
});

const wait = (milliseconds: number) =>
  new Promise((resolve) => window.setTimeout(resolve, milliseconds));

export const FaceVerificationGate = ({ isPending, error, blockedUntil, success, mode = "verify", onVerified }: Props) => {
  const videoRef = React.useRef<HTMLVideoElement | null>(null);
  const canvasRef = React.useRef<HTMLCanvasElement | null>(null);
  const faceCenterSamplesRef = React.useRef<number[]>([]);
  const [status, setStatus] = React.useState("Loading face verification...");
  const [modelsLoaded, setModelsLoaded] = React.useState(false);
  const [cameraReady, setCameraReady] = React.useState(false);
  const [isPreparingMatch, setIsPreparingMatch] = React.useState(false);
  const [matchProgress, setMatchProgress] = React.useState(0);
  const [livenessProgress, setLivenessProgress] = React.useState(0);
  const [now, setNow] = React.useState(Date.now());
  const livenessPassed = livenessProgress >= 100;
  const isEnrollment = mode === "enroll";
  const isBlocked = Boolean(
    blockedUntil || error?.toLowerCase().includes("too many failed biometric attempts")
  );
  const blockedUntilLabel = blockedUntil
    ? new Date(blockedUntil).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" })
    : null;
  const blockedMinutesLeft = blockedUntil
    ? Math.max(1, Math.ceil((new Date(blockedUntil).getTime() - now) / 60000))
    : null;

  const isMatching = isPreparingMatch || isPending || Boolean(success);

  React.useEffect(() => {
    let stream: MediaStream | null = null;

    const start = async () => {
      setStatus("Loading face models...");

      await faceapi.nets.tinyFaceDetector.loadFromUri("/models");
      await faceapi.nets.faceLandmark68Net.loadFromUri("/models");
      await faceapi.nets.faceRecognitionNet.loadFromUri("/models");

      setModelsLoaded(true);
      setStatus("Opening camera...");

      stream = await navigator.mediaDevices.getUserMedia({ video: true });

      if (videoRef.current) {
        videoRef.current.srcObject = stream;
      }

      setCameraReady(true);
      setStatus("Place your face in front of the camera.");
    };

    start().catch((err) => {
      console.error(err);
      setStatus("Unable to start camera or load face models.");
    });

    return () => {
      stream?.getTracks().forEach((track) => track.stop());
    };
  }, []);

  React.useEffect(() => {
    if (!isBlocked) return;

    const intervalId = window.setInterval(() => {
      setNow(Date.now());
    }, 1000);

    return () => {
      window.clearInterval(intervalId);
    };
  }, [isBlocked]);

  React.useEffect(() => {
    if (!modelsLoaded || !cameraReady) return;

    const drawLabel = (
      ctx: CanvasRenderingContext2D,
      text: string,
      x: number,
      y: number
    ) => {
      ctx.font = "700 12px Inter, sans-serif";
      const width = ctx.measureText(text).width + 14;
      ctx.fillStyle = "rgba(15, 23, 42, 0.82)";
      ctx.fillRect(x, y - 18, width, 22);
      ctx.fillStyle = "#ffffff";
      ctx.fillText(text, x + 7, y - 4);
    };

    const centerOf = (points: Array<{ x: number; y: number }>) => {
      const total = points.reduce(
        (sum, point) => ({ x: sum.x + point.x, y: sum.y + point.y }),
        { x: 0, y: 0 }
      );

      return {
        x: total.x / points.length,
        y: total.y / points.length,
      };
    };

    const drawMeasurements = async () => {
      const video = videoRef.current;
      const canvas = canvasRef.current;
      if (!video || !canvas || video.readyState < 2) return;

      const displaySize = {
        width: video.clientWidth,
        height: video.clientHeight,
      };

      if (!displaySize.width || !displaySize.height) return;

      canvas.width = displaySize.width;
      canvas.height = displaySize.height;

      const ctx = canvas.getContext("2d");
      if (!ctx) return;

      ctx.clearRect(0, 0, canvas.width, canvas.height);

      const result = await faceapi
        .detectSingleFace(video, faceDetectorOptions)
        .withFaceLandmarks();

      if (!result) {
        return;
      }

      const resized = faceapi.resizeResults(result, displaySize);
      const box = resized.detection.box;
      const landmarks = resized.landmarks;
      const points = landmarks.positions;
      const leftEye = centerOf(landmarks.getLeftEye());
      const rightEye = centerOf(landmarks.getRightEye());

      ctx.strokeStyle = "#38bdf8";
      ctx.lineWidth = 2;
      ctx.strokeRect(box.x, box.y, box.width, box.height);

      ctx.fillStyle = "#a7f3d0";
      points.forEach((point) => {
        ctx.beginPath();
        ctx.arc(point.x, point.y, 2, 0, Math.PI * 2);
        ctx.fill();
      });

      ctx.strokeStyle = "#facc15";
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.moveTo(leftEye.x, leftEye.y);
      ctx.lineTo(rightEye.x, rightEye.y);
      ctx.stroke();

      const confidence = Math.round(resized.detection.score * 100);
      const centerX = box.x + box.width / 2;
      faceCenterSamplesRef.current = [...faceCenterSamplesRef.current.slice(-12), centerX];
      const movementRange = Math.max(...faceCenterSamplesRef.current) - Math.min(...faceCenterSamplesRef.current);
      const nextLivenessProgress = Math.min(100, Math.round((movementRange / 34) * 100));
      setLivenessProgress(nextLivenessProgress);

      drawLabel(ctx, `${confidence}% face detected`, box.x, Math.max(24, box.y));
      drawLabel(ctx, nextLivenessProgress >= 100 ? `Liveness passed` : `Move slightly`, leftEye.x, leftEye.y - 10);
    };

    const intervalId = window.setInterval(() => {
      void drawMeasurements();
    }, 700);

    void drawMeasurements();

    return () => {
      window.clearInterval(intervalId);
    };
  }, [modelsLoaded, cameraReady]);

  const captureFace = async () => {
    if (!videoRef.current || !modelsLoaded || !livenessPassed || isBlocked) return;

    setStatus("Checking face...");

    let result:
      | faceapi.WithFaceDescriptor<
          faceapi.WithFaceLandmarks<
            { detection: faceapi.FaceDetection },
            faceapi.FaceLandmarks68
          >
        >
      | undefined;

    for (let attempt = 0; attempt < 5; attempt += 1) {
      result = await faceapi
        .detectSingleFace(videoRef.current, faceDetectorOptions)
        .withFaceLandmarks()
        .withFaceDescriptor();

      if (result) break;
      await wait(250);
    }

    if (!result) {
      setStatus("No stable face detected. Keep your face centered and try again.");
      faceCenterSamplesRef.current = [];
      setLivenessProgress(0);
      return;
    }

    setIsPreparingMatch(true);
    setMatchProgress(8);
    setStatus(isEnrollment ? "Registering biometric profile..." : "Preparing biometric match...");

    window.setTimeout(() => {
      setIsPreparingMatch(false);
      onVerified(Array.from(result.descriptor), true);
    }, 2200);
  };

  React.useEffect(() => {
    if (!isMatching) {
      setMatchProgress(0);
      return;
    }

    if (success) {
      setMatchProgress(100);
      return;
    }

    const intervalId = window.setInterval(() => {
      setMatchProgress((current) => Math.min(96, current + 8));
    }, 220);

    return () => {
      window.clearInterval(intervalId);
    };
  }, [isMatching, success]);

  const matchBarColor =
    matchProgress < 45
      ? "bg-red-500"
      : matchProgress < 78
        ? "bg-yellow-400"
        : "bg-emerald-500";

  return (
    <div className="h-screen bg-[#f8fbfe] flex items-center justify-center px-3 py-3 overflow-hidden">
      <div className="w-full max-w-lg max-h-full overflow-hidden bg-white border border-slate-100 rounded-2xl shadow-xl p-4 sm:p-5 text-center">
        <div className="mx-auto mb-3 size-10 rounded-xl bg-[#1148ad] text-white flex items-center justify-center">
          <ShieldCheck className="w-5 h-5" />
        </div>

        <h1 className="text-lg font-black text-slate-900">
          {isEnrollment ? "Register your face" : "Face verification required"}
        </h1>
        <p className="mt-1 text-xs font-bold text-slate-400">
          {isEnrollment
            ? "Create your biometric profile once to continue to the form."
            : "Sign in is complete. Verify your face to continue to the form."}
        </p>

        <div className="mt-4 relative overflow-hidden rounded-xl border border-slate-200 bg-slate-950">
          <video ref={videoRef} autoPlay muted playsInline className="w-full aspect-[16/9] max-h-[34vh] object-cover" />
          <canvas ref={canvasRef} className="absolute inset-0 h-full w-full pointer-events-none" />
        </div>

        <p className={`mt-3 text-xs font-bold ${error ? "text-rose-500" : "text-slate-500"}`}>
          {error || status}
        </p>

        {isBlocked && (
          <div className="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-left">
            <div className="flex items-start gap-2">
              <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
              <div>
                <p className="text-xs font-black text-rose-700">
                  Biometric verification blocked
                </p>
                <p className="mt-1 text-[11px] font-bold leading-relaxed text-rose-500">
                  Too many failed attempts were detected. Please wait
                  {blockedMinutesLeft ? ` ${blockedMinutesLeft} minute(s)` : ""}
                  {blockedUntilLabel ? `, until ${blockedUntilLabel}` : ""}
                  {" "}before trying again.
                </p>
              </div>
            </div>
          </div>
        )}

        <div className="mt-3 rounded-xl border border-slate-100 bg-slate-50 p-3 text-left">
          <div className="flex items-center justify-between">
            <p className="text-[10px] font-black uppercase tracking-widest text-slate-400">
              Liveness check
            </p>
            <p className={`text-xs font-black ${livenessPassed ? "text-emerald-600" : "text-[#1148ad]"}`}>
              {livenessPassed ? "Passed" : `${livenessProgress}%`}
            </p>
          </div>
          <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200">
            <div
              className={`h-full rounded-full transition-all duration-300 ${livenessPassed ? "bg-emerald-500" : "bg-[#1148ad]"}`}
              style={{ width: `${livenessProgress}%` }}
            />
          </div>
          <p className="mt-2 text-[11px] font-bold text-slate-400">
            Move your head slightly left and right before verifying.
          </p>
        </div>

        {isMatching && !isEnrollment && (
          <div className="mt-3 overflow-hidden rounded-xl border border-blue-100 bg-gradient-to-br from-blue-50 via-white to-cyan-50 p-3 text-left shadow-sm">
            <div className="flex items-center gap-3">
              <div className="relative flex size-9 items-center justify-center rounded-xl bg-[#1148ad] text-white shadow-lg shadow-blue-500/20">
                <div className="absolute inset-0 rounded-xl border border-white/40 animate-ping" />
                <Loader2 className="h-4 w-4 animate-spin" />
              </div>
              <div className="min-w-0">
                <p className="text-[10px] font-black uppercase tracking-widest text-[#1148ad]">
                  Matching biometric profile
                </p>
                <p className="mt-1 text-xs font-bold text-slate-500">
                  {success ? "Identity confirmed. Opening the form." : "Comparing your live face with the saved profile."}
                </p>
              </div>
            </div>

            <div className="mt-3 space-y-2">
              <div className="h-2 overflow-hidden rounded-full bg-slate-200">
                <div
                  className={`h-full rounded-full transition-all duration-500 ${matchBarColor}`}
                  style={{ width: `${matchProgress}%` }}
                />
              </div>
              <div className="grid grid-cols-3 gap-1.5 text-center">
                <div className="rounded-lg bg-white/80 px-2 py-1.5">
                  <p className="text-[9px] font-black uppercase text-blue-400">Scan</p>
                  <p className="text-[10px] font-bold text-slate-500">complete</p>
                </div>
                <div className="rounded-lg bg-white/80 px-2 py-1.5">
                  <p className="text-[9px] font-black uppercase text-blue-400">Compare</p>
                  <p className="text-[10px] font-bold text-slate-500">{success ? "complete" : "running"}</p>
                </div>
                <div className="rounded-lg bg-white/80 px-2 py-1.5">
                  <p className="text-[9px] font-black uppercase text-blue-400">Result</p>
                  <p className="text-[10px] font-bold text-slate-500">{success ? "approved" : "pending"}</p>
                </div>
              </div>
            </div>
          </div>
        )}

        <button
          type="button"
          onClick={captureFace}
          disabled={!modelsLoaded || isMatching || !livenessPassed || isBlocked}
          className="mt-4 w-full rounded-xl bg-[#1148ad] px-4 py-3 text-sm font-black text-white disabled:opacity-50 flex items-center justify-center gap-2"
        >
          {isPending ? <Loader2 className="w-4 h-4 animate-spin" /> : <Camera className="w-4 h-4" />}
          {livenessPassed
            ? isEnrollment
              ? "Register Face"
              : "Verify Face"
            : "Complete Liveness Check"}
        </button>

        <div className="mt-3 flex items-center justify-center gap-2 text-[10px] font-black uppercase tracking-widest text-emerald-600">
          <CheckCircle2 className="w-3.5 h-3.5" />
          Secure biometric check
        </div>
      </div>
    </div>
  );
};
