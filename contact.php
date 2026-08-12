<?php
require_once __DIR__ . '/secure-config.php';

$page_title       = 'Contact Us';
$meta_description = 'Contact the US Coast Guard Auxiliary Kimberling City Flotilla. Questions about boating safety classes at Table Rock Lake? We\'re here to help. Call (417) 738-5253.';
$og_title         = 'Contact Us — Boat Safe on Table Rock Lake';
$og_description   = 'Get in touch with the US Coast Guard Auxiliary Kimberling City Flotilla. Call, email, or send a message about our boating safety classes at Table Rock Lake.';

$csrf_token = generateCSRFToken();

include __DIR__ . '/header.php';
?>

<main id="main-content" role="main" tabindex="-1">

  <section class="hero hero-sm" aria-labelledby="contact-hero-heading">
    <div class="hero-content">
      <h1 id="contact-hero-heading">Contact Us</h1>
      <p>Questions about our classes? We'd love to hear from you.</p>
    </div>
  </section>

  <section class="section">
    <div class="container">

      <?php if (isset($_GET['sent']) && $_GET['sent'] === '1'): ?>
        <div class="alert alert-success" role="alert" style="margin-bottom:var(--space-xl);">
          ✅ <strong>Message sent!</strong> We'll get back to you within 24 hours.
        </div>
      <?php endif; ?>

      <div class="contact-form-grid">

        <!-- Left: static contact info -->
        <aside aria-label="Contact information">
          <div class="card" style="height:100%;">
            <div class="card-header">
              <h2 class="card-title">Get in Touch</h2>
            </div>

            <div style="display:grid;gap:var(--space-xl);">
              <div>
                <h3 style="font-size:1rem;color:var(--marine-blue);margin-bottom:var(--space-xs);"><span aria-hidden="true">📧</span> Email</h3>
                <p><a href="mailto:info@boatsafeontablerock.com">info@boatsafeontablerock.com</a></p>
              </div>
              <div>
                <h3 style="font-size:1rem;color:var(--marine-blue);margin-bottom:var(--space-xs);"><span aria-hidden="true">📞</span> Phone</h3>
                <p><a href="tel:+14177385253">(417) 738-5253</a></p>
              </div>
              <div>
                <h3 style="font-size:1rem;color:var(--marine-blue);margin-bottom:var(--space-xs);"><span aria-hidden="true">📍</span> Location</h3>
                <p>Kimberling City, MO<br>Table Rock Lake area</p>
              </div>
              <div>
                <h3 style="font-size:1rem;color:var(--marine-blue);margin-bottom:var(--space-xs);"><span aria-hidden="true">⏰</span> Response Time</h3>
                <p>We typically respond within 24 hours during the spring–fall season.</p>
              </div>
              <div style="background:var(--light-gray);padding:var(--space-lg);border-radius:var(--radius-md);border-left:4px solid var(--safety-orange);">
                <p style="margin:0;font-size:0.9rem;"><strong>Need to register for a class?</strong> Use our <a href="/register">online registration form</a> for the fastest response — no need to contact us first.</p>
              </div>
            </div>
          </div>
        </aside>

        <!-- Right: contact form -->
        <div>
          <article class="card">
            <header class="card-header">
              <h2 id="contact-form-heading" class="card-title">Send Us a Message</h2>
              <p style="margin:0;color:var(--medium-gray);">We read every message and respond within 24 hours.</p>
            </header>

            <p style="font-size:0.875rem;color:var(--medium-gray);margin-bottom:var(--space-lg);">
              Fields marked <span aria-hidden="true">*</span><span class="visually-hidden">with an asterisk</span> are required.
            </p>

            <form action="/process-contact.php" method="POST" id="contactForm" aria-labelledby="contact-form-heading" novalidate>
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
              <div class="visually-hidden" aria-hidden="true">
                <label for="contact_website">Website (leave blank):</label>
                <input type="text" id="contact_website" name="website" tabindex="-1" autocomplete="off">
              </div>

              <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-lg);">
                <div class="form-group">
                  <label class="form-label" for="contact_name">Your Name <span aria-hidden="true" title="required">*</span></label>
                  <input type="text" id="contact_name" name="name" class="form-control" required aria-required="true"
                         placeholder="Full name" autocomplete="name">
                </div>
                <div class="form-group">
                  <label class="form-label" for="contact_email">Email Address <span aria-hidden="true" title="required">*</span></label>
                  <input type="email" id="contact_email" name="email" class="form-control" required aria-required="true"
                         placeholder="you@example.com" autocomplete="email">
                </div>
              </div>

              <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-lg);">
                <div class="form-group">
                  <label class="form-label" for="contact_phone">
                    Phone <span style="color:var(--medium-gray);font-weight:400;">(optional)</span>
                  </label>
                  <input type="tel" id="contact_phone" name="phone" class="form-control"
                         placeholder="(555) 123-4567" autocomplete="tel">
                </div>
                <div class="form-group">
                  <label class="form-label" for="contact_subject">Subject <span aria-hidden="true" title="required">*</span></label>
                  <select id="contact_subject" name="subject" class="form-control" required aria-required="true">
                    <option value="">— Select a topic —</option>
                    <option value="General Question">General Question</option>
                    <option value="Class Registration Help">Class Registration Help</option>
                    <option value="Group Booking">Group Booking Request</option>
                    <option value="Schedule a Special Session">Schedule a Special Session</option>
                    <option value="Other">Other</option>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <label class="form-label" for="contact_message">Message <span aria-hidden="true" title="required">*</span></label>
                <textarea id="contact_message" name="message" class="form-control" rows="5" required aria-required="true"
                          placeholder="How can we help you?" maxlength="2000" aria-describedby="contact_message_hint"></textarea>
                <small id="contact_message_hint" style="color:var(--medium-gray);font-size:0.8rem;">Max 2,000 characters</small>
              </div>

              <div style="text-align:right;margin-top:var(--space-lg);">
                <button type="submit" class="btn btn-primary" style="animation:none;min-width:0;">
                  <span aria-hidden="true">📨</span> Send Message
                </button>
              </div>
            </form>
          </article>
        </div>

      </div>

      <!-- About the organization -->
      <div class="card" style="margin-top:var(--space-2xl);">
        <div class="card-header">
          <h2 class="card-title">About Our Organization</h2>
        </div>
        <p>The <strong>Boat Safe on Table Rock Lake</strong> program is an official initiative of the
          <strong>Kimberling City Flotilla</strong>, US Coast Guard Auxiliary. We are a volunteer organization
          dedicated to promoting safe boating practices on Table Rock Lake and throughout the Missouri Ozarks.</p>
        <p>Our instructors are USCG-certified volunteers who bring extensive on-water experience to every class.
          Questions about becoming a USCG Auxiliary volunteer yourself? We'd love to talk.</p>
        <a href="/about" class="btn btn-secondary" style="margin-top:var(--space-md);">Learn More About Us</a>
      </div>

    </div>
  </section>

</main>

<?php include __DIR__ . '/footer.php'; ?>
