<?php
require_once __DIR__ . '/secure-config.php';
require_once __DIR__ . '/database.php';

$page_title       = 'Classes';
$meta_description = 'View upcoming boating safety classes at Table Rock Lake. NASBLA-approved, 6-hour courses by US Coast Guard Auxiliary instructors. Just $20. Register online.';
$og_title         = 'Upcoming Boating Safety Classes — Table Rock Lake';
$og_description   = 'In-person boating safety classes at Table Rock Lake, MO. NASBLA-certified, taught by USCG Auxiliary instructors. $20 per person. View schedule and register.';

// Build EducationEvent schema for upcoming published classes
$db     = new Database();
$pdo    = $db->getConnection();
$stmt   = $pdo->prepare('SELECT * FROM classes WHERE published = 1 AND datetime > datetime("now") ORDER BY datetime');
$stmt->execute();
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Registration count map
$reg_counts = [];
foreach ($classes as $class) {
    $sc = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE class_id = ? AND status = "registered"');
    $sc->execute([$class['id']]);
    $reg_counts[$class['id']] = (int)$sc->fetchColumn();
}

// Build JSON-LD schema for all classes
$events_schema = [];
foreach ($classes as $class) {
    $dt = new DateTime($class['datetime']);
    $events_schema[] = [
        '@context'    => 'https://schema.org',
        '@type'       => 'EducationEvent',
        'name'        => $class['name'],
        'description' => $class['description'] ?? 'NASBLA-approved 6-hour boating safety certification course by US Coast Guard Auxiliary instructors.',
        'startDate'   => $dt->format('c'),
        'endDate'     => (clone $dt)->modify('+6 hours')->format('c'),
        'organizer'   => [
            '@type' => 'Organization',
            'name'  => 'Kimberling City Flotilla, US Coast Guard Auxiliary',
            'url'   => 'https://boatsafeontablerock.com',
        ],
        'location' => [
            '@type'   => 'Place',
            'name'    => $class['location'],
            'address' => [
                '@type'           => 'PostalAddress',
                'addressLocality' => 'Kimberling City',
                'addressRegion'   => 'MO',
                'addressCountry'  => 'US',
            ],
        ],
        'offers' => [
            '@type'         => 'Offer',
            'price'         => '20',
            'priceCurrency' => 'USD',
            'availability'  => $reg_counts[$class['id']] < $class['capacity']
                ? 'https://schema.org/InStock'
                : 'https://schema.org/SoldOut',
        ],
        'eventStatus' => 'https://schema.org/EventScheduled',
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    ];
}

