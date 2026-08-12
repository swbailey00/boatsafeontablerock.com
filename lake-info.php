<?php
require_once __DIR__ . '/secure-config.php';
$page_title       = 'Lake Info';
$meta_description = 'Complete guide to Table Rock Lake boating information. Weather conditions, hazards, marinas, boat launches, regulations, and local knowledge for safe navigation in Missouri waters.';
$og_title         = 'Table Rock Lake Boating Guide — Conditions, Hazards & Regulations';
$og_description   = 'Live weather, lake levels, marina locations, no-wake zones, and local boating regulations for Table Rock Lake, Missouri. Stay safe on the water.';
include __DIR__ . '/header.php';
?>

<style>
.conditions-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-lg); margin-bottom: var(--space-xl); }
.condition-card {
  background: var(--white);
  border: 1px solid var(--border-gray);
  border-radius: var(--radius-md);
  padding: var(--space-lg);
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  display: flex;
  flex-direction: column;
  height: 260px; /* Increased height for better spacing */
}
.condition-header {
  display: flex;
  align-items: center;
  margin-bottom: var(--space-lg);
  margin-top: var(--space-md); /* Add top margin to push titles down */
  height: 50px; /* Consistent header height */
}
.condition-icon { font-size: 1.5rem; margin-right: var(--space-sm); }
.condition-value {
  font-size: 2rem;
  font-weight: bold;
  color: var(--marine-blue);
  text-align: center;
  height: 60px; /* Fixed value height */
  display: flex;
  align-items: center;
  justify-content: center;
  margin: var(--space-md) 0;
}
.condition-unit { font-size: 1rem; color: var(--text-muted); font-weight: normal; }
.condition-description {
  color: var(--text-muted);
  font-size: 0.85rem;
  text-align: center;
  min-height: 50px; /* Minimum height with breathing room */
  display: flex;
  align-items: flex-start;
  justify-content: center;
  flex-direction: column;
  line-height: 1.4;
  margin-bottom: var(--space-md);
}
.data-timestamp {
  font-size: 0.75rem;
  color: var(--text-muted);
  font-style: italic;
  text-align: center;
  margin-top: auto;
  line-height: 1.3;
  padding-top: var(--space-xs);
}
/* Additional spacing for multiple timestamps */
.data-timestamp + .data-timestamp {
  margin-top: var(--space-xs);
}
.loading { color: var(--text-muted); font-style: italic; }
.error { color: var(--warning-red); font-size: 0.9rem; }
.alert-banner { background: linear-gradient(135deg, var(--warning-red), #e74c3c); color: var(--white); padding: var(--space-lg); border-radius: var(--radius-md); margin-bottom: var(--space-xl); text-align: center; }
@media (prefers-color-scheme: dark) {
  .condition-card {
    background: #1A2B3C;
    border-color: #374151;
    box-shadow: 0 4px 6px rgba(0,0,0,0.4);
  }
  .condition-value { color: var(--water-blue); }
}
</style>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>

<main id="main-content" role="main" tabindex="-1">

<section class="hero hero-sm">
  <div class="hero-content">
    <h1>Table Rock Lake Information</h1>
    <p>Essential navigation and safety information for boaters on one of Missouri's premier recreational waterways.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div style="max-width: 1200px; margin: 0 auto;">

      <div id="weather-alerts"></div>

      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Current Lake Conditions</h2>
        </div>
        <p>Data updates several times per day from your backend (USACE/NWS sources).</p>

        <div class="conditions-grid">
          <div class="condition-card">
            <div class="condition-header">
              <div class="condition-icon">🌊</div>
              <div>
                <h4>Lake Level</h4>
                <div class="condition-description">From backend (USACE/NWS)</div>
              </div>
            </div>
            <div class="condition-value" id="lake-level">
              <span class="loading">Loading...</span>
            </div>
            <div class="condition-description">
              Normal: 915.0 ft<br>
              <span id="level-status"></span>
            </div>
            <div class="data-timestamp" id="level-timestamp"></div>
            <div class="data-timestamp" id="level-delta"></div>
          </div>

          <div class="condition-card">
            <div class="condition-header">
              <div class="condition-icon">🌡️</div>
              <div>
                <h4>Water Temp</h4>
                <div class="condition-description">Lake surface, seasonal estimate</div>
              </div>
            </div>
            <div class="condition-value" id="water-temp">
              <span class="loading">Loading...</span>
            </div>
            <div class="condition-description" id="temp-description"></div>
            <div class="data-timestamp" id="temp-timestamp"></div>
          </div>

          <div class="condition-card">
            <div class="condition-header">
              <div class="condition-icon">🎣</div>
              <div>
                <h4>Tailwater Temp</h4>
                <div class="condition-description">USGS, below dam</div>
              </div>
            </div>
            <div class="condition-value" id="tailwater-temp">
              <span class="loading">Loading...</span>
            </div>
            <div class="condition-description" id="tailwater-description"></div>
            <div class="data-timestamp" id="tailwater-timestamp"></div>
          </div>

          <div class="condition-card">
            <div class="condition-header">
              <div class="condition-icon">☀️</div>
              <div>
                <h4>Weather</h4>
                <div class="condition-description"><span id="weather-source">Nearby NWS station</span></div>
              </div>
            </div>
            <div class="condition-value" id="current-temp">
              <span class="loading">Loading...</span>
            </div>
            <div class="condition-description" id="weather-description"></div>
            <div class="data-timestamp" id="weather-timestamp"></div>
          </div>

          <div class="condition-card">
            <div class="condition-header">
              <div class="condition-icon">💨</div>
              <div>
                <h4>Wind</h4>
                <div class="condition-description">Speed & Direction</div>
              </div>
            </div>
            <div class="condition-value" id="wind-speed">
              <span class="loading">Loading...</span>
            </div>
            <div class="condition-description" id="wind-description"></div>
            <div class="data-timestamp" id="wind-timestamp"></div>
          </div>
        </div>
      </div>

      <!-- Lake Overview -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Lake Overview & History</h2>
        </div>

        <p><strong>Table Rock Lake</strong> is a premier recreational waterway located in the heart of the Missouri Ozarks. Constructed by the U.S. Army Corps of Engineers and completed in 1958, this impoundment of the White River serves multiple purposes including flood control, hydroelectric power generation, and recreation.</p>

        <p>The lake extends across portions of Missouri and Arkansas, featuring crystal-clear spring-fed waters that maintain excellent visibility and support diverse recreational activities. Table Rock Lake is managed by the U.S. Army Corps of Engineers under strict environmental and safety protocols.</p>

        <div style="background-color: var(--light-gray); padding: var(--space-xl); border-radius: var(--radius-md); border-left: 4px solid var(--marine-blue); margin: var(--space-xl) 0;">
          <h3 style="margin-bottom: var(--space-md); color: var(--marine-blue);">📊 Lake Statistics</h3>
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-lg);">
            <div style="text-align: center;">
              <div style="font-size: 2rem; font-weight: bold; color: var(--safety-orange);">43,100</div>
              <p style="margin: 0; font-size: 0.9rem;">Acres at normal pool elevation</p>
            </div>
            <div style="text-align: center;">
              <div style="font-size: 2rem; font-weight: bold; color: var(--marine-blue);">800+</div>
              <p style="margin: 0; font-size: 0.9rem;">Miles of scenic shoreline</p>
            </div>
            <div style="text-align: center;">
              <div style="font-size: 2rem; font-weight: bold; color: var(--uscg-blue);">200</div>
              <p style="margin: 0; font-size: 0.9rem;">Feet maximum depth</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Navigation Information -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Navigation & Operating Information</h2>
        </div>

        <div style="display: grid; gap: var(--space-lg);">
          <div style="border-left: 4px solid var(--safety-orange); padding-left: var(--space-lg);">
            <h3 style="color: var(--marine-blue); margin-bottom: var(--space-sm);">⚡ Normal Pool Elevation</h3>
            <p><strong>915.0 feet above mean sea level</strong><br>
            Current lake levels and generation schedules available at: <a href="https://www.swl.usace.army.mil/" target="_blank" rel="noopener">U.S. Army Corps of Engineers</a></p>
          </div>

          <div style="border-left: 4px solid var(--marine-blue); padding-left: var(--space-lg);">
            <h3 style="color: var(--marine-blue); margin-bottom: var(--space-sm);">🌊 Water Characteristics</h3>
            <p><strong>Spring-fed, clear water</strong> with excellent visibility typically 15-25 feet. Water temperature ranges from 45°F (winter) to 82°F (summer). Thermocline typically established at 20-30 foot depth during summer months.</p>
          </div>

          <div style="border-left: 4px solid var(--water-blue); padding-left: var(--space-lg);">
            <h3 style="color: var(--marine-blue); margin-bottom: var(--space-sm);">⚓ Depth Information</h3>
            <p><strong>Average depth: 60 feet</strong><br>
            Main channel depths range from 80-200 feet. Numerous shallow coves and flats with depths of 5-20 feet. Always consult current nautical charts and use depth finding equipment.</p>
          </div>
        </div>
      </div>

      <!-- Marina & Access Points -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Marinas & Public Access Points</h2>
        </div>

        <!-- Interactive Map -->
        <div style="margin-bottom: var(--space-lg);">
          <h4 style="margin-bottom: var(--space-md); color: var(--marine-blue);">🗺️ Marina & Boat Ramp Locations</h4>
          <div id="marina-map" style="height: 400px; border-radius: var(--radius-md); border: 1px solid var(--border-gray);"></div>
          <div style="margin-top: var(--space-sm); font-size: 0.9rem; color: var(--text-muted); text-align: center;">
            Click markers for details • 🔵 Marinas • 🟢 Ramp Open • 🟡 Boat Access Only • 🔴 Ramp Closed
          </div>
        </div>

        <div style="background-color: var(--light-gray); padding: var(--space-lg); border-radius: var(--radius-md); margin-bottom: var(--space-lg);">
          <h4 style="margin-bottom: var(--space-md);">🚤 Major Marinas & Services</h4>
          <ul style="margin: 0; columns: 2; column-gap: var(--space-xl);">
            <li>Chateau on the Lake Marina</li>
            <li>Port of Kimberling Marina</li>
            <li>Table Rock State Park Marina</li>
            <li>Branson Landing Marina</li>
            <li>Indian Point Marina</li>
            <li>Campbell Point Marina</li>
            <li>Cow Creek Marina</li>
            <li>Cricket Creek Marina</li>
          </ul>
        </div>

        <div style="background-color: var(--marine-blue); color: var(--white); padding: var(--space-lg); border-radius: var(--radius-md);">
          <h4 style="color: var(--white); margin-bottom: var(--space-md);">🏛️ Corps of Engineers Public Ramps</h4>
          <div style="columns: 2; column-gap: var(--space-xl);">
            <ul style="margin: 0; color: rgba(255, 255, 255, 0.9);">
              <li>Aunts Creek Recreation Area</li>
              <li>Baxter Recreation Area</li>
              <li>Big M Recreation Area</li>
              <li>Campbell Point Recreation Area</li>
              <li>Cape Fair Access</li>
              <li>Cricket Creek Access</li>
              <li>Eagle Rock Access</li>
              <li>Indian Point Recreation Area</li>
              <li>Kings River Recreation Area</li>
              <li>Mill Creek Recreation Area</li>
              <li>Table Rock State Park</li>
              <li>Viola Recreation Area</li>
            </ul>
          </div>
          <div style="margin-top: var(--space-md); font-size: 0.85rem; color: rgba(255,255,255,0.75);">
            Open/closed status shown on map above. Source: <a href="https://corpslakes.erdc.dren.mil/visitors/projects.cfm?ID=M418030" target="_blank" rel="noopener noreferrer" style="color:rgba(255,255,255,0.9);">USACE Corps Lakes Gateway</a>
          </div>
        </div>
      </div>

      <!-- Safety Information -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Critical Safety Information</h2>
        </div>

        <div class="alert alert-warning" style="margin-bottom: var(--space-lg);">
          <h4 style="margin-bottom: var(--space-md);">⚠️ Important Safety Notices</h4>
          <ul style="margin: 0;">
            <li><strong>Hydroelectric Generation:</strong> Water levels and currents change rapidly below dam</li>
            <li><strong>Submerged Hazards:</strong> Stumps, rocks, and debris present in shallow areas</li>
            <li><strong>Weather Conditions:</strong> Sudden storms common - monitor weather continuously</li>
            <li><strong>Cold Water:</strong> Water temperature remains cold year-round - hypothermia risk</li>
          </ul>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-lg);">
          <div>
            <h4 style="color: var(--marine-blue); margin-bottom: var(--space-md);">📡 Emergency Communications</h4>
            <ul>
              <li><strong>Emergency Services:</strong> 911</li>
              <li><strong>Marine Emergency:</strong> VHF Channel 16</li>
              <li><strong>Corps Operations:</strong> (417) 334-4101</li>
              <li><strong>Coast Guard Auxiliary:</strong> Contact via 911</li>
            </ul>
          </div>

          <div>
            <h4 style="color: var(--marine-blue); margin-bottom: var(--space-md);">🌡️ Weather Resources</h4>
            <ul>
              <li><strong>NOAA Weather Radio:</strong> 162.475 MHz</li>
              <li><strong>Marine Forecast:</strong> VHF WX1-WX4</li>
              <li><strong>Local Conditions:</strong> Springfield NWS</li>
              <li><strong>Wind/Wave Data:</strong> USACE Lake Info</li>
            </ul>
          </div>
        </div>
      </div>

      <!-- Regulations -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Boating Regulations & Requirements</h2>
        </div>

        <div style="display: grid; gap: var(--space-lg);">
          <div>
            <h4 style="color: var(--marine-blue); margin-bottom: var(--space-md);">🏛️ Missouri State Requirements</h4>
            <ul>
              <li>Boating safety education certificate required for operators born after January 1, 1984</li>
              <li>Personal flotation devices (PFDs) required for each person aboard</li>
              <li>Children 12 and under must wear PFD when on deck or cockpit</li>
              <li>Fire extinguisher required on motorboats 26 feet and longer</li>
              <li>Sound signaling device required</li>
              <li>Navigation lights required for operation between sunset and sunrise</li>
            </ul>
          </div>

          <div>
            <h4 style="color: var(--marine-blue); margin-bottom: var(--space-md);">🚫 Local Restrictions</h4>
            <ul>
              <li><strong>No Wake Zones:</strong> Within 100 feet of docks, swimmers, anchored boats</li>
              <li><strong>Speed Limits:</strong> Various zones - consult current regulations</li>
              <li><strong>Swimming Areas:</strong> Designated areas only</li>
              <li><strong>Anchoring:</strong> Prohibited in marked channels and restricted areas</li>
              <li><strong>Alcohol:</strong> Missouri BWI laws strictly enforced</li>
            </ul>
          </div>
        </div>

        <div style="background-color: var(--light-gray); padding: var(--space-lg); border-radius: var(--radius-md); margin-top: var(--space-lg);">
          <h4 style="margin-bottom: var(--space-md);">📋 Required Equipment Checklist</h4>
          <div style="columns: 2; column-gap: var(--space-xl);">
            <ul style="margin: 0;">
              <li>✓ Coast Guard approved PFDs</li>
              <li>✓ Sound signaling device (horn/whistle)</li>
              <li>✓ Fire extinguisher (if required)</li>
              <li>✓ Navigation lights</li>
              <li>✓ Registration certificate</li>
              <li>✓ Operator education certificate</li>
              <li>✓ Emergency signaling devices</li>
              <li>✓ First aid kit (recommended)</li>
            </ul>
          </div>
        </div>
      </div>

      <!-- Environmental Information -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Environmental & Conservation Information</h2>
        </div>

        <p>Table Rock Lake supports a diverse ecosystem that requires responsible boating practices to maintain water quality and protect wildlife habitats.</p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-lg); margin: var(--space-lg) 0;">
          <div style="text-align: center; padding: var(--space-lg); background-color: var(--light-gray); border-radius: var(--radius-md);">
            <div style="font-size: 2.5rem; margin-bottom: var(--space-sm);">🎣</div>
            <h4 style="margin-bottom: var(--space-sm);">Fish Species</h4>
            <p style="margin: 0; font-size: 0.9rem;">Largemouth bass, smallmouth bass, spotted bass, white bass, crappie, bluegill, catfish</p>
          </div>

          <div style="text-align: center; padding: var(--space-lg); background-color: var(--light-gray); border-radius: var(--radius-md);">
            <div style="font-size: 2.5rem; margin-bottom: var(--space-sm);">🦅</div>
            <h4 style="margin-bottom: var(--space-sm);">Wildlife</h4>
            <p style="margin: 0; font-size: 0.9rem;">Bald eagles, great blue herons, osprey, waterfowl, white-tailed deer, wild turkey</p>
          </div>

          <div style="text-align: center; padding: var(--space-lg); background-color: var(--light-gray); border-radius: var(--radius-md);">
            <div style="font-size: 2.5rem; margin-bottom: var(--space-sm);">🌊</div>
            <h4 style="margin-bottom: var(--space-sm);">Water Quality</h4>
            <p style="margin: 0; font-size: 0.9rem;">Clean, clear spring water. Help maintain quality through responsible boating practices</p>
          </div>
        </div>

        <div style="background-color: var(--marine-blue); color: var(--white); padding: var(--space-lg); border-radius: var(--radius-md);">
          <h4 style="color: var(--white); margin-bottom: var(--space-md);">🌱 Conservation Guidelines</h4>
          <ul style="margin: 0; color: rgba(255, 255, 255, 0.9);">
            <li>Properly dispose of all trash and recyclables</li>
            <li>Use pump-out facilities for sewage disposal</li>
            <li>Prevent fuel and oil spills</li>
            <li>Respect wildlife - maintain safe distances</li>
            <li>Follow fishing regulations and limits</li>
            <li>Report environmental violations to authorities</li>
          </ul>
        </div>
      </div>

      <!-- Fuel Prices & Safety Stats -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Current Information for Boaters</h2>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-lg);">
          <div>
            <h4 style="color: var(--marine-blue); margin-bottom: var(--space-md);">⛽ Marina Fuel Prices</h4>
            <div id="fuel-prices">
              <div class="loading">Loading fuel price data...</div>
            </div>
            <div style="margin-top: var(--space-md); font-size: 0.9rem; color: var(--text-muted);">
              Prices vary by marina - call ahead to confirm current rates.
            </div>
          </div>

          <div>
            <h4 style="color: var(--marine-blue); margin-bottom: var(--space-md);">📊 2024 Safety Statistics</h4>
            <div id="safety-stats">
              <div style="margin-bottom: var(--space-sm);">
                <strong>Missouri Boating Accidents:</strong> <span id="mo-accidents">Loading...</span>
              </div>
              <div style="margin-bottom: var(--space-sm);">
                <strong>Fatalities:</strong> <span id="mo-fatalities">Loading...</span>
              </div>
              <div style="margin-bottom: var(--space-sm);">
                <strong>Alcohol-Involved Crashes:</strong> <span id="mo-bui">Loading...</span>
              </div>
              <div id="stats-source" style="font-size: 0.9rem; color: var(--text-muted);">
                Source: MSHP 2025 Edition Report (2024 data)
              </div>
              <div id="stats-newer-notice" style="display:none; margin-top: var(--space-sm); font-size: 0.9rem;"></div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<script>
