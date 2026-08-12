<?php
require_once __DIR__ . '/secure-config.php';
require_once __DIR__ . '/database.php';

$page_title       = 'Register for a Class';
$meta_description = 'Register for a boating safety class at Table Rock Lake. NASBLA-approved, 6-hour course by US Coast Guard Auxiliary instructors. Just $20. Reserve your spot today.';
$og_title         = 'Register for Boating Safety Class — Table Rock Lake';
$og_description   = 'Secure your spot in our NASBLA-certified boating safety course. Taught in-person by USCG Auxiliary instructors. $20 per person. Register online today.';

$csrf_token = generateCSRFToken();

$db     = new Database();
$pdo    = $db->getConnection();
$stmt   = $pdo->prepare('SELECT * FROM classes WHERE published = 1 AND datetime > datetime("now") ORDER BY datetime');
$stmt->execute();
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pre-selected class_id from query string (deep link from classes.php)
$preselect_id = filter_var($_GET['class_id'] ?? 0, FILTER_VALIDATE_INT);

// Registration counts per class
$reg_counts = [];
foreach ($classes as $class) {
    $sc = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE class_id = ? AND status = "registered"');
    $sc->execute([$class['id']]);
    $reg_counts[$class['id']] = (int)$sc->fetchColumn();
}

include __DIR__ . '/header.php';
?>

