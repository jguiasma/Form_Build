import { CheckCircle2, Download, ShieldCheck } from "lucide-react";
import { motion } from "framer-motion";
import type {
  PublicFormSchema,
  PublicFormValues,
} from "../types/public-form.types";

type Props = {
  schema?: PublicFormSchema;
  values: PublicFormValues;
  responseId: number | null;
};

const escapeHtml = (value: any) =>
  String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");

const formatValue = (value: any) => {
  if (Array.isArray(value)) return value.join(", ");
  if (value instanceof File) return value.name;
  if (value instanceof FileList) return Array.from(value).map((file) => file.name).join(", ");
  return value ?? "-";
};

const slugify = (value: string) =>
  value
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "");

export const PublicFormSuccess = ({ schema, values, responseId }: Props) => {
  const downloadPdf = () => {
    const submittedAt = new Date().toLocaleString();
    const submissionCode = `#FB-${responseId || "N/A"}-X`;
    const fileTitle = `${slugify(schema?.title || "form")}-${responseId || "submission"}`;

    const stepSections = (schema?.steps || []).map((step, index) => {
      const fields = (step.fields || []).filter(
        (field) => !["button", "submit", "divider"].includes(field.type)
      );

      const rows = fields.map((field) => `
        <div class="answer-row">
          <div>
            <p class="field-label">${escapeHtml(field.label)}</p>
            ${field.description ? `<p class="field-description">${escapeHtml(field.description)}</p>` : ""}
          </div>
          <p class="field-value">${escapeHtml(formatValue(values[field.id!]))}</p>
        </div>
      `).join("");

      return `
        <section class="step-section">
          <div class="step-header">
            <span class="step-number">Step ${index + 1}</span>
            <div>
              <h2>${escapeHtml(step.title || `Step ${index + 1}`)}</h2>
              ${step.description ? `<p>${escapeHtml(step.description)}</p>` : ""}
            </div>
          </div>
          <div class="answers">
            ${rows || '<p class="empty">No answers available for this step.</p>'}
          </div>
        </section>
      `;
    }).join("");

    const printWindow = window.open("", "_blank", "width=900,height=700");
    if (!printWindow) return;

    printWindow.document.write(`
      <!doctype html>
      <html>
        <head>
          <title>${escapeHtml(fileTitle)}</title>
          <style>
            * { box-sizing: border-box; }
            body {
              font-family: Arial, sans-serif;
              color: #0f172a;
              margin: 0;
              background: #f8fafc;
            }
            .page {
              max-width: 900px;
              margin: 0 auto;
              padding: 32px;
              background: #ffffff;
              min-height: 100vh;
            }
            .header {
              border-bottom: 3px solid #1148ad;
              padding-bottom: 20px;
              margin-bottom: 22px;
            }
            .brand {
              color: #1148ad;
              font-size: 11px;
              font-weight: 800;
              letter-spacing: .14em;
              text-transform: uppercase;
              margin-bottom: 10px;
            }
            h1 {
              margin: 0;
              font-size: 28px;
              line-height: 1.2;
            }
            .description {
              margin: 10px 0 0;
              color: #64748b;
              font-size: 13px;
              line-height: 1.6;
            }
            .meta-grid {
              display: grid;
              grid-template-columns: repeat(3, 1fr);
              gap: 10px;
              margin: 18px 0 28px;
            }
            .meta-card {
              border: 1px solid #e2e8f0;
              border-radius: 12px;
              padding: 12px;
              background: #f8fafc;
            }
            .meta-label {
              margin: 0 0 5px;
              color: #94a3b8;
              font-size: 9px;
              font-weight: 800;
              letter-spacing: .12em;
              text-transform: uppercase;
            }
            .meta-value {
              margin: 0;
              color: #0f172a;
              font-size: 12px;
              font-weight: 700;
              overflow-wrap: anywhere;
            }
            .step-section {
              border: 1px solid #e2e8f0;
              border-radius: 16px;
              margin-bottom: 18px;
              overflow: hidden;
              break-inside: avoid;
            }
            .step-header {
              display: flex;
              gap: 12px;
              align-items: flex-start;
              padding: 14px 16px;
              background: #eff6ff;
              border-bottom: 1px solid #dbeafe;
            }
            .step-number {
              display: inline-flex;
              min-width: 58px;
              justify-content: center;
              border-radius: 999px;
              background: #1148ad;
              color: #ffffff;
              padding: 5px 8px;
              font-size: 9px;
              font-weight: 800;
              text-transform: uppercase;
              letter-spacing: .08em;
            }
            h2 {
              margin: 0;
              font-size: 15px;
              color: #0f172a;
            }
            .step-header p {
              margin: 4px 0 0;
              color: #64748b;
              font-size: 11px;
              line-height: 1.5;
            }
            .answers { padding: 4px 16px; }
            .answer-row {
              display: grid;
              grid-template-columns: 38% 1fr;
              gap: 18px;
              padding: 12px 0;
              border-bottom: 1px solid #f1f5f9;
            }
            .answer-row:last-child { border-bottom: 0; }
            .field-label {
              margin: 0;
              color: #334155;
              font-size: 12px;
              font-weight: 800;
            }
            .field-description {
              margin: 4px 0 0;
              color: #94a3b8;
              font-size: 10px;
              line-height: 1.4;
            }
            .field-value {
              margin: 0;
              color: #0f172a;
              font-size: 12px;
              line-height: 1.5;
              white-space: pre-wrap;
              overflow-wrap: anywhere;
            }
            .empty {
              color: #94a3b8;
              font-size: 12px;
              font-weight: 700;
            }
            .footer {
              margin-top: 28px;
              padding-top: 14px;
              border-top: 1px solid #e2e8f0;
              font-size: 10px;
              color: #94a3b8;
              text-align: center;
            }
            @media print {
              body { background: #ffffff; }
              .page { padding: 20px; }
              .meta-grid { grid-template-columns: repeat(3, 1fr); }
            }
          </style>
        </head>
        <body>
          <div class="page">
            <div class="header">
              <p class="brand">FormBuilder submission</p>
              <h1>${escapeHtml(schema?.title || "Form Submission")}</h1>
              ${schema?.description ? `<p class="description">${escapeHtml(schema.description)}</p>` : ""}
            </div>

            <div class="meta-grid">
              <div class="meta-card">
                <p class="meta-label">Submission</p>
                <p class="meta-value">${escapeHtml(submissionCode)}</p>
              </div>
              <div class="meta-card">
                <p class="meta-label">Submitted at</p>
                <p class="meta-value">${escapeHtml(submittedAt)}</p>
              </div>
              <div class="meta-card">
                <p class="meta-label">Version</p>
                <p class="meta-value">${escapeHtml(schema?.version ? `v${schema.version}` : "N/A")}</p>
              </div>
            </div>

            ${stepSections || '<p class="empty">No answers available.</p>'}

            <div class="footer">Generated by FormBuilder.</div>
          </div>
          <script>
            window.onload = function () {
              window.print();
            };
          </script>
        </body>
      </html>
    `);

    printWindow.document.close();
  };

  return (
    <div className="min-h-screen bg-[#f8fbfe] flex flex-col items-center justify-center p-4 text-center">
      <motion.div
        initial={{ scale: 0.8, opacity: 0 }}
        animate={{ scale: 1, opacity: 1 }}
        className="bg-white p-12 rounded-[3rem] shadow-2xl shadow-blue-500/10 border border-slate-100 max-w-lg w-full"
      >
        <div className="size-24 bg-emerald-50 rounded-full flex items-center justify-center text-emerald-500 mx-auto mb-8 shadow-inner">
          <CheckCircle2 className="w-12 h-12" />
        </div>
        <h1 className="text-3xl font-black text-slate-900 mb-4 tracking-tight">
          Submission Received!
        </h1>
        <p className="text-slate-500 mb-8 font-medium">
          Thank you for filling out the form. Your response has been securely saved.
        </p>
        <button
          type="button"
          onClick={downloadPdf}
          className="mb-8 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-[#1148ad] px-5 py-4 text-sm font-black text-white shadow-lg shadow-blue-500/20 transition-all hover:bg-[#0033cc] active:scale-95"
        >
          <Download className="h-4 w-4" />
          Download Submission PDF
        </button>
        <div className="pt-6 border-t border-slate-50 flex flex-col items-center gap-4">
          <div className="flex items-center gap-2 text-slate-400">
            <ShieldCheck className="w-4 h-4" />
            <span className="text-[10px] font-black uppercase tracking-widest">
              Secure FormBuilder Transmission
            </span>
          </div>
          <p className="text-[9px] font-bold text-slate-300 uppercase tracking-[0.2em]">
            Powered by FormBuilder
          </p>
        </div>
      </motion.div>
    </div>
  );
};