const APIs = {
  damLat: 36.5958,
  damLon: -93.3129,
  nwsBase: 'https://api.weather.gov',
  latestLakeEndpoint: '/api/lakes/latest?lake=Table%20Rock',
  delta24Endpoint: '/api/lakes/delta24?lake=Table%20Rock',
  usgsTailwater: '07053450', // White River below Table Rock Dam — cold-water release, NOT lake surface temp
  boatingStatsEndpoint: '/api/boating-stats',
  fuelPricesEndpoint: '/api/fuel-prices'
};

document.addEventListener('DOMContentLoaded', function() {
  loadAllData();
  setInterval(loadAllData, 15 * 60 * 1000);
});

async function loadAllData() {
  try {
    await Promise.all([
      loadWeatherData(),
      loadLakeData(),
      loadWaterTemp(),
      loadTailwaterTemp(),
      loadSafetyStats(),
      loadFuelPrices()
    ]);
  } catch (e) {
    console.error('Error loading data:', e);
  }
}

async function loadLakeData() {
  try {
    const resp = await fetch(APIs.latestLakeEndpoint, { cache: 'no-store' });
    if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
    const payload = await resp.json();
    if (!payload.success || !payload.data) throw new Error('No data received');
    
    const row = payload.data;
    updateLakeLevel(parseFloat(row.elevation_ft_ngvd29), new Date(row.created_at));

    // Try to get 24-hour delta
    try {
      const deltaResp = await fetch(APIs.delta24Endpoint, { cache: 'no-store' });
      if (deltaResp.ok) {
        const deltaData = await deltaResp.json();
        if (deltaData.success && deltaData.data && typeof deltaData.data.delta_ft === 'number') {
          const deltaFt = deltaData.data.delta_ft;
          const sign = deltaFt > 0 ? '+' : '';
          document.getElementById('level-delta').textContent = `24h change: ${sign}${deltaFt.toFixed(2)} ft`;
        } else {
          document.getElementById('level-delta').textContent = '';
        }
      }
    } catch (deltaError) {
      console.warn('Could not load 24h delta:', deltaError);
    }
  } catch (err) {
    console.error('Lake level API error:', err);
    if (document.getElementById('lake-level').innerHTML.includes('Loading')) {
      document.getElementById('lake-level').innerHTML = '<span class="error">Unavailable</span>';
      document.getElementById('level-status').textContent = 'Unable to load current level';
      document.getElementById('level-timestamp').textContent = '';
      document.getElementById('level-delta').textContent = '';
    }
  }
}