<main id="main-content" role="main" tabindex="-1">

  <section class="hero hero-sm" aria-labelledby="register-hero-heading">
    <div class="hero-content">
      <h1 id="register-hero-heading">Register for a Boating Safety Class</h1>
      <p>Secure your spot in our certified course. Professional instruction by US Coast Guard Auxiliary experts.</p>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div style="max-width:800px;margin:0 auto;">

        <?php if (empty($classes)): ?>

          <!-- No classes available — waitlist fallback -->
          <div class="waitlist-notice">
            <h3>No Classes Scheduled Right Now</h3>
            <p>We run sessions throughout the spring, summer, and fall. Enter your email and we'll notify you the moment a new session opens — usually within a few weeks.</p>
            <form class="waitlist-form" action="/process-waitlist" method="POST" aria-label="Email waitlist signup">
              <?php $wl_csrf = generateCSRFToken(); ?>
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($wl_csrf); ?>">
              <input type="hidden" name="redirect_to" value="/register">
              <div class="visually-hidden" aria-hidden="true">
                <label for="wl_website_reg">Website</label>
                <input type="text" id="wl_website_reg" name="website" tabindex="-1" autocomplete="off">
              </div>
              <input type="email" name="email" placeholder="your@email.com" required aria-label="Your email address" autocomplete="email">
              <button type="submit" class="btn btn-primary" style="animation:none;min-width:0;">Notify Me</button>
            </form>
          </div>

          <div style="margin-top:var(--space-xl);text-align:center;">
            <p style="color:var(--medium-gray);">Have questions? <a href="/contact">Contact us directly</a> — we're happy to help.</p>
          </div>

        <?php else: ?>

          <!-- Course info summary bar -->
          <div class="card" style="margin-bottom:var(--space-xl);">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:var(--space-lg);text-align:center;">
              <div style="padding:var(--space-md);background:var(--light-gray);border-radius:var(--radius-md);">
                <div style="font-size:2rem;margin-bottom:var(--space-xs);" aria-hidden="true">🎓</div>
                <div style="font-weight:700;color:var(--marine-blue);">NASBLA Certified</div>
                <div style="font-size:0.85rem;color:var(--medium-gray);">State-approved curriculum</div>
              </div>
              <div style="padding:var(--space-md);background:var(--light-gray);border-radius:var(--radius-md);">
                <div style="font-size:2rem;margin-bottom:var(--space-xs);" aria-hidden="true">⏱️</div>
                <div style="font-weight:700;color:var(--marine-blue);">6-Hour Course</div>
                <div style="font-size:0.85rem;color:var(--medium-gray);">Cert same day</div>
              </div>
              <div style="padding:var(--space-md);background:var(--light-gray);border-radius:var(--radius-md);">
                <div style="font-size:2rem;margin-bottom:var(--space-xs);" aria-hidden="true">💲</div>
                <div style="font-weight:700;color:var(--marine-blue);">Just $20</div>
                <div style="font-size:0.85rem;color:var(--medium-gray);">Cash or check at door</div>
              </div>
            </div>
          </div>

          <!-- Error messages -->
          <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error" role="alert">
              <?php
              switch ($_GET['error']) {
                case 'validation': echo '<span aria-hidden="true">⚠️</span> Please fill out all required fields correctly.'; break;
                case 'duplicate':  echo '<span aria-hidden="true">📋</span> You\'re already registered for this class. Check your email for your confirmation.'; break;
                case 'csrf':       echo '<span aria-hidden="true">🔒</span> Security error. Please refresh the page and try again.'; break;
                case 'spam':       echo '<span aria-hidden="true">🛡️</span> Submission blocked. Contact us if you think this is a mistake.'; break;
                case 'system':     echo '<span aria-hidden="true">⚠️</span> A system error occurred. Please try again or contact us directly.'; break;
                default:           echo '<span aria-hidden="true">❌</span> Something went wrong. Please try again or contact us.';
              }
              ?>
            </div>
          <?php endif; ?>

          <!-- Registration form -->
          <article class="card">
            <header class="card-header">
              <h2 id="form-heading" class="card-title">Student Registration Form</h2>
              <p style="margin:0;color:var(--medium-gray);">Complete all required fields to reserve your spot.</p>
            </header>

            <p style="font-size:0.875rem;color:var(--medium-gray);margin-bottom:var(--space-lg);">
              Fields marked <span aria-hidden="true">*</span><span class="visually-hidden">with an asterisk</span> are required.
            </p>

            <form action="/process_registration.php" method="POST" id="registrationForm" aria-labelledby="form-heading" novalidate>
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
              <div class="visually-hidden" aria-hidden="true">
                <label for="website">Website (leave blank):</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
              </div>

              <!-- Personal information -->
              <fieldset style="margin-bottom:var(--space-xl);border:none;padding:0;">
                <legend style="margin-bottom:var(--space-lg);padding-bottom:var(--space-sm);border-bottom:2px solid var(--border-gray);font-size:1.25rem;font-weight:700;"><span aria-hidden="true">👤</span> Personal Information</legend>

                <div class="form-group">
                  <label class="form-label" for="fullName">Full Name <span aria-hidden="true" title="required">*</span></label>
                  <input type="text" id="fullName" name="fullName" class="form-control" required aria-required="true"
                         placeholder="Your full legal name" autocomplete="name">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-lg);">
                  <div class="form-group">
                    <label class="form-label" for="email">Email Address <span aria-hidden="true" title="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" required aria-required="true"
                           placeholder="you@example.com" autocomplete="email">
                  </div>
                  <div class="form-group">
                    <label class="form-label" for="phone">Phone Number <span aria-hidden="true" title="required">*</span></label>
                    <input type="tel" id="phone" name="phone" class="form-control" required aria-required="true"
                           placeholder="(555) 123-4567" autocomplete="tel">
                  </div>
                </div>
              </fieldset>

              <!-- Course selection -->
              <fieldset style="margin-bottom:var(--space-xl);border:none;padding:0;">
                <legend style="margin-bottom:var(--space-lg);padding-bottom:var(--space-sm);border-bottom:2px solid var(--border-gray);font-size:1.25rem;font-weight:700;"><span aria-hidden="true">📅</span> Course Selection</legend>

                <div class="form-group">
                  <label class="form-label" for="class_id">Available Classes <span aria-hidden="true" title="required">*</span></label>
                  <select id="class_id" name="class_id" class="form-control" required aria-required="true">
                    <option value="">— Select a Class Date —</option>
                    <?php foreach ($classes as $class):
                      $dt = new DateTime($class['datetime']);
                      $fmt = $dt->format('l, F j, Y \a\t g:i A');
                      $available = $class['capacity'] - $reg_counts[$class['id']];
                      $spots_label = $available > 0
                        ? "({$available} of {$class['capacity']} spots available)"
                        : '(FULL — waitlist available)';
                      $selected = ($preselect_id && (int)$class['id'] === $preselect_id) ? ' selected' : '';
                    ?>
                      <option value="<?php echo (int)$class['id']; ?>"<?php echo $selected; ?>>
                        <?php echo htmlspecialchars("{$fmt} — {$class['location']} {$spots_label}"); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <small style="color:var(--medium-gray);font-size:0.875rem;margin-top:var(--space-xs);display:block;">
                    <span aria-hidden="true">💡</span> If a class is full, you'll be added to the waitlist and notified if a spot opens.
                  </small>
                </div>

                <div class="form-group">
                  <label class="form-label" for="experienceLevel">Boating Experience Level <span aria-hidden="true" title="required">*</span></label>
                  <select id="experienceLevel" name="experienceLevel" class="form-control" required aria-required="true">
                    <option value="">— Select Your Experience Level —</option>
                    <option value="novice">🔰 Novice — New to boating or minimal experience</option>
                    <option value="intermediate">⛵ Intermediate — Some experience and basic knowledge</option>
                    <option value="expert">🏆 Experienced — Seasoned boater seeking certification or refresher</option>
                  </select>
                </div>
              </fieldset>

              <!-- Additional info -->
              <fieldset style="margin-bottom:var(--space-xl);border:none;padding:0;">
                <legend style="margin-bottom:var(--space-lg);padding-bottom:var(--space-sm);border-bottom:2px solid var(--border-gray);font-size:1.25rem;font-weight:700;"><span aria-hidden="true">💬</span> Additional Information</legend>
                <div class="form-group">
                  <label class="form-label" for="comments">Special Requests or Questions <span style="color:var(--medium-gray);font-weight:400;">(optional)</span></label>
                  <textarea id="comments" name="comments" class="form-control" rows="3"
                            placeholder="Dietary restrictions, accessibility needs, or questions about the course?"></textarea>
                </div>
              </fieldset>

              <!-- Agreement notice -->
              <div style="background:var(--light-gray);padding:var(--space-lg);border-radius:var(--radius-md);margin-bottom:var(--space-xl);border-left:4px solid var(--safety-orange);">
                <h4 style="margin-bottom:var(--space-sm);"><span aria-hidden="true">📋</span> Registration Agreement</h4>
                <ul style="margin:0;padding-left:var(--space-lg);font-size:0.9rem;line-height:1.6;">
                  <li>Full 6-hour attendance is required to receive certification</li>
                  <li>Bring a valid photo ID on the day of the class</li>
                  <li>Course fee of $20 is due at the door (cash or check)</li>
                  <li>You'll receive a confirmation email with full details</li>
                  <li>Under 18? A parent or guardian must attend and sign a waiver</li>
                </ul>
              </div>

              <div style="text-align:center;">
                <button type="submit" class="btn btn-primary"
                        style="font-size:1.125rem;padding:var(--space-lg) var(--space-2xl);">
                  <span aria-hidden="true">🎓</span> Complete Registration
                </button>
                <p style="margin-top:var(--space-md);font-size:0.875rem;color:var(--medium-gray);">
                  You'll receive a confirmation email after submitting.
                </p>
              </div>
            </form>
          </article>

        <?php endif; ?>

        <!-- FAQ accordion -->
        <div class="card" style="margin-top:var(--space-2xl);">
          <div class="card-header">
            <h2 class="card-title">Frequently Asked Questions</h2>
          </div>
          <ul class="faq-list" aria-label="Registration FAQ">

            <li class="faq-item">
              <button class="faq-question" aria-expanded="false" aria-controls="faq-1" id="faq-btn-1">
                Is this certification accepted in Missouri?
              </button>
              <div id="faq-1" class="faq-answer" role="region" aria-labelledby="faq-btn-1" hidden>
                <p>Yes. Our course is NASBLA-approved and fully recognized by the Missouri State Highway Patrol. The certificate you receive satisfies Missouri's boating education requirement and is accepted in all 50 states.</p>
              </div>
            </li>

            <li class="faq-item">
              <button class="faq-question" aria-expanded="false" aria-controls="faq-2" id="faq-btn-2">
                What if I can't attend the full day?
              </button>
              <div id="faq-2" class="faq-answer" role="region" aria-labelledby="faq-btn-2" hidden>
                <p>Full attendance is required to receive your certification. The course runs approximately 6 hours. If you have a conflict, please contact us to discuss options — we want to help you get certified.</p>
              </div>
            </li>

            <li class="faq-item">
              <button class="faq-question" aria-expanded="false" aria-controls="faq-3" id="faq-btn-3">
                Can I bring my child?
              </button>
              <div id="faq-3" class="faq-answer" role="region" aria-labelledby="faq-btn-3" hidden>
                <p>Students must be at least 12 years old. Participants under 18 require a parent or legal guardian to attend the class with them and sign a waiver on the day of the course.</p>
              </div>
            </li>

            <li class="faq-item">
              <button class="faq-question" aria-expanded="false" aria-controls="faq-4" id="faq-btn-4">
                How do I pay?
              </button>
              <div id="faq-4" class="faq-answer" role="region" aria-labelledby="faq-btn-4" hidden>
                <p>The $20 fee is collected at the door on the day of the class. We accept cash or personal check. There is no online payment — online registration simply reserves your spot.</p>
              </div>
            </li>

            <li class="faq-item">
              <button class="faq-question" aria-expanded="false" aria-controls="faq-5" id="faq-btn-5">
                Will I receive my certificate the same day?
              </button>
              <div id="faq-5" class="faq-answer" role="region" aria-labelledby="faq-btn-5" hidden>
                <p>Yes! Students who complete the full course and pass the final exam receive their NASBLA-approved boating safety certificate the same day before leaving class.</p>
              </div>
            </li>

            <li class="faq-item">
              <button class="faq-question" aria-expanded="false" aria-controls="faq-6" id="faq-btn-6">
                The class I want is full. What now?
              </button>
              <div id="faq-6" class="faq-answer" role="region" aria-labelledby="faq-btn-6" hidden>
                <p>Register anyway — you'll be placed on the waitlist. If a spot opens up, we'll email you immediately. We also schedule additional classes when demand is high, so being on the waitlist gets you first notification.</p>
              </div>
            </li>

          </ul>
        </div>

        <!-- Contact support -->
        <div class="card" style="margin-top:var(--space-xl);">
          <div class="card-header">
            <h3 class="card-title">Need Help?</h3>
          </div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:var(--space-lg);">
            <div>
              <h4 style="margin-bottom:var(--space-xs);color:var(--marine-blue);">📧 Email</h4>
              <p><a href="mailto:info@boatsafeontablerock.com">info@boatsafeontablerock.com</a></p>
            </div>
            <div>
              <h4 style="margin-bottom:var(--space-xs);color:var(--marine-blue);">📞 Phone</h4>
              <p><a href="tel:+14177385253">(417) 738-5253</a></p>
            </div>
            <div>
              <h4 style="margin-bottom:var(--space-xs);color:var(--marine-blue);">⏰ Response Time</h4>
              <p>Within 24 hours</p>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