// Inject JSON-LD via $extra_head
$extra_head = '';
foreach ($events_schema as $event) {
    $extra_head .= '<script type="application/ld+json">' . json_encode($event, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>' . "\n";
}

include __DIR__ . '/header.php';
?>

<main id="main-content" role="main" tabindex="-1">

  <section class="hero hero-sm" aria-labelledby="classes-hero-heading">
    <div class="hero-content">
      <h1 id="classes-hero-heading">Upcoming Boating Safety Classes</h1>
      <p>Browse our schedule, choose a class, and register in minutes.</p>
    </div>
  </section>

  <section class="section">
    <div class="container">

      <!-- Course quick-facts bar -->
      <div class="card" style="margin-bottom:var(--space-xl);">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:var(--space-lg);text-align:center;">
          <div>
            <div style="font-size:1.75rem;font-weight:800;color:var(--safety-orange);">$20</div>
            <div style="font-size:0.85rem;color:var(--medium-gray);">Per person (cash or check at door)</div>
          </div>
          <div>
            <div style="font-size:1.75rem;font-weight:800;color:var(--marine-blue);">6 hrs</div>
            <div style="font-size:0.85rem;color:var(--medium-gray);">Full-day course — earn cert same day</div>
          </div>
          <div>
            <div style="font-size:1.75rem;font-weight:800;color:var(--uscg-blue);">Age 12+</div>
            <div style="font-size:0.85rem;color:var(--medium-gray);">Under 18 needs parent/guardian</div>
          </div>
          <div>
            <div style="font-size:1.75rem;font-weight:800;color:var(--water-blue);">NASBLA</div>
            <div style="font-size:0.85rem;color:var(--medium-gray);">Approved — Missouri state recognized</div>
          </div>
        </div>
      </div>

      <?php if (isset($_GET['waitlisted']) && $_GET['waitlisted'] === '1'): ?>
        <div class="alert alert-success" role="alert"><span aria-hidden="true">✅</span> You're on the waitlist! We'll email you as soon as a new class is scheduled.</div>
      <?php endif; ?>

      <?php if (count($classes) > 0): ?>

        <h2 style="margin-bottom:var(--space-xl);">Available Classes</h2>
        <div class="classes-grid">
          <?php foreach ($classes as $class):
            $dt        = new DateTime($class['datetime']);
            $date_fmt  = $dt->format('l, F j, Y');
            $time_fmt  = $dt->format('g:i A');
            $registered = $reg_counts[$class['id']];
            $available  = $class['capacity'] - $registered;
            $is_full    = $available <= 0;
          ?>
          <article class="class-card">
            <h3 class="class-card__name"><?php echo htmlspecialchars($class['name']); ?></h3>

            <?php if (!empty($class['description'])): ?>
              <p class="class-card__description"><?php echo htmlspecialchars($class['description']); ?></p>
            <?php endif; ?>

            <div class="class-card__meta">
              <div class="class-card__meta-row">
                <span class="class-card__meta-label"><span aria-hidden="true">📅</span> Date:</span>
                <span><?php echo htmlspecialchars($date_fmt); ?></span>
              </div>
              <div class="class-card__meta-row">
                <span class="class-card__meta-label"><span aria-hidden="true">⏰</span> Time:</span>
                <span><?php
                  $end_dt  = (clone $dt)->modify('+6 hours');
                  $end_fmt = $end_dt->format('g:i A');
                  echo htmlspecialchars($time_fmt) . ' – approx. ' . htmlspecialchars($end_fmt);
                ?></span>
              </div>
              <div class="class-card__meta-row">
                <span class="class-card__meta-label"><span aria-hidden="true">📍</span> Where:</span>
                <span><?php echo htmlspecialchars($class['location']); ?></span>
              </div>
              <div class="class-card__meta-row">
                <span class="class-card__meta-label"><span aria-hidden="true">💰</span> Cost:</span>
                <span>$20 per person (cash or check at door)</span>
              </div>
              <div class="class-card__meta-row">
                <span class="class-card__meta-label"><span aria-hidden="true">🎟️</span> Spots:</span>
                <?php if ($is_full): ?>
                  <span class="class-card__spots class-card__spots--full"><span aria-hidden="true">⏳</span> Full — waitlist available</span>
                <?php else: ?>
                  <span class="class-card__spots class-card__spots--available"><span aria-hidden="true">✅</span> <?php echo (int)$available; ?> of <?php echo (int)$class['capacity']; ?> spots available</span>
                <?php endif; ?>
              </div>
            </div>

            <div class="class-card__actions">
              <a href="/register?class_id=<?php echo (int)$class['id']; ?>"
                 class="btn btn-primary" style="animation:none;min-width:0;flex:1;">
                <?php echo $is_full ? '<span aria-hidden="true">⏳</span> Join Waitlist' : '<span aria-hidden="true">✅</span> Register Now'; ?>
              </a>
              <a href="/generate-ics?class_id=<?php echo (int)$class['id']; ?>"
                 class="btn btn-secondary" style="min-width:0;flex:0 0 auto;"
                 aria-label="Add this class to your calendar"><span aria-hidden="true">📅</span> Add to Calendar</a>
            </div>
          </article>
          <?php endforeach; ?>
        </div>

      <?php else: ?>

        <!-- No classes — waitlist capture -->
        <div class="waitlist-notice">
          <h3>Classes Are Being Scheduled</h3>
          <p>We run boating safety classes throughout the spring, summer, and fall. Sign up below and we'll email you as soon as the next session is confirmed — typically within a few weeks.</p>
          <form class="waitlist-form" action="/process-waitlist" method="POST" aria-label="Waitlist signup form">
            <?php $wl_csrf = generateCSRFToken(); ?>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($wl_csrf); ?>">
            <input type="hidden" name="redirect_to" value="/classes">
            <div class="visually-hidden" aria-hidden="true">
              <label for="wl_website2">Website</label>
              <input type="text" id="wl_website2" name="website" tabindex="-1" autocomplete="off">
            </div>
            <input type="email" name="email" placeholder="your@email.com" required aria-label="Your email address" autocomplete="email">
            <button type="submit" class="btn btn-primary" style="animation:none;min-width:0;">Notify Me</button>
          </form>
        </div>

        <div style="margin-top:var(--space-2xl);">
          <h3 style="color:var(--marine-blue);margin-bottom:var(--space-md);">Can't wait? Contact us directly.</h3>
          <p>We can sometimes accommodate groups or schedule special sessions. Reach out and ask.</p>
          <a href="/contact" class="btn btn-secondary">Contact Us</a>
        </div>

      <?php endif; ?>

      <!-- What to expect section -->
      <div class="card" style="margin-top:var(--space-2xl);">
        <div class="card-header">
          <h2 class="card-title">What to Expect</h2>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:var(--space-xl);">
          <div>
            <h4 style="color:var(--marine-blue);margin-bottom:var(--space-sm);"><span aria-hidden="true">📋</span> What to Bring</h4>
            <ul style="padding-left:var(--space-lg);color:var(--dark-gray);">
              <li>Valid photo ID</li>
              <li>$20 fee (cash or check)</li>
              <li>Notebook and pen</li>
              <li>Lunch (light refreshments provided)</li>
            </ul>
          </div>
          <div>
            <h4 style="color:var(--marine-blue);margin-bottom:var(--space-sm);"><span aria-hidden="true">📚</span> What You'll Learn</h4>
            <ul style="padding-left:var(--space-lg);color:var(--dark-gray);">
              <li>Navigation rules &amp; right-of-way</li>
              <li>Emergency procedures</li>
              <li>Table Rock Lake-specific hazards</li>
              <li>Required equipment &amp; regulations</li>
              <li>Weather assessment</li>
            </ul>
          </div>
          <div>
            <h4 style="color:var(--marine-blue);margin-bottom:var(--space-sm);"><span aria-hidden="true">🎓</span> What You'll Receive</h4>
            <ul style="padding-left:var(--space-lg);color:var(--dark-gray);">
              <li>NASBLA-approved certification</li>
              <li>Missouri state-recognized certificate</li>
              <li>Accepted in all 50 states</li>
              <li>Issued the same day you complete the course</li>
            </ul>
          </div>
        </div>
      </div>

    </div>
  </section>

</main>

<?php include __DIR__ . '/footer.php'; ?>