async function loadWeatherData() {
  try {
    const pointResp = await fetch(`${APIs.nwsBase}/points/${APIs.damLat},${APIs.damLon}`);
    if (!pointResp.ok) throw new Error(`HTTP ${pointResp.status}`);
    
    const point = await pointResp.json();
    if (!point.properties) throw new Error('No gridpoint properties');

    const stationsResp = await fetch(point.properties.observationStations);
    if (!stationsResp.ok) throw new Error('Could not fetch stations');
    
    const stations = await stationsResp.json();

    let stationWithTemp = null, obsWithTemp = null;
    let stationWithWind = null, obsWithWind = null;

    if (stations.features && stations.features.length) {
      for (const station of stations.features) {
        try {
          const stationId = station.properties.stationIdentifier;
          const obsResp = await fetch(`${APIs.nwsBase}/stations/${stationId}/observations/latest`);
          if (!obsResp.ok) continue;
          
          const obsData = await obsResp.json();
          const props = obsData.properties;
          if (!props) continue;

          const hasTemp = props.temperature && props.temperature.value !== null;
          const hasWind = props.windSpeed && props.windSpeed.value !== null;

          // Prefer station with temperature
          if (hasTemp && !stationWithTemp) {
            stationWithTemp = station;
            obsWithTemp = props;
            break;
          }
          // Fallback to station with wind
          if (hasWind && !stationWithWind) {
            stationWithWind = station;
            obsWithWind = props;
          }
        } catch (stationError) {
          console.warn(`Error fetching data from station:`, stationError);
          continue;
        }
      }
    }

    if (obsWithTemp) {
      const stationName = stationWithTemp.properties.name || stationWithTemp.properties.stationIdentifier || 'Nearest station';
      updateCurrentWeather(obsWithTemp, stationName);

      // If no wind data, supplement from forecast
      const hasWind = obsWithTemp.windSpeed && obsWithTemp.windSpeed.value !== null;
      if (!hasWind) {
        await supplementFromHourly(point, { temp: false, wind: true });
        const src = document.getElementById('weather-source');
        if (src) src.textContent = `Obs @ ${stationName}; wind from forecast`;
      }
    } else if (obsWithWind) {
      const stationName = stationWithWind.properties.name || stationWithWind.properties.stationIdentifier || 'Nearest station';
      updateCurrentWeather(obsWithWind, stationName);

      // Supplement temp from forecast
      await supplementFromHourly(point, { temp: true, wind: false });
      const src = document.getElementById('weather-source');
      if (src) src.textContent = `Obs @ ${stationName}; temp from forecast`;
    } else {
      // Use forecast for everything
      const forecastResp = await fetch(point.properties.forecastHourly);
      if (!forecastResp.ok) throw new Error('Could not fetch hourly forecast');
      
      const forecastData = await forecastResp.json();
      const firstPeriod = forecastData?.properties?.periods?.[0];
      if (!firstPeriod) throw new Error('No hourly forecast data');
      
      updateFromHourly(firstPeriod);
      const src = document.getElementById('weather-source');
      if (src) src.textContent = 'NWS grid forecast (near dam)';
    }

    // Load weather alerts
    try {
      const alertsResponse = await fetch(`${APIs.nwsBase}/alerts/active?point=${APIs.damLat},${APIs.damLon}`);
      if (alertsResponse.ok) {
        const alertsData = await alertsResponse.json();
        if (alertsData.features) {
          updateWeatherAlerts(alertsData.features);
        }
      }
    } catch (alertError) {
      console.warn('Could not load weather alerts:', alertError);
    }

  } catch (error) {
    console.error('Weather data error:', error);
    document.getElementById('current-temp').innerHTML = '<span class="error">Unable to load</span>';
    document.getElementById('wind-speed').innerHTML = '<span class="error">Unable to load</span>';
    document.getElementById('weather-description').textContent = 'Weather data unavailable';
    document.getElementById('wind-description').textContent = 'Wind data unavailable';
    document.getElementById('weather-timestamp').textContent = '';
    document.getElementById('wind-timestamp').textContent = '';
  }
}

