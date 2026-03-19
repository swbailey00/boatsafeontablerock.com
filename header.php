<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  <!-- Page Title -->
  <title><?php echo htmlspecialchars($page_title ?? 'Home'); ?> | Boat Safe on Table Rock Lake</title>

  <!-- Favicons -->
  <link rel="icon" href="/favicon.ico" type="image/x-icon">
  <link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">

  <!-- Google Fonts — Inter variable font (single request) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,400;0,14..32,500;0,14..32,600;0,14..32,700;0,14..32,800;1,14..32,400&display=swap" rel="stylesheet">

  <!-- Stylesheet — ?v= param busts browser cache after CSS changes -->
  <link rel="stylesheet" href="/styles_v15.css?v=2" />

  <!-- SEO: Meta Description -->
  <meta name="description" content="<?php echo htmlspecialchars($meta_description ?? 'NASBLA-approved boating safety courses by certified US Coast Guard Auxiliary instructors at Table Rock Lake, Missouri. Just $10. Register today.'); ?>">

  <!-- Canonical URL -->
  <link rel="canonical" href="https://boatsafeontablerock.com<?php echo htmlspecialchars(strtok($_SERVER['REQUEST_URI'] ?? '/', '?')); ?>">

  <!-- Open Graph / Social Preview -->
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="Boat Safe on Table Rock Lake" />
  <meta property="og:title" content="<?php echo htmlspecialchars($og_title ?? ($page_title ?? 'Home') . ' | Boat Safe on Table Rock Lake'); ?>" />
  <meta property="og:description" content="<?php echo htmlspecialchars($og_description ?? ($meta_description ?? 'NASBLA-approved boating safety courses by US Coast Guard Auxiliary instructors at Table Rock Lake, MO. Just $10.')); ?>" />
  <meta property="og:image" content="<?php echo htmlspecialchars($og_image ?? 'https://boatsafeontablerock.com/Images/table-rock-lake.jpg'); ?>" />
  <meta property="og:url" content="https://boatsafeontablerock.com<?php echo htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/'); ?>" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="<?php echo htmlspecialchars($og_title ?? ($page_title ?? 'Home') . ' | Boat Safe on Table Rock Lake'); ?>" />
  <meta name="twitter:description" content="<?php echo htmlspecialchars($og_description ?? ($meta_description ?? 'NASBLA-approved boating safety courses by US Coast Guard Auxiliary instructors. Table Rock Lake, MO.')); ?>" />
  <meta name="twitter:image" content="<?php echo htmlspecialchars($og_image ?? 'https://boatsafeontablerock.com/Images/table-rock-lake.jpg'); ?>" />

  <!-- LocalBusiness Schema Markup -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "LocalBusiness",
    "name": "Boat Safe on Table Rock Lake",
    "description": "NASBLA-approved boating safety education by US Coast Guard Auxiliary Kimberling City Flotilla. In-person courses for $10.",
    "url": "https://boatsafeontablerock.com",
    "telephone": "+18164380925",
    "email": "info@boatsafeontablerock.com",
    "address": {
      "@type": "PostalAddress",
      "addressLocality": "Kimberling City",
      "addressRegion": "MO",
      "addressCountry": "US"
    },
    "geo": {
      "@type": "GeoCoordinates",
      "latitude": 36.5958,
      "longitude": -93.3129
    },
    "serviceArea": {
      "@type": "GeoCircle",
      "geoMidpoint": {
        "@type": "GeoCoordinates",
        "latitude": 36.5958,
        "longitude": -93.3129
      },
      "geoRadius": "80000"
    },
    "priceRange": "$",
    "openingHours": "Sa-Su 08:00-17:00",
    "sameAs": [
      "https://www.cgaux.org/"
    ]
  }
  </script>

  <?php
  // GA4 — only emit snippet if GA4_MEASUREMENT_ID is configured in .env
  $ga4_id = defined('GA4_MEASUREMENT_ID') ? GA4_MEASUREMENT_ID : ($_ENV['GA4_MEASUREMENT_ID'] ?? '');
  if (!empty($ga4_id)):
  ?>
  <!-- Google Analytics 4 -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo htmlspecialchars($ga4_id); ?>"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', '<?php echo htmlspecialchars($ga4_id); ?>', {
      'anonymize_ip': true
    });
  </script>
  <?php endif; ?>

  <?php
  // Allow pages to inject extra <head> content (e.g. JSON-LD event schema)
  if (!empty($extra_head)) echo $extra_head;
  ?>
</head>
<body>

<!-- Skip Navigation (Accessibility — WCAG 2.1 AA) -->
<a href="#main-content" class="skip-link">Skip to main content</a>

<header>
  <div class="container">
    <div class="header-content">

      <!-- Logo — img alt text is the accessible label; the span is removed as redundant -->
      <a href="/" class="logo" aria-label="Boat Safe on Table Rock Lake — Home">
        <img src="/Images/logo_with_navy_bg.png" alt="" role="none" style="height:70px;width:auto;vertical-align:middle;">
      </a>

      <!-- Phone (visible ≥480px) -->
      <a href="tel:+18164380925" class="header-phone" aria-label="Call us at (816) 438-0925">
        <span aria-hidden="true">📞</span> (816) 438-0925
      </a>

      <!-- Mobile hamburger button -->
      <button class="mobile-menu-toggle" type="button"
              aria-label="Toggle navigation menu" aria-expanded="false"
              aria-controls="main-nav">
        <span class="hamburger-line"></span>
        <span class="hamburger-line"></span>
        <span class="hamburger-line"></span>
      </button>

      <!-- Navigation — aria-current="page" on active item (WCAG 2.4.4) -->
      <nav class="nav-menu" id="main-nav" aria-label="Main navigation">
        <?php
        // Use REQUEST_URI for reliable active-page detection instead of $page_title string matching
        $current_path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
        function nav_attrs(string $href, string $cur): string {
          // Exact match for home; prefix match for others
          $active = ($href === '/' ? $cur === '/' : str_starts_with($cur, $href));
          return $active ? 'class="active" aria-current="page"' : '';
        }
        ?>
        <ul>
          <li><a href="/"            <?php echo nav_attrs('/',            $current_path); ?>>Home</a></li>
          <li><a href="/about"       <?php echo nav_attrs('/about',       $current_path); ?>>About Us</a></li>
          <li><a href="/classes"     <?php echo nav_attrs('/classes',     $current_path); ?>>Classes &amp; Register</a></li>
          <li><a href="/safety-tips" <?php echo nav_attrs('/safety-tips', $current_path); ?>>Safety Resources</a></li>
          <li><a href="/lake-info"   <?php echo nav_attrs('/lake-info',   $current_path); ?>>Lake Info</a></li>
          <li><a href="/contact"     <?php echo nav_attrs('/contact',     $current_path); ?>>Contact</a></li>
        </ul>
      </nav>

    </div>
  </div>
</header>
