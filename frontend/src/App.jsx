import './App.css'

function App() {
  return (
    <main className="page">
      <nav className="nav" aria-label="Navigasi utama">
        <a className="brand" href="/" aria-label="MyBox beranda">
          <span className="brand-mark">M</span>
          <span>MyBox</span>
        </a>
        <div className="nav-links">
          <a href="#fitur">Fitur</a>
          <a href="#tentang">Tentang</a>
          <a className="nav-cta" href="#mulai">Mulai gratis</a>
        </div>
      </nav>

      <section className="hero" aria-labelledby="title">
        <span className="badge">RUANG KERJA DIGITAL</span>
        <h1 id="title">Semua yang penting,<br /><em>di satu tempat.</em></h1>
        <p className="hero-copy">MyBox membantu kamu menyimpan, mengatur, dan menemukan kembali hal-hal yang berarti—tanpa kerumitan.</p>
        <div className="actions" id="mulai">
          <a className="button primary" href="#fitur">Jelajahi MyBox <span aria-hidden="true">→</span></a>
          <a className="button ghost" href="#tentang">Pelajari lebih lanjut</a>
        </div>
      </section>

      <section className="feature-section" id="fitur" aria-label="Fitur MyBox">
        <div className="feature-grid">
          <article className="feature-card">
            <span className="feature-icon">✦</span>
            <h2>Sederhana dan fokus</h2>
            <p>Antarmuka bersih yang memberi ruang untuk ide-ide kamu berkembang.</p>
          </article>
          <article className="feature-card">
            <span className="feature-icon">⌁</span>
            <h2>Terorganisir rapi</h2>
            <p>Temukan apa yang kamu butuhkan dengan cepat, kapan pun kamu mau.</p>
          </article>
          <article className="feature-card">
            <span className="feature-icon">◌</span>
            <h2>Dibuat untukmu</h2>
            <p>Ruang fleksibel untuk bekerja, berpikir, dan menyimpan inspirasi.</p>
          </article>
        </div>
      </section>

      <footer id="tentang">© 2026 MyBox <span>•</span> Ruang untuk hal-hal yang berarti.</footer>
    </main>
  )
}

export default App