function loadWaterTemp() {
  // No public real-time gauge measures Table Rock Lake's surface temperature.
  // The only nearby live USGS stations are dam tailwaters (cold hypolimnetic
  // release for the trout fishery below the dam) — see loadTailwaterTemp().
  // Reporting that as "lake" temp understates actual swimming/boating conditions
  // by 20-30°F in summer, so we show the seasonal estimate instead.
  showSeasonalEstimate();
}

async function loadTailwaterTemp() {
  try {
    const response = await fetch(`https://waterservices.usgs.gov/nwis/iv/?format=json&sites=${APIs.usgsTailwater}&siteStatus=all`);
    if (!response.ok) throw new Error(`HTTP ${response.status}`);

    const data = await response.json();
    const timeSeries = data?.value?.timeSeries || [];

    for (const series of timeSeries) {
      const paramCode = series?.variable?.variableCode?.[0]?.value;
      const values = series?.values?.[0]?.value || [];

      // Parameter code 00010 is water temperature
      if (paramCode === '00010' && values.length > 0) {
        const latest = values[values.length - 1];
        const tempC = parseFloat(latest.value);

        if (!isNaN(tempC) && tempC > -100) {
          updateTailwaterTemperature(tempC, new Date(latest.dateTime));
          return;
        }
      }
    }
    throw new Error('no temperature series in response');
  } catch (error) {
    console.warn('Error fetching tailwater temperature:', error);
    document.getElementById('tailwater-temp').innerHTML = '<span class="error">Unavailable</span>';
    document.getElementById('tailwater-description').textContent = '';
    document.getElementById('tailwater-timestamp').textContent = '';
  }
}

