<?php require_once 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>CinemaNagari | Premiere Hall &amp; Media Encyclopedia</title>
    <!-- CinemaNagari Red & Gold Emblem Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%230b0d14' stroke='%23ef4444' stroke-width='4'/%3E%3Ccircle cx='32' cy='32' r='20' fill='none' stroke='%23f5b942' stroke-width='2.5' stroke-dasharray='6 4'/%3E%3Cpolygon points='27,22 43,32 27,42' fill='%23ef4444'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
</head>
<body data-theme="red">
    <!-- Fullscreen 3D Cinema Theater WebGL Canvas -->
    <canvas id="bg-3d-canvas"></canvas>
    <!-- Theater Side Curtains & Overhead Spotlight -->
    <div class="theater-curtain left"></div>
    <div class="theater-curtain right"></div>
    <div class="cinema-projector-beam" id="projectorBeam"></div>
    <!-- IMAX Lights Off Dimmer -->
    <div id="imaxDimmer" class="imax-dimmer" onclick="toggleImaxLights(false)"></div>

    <!-- Top Glass Navigation -->
    <header class="cn-navbar">
        <div class="cn-nav-inner">
            <a href="#home" class="cn-brand" onclick="switchView('home')">
                <!-- Crisp Visible CinemaNagari Emblem Logo -->
                <svg class="cn-logo-svg" viewBox="0 0 64 64" width="38" height="38" xmlns="http://www.w3.org/2000/svg">
                    <rect x="3" y="3" width="58" height="58" rx="15" fill="#0d1018" stroke="var(--accent)" stroke-width="3.5"/>
                    <circle cx="32" cy="32" r="20" fill="none" stroke="#f5b942" stroke-width="2" stroke-dasharray="6 4"/>
                    <polygon points="27,22 43,32 27,42" fill="var(--accent)"/>
                </svg>
                <span class="cn-brand-text">Cinema<span>Nagari</span></span>
            </a>

            <nav class="cn-nav-links" id="navLinks">
                <button class="nav-btn active" data-view="home" onclick="switchView('home')">Hall</button>
                <button class="nav-btn" data-view="all-movies" onclick="openCatalog('movie', 'All Movies', 'id_desc')">Movies</button>
                <button class="nav-btn" data-view="all-series" onclick="openCatalog('series', 'All Web Series', 'id_desc')">Series</button>
                <button class="nav-btn" data-view="upcoming" onclick="openCatalog('upcoming', 'Upcoming Releases', 'id_desc')">Upcoming</button>
                <button class="nav-btn" data-view="people" onclick="switchView('people')">Stars</button>
            </nav>

            <!-- Instant Relevance Search Bar -->
            <div class="cn-search-box">
                <span class="search-icon">&#128269;</span>
                <input type="text" id="globalSearchInput" placeholder="Search title, star, director, OTT..." autocomplete="off">
                <button id="clearSearchBtn" class="clear-search" style="display:none;" onclick="clearGlobalSearch()">&times;</button>
                <div id="instantSearchDropdown" class="instant-dropdown"></div>
            </div>

            <div class="cn-nav-actions">
                <button id="todayBadgeBtn" class="today-badge-btn" style="display:none;" onclick="openTodayPopup()">
                    <span class="pulse-dot"></span> Today
                </button>
                <a href="admin.php" class="admin-link-btn" title="Admin Control Center">Admin</a>
            </div>
        </div>
    </header>

    <!-- Mobile Cinema Bottom Bar (Vivo Y20G 385x854 Optimized) -->
    <nav class="cn-mobile-nav">
        <button class="mob-btn active" data-view="home" onclick="switchView('home')">
            <span>&#127968;</span><small>Hall</small>
        </button>
        <button class="mob-btn" data-view="all-movies" onclick="openCatalog('movie', 'All Movies', 'id_desc')">
            <span>&#127909;</span><small>Movies</small>
        </button>
        <button class="mob-btn" data-view="all-series" onclick="openCatalog('series', 'All Web Series', 'id_desc')">
            <span>&#128250;</span><small>Series</small>
        </button>
        <button class="mob-btn" data-view="upcoming" onclick="openCatalog('upcoming', 'Upcoming Releases', 'id_desc')">
            <span>&#9203;</span><small>Upcoming</small>
        </button>
        <button class="mob-btn" data-view="people" onclick="switchView('people')">
            <span>&#11088;</span><small>Stars</small>
        </button>
    </nav>

    <!-- MAIN CONTENT CONTAINER -->
    <main class="cn-main">

        <!-- VIEW 1: HOME -->
        <section id="view-home" class="cn-view active">
            <!-- Clean Theme Switcher Bar (Default: Red) -->
            <div class="theme-switcher-bar">
                <span class="theme-label">&#127912; Hall Theme</span>
                <div class="theme-orbs">
                    <button class="theme-orb active" data-theme="red" style="--orb:#ef4444;" onclick="setHallTheme('red', this)">Red</button>
                    <button class="theme-orb" data-theme="gold" style="--orb:#f5b942;" onclick="setHallTheme('gold', this)">Yellow</button>
                    <button class="theme-orb" data-theme="blue" style="--orb:#3b82f6;" onclick="setHallTheme('blue', this)">Blue</button>
                    <button class="theme-orb" data-theme="cyan" style="--orb:#06b6d4;" onclick="setHallTheme('cyan', this)">Cyan</button>
                    <button class="theme-orb" data-theme="emerald" style="--orb:#10b981;" onclick="setHallTheme('emerald', this)">Green</button>
                </div>
            </div>

            <!-- 3D Curved Cinema Premiere Stage -->
            <div class="hero-3d-section">
                <div class="hero-3d-header">
                    <span class="hero-tag">&#127902; WATCHED PREMIERE SHOWCASE</span>
                    <h1 class="hero-title">CinemaNagari Premiere Hall</h1>
                    <p class="hero-quote">&ldquo;Cinema is a mirror by which we often see ourselves &mdash; every frame tells a timeless story.&rdquo;</p>
                </div>

                <div class="stage-3d-wrapper" id="stage3DWrapper">
                    <div class="stage-3d-carousel" id="stage3DCarousel"></div>
                    <button class="stage-arrow prev" onclick="rotateStage(-1)" aria-label="Previous">&#10094;</button>
                    <button class="stage-arrow next" onclick="rotateStage(1)" aria-label="Next">&#10095;</button>
                </div>

                <div class="cinema-stage-floor"></div>

                <!-- Clean Active Stage Info Card (Tap card to view trailer & specs) -->
                <div class="stage-active-info" id="stageActiveInfo" onclick="openActiveStageDetail()" title="Click to view trailer & details">
                    <div class="stage-meta-badges" id="stageBadges"></div>
                    <h2 id="stageTitle">Loading Premiere Screen...</h2>
                    <p id="stageCast" class="stage-cast"></p>
                </div>
            </div>

            <!-- OTT Platforms Bar with Brand Logos & Premium UI -->
            <div class="ott-showcase-wrap">
                <div class="ott-bar-header">&#128250; Explore by Streaming Platform</div>
                <div class="ott-logo-grid">
                    <button class="ott-brand-btn active" data-ott="" onclick="selectQuickOtt(this)">
                        <span class="ott-svg-badge all">ALL</span>
                        <span>All OTT</span>
                    </button>
                    <button class="ott-brand-btn" data-ott="Netflix" onclick="selectQuickOtt(this)">
                        <span class="ott-svg-badge netflix">N</span>
                        <span>Netflix</span>
                    </button>
                    <button class="ott-brand-btn" data-ott="Prime Video" onclick="selectQuickOtt(this)">
                        <span class="ott-svg-badge prime">prime</span>
                        <span>Prime Video</span>
                    </button>
                    <button class="ott-brand-btn" data-ott="Hotstar" onclick="selectQuickOtt(this)">
                        <span class="ott-svg-badge hotstar">&#9733;</span>
                        <span>JioHotstar</span>
                    </button>
                    <button class="ott-brand-btn" data-ott="ZEE5" onclick="selectQuickOtt(this)">
                        <span class="ott-svg-badge zee5">Z5</span>
                        <span>ZEE5</span>
                    </button>
                    <button class="ott-brand-btn" data-ott="SonyLIV" onclick="selectQuickOtt(this)">
                        <span class="ott-svg-badge sonyliv">LIV</span>
                        <span>SonyLIV</span>
                    </button>
                    <button class="ott-brand-btn" data-ott="JioCinema" onclick="selectQuickOtt(this)">
                        <span class="ott-svg-badge jiocinema">JC</span>
                        <span>JioCinema</span>
                    </button>
                </div>
            </div>

            <!-- Dynamic OTT Filtered Section -->
            <div class="content-block" id="dynamicFilterSection" style="display:none;">
                <div class="block-header">
                    <h3 id="dynamicFilterHeading"><span class="accent-bar"></span> Platform Spotlight</h3>
                    <button class="see-all-btn" onclick="resetHomeOtt()">Clear Filter &times;</button>
                </div>
                <div class="media-grid" id="grid-dynamic-filter"></div>
            </div>

            <!-- Section: Latest Releases (8 Titles) -->
            <div class="content-block">
                <div class="block-header">
                    <h3><span class="accent-bar"></span> Latest Releases</h3>
                    <button class="see-all-btn" onclick="openCatalog('all', 'All Movies & Series (ID Order)', 'id_desc')">View All &rarr;</button>
                </div>
                <div class="media-grid" id="grid-latest"></div>
            </div>

            <!-- Section: Top Rated Movies (8 Titles) -->
            <div class="content-block">
                <div class="block-header">
                    <h3><span class="accent-bar"></span> Top Rated Movies</h3>
                    <button class="see-all-btn" onclick="openCatalog('movie', 'Top Rated Movies', 'top_rated')">All Top Movies &rarr;</button>
                </div>
                <div class="media-grid" id="grid-top-movies"></div>
            </div>

            <!-- Section: Top Rated Series (8 Titles) -->
            <div class="content-block">
                <div class="block-header">
                    <h3><span class="accent-bar"></span> Top Rated Series</h3>
                    <button class="see-all-btn" onclick="openCatalog('series', 'Top Rated Web Series', 'top_rated')">All Top Series &rarr;</button>
                </div>
                <div class="media-grid" id="grid-top-series"></div>
            </div>

            <!-- Section: Two-Part Upcoming Releases (8 Titles Each + Digital Countdown) -->
            <div class="content-block">
                <div class="block-header">
                    <h3><span class="accent-bar"></span> Upcoming &amp; Coming Soon</h3>
                    <div class="tab-pills">
                        <button class="tab-pill active" id="upTabTheaterBtn" onclick="switchUpcomingPart('theater')">&#127916; In Theaters</button>
                        <button class="tab-pill" id="upTabOttBtn" onclick="switchUpcomingPart('ott')">&#128250; On OTT</button>
                    </div>
                </div>
                <div id="upcomingTheaterPart">
                    <div class="media-grid" id="grid-upcoming-theater"></div>
                </div>
                <div id="upcomingOttPart" style="display:none;">
                    <div class="media-grid" id="grid-upcoming-ott"></div>
                </div>
            </div>
        </section>

        <!-- VIEW 2: ALL MOVIES & SERIES CATALOG -->
        <section id="view-catalog" class="cn-view">
            <div class="catalog-header">
                <div>
                    <h2 id="catalogTitle">All Movies &amp; Series</h2>
                    <p id="catalogCount" class="muted-text">Showing results</p>
                </div>
                <div class="catalog-filters">
                    <select id="filterSort" onchange="applyCatalogFilters()">
                        <option value="id_desc">Sort: Latest ID (Newest First)</option>
                        <option value="id_asc">Sort: ID Ascending (1 &rarr; 999)</option>
                        <option value="top_rated">Sort: &#9733; Top Rated First</option>
                        <option value="latest_year">Sort: Release Year</option>
                    </select>
                    <select id="filterType" onchange="applyCatalogFilters()">
                        <option value="all">All Types (Movies + Series)</option>
                        <option value="movie">Movies Only</option>
                        <option value="series">Series Only</option>
                        <option value="upcoming">All Upcoming (2020+)</option>
                        <option value="upcoming_theater">Upcoming in Theaters</option>
                        <option value="upcoming_ott">Coming Soon on OTT</option>
                    </select>
                    <select id="filterGenre" onchange="applyCatalogFilters()">
                        <option value="">All Genres</option>
                    </select>
                    <button class="btn-glass btn-sm" onclick="resetCatalogFilters()">Reset</button>
                </div>
            </div>

            <div id="activePersonBanner" class="person-banner" style="display:none;">
                <span id="activePersonLabel"></span>
                <button onclick="clearPersonFilter()">&times; Clear Filter</button>
            </div>

            <div class="media-grid" id="grid-catalog"></div>

            <div class="load-more-wrap">
                <button id="loadMoreBtn" class="btn-theme" style="display:none;" onclick="loadMoreCatalog()">Load More Titles</button>
            </div>
        </section>

        <!-- VIEW 3: ACTORS & DIRECTORS DIRECTORY -->
        <section id="view-people" class="cn-view">
            <div class="catalog-header">
                <div>
                    <h2>Actors &amp; Directors Hub</h2>
                    <p class="muted-text">Tap any star or filmmaker to explore their complete filmography</p>
                </div>
                <div class="people-controls">
                    <div class="tab-pills">
                        <button class="tab-pill active" id="tabActorsBtn" onclick="switchPeopleTab('actors')">Actors</button>
                        <button class="tab-pill" id="tabDirectorsBtn" onclick="switchPeopleTab('directors')">Directors</button>
                    </div>
                    <input type="text" id="peopleSearchInput" class="people-search" placeholder="Filter actor or director name..." oninput="renderPeopleList()">
                </div>
            </div>
            <div class="people-grid" id="peopleGrid"></div>
        </section>

    </main>

    <!-- TODAY'S RELEASE AUTO-POPUP MODAL -->
    <div id="todayModal" class="cn-modal-backdrop" style="display:none;">
        <div class="cn-modal-box today-box">
            <button class="modal-close" onclick="closeModal('todayModal')">&times;</button>
            <div class="today-ribbon">&#127881; RELEASED TODAY &bull; <span id="todayDateLabel"></span></div>
            <div id="todayModalBody"></div>
            <div class="today-nav-footer" id="todayNavFooter" style="display:none;">
                <button class="btn-glass btn-sm" onclick="switchTodaySlide(-1)">&#10094; Previous</button>
                <span id="todayCounter">1 / 1</span>
                <button class="btn-glass btn-sm" onclick="switchTodaySlide(1)">Next &#10095;</button>
            </div>
        </div>
    </div>

    <!-- ANIMATED MOVIE / SERIES FULL DETAIL & IMAX TRAILER MODAL -->
    <div id="detailModal" class="cn-modal-backdrop" style="display:none;">
        <div class="cn-modal-box detail-box" id="detailModalBox">
            <div class="detail-top-controls">
                <button class="imax-toggle-btn" id="imaxToggleBtn" onclick="toggleImaxLights()">&#127916; IMAX Lights Off</button>
                <button class="modal-close-inline" onclick="closeDetailModal()">&times;</button>
            </div>
            <div id="detailModalBody"></div>
        </div>
    </div>

    <!-- PROFESSIONAL ANTI-PIRACY & INFORMATION-ONLY FOOTER -->
    <footer class="cn-footer">
        <div class="footer-inner">
            <div class="footer-top">
                <div class="footer-brand-col">
                    <div class="cn-brand" style="margin-bottom:8px;">
                        <svg viewBox="0 0 64 64" width="32" height="32" xmlns="http://www.w3.org/2000/svg">
                            <rect x="3" y="3" width="58" height="58" rx="15" fill="#0d1018" stroke="var(--accent)" stroke-width="3.5"/>
                            <circle cx="32" cy="32" r="20" fill="none" stroke="#f5b942" stroke-width="2" stroke-dasharray="6 4"/>
                            <polygon points="27,22 43,32 27,42" fill="var(--accent)"/>
                        </svg>
                        <span class="cn-brand-text">Cinema<span>Nagari</span></span>
                    </div>
                    <p class="footer-desc">Your interactive 3D Cinema Encyclopedia for official trailers, box office stats, cast filmographies, and OTT streaming availability.</p>
                </div>

                <div class="footer-links-col">
                    <h4>Quick Explore</h4>
                    <div class="footer-link-list">
                        <a href="#home" onclick="switchView('home')">Premiere Hall</a>
                        <a href="#movies" onclick="openCatalog('movie', 'All Movies', 'id_desc')">All Movies</a>
                        <a href="#series" onclick="openCatalog('series', 'All Web Series', 'id_desc')">Web Series</a>
                        <a href="#upcoming" onclick="openCatalog('upcoming', 'Upcoming Releases', 'id_desc')">Upcoming Radar</a>
                        <a href="#people" onclick="switchView('people')">Actors &amp; Directors</a>
                    </div>
                </div>
            </div>

            <div class="anti-piracy-box">
                <strong>&#128737; Strict Anti-Piracy &amp; Information-Only Policy:</strong>
                CinemaNagari is strictly an informational movie &amp; series database and official YouTube trailer showcase. We <strong>do NOT host, share, or provide any pirated content, torrent links, or movie download links</strong>. Please enjoy movies and series legally on their official OTT platforms or in theaters.
            </div>

            <div class="footer-bottom">
                <span>&copy; <?php echo date('Y'); ?> <strong>CinemaNagari</strong>. All Rights Reserved.</span>
                <span>Optimized for Mobile &amp; Desktop 3D Experience</span>
            </div>
        </div>
    </footer>

    <script src="app.js"></script>
</body>
</html>