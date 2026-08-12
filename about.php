<?php
require_once __DIR__ . '/secure-config.php';
$page_title       = 'About Us';
$meta_description = 'Learn about the US Coast Guard Auxiliary Kimberling City Flotilla. Volunteer organization dedicated to boating safety education and assistance on Table Rock Lake, Missouri.';
$og_title         = 'About Us — US Coast Guard Auxiliary, Kimberling City Flotilla';
$og_description   = 'The Boat Safe on Table Rock Lake program is an official initiative of the Kimberling City Flotilla, US Coast Guard Auxiliary. Learn about our mission and instructors.';
include __DIR__ . '/header.php';
?>

<main id="main-content" role="main" tabindex="-1">

<!-- HERO SECTION -->
<section class="hero hero-sm" aria-labelledby="about-hero-heading">
  <div class="hero-content">
    <h1 id="about-hero-heading">About the US Coast Guard Auxiliary</h1>
    <p>Semper Paratus — Always Ready to serve our nation's waterways and boating community with dedication, expertise, and unwavering commitment to safety.</p>
  </div>
</section>

<!-- MAIN CONTENT SECTION -->
<section class="section">
  <div class="container">
    <div style="max-width: 900px; margin: 0 auto;">

      <!-- Organization Overview -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">The US Coast Guard Auxiliary</h2>
        </div>

        <p>The <strong>United States Coast Guard Auxiliary</strong> is the uniformed volunteer component of the United States Coast Guard, established by Congress in 1939 under Public Law 76-191. As the world's largest volunteer maritime organization, we serve as force multipliers for the active Coast Guard, supporting their mission to save lives, protect the environment, and defend America's waterways.</p>

        <p>With over 21,000 dedicated members nationwide, the Auxiliary operates under the Coast Guard's core values of <em>Honor, Respect, and Devotion to Duty</em>. Our volunteers undergo rigorous training and maintain the same high standards expected of all Coast Guard personnel.</p>

        <div style="background-color: var(--light-gray); padding: var(--space-xl); border-radius: var(--radius-md); border-left: 4px solid var(--uscg-blue); margin: var(--space-xl) 0;">
          <h3 style="margin-bottom: var(--space-md); color: var(--uscg-blue);"><span aria-hidden="true">📊</span> Our Impact by the Numbers</h3>
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-lg);">
            <div style="text-align: center;">
              <div style="font-size: 2rem; font-weight: bold; color: var(--safety-orange);">21,000+</div>
              <p style="margin: 0; font-size: 0.9rem;">Active volunteer members nationwide</p>
            </div>
            <div style="text-align: center;">
              <div style="font-size: 2rem; font-weight: bold; color: var(--marine-blue);">500,000+</div>
              <p style="margin: 0; font-size: 0.9rem;">Annual volunteer hours contributed</p>
            </div>
            <div style="text-align: center;">
              <div style="font-size: 2rem; font-weight: bold; color: var(--uscg-blue);">$162M</div>
              <p style="margin: 0; font-size: 0.9rem;">Estimated annual value of volunteer services</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Mission Areas -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Our Core Mission Areas</h2>
        </div>

        <div style="display: grid; gap: var(--space-lg);">
          <div style="border-left: 4px solid var(--safety-orange); padding-left: var(--space-lg);">
            <h3 style="color: var(--marine-blue); margin-bottom: var(--space-sm);"><span aria-hidden="true">🎓</span> Public Education &amp; Safety</h3>
            <p>We deliver comprehensive boating safety education through nationally standardized curricula approved by the National Association of State Boating Law Administrators (NASBLA). Our courses meet or exceed state certification requirements and have prevented countless accidents through proper education.</p>
          </div>

          <div style="border-left: 4px solid var(--marine-blue); padding-left: var(--space-lg);">
            <h3 style="color: var(--marine-blue); margin-bottom: var(--space-sm);"><span aria-hidden="true">🔍</span> Vessel Safety Examinations</h3>
            <p>Our certified vessel examiners conduct thorough, no-cost safety inspections to ensure recreational boats meet federal and state safety requirements. Boats passing examination receive the distinctive Auxiliary decal, recognized by law enforcement as proof of compliance.</p>
          </div>

          <div style="border-left: 4px solid var(--water-blue); padding-left: var(--space-lg);">
            <h3 style="color: var(--marine-blue); margin-bottom: var(--space-sm);"><span aria-hidden="true">🚁</span> Search &amp; Rescue Support</h3>
            <p>Under Coast Guard direction, qualified Auxiliary units provide critical support for search and rescue operations. Our members serve as additional eyes and ears on the water, often providing the first response in emergency situations while coordinating with professional rescue teams.</p>
          </div>

          <div style="border-left: 4px solid var(--uscg-blue); padding-left: var(--space-lg);">
            <h3 style="color: var(--marine-blue); margin-bottom: var(--space-sm);"><span aria-hidden="true">🌊</span> Environmental Protection</h3>
            <p>We actively support marine environmental protection through pollution prevention education, environmental compliance monitoring, and rapid response to pollution incidents. Our members help preserve America's waterways for future generations.</p>
          </div>

          <div style="border-left: 4px solid var(--warning-red); padding-left: var(--space-lg);">
            <h3 style="color: var(--marine-blue); margin-bottom: var(--space-sm);"><span aria-hidden="true">🛡️</span> Operational Support</h3>
            <p>Auxiliary members provide essential operational support including communications, logistics, administrative services, and specialized technical expertise. This support allows active Coast Guard personnel to focus on law enforcement and national defense missions.</p>
          </div>
        </div>
      </div>

      <!-- Local Flotilla -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Kimberling City Flotilla — Your Local Team</h2>
        </div>

        <p>The <strong>Kimberling City Flotilla</strong> proudly serves the Table Rock Lake region and surrounding waters in Missouri. Our flotilla is composed of experienced boaters, marine professionals, and dedicated volunteers who understand the unique challenges and opportunities of our local waterways.</p>

        <p>Our local members bring decades of combined experience in:</p>
        <ul style="columns: 2; column-gap: var(--space-xl); margin: var(--space-lg) 0;">
          <li>Recreational boating safety</li>
          <li>Commercial marine operations</li>
          <li>Emergency response protocols</li>
          <li>Table Rock Lake navigation</li>
          <li>Weather pattern recognition</li>
          <li>Marine equipment maintenance</li>
          <li>Federal boating regulations</li>
          <li>Youth maritime education</li>
        </ul>

        <div style="background-color: var(--light-gray); padding: var(--space-lg); border-radius: var(--radius-md); margin-top: var(--space-lg);">
          <h4 style="margin-bottom: var(--space-md);"><span aria-hidden="true">🏆</span> Recognition &amp; Credentials</h4>
          <p style="margin: 0;">All Auxiliary instructors maintain current certifications through the Coast Guard Institute and participate in ongoing professional development. Our flotilla has received multiple awards for excellence in public education and community service.</p>
        </div>
      </div>

      <!-- Membership -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Join the Auxiliary — Serve Your Community</h2>
        </div>

        <p>The US Coast Guard Auxiliary welcomes dedicated individuals who share our commitment to maritime safety and community service. Membership offers:</p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-lg); margin: var(--space-lg) 0;">
          <div style="text-align: center; padding: var(--space-lg); background-color: var(--light-gray); border-radius: var(--radius-md);">
            <div style="font-size: 2.5rem; margin-bottom: var(--space-sm);" aria-hidden="true">🎖️</div>
            <h4 style="margin-bottom: var(--space-sm);">Professional Training</h4>
            <p style="margin: 0; font-size: 0.9rem;">Coast Guard-level training in seamanship, navigation, and emergency response</p>
          </div>

          <div style="text-align: center; padding: var(--space-lg); background-color: var(--light-gray); border-radius: var(--radius-md);">
            <div style="font-size: 2.5rem; margin-bottom: var(--space-sm);" aria-hidden="true">👥</div>
            <h4 style="margin-bottom: var(--space-sm);">Meaningful Service</h4>
            <p style="margin: 0; font-size: 0.9rem;">Direct impact on community safety and marine accident prevention</p>
          </div>

          <div style="text-align: center; padding: var(--space-lg); background-color: var(--light-gray); border-radius: var(--radius-md);">
            <div style="font-size: 2.5rem; margin-bottom: var(--space-sm);" aria-hidden="true">🌟</div>
            <h4 style="margin-bottom: var(--space-sm);">Leadership Development</h4>
            <p style="margin: 0; font-size: 0.9rem;">Opportunities for advancement and specialized certifications</p>
          </div>
        </div>

        <div style="background-color: var(--marine-blue); color: var(--white); padding: var(--space-xl); border-radius: var(--radius-md); text-align: center; margin-top: var(--space-xl);">
          <h3 style="color: var(--white); margin-bottom: var(--space-md);">Ready to Make a Difference?</h3>
          <p style="margin-bottom: var(--space-lg); color: rgba(255, 255, 255, 0.9);">Join thousands of Americans who volunteer their time and expertise to keep our waterways safe. Contact our flotilla commander or visit an Auxiliary meeting to learn more about membership opportunities.</p>
          <div style="display: flex; gap: var(--space-lg); justify-content: center; flex-wrap: wrap;">
            <a href="https://www.cgaux.org/join/" target="_blank" rel="noopener noreferrer" class="btn btn-outline">
              Learn About Membership<span class="visually-hidden"> (opens in new tab)</span>
            </a>
            <a href="/contact" class="btn" style="background-color: var(--safety-orange); color: var(--white); border-color: var(--safety-orange);">
              Contact Local Flotilla
            </a>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

</main>

<?php include __DIR__ . '/footer.php'; ?>