function updateCurrentWeather(data, stationName = '') {
  const temp = data?.temperature?.value;
  const tempF = Number.isFinite(temp) ? Math.round(temp * 9/5 + 32) : null;
  const windKmh = data?.windSpeed?.value;
  const windMph = Number.isFinite(windKmh) ? Math.round(windKmh * 0.621371) : null;
  const windDirDeg = data?.windDirection?.value;
  const windDirText = Number.isFinite(windDirDeg) ? getWindDirection(windDirDeg) : '';

  document.getElementById('current-temp').innerHTML = tempF !== null ? 
    `${tempF}<span class="condition-unit">°F</span>` : '<span class="error">N/A</span>';
    
  const src = document.getElementById('weather-source');
  if (src) src.textContent = stationName ? `Obs @ ${stationName}` : 'Nearby NWS station';

  if (windMph !== null) {
    document.getElementById('wind-speed').innerHTML = `${windMph}<span class="condition-unit"> mph</span>`;
    document.getElementById('wind-description').textContent = `${windDirText} ${getWindDescription(windMph)}`;
  } else {
    document.getElementById('wind-speed').innerHTML = '<span class="error">—</span>';
    document.getElementById('wind-description').textContent = 'No wind observation';
  }
  
  const timestamp = new Date(data.timestamp);
  document.getElementById('weather-timestamp').textContent = `Updated: ${timestamp.toLocaleTimeString()}`;
  document.getElementById('wind-timestamp').textContent = `Updated: ${timestamp.toLocaleTimeString()}`;
}

