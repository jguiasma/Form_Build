import { Footer } from "../components/layout/Footer";
import { Navbar } from "../components/layout/Navbar";
import { Features } from "../components/home/Features";
import { Hero } from "../components/home/Hero";

export default function ProductPage() {
  return (
    <div className="min-h-screen bg-white selection:bg-blue-100 selection:text-blue-900">
      <Navbar />
      <main>
        <Hero />
        <Features />
      </main>
      <Footer />
    </div>
  );
}
