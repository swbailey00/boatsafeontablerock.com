<?php
require_once __DIR__ . '/secure-config.php';
$page_title       = 'Privacy Policy';
$meta_description = 'Privacy policy for Boat Safe on Table Rock Lake — US Coast Guard Auxiliary Kimberling City Flotilla. Learn how we collect, use, and protect your personal information.';
include __DIR__ . '/header.php';
?>

<main id="main-content" role="main" tabindex="-1">

  <section class="hero hero-sm" aria-labelledby="privacy-heading">
    <div class="hero-content">
      <h1 id="privacy-heading">Privacy Policy</h1>
      <p>How we collect, use, and protect your information.</p>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div style="max-width:860px;margin:0 auto;">

        <div class="card">
          <p style="color:var(--medium-gray);font-size:0.9rem;margin-bottom:var(--space-xl);">
            <strong>Last updated:</strong> <?php echo date('F j, Y'); ?><br>
            This policy applies to the website <strong>boatsafeontablerock.com</strong>,
            operated by the Kimberling City Flotilla, US Coast Guard Auxiliary (the "Flotilla", "we", "us", or "our").
          </p>

          <!-- 1. What We Collect -->
          <div class="policy-section">
            <h2>1. Information We Collect</h2>
            <p>We collect personal information only when you voluntarily provide it through one of the following actions:</p>

            <h3 style="color:var(--marine-blue);font-size:1.1rem;margin-top:var(--space-lg);">A. Course Registration</h3>
            <p>When you register for a boating safety class, we collect:</p>
            <ul style="margin:0 0 var(--space-md) var(--space-xl);">
              <li>Full name</li>
              <li>Email address</li>
              <li>Phone number</li>
              <li>Boating experience level (Novice / Intermediate / Expert)</li>
              <li>Optional: special requests or questions</li>
            </ul>

            <h3 style="color:var(--marine-blue);font-size:1.1rem;margin-top:var(--space-lg);">B. Waitlist Signup</h3>
            <p>If you sign up to be notified when classes become available, we collect:</p>
            <ul style="margin:0 0 var(--space-md) var(--space-xl);">
              <li>Email address only</li>
            </ul>

            <h3 style="color:var(--marine-blue);font-size:1.1rem;margin-top:var(--space-lg);">C. Contact Form</h3>
            <p>When you submit a contact form inquiry, we collect:</p>
            <ul style="margin:0 0 var(--space-md) var(--space-xl);">
              <li>Name</li>
              <li>Email address</li>
              <li>Phone number (optional)</li>
              <li>Subject and message</li>
            </ul>

            <h3 style="color:var(--marine-blue);font-size:1.1rem;margin-top:var(--space-lg);">D. Automatic Information</h3>
            <p>When you visit this website, your browser automatically transmits standard technical information including your IP address, browser type, and the pages you visit. This information is used only for site operation and security (managed by Cloudflare).</p>
          </div>

          <!-- 2. How We Use It -->
          <div class="policy-section">
            <h2>2. How We Use Your Information</h2>
            <p>We use your information solely for the following purposes:</p>
            <ul style="margin:0 0 var(--space-md) var(--space-xl);">
              <li><strong>Registration confirmation:</strong> To confirm your spot in a class and send class details (date, location, what to bring).</li>
              <li><strong>Class communications:</strong> To notify you of class changes, cancellations, or reminders.</li>
              <li><strong>Waitlist notifications:</strong> To email you when a new class is scheduled, if you joined the waitlist.</li>
              <li><strong>Contact responses:</strong> To respond to your inquiry.</li>
              <li><strong>Safety information:</strong> Occasionally, to share boating safety updates relevant to Table Rock Lake. You may opt out of any such communications by replying to any email.</li>
            </ul>
            <p>We do <strong>not</strong> use your information for commercial marketing, advertising, or any purpose unrelated to boating safety education and the services of this flotilla.</p>
          </div>

          <!-- 3. Sharing -->
          <div class="policy-section">
            <h2>3. Third-Party Sharing</h2>
            <p><strong>We do not sell, rent, or share your personal information with any third parties</strong> for marketing or commercial purposes.</p>
            <p>Your data is stored securely on our hosting servers and is accessible only to authorized Kimberling City Flotilla volunteers who need it to manage course registrations and communications.</p>
            <p>We use the following services that may process limited technical data:</p>
            <ul style="margin:0 0 var(--space-md) var(--space-xl);">
              <li><strong>Cloudflare:</strong> Provides CDN, DDoS protection, and security services. Cloudflare may process your IP address and request metadata. <a href="https://www.cloudflare.com/privacypolicy/" target="_blank" rel="noopener">Cloudflare Privacy Policy</a></li>
              <li><strong>Google Analytics (if enabled):</strong> If analytics are active on this site, anonymized page-view data is sent to Google. IP addresses are anonymized before transmission. You can opt out via your browser settings or the <a href="https://tools.google.com/dlpage/gaoptout" target="_blank" rel="noopener">Google Analytics Opt-out Browser Add-on</a>. <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Google Privacy Policy</a></li>
            </ul>
          </div>

          <!-- 4. Data Retention -->
          <div class="policy-section">
            <h2>4. Data Retention</h2>
            <ul style="margin:0 0 var(--space-md) var(--space-xl);">
              <li><strong>Registration records</strong> (name, email, phone, class attended) are retained for <strong>2 years</strong> to support certification verification if needed.</li>
              <li><strong>Waitlist signups</strong> are retained until you are notified of a class or request removal.</li>
              <li><strong>Contact form submissions</strong> are retained for <strong>1 year</strong>.</li>
            </ul>
          </div>

          <!-- 5. Security -->
          <div class="policy-section">
            <h2>5. Security</h2>
            <p>We implement reasonable security measures to protect your personal information, including:</p>
            <ul style="margin:0 0 var(--space-md) var(--space-xl);">
              <li>HTTPS encryption for all web traffic (enforced by Cloudflare)</li>
              <li>CSRF token protection on all forms</li>
              <li>Input validation and sanitization on all form submissions</li>
              <li>Password-protected admin access with rate limiting</li>
            </ul>
            <p>No method of transmission over the internet is 100% secure. While we strive to protect your information, we cannot guarantee absolute security.</p>
          </div>

          <!-- 6. Your Rights -->
          <div class="policy-section">
            <h2>6. Your Rights (CCPA / Privacy Rights)</h2>
            <p>Regardless of your location, you have the right to:</p>
            <ul style="margin:0 0 var(--space-md) var(--space-xl);">
              <li><strong>Access</strong> the personal information we hold about you.</li>
              <li><strong>Correct</strong> inaccurate information.</li>
              <li><strong>Request deletion</strong> of your personal information (subject to our retention requirements for certification records).</li>
              <li><strong>Opt out</strong> of any non-essential communications at any time.</li>
            </ul>
            <p>To exercise any of these rights, contact us at:</p>
            <ul style="margin:0 0 var(--space-md) var(--space-xl);">
              <li><strong>Email:</strong> <a href="mailto:info@boatsafeontablerock.com">info@boatsafeontablerock.com</a></li>
              <li><strong>Phone:</strong> <a href="tel:+14177385253">(417) 738-5253</a></li>
            </ul>
            <p>We will respond to your request within 30 days.</p>
          </div>

          <!-- 7. Children -->
          <div class="policy-section">
            <h2>7. Children's Privacy</h2>
            <p>Our boating safety courses are available to students age 12 and older. Students under 18 must have a parent or guardian sign their registration form in person. We do not knowingly collect personal information from children under 12 online. If you believe a child under 12 has submitted information through our website, please contact us immediately so we can delete it.</p>
          </div>

          <!-- 8. Cookies -->
          <div class="policy-section">
            <h2>8. Cookies</h2>
            <p>This website uses the following cookies:</p>
            <ul style="margin:0 0 var(--space-md) var(--space-xl);">
              <li><strong>Session cookie (PHPSESSID):</strong> A temporary session cookie used to maintain your browsing session and for security (CSRF token). This cookie expires when you close your browser.</li>
              <li><strong>Cloudflare cookies:</strong> Cloudflare sets technical cookies for performance and security purposes (e.g., <code>__cf_bm</code>, <code>cf_clearance</code>). These are essential for site security and cannot be disabled.</li>
              <li><strong>Google Analytics cookies (if enabled):</strong> If analytics are active, Google Analytics sets cookies to collect anonymized usage data (<code>_ga</code>, <code>_gid</code>). These can be blocked via your browser settings.</li>
            </ul>
          </div>

          <!-- 9. Changes -->
          <div class="policy-section">
            <h2>9. Changes to This Policy</h2>
            <p>We may update this Privacy Policy from time to time. When we do, we will update the "Last updated" date at the top of this page. Continued use of this website after changes are posted constitutes your acceptance of those changes.</p>
          </div>

          <!-- 10. Contact -->
          <div class="policy-section">
            <h2>10. Contact Us</h2>
            <p>If you have questions about this Privacy Policy or our data practices, please contact:</p>
            <p>
              <strong>Kimberling City Flotilla — US Coast Guard Auxiliary</strong><br>
              Kimberling City, Missouri — Table Rock Lake Area<br>
              Email: <a href="mailto:info@boatsafeontablerock.com">info@boatsafeontablerock.com</a><br>
              Phone: <a href="tel:+14177385253">(417) 738-5253</a>
            </p>
          </div>

        </div>
      </div>
    </div>
  </section>

</main>

<?php include __DIR__ . '/footer.php'; ?>