function updateFromHourly(period) {
  const temp = Number.isFinite(period.temperature) ? Math.round(period.temperature) : null;
  const windText = period.windSpeed || '';
  const windMatch = windText.match(/(\d+)/);
  const windMph = windMatch ? parseInt(windMatch[1], 10) : null;
  const windDir = period.windDirection || '';

  document.getElementById('current-temp').innerHTML = temp !== null ? 
    `${temp}<span class="condition-unit">°F</span>` : '<span class="error">N/A</span>';
    
  if (windMph !== null) {
    document.getElementById('wind-speed').innerHTML = `${windMph}<span class="condition-unit"> mph</span>`;
    document.getElementById('wind-description').textContent = `${windDir} ${getWindDescription(windMph)}`;
  } else {
    document.getElementById('wind-speed').innerHTML = '<span class="error">—</span>';
    document.getElementById('wind-description').textContent = 'No wind data';
  }
  
  const timestamp = new Date(period.startTime);
  document.getElementById('weather-timestamp').textContent = `Updated: ${timestamp.toLocaleTimeString()} (forecast)`;
  document.getElementById('wind-timestamp').textContent = `Updated: ${timestamp.toLocaleTimeString()} (forecast)`;
}

function updateLakeLevel(level, timestamp) {
  const levelFeet = parseFloat(level);
  if (isNaN(levelFeet)) {
    document.getElementById('lake-level').innerHTML = '<span class="error">Invalid data</span>';
    return;
  }
  
  const normalPool = 915.0;
  const difference = levelFeet - normalPool;
  
  document.getElementById('lake-level').innerHTML = `${levelFeet.toFixed(1)}<span class="condition-unit"> ft</span>`;
  
  let status = '';
  if (difference > 1) {
    status = `${difference.toFixed(1)} ft above normal`;
  } else if (difference < -1) {
    status = `${Math.abs(difference).toFixed(1)} ft below normal`;
  } else {
    status = 'Near normal pool';
  }
  document.getElementById('level-status').textContent = status;
  
  const ageMinutes = Math.round((Date.now() - timestamp.getTime()) / 60000);
  const stale = ageMinutes > 720 ? ' (stale)' : '';
  document.getElementById('level-timestamp').textContent = `Updated: ${timestamp.toLocaleTimeString()}${stale}`;
}

const seasonalTempEstimates = [
  { range: '40–46°F', mid: 43, label: 'January' },
  { range: '40–46°F', mid: 43, label: 'February' },
  { range: '45–55°F', mid: 50, label: 'March' },
  { range: '55–65°F', mid: 60, label: 'April' },
  { range: '65–73°F', mid: 69, label: 'May' },
  { range: '73–80°F', mid: 77, label: 'June' },
  { range: '79–85°F', mid: 82, label: 'July' },
  { range: '79–84°F', mid: 82, label: 'August' },
  { range: '73–80°F', mid: 77, label: 'September' },
  { range: '63–72°F', mid: 68, label: 'October' },
  { range: '52–62°F', mid: 57, label: 'November' },
  { range: '44–52°F', mid: 48, label: 'December' },
];

function showSeasonalEstimate() {
  const est = seasonalTempEstimates[new Date().getMonth()];
  let description = '';
  if      (est.mid < 50) description = 'Very cold - hypothermia risk';
  else if (est.mid < 60) description = 'Cold - thermal protection advised';
  else if (est.mid < 70) description = 'Cool - comfortable';
  else if (est.mid < 80) description = 'Warm - ideal for activities';
  else                   description = 'Very warm';

  document.getElementById('water-temp').innerHTML =
    `~${est.mid}<span class="condition-unit">°F</span>`;
  document.getElementById('temp-description').textContent = description;
  document.getElementById('temp-timestamp').innerHTML =
    `<em>No live lake-surface sensor available — typical for ${est.label}: ${est.range}</em>`;
}

function updateTailwaterTemperature(tempC, timestamp) {
  const tempF = Math.round(tempC * 9/5 + 32);
  document.getElementById('tailwater-temp').innerHTML = `${tempF}<span class="condition-unit">°F</span>`;
  document.getElementById('tailwater-description').textContent = 'Cold-water release — trout fishery, not lake temp';
  document.getElementById('tailwater-timestamp').textContent = `Updated: ${timestamp.toLocaleTimeString()}`;
}

function updateWeatherAlerts(alerts) {
  const alertsContainer = document.getElementById('weather-alerts');
  if (!alerts || alerts.length === 0) {
    alertsContainer.innerHTML = '';
    return;
  }
  
  const alertsHtml = alerts.map(alert => `
    <div class="alert-banner">
      <h3 style="margin-bottom: var(--space-sm); color: var(--white);">⚠️ ${alert.properties.headline}</h3>
      <p style="margin: 0; font-size: 0.9rem;">${(alert.properties.description || '').substring(0, 200)}...</p>
    </div>
  `).join('');
  
  alertsContainer.innerHTML = alertsHtml;
}

async function supplementFromHourly(point, needs) {
  try {
    const forecastResp = await fetch(point.properties.forecastHourly);
    if (!forecastResp.ok) return;
    
    const forecastData = await forecastResp.json();
    const firstPeriod = forecastData?.properties?.periods?.[0];
    if (!firstPeriod) return;

    if (needs.temp) {
      const temp = Number.isFinite(firstPeriod.temperature) ? Math.round(firstPeriod.temperature) : null;
      if (temp !== null) {
        document.getElementById('current-temp').innerHTML = `${temp}<span class="condition-unit">°F</span>`;
        document.getElementById('weather-timestamp').textContent = 
          `Updated: ${new Date(firstPeriod.startTime).toLocaleTimeString()} (forecast temp)`;
      }
    }

    if (needs.wind) {
      const windMatch = (firstPeriod.windSpeed || '').match(/(\d+)/);
      const windMph = windMatch ? parseInt(windMatch[1], 10) : null;
      const windDir = firstPeriod.windDirection || '';
      
      if (windMph !== null) {
        document.getElementById('wind-speed').innerHTML = `${windMph}<span class="condition-unit"> mph</span>`;
        document.getElementById('wind-description').textContent = `${windDir} ${getWindDescription(windMph)}`;
        document.getElementById('wind-timestamp').textContent = 
          `Updated: ${new Date(firstPeriod.startTime).toLocaleTimeString()} (forecast wind)`;
      }
    }
  } catch (error) {
    console.warn('supplementFromHourly failed:', error);
  }
}

