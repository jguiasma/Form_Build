export const Footer = () => {
  return (
    <footer className="bg-white border-t border-gray-100 py-8">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
        <img src="/logo.png" alt="FormBuilder" className="h-12 w-auto object-contain" />

        <p className="text-gray-500 text-sm text-center">
          Create, publish and track dynamic forms.
        </p>

        <p className="text-gray-400 text-xs font-medium">
          © 2026 FormBuilder
        </p>
      </div>
    </footer>
  );
};