</main>

<?php include __DIR__ . '/footer.php'; ?>

<script>
(function () {
  // FAQ accordion
  document.querySelectorAll('.faq-question').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var expanded = this.getAttribute('aria-expanded') === 'true';
      var answer   = document.getElementById(this.getAttribute('aria-controls'));
      this.setAttribute('aria-expanded', !expanded);
      if (expanded) {
        answer.hidden = true;
      } else {
        answer.hidden = false;
      }
    });
  });

  // Registration form validation
  var form = document.getElementById('registrationForm');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    var valid  = true;
    var fields = ['fullName', 'email', 'phone', 'class_id', 'experienceLevel'];
    fields.forEach(function (name) {
      var el = form.elements[name];
      if (!el) return;
      if (!el.value.trim()) {
        valid = true; // let server validate; just highlight
        el.setAttribute('aria-invalid', 'true');
        el.style.borderColor = 'var(--warning-red)';
      } else {
        el.removeAttribute('aria-invalid');
        el.style.borderColor = '';
      }
    });

    if (form.elements['class_id'] && !form.elements['class_id'].value) {
      valid = false;
      alert('Please select a class date before submitting.');
      e.preventDefault();
      return;
    }

    if (valid) {
      var btn = form.querySelector('button[type="submit"]');
      btn.textContent = '⏳ Processing…';
      btn.disabled = true;
    }
  });

  // Real-time blur validation
  form.querySelectorAll('input[required], select[required]').forEach(function (el) {
    el.addEventListener('blur', function () {
      if (this.value.trim()) {
        this.style.borderColor = '';
        this.removeAttribute('aria-invalid');
      } else {
        this.style.borderColor = 'var(--warning-red)';
        this.setAttribute('aria-invalid', 'true');
      }
    });
  });
}());
</script>