async function loadSafetyStats() {
  try {
    const resp = await fetch(APIs.boatingStatsEndpoint, { cache: 'no-store' });
    if (!resp.ok) throw new Error(`Stats API ${resp.status}`);
    const json = await resp.json();
    if (!json.success) throw new Error('Stats fetch failed');

    const d = json.data;
    document.getElementById('mo-accidents').textContent = `${d.accidents} crashes`;
    document.getElementById('mo-fatalities').textContent = `${d.fatalities} killed`;
    document.getElementById('mo-bui').textContent = `${d.alcoholCrashes} of ${d.accidents} crashes`;

    const src = document.getElementById('stats-source');
    if (src) {
      src.innerHTML = `Source: <a href="${d.sourcePdfUrl}" target="_blank" rel="noopener noreferrer">MSHP ${d.editionYear} Edition Report (${d.dataYear} data)</a>`;
    }

    const notice = document.getElementById('stats-newer-notice');
    if (notice) {
      if (d.newerAvailable) {
        notice.innerHTML = `📋 <a href="${d.newerPdfUrl}" target="_blank" rel="noopener noreferrer">Newer ${d.editionYear + 1} Edition now available — view updated statistics</a>`;
        notice.style.display = '';
      } else {
        notice.style.display = 'none';
      }
    }
  } catch (error) {
    console.warn('Could not load safety stats:', error);
    document.getElementById('mo-accidents').textContent = '128 crashes';
    document.getElementById('mo-fatalities').textContent = '14 killed';
    document.getElementById('mo-bui').textContent = '22 of 128 crashes';
  }
}

