<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Daawasho — Upptäck korta videor med AI-driven personalisering och autoplay.">
    <title>Daawasho - Kort-video-plattform med AI</title>
    <link rel="preload" href="frontend/css/landing.css" as="style" onload="this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="frontend/css/landing.css"></noscript>
</head>
<body>
    <?php
    // Starta session och skicka vidare inloggad användare.
    session_start();
    
    if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
        header("Location: feed.php");
        exit();
    }
    ?>
    
    <!-- Visa hero-sektion med huvudbudskap. -->
    <section class="hero">
        <div class="hero-content">
            <div class="logo-large">
                <span class="logo-icon">▶</span>
                <h1>Daawasho</h1>
            </div>
            
            <!-- Presentera värdeerbjudandet tydligt. -->
            <p class="tagline">
                Upptäck korta videor med AI-driven personalisering
            </p>
            
            <!-- Förklara kort vad plattformen gör. -->
            <p class="description">
                En modern plattform för kort-video-innehåll. Titta, dela och upptäck innehåll anpassat för dig med vårt smarta AI-rekommendationssystem.
            </p>
            
            <!-- Visa primära navigeringsval. -->
            <div class="cta-buttons">
                <a href="feed.php" class="btn btn-primary">
                    Börja titta
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" style="vertical-align: middle; margin-left: 8px;">
                        <path d="M8 5v14l11-7z"></path>
                    </svg>
                </a>
                <a href="explore.php" class="btn btn-secondary">
                    Utforska
                </a>
                <a href="trending.php" class="btn btn-secondary">
                    Trending
                </a>
                <a href="#features" class="btn btn-secondary">
                    Läs mer
                </a>
            </div>
        </div>
        
        <!-- Visa en visuell mockup av appupplevelsen. -->
        <div class="hero-visual">
            <div class="phone-mockup">
                <div class="phone-frame">
                    <div class="phone-screen">
                        <div class="video-preview">
                            <div class="video-placeholder">
                                <span class="play-icon">▶</span>
                            </div>
                            <div class="video-info">
                                <h3>Trending Video</h3>
                                <p>AI-rekommenderat innehåll</p>
                            </div>
                            <div class="video-actions">
                                <div class="action">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path>
                                    </svg>
                                    <small>1.2K</small>
                                </div>
                                <div class="action">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                                    </svg>
                                    <small>234</small>
                                </div>
                                <div class="action">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <small>5.4K</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Visa huvudfunktioner i plattformen. -->
    <section id="features" class="features">
        <h2>Funktioner</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">🤖</div>
                <h3>AI-Rekommendationer</h3>
                <p>Smart algoritm som lär sig dina preferenser och visar videor du älskar</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">⚡</div>
                <h3>Snabbt & Smidigt</h3>
                <p>Swipe-baserad navigation för sömlös video-upplevelse</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                        <line x1="12" y1="18" x2="12.01" y2="18"></line>
                    </svg>
                </div>
                <h3>Mobile-First</h3>
                <p>Optimerad för mobil med vertikal videoformat</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <circle cx="12" cy="12" r="6"></circle>
                        <circle cx="12" cy="12" r="2"></circle>
                    </svg>
                </div>
                <h3>Personligt Feed</h3>
                <p>Innehåll anpassat efter dina intressen och visningsvanor</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="M21 21l-4.35-4.35"></path>
                    </svg>
                </div>
                <h3>Sök & Upptäck</h3>
                <p>Hitta videor via kategorier, taggar och trending-innehåll</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                    </svg>
                </div>
                <h3>Spara Favoriter</h3>
                <p>Spara videor för senare och bygg din egen samling</p>
            </div>
        </div>
    </section>
    
    <!-- Visa stegen för hur tjänsten fungerar. -->
    <section class="how-it-works">
        <h2>Hur det fungerar</h2>
        <div class="steps">
            <div class="step">
                <div class="step-number">1</div>
                <h3>Skapa konto</h3>
                <p>Registrera dig gratis på några sekunder</p>
            </div>
            
            <div class="step-arrow">→</div>
            
            <div class="step">
                <div class="step-number">2</div>
                <h3>Titta på videor</h3>
                <p>Börja titta och interagera med innehåll</p>
            </div>
            
            <div class="step-arrow">→</div>
            
            <div class="step">
                <div class="step-number">3</div>
                <h3>AI lär sig</h3>
                <p>Systemet anpassar rekommendationer efter dig</p>
            </div>
        </div>
    </section>
    
    <!-- Visa snabb statistik i landningssidan. -->
    <section class="stats">
        <div class="stat">
            <h3>500+</h3>
            <p>Videor</p>
        </div>
        <div class="stat">
            <h3>∞</h3>
            <p>Kategorier</p>
        </div>
        <div class="stat">
            <h3>AI</h3>
            <p>Driven</p>
        </div>
        <div class="stat">
            <h3>⚡</h3>
            <p>Snabb</p>
        </div>
    </section>
    
    <!-- Visa call-to-action för att börja titta. -->
    <section class="cta-section">
        <h2>Redo att börja?</h2>
        <p>Gå med i Daawasho och upptäck innehåll anpassat för dig</p>
        <a href="feed.php" class="btn btn-primary btn-large">
            Börja titta
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" style="vertical-align: middle; margin-left: 10px;">
                <path d="M8 5v14l11-7z"></path>
            </svg>
        </a>
    </section>
    
    <!-- Visa footer med länkar och info. -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-brand">
                <h3>▶ Daawasho</h3>
                <p>Kort-video-plattform med AI</p>
            </div>
            <div class="footer-links">
                <a href="auth.php">Logga in</a>
                <a href="explore.php">Utforska</a>
                <a href="trending.php">Trending</a>
                <a href="#features">Funktioner</a>
                <a href="#how-it-works">Hur det fungerar</a>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 Daawasho. Gymnasiearbete.</p>
        </div>
    </footer>
</body>
</html>
