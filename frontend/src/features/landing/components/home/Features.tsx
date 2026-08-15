import { Bot, ClipboardCheck, Fingerprint, GitBranch, MousePointer2, ShieldCheck } from "lucide-react";
import { useTranslation } from "react-i18next";

export const Features = () => {
  const { t } = useTranslation();
  const features = [
    {
      title: t("features.drag_title"),
      description: t("features.drag_desc"),
      icon: MousePointer2,
    },
    {
      title: t("features.logic_title"),
      description: t("features.logic_desc"),
      icon: ShieldCheck,
    },
    {
      title: t("features.version_title"),
      description: t("features.version_desc"),
      icon: GitBranch,
    },
    {
      title: t("features.submission_title"),
      description: t("features.submission_desc"),
      icon: ClipboardCheck,
    },
    {
      title: t("features.ai_title"),
      description: t("features.ai_desc"),
      icon: Bot,
    },
    {
      title: t("features.biometric_title"),
      description: t("features.biometric_desc"),
      icon: Fingerprint,
    },
  ];

  return (
    <section id="features" className="py-20 bg-gray-50/70">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center mb-16">
        <h2 className="text-blue-600 font-bold uppercase tracking-widest text-xs mb-4">{t("features.label")}</h2>
        <h3 className="text-3xl md:text-4xl font-black text-gray-900 mb-6">{t("features.title")}</h3>
        <p className="text-gray-500 max-w-2xl mx-auto text-lg font-medium">
          {t("features.subtitle")}
        </p>
      </div>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
          {features.map((feature, idx) => (
            <div key={idx} className="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm transition-all group duration-300">
              <div className="w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center mb-5">
                <feature.icon className="w-6 h-6 text-blue-600" />
              </div>
              <h4 className="text-lg font-black text-gray-900 mb-3">{feature.title}</h4>
              <p className="text-gray-500 leading-relaxed font-medium text-sm">
                {feature.description}
              </p>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
};