async function loadFuelPrices() {
  try {
    const resp = await fetch(APIs.fuelPricesEndpoint, { cache: 'no-store' });
    if (!resp.ok) throw new Error(`Fuel prices API ${resp.status}`);
    const json = await resp.json();
    if (!json.success) throw new Error('Fuel prices fetch failed');

    const d = json.data;
    const periodLabel = d.period
      ? new Date(d.period + 'T12:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
      : new Date().toLocaleDateString();

    document.getElementById('fuel-prices').innerHTML = `
      <div style="margin-bottom: var(--space-sm);"><strong>Marina Fuel (est.):</strong> $${d.marinaEstimate.toFixed(2)}/gal</div>
      <div style="font-size: 0.9rem; color: var(--text-muted);">Midwest premium avg $${d.pumpPremium.toFixed(2)} + $${d.marinaMarkup.toFixed(2)} typical marina markup</div>
      <div style="font-size: 0.9rem; color: var(--text-muted);">Week of ${periodLabel} · Prices vary by marina</div>
    `;
  } catch (error) {
    console.warn('Could not load fuel prices:', error);
    document.getElementById('fuel-prices').innerHTML = `
      <div style="margin-bottom: var(--space-sm);"><strong>Marina Fuel:</strong> Unavailable</div>
      <div style="font-size: 0.9rem; color: var(--text-muted);">Check local marina for current prices</div>
    `;
  }
}

function getWindDirection(degrees) {
  const directions = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'S', 'SSE', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'];
  return directions[Math.round(degrees / 22.5) % 16];
}

function getWindDescription(speed) {
  if (speed < 5) return 'Light';
  if (speed < 15) return 'Moderate';
  if (speed < 25) return 'Strong';
  return 'High wind';
}
</script>

<!-- Leaflet JavaScript -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<script>
// Initialize map after page loads
document.addEventListener('DOMContentLoaded', function() {
  initializeMap();
});

// Fallback ramp data — used if the USACE API is unreachable.
// Coordinates from USACE ArcGIS dataset (CWIS 18030), verified 3/27/26.
const FALLBACK_RAMPS = [
  { name: 'Indian Point',            lat: 36.630, lon: -93.344, displayStatus: 'open',      notes: '', phone: '', managedBy: 'U.S. Army Corps of Engineers' },
  { name: 'Campbell Point',          lat: 36.598, lon: -93.554, displayStatus: 'open',      notes: '', phone: '', managedBy: 'U.S. Army Corps of Engineers' },
  { name: 'Cape Fair',               lat: 36.724, lon: -93.527, displayStatus: 'open',      notes: '', phone: '', managedBy: 'U.S. Army Corps of Engineers' },
  { name: 'Aunts Creek',             lat: 36.672, lon: -93.458, displayStatus: 'open',      notes: '', phone: '', managedBy: 'U.S. Army Corps of Engineers' },
  { name: 'Eagle Rock',              lat: 36.529, lon: -93.729, displayStatus: 'open',      notes: '', phone: '', managedBy: 'U.S. Army Corps of Engineers' },
  { name: 'Big M',                   lat: 36.558, lon: -93.684, displayStatus: 'open',      notes: '', phone: '', managedBy: 'U.S. Army Corps of Engineers' },
  { name: 'Kings River',             lat: 36.549, lon: -93.612, displayStatus: 'boat-only', notes: 'Boat access only. Permanently closed to camping.', phone: '', managedBy: 'U.S. Army Corps of Engineers' },
  { name: 'Cricket Creek',           lat: 36.484, lon: -93.292, displayStatus: 'open',      notes: '', phone: '', managedBy: 'U.S. Army Corps of Engineers' },
  { name: 'Table Rock State Park',   lat: 36.583, lon: -93.310, displayStatus: 'open',      notes: '', phone: '', managedBy: 'Missouri State Parks' },
];

function getRampIcon(displayStatus) {
  const colors = { open: '#16a34a', 'boat-only': '#ca8a04', closed: '#dc2626' };
  const color  = colors[displayStatus] || colors.open;
  return L.divIcon({
    html: `<div style="background-color:${color};color:white;border-radius:50%;width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-size:12px;border:2px solid white;box-shadow:0 2px 4px rgba(0,0,0,0.3);">R</div>`,
    iconSize: [20, 20],
    className: 'custom-ramp-icon'
  });
}

function buildRampPopup(ramp) {
  const statusColors = { open: '#16a34a', 'boat-only': '#ca8a04', closed: '#dc2626' };
  const statusLabels = { open: 'Open', 'boat-only': 'Boat Access Only', closed: 'Closed' };
  const color  = statusColors[ramp.displayStatus] || statusColors.open;
  const label  = statusLabels[ramp.displayStatus] || 'Unknown';
  let html = `<div style="min-width:200px;">
    <h4 style="margin:0 0 6px 0;color:${color};">${ramp.name}</h4>
    <div style="font-size:13px;line-height:1.5;">
      <span style="display:inline-block;padding:1px 7px;border-radius:10px;background:${color};color:white;font-size:11px;font-weight:600;margin-bottom:6px;">${label}</span><br>`;
  if (ramp.notes) html += `<em style="color:#555;">${ramp.notes}</em><br>`;
  if (ramp.phone) html += `<strong>Phone:</strong> ${ramp.phone}<br>`;
  html += `<strong>Managed by:</strong> ${ramp.managedBy}</div></div>`;
  return html;
}

async function initializeMap() {
  // Center the map on Table Rock Lake Dam
  const map = L.map('marina-map').setView([36.5958, -93.3129], 11);

  // Add OpenStreetMap tiles
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
  }).addTo(map);

  // Marina locations — hardcoded (private facilities; USACE doesn't track amenities/phones)
  const marinas = [
    {
      name: "Indian Point Marina",
      coords: [36.6268, -93.3488],
      info: "Full service marina with boat rentals, slip rentals, floating cafe, gas dock, store, and diving center.<br><strong>Address:</strong> 3443 Indian Point Rd, Branson, MO<br><strong>Phone:</strong> (417) 338-2891"
    },
    {
      name: "Port of Kimberling Marina",
      coords: [36.6352, -93.4125],
      info: "Largest full-service marina on Table Rock Lake, centrally located.<br><strong>Address:</strong> 201 Marina Way, Kimberling City, MO<br><strong>Phone:</strong> (417) 739-2315"
    },
    {
      name: "Chateau on the Lake Marina",
      coords: [36.6156, -93.2847],
      info: "Resort marina with luxury amenities and complimentary shuttle service.<br><strong>Address:</strong> 415 MO-265, Branson, MO<br><strong>Resort Phone:</strong> (417) 334-1161"
    },
    {
      name: "State Park Marina",
      coords: [36.5889, -93.3056],
      info: "Missouri's first 'Clean Marina' located inside Table Rock State Park, closest to Branson.<br><strong>Location:</strong> Table Rock State Park, 1 mile south of dam"
    },
    {
      name: "Campbell Point Marina",
      coords: [36.6045, -93.3789],
      info: "Full service marina with boat rentals and services.<br><strong>Location:</strong> Campbell Point area"
    },
    {
      name: "Cricket Creek Marina",
      coords: [36.6234, -93.3567],
      info: "Marina services in Cricket Creek area.<br><strong>Location:</strong> Cricket Creek cove"
    }
  ];

  const marinaIcon = L.divIcon({
    html: '<div style="background-color:#1e40af;color:white;border-radius:50%;width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-size:12px;border:2px solid white;box-shadow:0 2px 4px rgba(0,0,0,0.3);">M</div>',
    iconSize: [20, 20],
    className: 'custom-marina-icon'
  });

  marinas.forEach(function(marina) {
    const marker = L.marker(marina.coords, { icon: marinaIcon }).addTo(map);
    marker.bindPopup(`<div style="min-width:200px;"><h4 style="margin:0 0 8px 0;color:#1e40af;">${marina.name}</h4><div style="font-size:13px;line-height:1.4;">${marina.info}</div></div>`);
  });

  // Fetch live ramp data from USACE ArcGIS API (cached 24h server-side).
  // Falls back to FALLBACK_RAMPS if the API is unavailable.
  let ramps = [];
  try {
    const resp = await fetch('/api/ramps', { cache: 'no-store' });
    if (resp.ok) {
      const json = await resp.json();
      if (json.success && json.data.length) ramps = json.data;
    }
  } catch (e) {
    console.warn('USACE ramp API unavailable, using fallback data', e);
  }
  if (!ramps.length) ramps = FALLBACK_RAMPS;

  ramps.forEach(function(ramp) {
    const icon   = getRampIcon(ramp.displayStatus);
    const coords = [ramp.lat, ramp.lon];
    const marker = L.marker(coords, { icon }).addTo(map);
    marker.bindPopup(buildRampPopup(ramp));
  });

  // Table Rock Dam reference marker
  const damIcon = L.divIcon({
    html: '<div style="background-color:#dc2626;color:white;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:14px;border:2px solid white;box-shadow:0 2px 4px rgba(0,0,0,0.3);">🏗️</div>',
    iconSize: [24, 24],
    className: 'custom-dam-icon'
  });

  const damMarker = L.marker([36.5958, -93.3129], { icon: damIcon }).addTo(map);
  damMarker.bindPopup(`
    <div style="min-width:200px;">
      <h4 style="margin:0 0 8px 0;color:#dc2626;">Table Rock Dam</h4>
      <div style="font-size:13px;line-height:1.4;">
        U.S. Army Corps of Engineers dam and visitor center. Navigation hazard - boats stay clear of dam area.
        <br><strong>Elevation:</strong> 915.0 ft (normal pool)
        <br><strong>Completed:</strong> 1958
      </div>
    </div>
  `);
}
</script>

</main>

<?php include __DIR__ . '/footer.php'; ?>