<?php
require_once __DIR__ . '/secure-config.php';
require_once __DIR__ . '/database.php';

// Validate required params
$class_id = filter_var($_GET['class_id'] ?? '', FILTER_VALIDATE_INT);
$status   = in_array($_GET['status'] ?? '', ['registered', 'waitlisted'], true) ? $_GET['status'] : '';
$name     = htmlspecialchars(strip_tags($_GET['name'] ?? ''));
$converted = ($_GET['converted'] ?? '') === '1';

if (!$class_id || !$status) {
    header('Location: /');
    exit;
}

$db   = new Database();
$pdo  = $db->getConnection();
$stmt = $pdo->prepare('SELECT * FROM classes WHERE id = ?');
$stmt->execute([$class_id]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$class) {
    header('Location: /');
    exit;
}

$dt             = new DateTime($class['datetime']);
$formatted_date = $dt->format('l, F j, Y');
$formatted_time = $dt->format('g:i A');

$page_title       = 'Registration Confirmed';
$meta_description = 'Your boating safety class registration has been confirmed. See details about your upcoming class at Table Rock Lake.';
$og_title         = 'You\'re Registered — Boat Safe on Table Rock Lake';
$og_description   = 'Registration confirmed for ' . htmlspecialchars($class['name']) . ' on ' . $formatted_date . '.';

include __DIR__ . '/header.php';
?>

<main id="main-content" role="main" tabindex="-1">

  <section class="section" style="padding-top:var(--space-2xl);">
    <div class="container">
      <div style="max-width:680px;margin:0 auto;">

        <div class="success-card">
          <div class="success-icon" aria-hidden="true">
            <?php echo $status === 'registered' ? '✅' : '⏳'; ?>
          </div>
          <h1 style="font-size:1.75rem;margin-bottom:var(--space-sm);">
            <?php if ($status === 'registered'): ?>
              <?php echo $name ? "You're registered, {$name}!" : "You're registered!"; ?>
            <?php else: ?>
              <?php echo $name ? "You're on the waitlist, {$name}!" : "You're on the waitlist!"; ?>
            <?php endif; ?>
          </h1>

          <?php if ($status === 'registered'): ?>
            <p style="font-size:1.05rem;color:var(--medium-gray);margin-bottom:0;">
              Your spot is confirmed. A confirmation email is on its way to you.
            </p>
          <?php else: ?>
            <p style="font-size:1.05rem;color:var(--medium-gray);margin-bottom:0;">
              This class is full, but you're on the waitlist. We'll email you immediately if a spot opens up.
            </p>
          <?php endif; ?>
        </div>

        <!-- Class details card -->
        <div class="card" style="margin-top:var(--space-xl);">
          <div class="card-header">
            <h2 class="card-title">Class Details</h2>
          </div>
          <div style="display:grid;gap:var(--space-sm);">
            <div style="display:flex;gap:var(--space-sm);align-items:baseline;">
              <span style="font-weight:700;min-width:90px;"><span aria-hidden="true">📚</span> Class:</span>
              <span><?php echo htmlspecialchars($class['name']); ?></span>
            </div>
            <div style="display:flex;gap:var(--space-sm);align-items:baseline;">
              <span style="font-weight:700;min-width:90px;"><span aria-hidden="true">📅</span> Date:</span>
              <span><?php echo htmlspecialchars($formatted_date); ?></span>
            </div>
            <div style="display:flex;gap:var(--space-sm);align-items:baseline;">
              <span style="font-weight:700;min-width:90px;"><span aria-hidden="true">⏰</span> Time:</span>
              <span><?php echo htmlspecialchars($formatted_time); ?> – approx. 5:00 PM</span>
            </div>
            <div style="display:flex;gap:var(--space-sm);align-items:baseline;">
              <span style="font-weight:700;min-width:90px;"><span aria-hidden="true">📍</span> Location:</span>
              <span><?php echo htmlspecialchars($class['location']); ?></span>
            </div>
            <div style="display:flex;gap:var(--space-sm);align-items:baseline;">
              <span style="font-weight:700;min-width:90px;"><span aria-hidden="true">💰</span> Fee:</span>
              <span>$10 — cash or check at the door</span>
            </div>
          </div>

          <div style="display:flex;gap:var(--space-md);flex-wrap:wrap;margin-top:var(--space-lg);">
            <a href="/generate-ics?class_id=<?php echo (int)$class_id; ?>"
               class="btn btn-secondary" style="min-width:0;flex:1;"><span aria-hidden="true">📅</span> Add to Calendar</a>
            <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($class['location']); ?>"
               target="_blank" rel="noopener noreferrer"
               class="btn btn-secondary" style="min-width:0;flex:1;"><span aria-hidden="true">🗺️</span> View Map<span class="visually-hidden"> (opens in new tab)</span></a>
          </div>
        </div>

        <!-- What to bring -->
        <div class="card" style="margin-top:var(--space-xl);">
          <div class="card-header">
            <h2 class="card-title"><span aria-hidden="true">📋</span> What to Bring</h2>
          </div>
          <ul style="padding-left:var(--space-lg);color:var(--dark-gray);line-height:1.9;">
            <li>Valid photo ID</li>
            <li>$10 fee (cash or check — no card processing available)</li>
            <li>Notebook and pen for taking notes</li>
            <li>Lunch (light refreshments are provided)</li>
            <li>If under 18: a parent or guardian must attend and sign a waiver</li>
          </ul>
        </div>

        <!-- Share section -->
        <div class="card" style="margin-top:var(--space-xl);text-align:center;">
          <h3 style="margin-bottom:var(--space-sm);">Know someone who needs this?</h3>
          <p style="color:var(--medium-gray);margin-bottom:var(--space-lg);">
            Share this class with a friend or family member who wants to get certified.
          </p>
          <div style="display:flex;gap:var(--space-md);justify-content:center;flex-wrap:wrap;">
            <a href="sms:?&body=I+just+registered+for+a+boating+safety+class+at+Table+Rock+Lake.+Check+it+out%3A+https%3A%2F%2Fboatsafeontablerock.com%2Fclasses"
               class="btn btn-secondary" style="min-width:0;"><span aria-hidden="true">💬</span> Share via Text</a>
            <a href="https://wa.me/?text=Just+registered+for+a+boating+safety+class+at+Table+Rock+Lake%21+Only+%2410.+Check+it+out%3A+https%3A%2F%2Fboatsafeontablerock.com%2Fclasses"
               target="_blank" rel="noopener noreferrer"
               class="btn btn-secondary" style="min-width:0;"><span aria-hidden="true">📲</span> Share on WhatsApp<span class="visually-hidden"> (opens in new tab)</span></a>
          </div>
        </div>

        <div style="text-align:center;margin-top:var(--space-xl);">
          <a href="/" class="btn btn-primary" style="animation:none;">Return to Home</a>
        </div>

      </div>
    </div>
  </section>

</main>

<?php include __DIR__ . '/footer.php'; ?>

<?php if ($converted): ?>
<script>
if (typeof gtag === 'function') {
  gtag('event', 'registration_complete', {
    event_category: 'conversion',
    event_label: <?php echo json_encode($class['name'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
    value: 10
  });
}
</script>
<?php endif; ?>
