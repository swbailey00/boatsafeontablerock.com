<?php
require_once __DIR__ . '/secure-config.php';
$page_title      = 'Home';
$meta_description = 'Table Rock Lake\'s trusted boating safety course. NASBLA-certified instruction by US Coast Guard Auxiliary volunteers. Just $10. Register for the next class today.';
$og_title        = 'Table Rock Lake\'s Trusted Boating Safety Course — $10';
$og_description  = 'In-person, NASBLA-certified boating safety courses taught by US Coast Guard Auxiliary instructors. Only $10. Serving Table Rock Lake, Missouri.';
include __DIR__ . '/header.php';
?>
<style>
@media (prefers-color-scheme: dark) {
  .home-class-item {
    background: #1A2B3C !important;
    border-color: #374151 !important;
    border-left-color: var(--water-blue) !important;
  }
  .home-class-item h4 { color: var(--water-blue) !important; }
}
</style>

<main id="main-content" role="main" tabindex="-1">

  <!-- ================================================
       HERO SECTION
       ================================================ -->
  <section class="hero" aria-labelledby="hero-heading">
    <div class="hero-content">
      <h1 id="hero-heading">Table Rock Lake's Trusted Boating Safety Course</h1>
      <p>
        NASBLA-certified boating safety education taught by certified US Coast Guard Auxiliary instructors.
        In-person classes designed for Table Rock Lake — <strong>just $10</strong>.
      </p>
      <a href="/classes" class="btn btn-primary" aria-describedby="hero-heading">View Upcoming Classes</a>
    </div>
  </section>

  <!-- ================================================
       TRUST BADGES
       ================================================ -->
  <section class="section" style="padding:var(--space-xl) 0;" aria-label="Certifications and affiliations">
    <div class="container">
      <div class="trust-badges">
        <div class="trust-badge">
          <div class="trust-badge-icon" aria-hidden="true">🏛️</div>
          <div>NASBLA<br>Approved</div>
        </div>
        <div class="trust-badge">
          <div class="trust-badge-icon" aria-hidden="true">⚓</div>
          <div>US Coast Guard<br>Auxiliary</div>
        </div>
        <div class="trust-badge">
          <div class="trust-badge-icon" aria-hidden="true">🦅</div>
          <div>Missouri State<br>Recognized</div>
        </div>
        <div class="trust-badge">
          <div class="trust-badge-icon" aria-hidden="true">👨‍🏫</div>
          <div>Certified<br>Instructors</div>
        </div>
        <div class="trust-badge">
          <div class="trust-badge-icon" aria-hidden="true">💲</div>
          <div>Only<br>$10</div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================================================
       FEATURES SECTION
       ================================================ -->
  <section class="section" style="background-color:var(--light-gray);" aria-labelledby="features-heading">
    <div class="container">
      <header class="section-header">
        <h2 id="features-heading" class="section-title">Why Choose Our Boating Safety Course?</h2>
        <p class="section-subtitle">Local expertise, certified instruction, and the best price in the Ozarks.</p>
      </header>

      <div class="features" role="list" aria-label="Course features">
        <article class="feature-card" role="listitem">
          <div class="feature-icon" aria-hidden="true">🎓</div>
          <h3>Certified Instruction</h3>
          <p>Learn from qualified US Coast Guard Auxiliary instructors with extensive maritime experience and official certification from the Coast Guard Institute.</p>
        </article>

        <article class="feature-card" role="listitem">
          <div class="feature-icon" aria-hidden="true">🌊</div>
          <h3>Table Rock Lake Specific</h3>
          <p>We cover local hazards, no-wake zones, Corps of Engineers regulations, and the unique conditions of Table Rock Lake — knowledge no online course can replicate.</p>
        </article>

        <article class="feature-card" role="listitem">
          <div class="feature-icon" aria-hidden="true">📜</div>
          <h3>Official Certification</h3>
          <p>Complete our NASBLA-approved 8-hour course and receive a Missouri-recognized boating safety certificate the same day. Accepted throughout the US.</p>
        </article>

        <article class="feature-card" role="listitem">
          <div class="feature-icon" aria-hidden="true">💲</div>
          <h3>Just $10</h3>
          <p>Our $10 course fee (cash or check at the door) is a fraction of the cost of online-only alternatives. Quality in-person instruction at a volunteer price.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- ================================================
       SAFETY STATISTICS
       ================================================ -->
  <section class="section" aria-labelledby="stats-heading">
    <div class="container">
      <article class="card">
        <header class="card-header">
          <h2 id="stats-heading" class="card-title">Why Boating Education Saves Lives</h2>
        </header>

        <p>The Boat Safe on Table Rock Lake program is an official initiative of the <strong>Kimberling City Flotilla</strong> of the US Coast Guard Auxiliary. Our mission is to provide comprehensive boating safety education that prevents accidents and saves lives on the water.</p>

        <aside style="background-color:var(--light-gray);padding:var(--space-xl);border-radius:var(--radius-md);margin:var(--space-xl) 0;" aria-label="Boating safety statistics">
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:var(--space-lg);" role="list">
            <div style="text-align:center;" role="listitem">
              <div style="font-size:2.5rem;font-weight:800;color:var(--safety-orange);" aria-label="85 percent">85%</div>
              <p style="margin:0;font-size:0.9rem;">of boating accidents are preventable with proper education</p>
            </div>
            <div style="text-align:center;" role="listitem">
              <div style="font-size:2.5rem;font-weight:800;color:var(--marine-blue);" aria-label="70 percent">70%</div>
              <p style="margin:0;font-size:0.9rem;">of boating fatalities involve operators with no safety training</p>
            </div>
            <div style="text-align:center;" role="listitem">
              <div style="font-size:2.5rem;font-weight:800;color:var(--uscg-blue);" aria-label="500 plus">500+</div>
              <p style="margin:0;font-size:0.9rem;">students trained annually by our certified instructors</p>
            </div>
          </div>
        </aside>
      </article>
    </div>
  </section>

  <!-- ================================================
       TESTIMONIALS
       ================================================ -->
  <section class="section" style="background-color:var(--light-gray);" aria-labelledby="testimonials-heading">
    <div class="container">
      <header class="section-header">
        <h2 id="testimonials-heading" class="section-title" style="color:var(--dark-gray)!important;">What Our Students Say</h2>
        <p class="section-subtitle">Hear from local boaters who've taken our course.</p>
      </header>

      <!-- TODO: Replace these placeholders with real testimonials from past students -->
      <div class="testimonials-grid">
        <div class="testimonial-card">
          <p class="testimonial-quote">Our whole family took this class before our first summer on Table Rock Lake. The instructors knew every cove and hazard by name. Worth every penny — and then some.</p>
          <div class="testimonial-author">Mike T.</div>
          <div class="testimonial-author-detail">Branson, MO — Family Boater</div>
        </div>

        <div class="testimonial-card">
          <p class="testimonial-quote">I've boated for years but never had formal training. This one-day class filled in so many gaps. I finally understand the rules of the water, not just the habits I picked up.</p>
          <div class="testimonial-author">Sandra K.</div>
          <div class="testimonial-author-detail">Kimberling City, MO — Experienced Boater</div>
        </div>

        <div class="testimonial-card">
          <p class="testimonial-quote">My 14-year-old needed certification to operate our boat. The instructors were patient, engaging, and clearly passionate about safety. He passed the same day. Highly recommend.</p>
          <div class="testimonial-author">David R.</div>
          <div class="testimonial-author-detail">Springfield, MO — Parent</div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================================================
       UPCOMING CLASSES
       ================================================ -->
  <section class="section" aria-labelledby="classes-heading">
    <div class="container">
      <article class="card">
        <header class="card-header">
          <h2 id="classes-heading" class="card-title">Upcoming Safety Classes</h2>
        </header>

        <?php
        require_once __DIR__ . '/database.php';
        $db  = new Database();
        $pdo = $db->getConnection();

        $stmt = $pdo->prepare('SELECT * FROM classes WHERE published = 1 AND datetime > datetime("now") ORDER BY datetime LIMIT 3');
        $stmt->execute();
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Show waitlist notice if waitlisted=1 redirect came in
        if (isset($_GET['waitlisted']) && $_GET['waitlisted'] === '1'):
        ?>
          <div class="alert alert-success" role="alert"><span aria-hidden="true">✅</span> You're on the list! We'll email you as soon as a new class is scheduled.</div>
        <?php endif; ?>

        <?php if (count($classes) > 0): ?>
          <div style="display:grid;gap:var(--space-md);margin-bottom:var(--space-lg);">
            <?php foreach ($classes as $class):
              $dt  = new DateTime($class['datetime']);
              $fmt = $dt->format('l, F j, Y \a\t g:i A');

              $stmt_count = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE class_id = ? AND status = "registered"');
              $stmt_count->execute([$class['id']]);
              $registered = $stmt_count->fetchColumn();
              $available  = $class['capacity'] - $registered;
            ?>
              <div class="home-class-item" style="border:1px solid var(--border-gray);border-radius:var(--radius-md);padding:var(--space-lg);background:var(--white);border-left:4px solid var(--marine-blue);">
                <h4 style="margin-bottom:var(--space-sm);color:var(--marine-blue);"><?php echo htmlspecialchars($class['name']); ?></h4>
                <p style="margin-bottom:var(--space-xs);"><span aria-hidden="true">📅</span> <strong><?php echo htmlspecialchars($fmt); ?></strong></p>
                <p style="margin-bottom:var(--space-xs);"><span aria-hidden="true">📍</span> <?php echo htmlspecialchars($class['location']); ?></p>
                <p style="margin-bottom:var(--space-sm);">
                  <?php if ($available > 0): ?>
                    <span class="class-card__spots class-card__spots--available"><span aria-hidden="true">✅</span> <?php echo (int)$available; ?> spots available</span>
                  <?php else: ?>
                    <span class="class-card__spots class-card__spots--full"><span aria-hidden="true">⏳</span> Full — waitlist available</span>
                  <?php endif; ?>
                </p>
                <a href="/register?class_id=<?php echo (int)$class['id']; ?>" class="btn btn-primary" style="font-size:0.9rem;padding:var(--space-sm) var(--space-lg);min-width:0;width:auto;animation:none;">Register for this Class</a>
              </div>
            <?php endforeach; ?>
          </div>
          <div style="text-align:center;">
            <a href="/classes" class="btn btn-secondary">View All Classes &amp; Register</a>
          </div>

        <?php else: ?>
          <!-- No classes — show waitlist capture instead of dead-end -->
          <div class="waitlist-notice">
            <h3>Classes Being Scheduled Now</h3>
            <p>We run classes throughout the spring, summer, and fall. Enter your email and we'll notify you the moment a new session opens — usually within a few weeks.</p>
            <form class="waitlist-form" action="/process-waitlist" method="POST" aria-label="Email waitlist signup">
              <?php $wl_csrf = generateCSRFToken(); ?>
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($wl_csrf); ?>">
              <input type="hidden" name="redirect_to" value="/">
              <!-- Honeypot -->
              <div class="visually-hidden" aria-hidden="true">
                <label for="wl_website">Website</label>
                <input type="text" id="wl_website" name="website" tabindex="-1" autocomplete="off">
              </div>
              <input type="email" name="email" placeholder="your@email.com" required aria-label="Your email address" autocomplete="email">
              <button type="submit" class="btn btn-primary" style="animation:none;min-width:0;">Notify Me</button>
            </form>
          </div>
        <?php endif; ?>
      </article>
    </div>
  </section>

  <!-- ================================================
       SAFETY RESOURCES CTA
       ================================================ -->
  <section class="section" style="background:linear-gradient(135deg,var(--marine-blue) 0%,var(--water-blue) 100%);color:var(--white);" aria-labelledby="resources-heading">
    <div class="container">
      <div style="text-align:center;max-width:620px;margin:0 auto;">
        <h2 id="resources-heading" style="color:var(--white);font-size:2rem;margin-bottom:var(--space-lg);">Essential Safety Resources</h2>
        <p style="font-size:1.1rem;margin-bottom:var(--space-xl);color:rgba(255,255,255,0.9);">
          Download our comprehensive boating safety checklist and emergency procedures guide.
          These resources are essential for every trip on Table Rock Lake.
        </p>
        <nav aria-label="Safety resource downloads">
          <div style="display:flex;gap:var(--space-lg);justify-content:center;flex-wrap:wrap;">
            <a href="/BoatingSafetyChecklist.pdf" class="btn btn-outline" target="_blank" rel="noopener"><span aria-hidden="true">📋</span> Safety Checklist (PDF)<span class="visually-hidden"> (opens in new tab)</span></a>
            <a href="/safety-tips" class="btn btn-outline"><span aria-hidden="true">🛟</span> Emergency Procedures</a>
          </div>
        </nav>
      </div>
    </div>
  </section>

</main>

<?php include __DIR__ . '/footer.php'; ?>
