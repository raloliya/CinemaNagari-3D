// ==========================================
// 1. REAL 3D CINEMA THEATER WEBGL ENGINE (DEFAULT: RED)
// ==========================================
var cnThreeState = {
    ringMat: null,
    outerRingMat: null,
    partMat: null,
    seatMat: null
};

(function initReal3DTheater() {
    var canvas = document.getElementById('bg-3d-canvas');
    if (!canvas || typeof THREE === 'undefined') return;

    var scene = new THREE.Scene();
    var camera = new THREE.PerspectiveCamera(60, window.innerWidth / window.innerHeight, 0.1, 1000);
    camera.position.set(0, 1.5, 30);

    var renderer = new THREE.WebGLRenderer({ canvas: canvas, alpha: true, antialias: true });
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));

    // A. Smooth 3D Cinema Aperture Rings (Default Red)
    var ringGeo = new THREE.TorusGeometry(15, 0.06, 16, 100);
    cnThreeState.ringMat = new THREE.MeshBasicMaterial({
        color: 0xef4444,
        transparent: true,
        opacity: 0.24
    });
    var apertureRing = new THREE.Mesh(ringGeo, cnThreeState.ringMat);
    apertureRing.position.set(0, 2, -10);
    scene.add(apertureRing);

    var outerGeo = new THREE.TorusGeometry(21, 0.04, 16, 100);
    cnThreeState.outerRingMat = new THREE.MeshBasicMaterial({
        color: 0xef4444,
        transparent: true,
        opacity: 0.14
    });
    var outerRing = new THREE.Mesh(outerGeo, cnThreeState.outerRingMat);
    outerRing.position.set(0, 2, -14);
    scene.add(outerRing);

    // B. 3D Theater Tiered Auditorium Seating Rows (Subtle Bottom Perspective)
    cnThreeState.seatMat = new THREE.MeshBasicMaterial({
        color: 0xef4444,
        wireframe: true,
        transparent: true,
        opacity: 0.10
    });
    var seatGroup = new THREE.Group();
    for (var r = 0; r < 4; r++) {
        var rowGeo = new THREE.BoxGeometry(34 + r * 6, 0.6, 1.3);
        var rowMesh = new THREE.Mesh(rowGeo, cnThreeState.seatMat);
        rowMesh.position.set(0, -11.5 - r * 1.4, 8 + r * 4);
        seatGroup.add(rowMesh);
    }
    scene.add(seatGroup);

    // C. 3D Floating Projector Dust Motes
    var isMobile = window.innerWidth < 768;
    var count = isMobile ? 380 : 850;
    var positions = new Float32Array(count * 3);
    for (var i = 0; i < count * 3; i++) {
        positions[i] = (Math.random() - 0.5) * 80;
    }
    var partGeo = new THREE.BufferGeometry();
    partGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    cnThreeState.partMat = new THREE.PointsMaterial({
        color: 0xef4444,
        size: isMobile ? 0.22 : 0.18,
        transparent: true,
        opacity: 0.72
    });
    var dustMotes = new THREE.Points(partGeo, cnThreeState.partMat);
    scene.add(dustMotes);

    var targetX = 0, targetY = 0;
    document.addEventListener('mousemove', function(e) {
        targetX = (e.clientX / window.innerWidth - 0.5) * 2;
        targetY = (e.clientY / window.innerHeight - 0.5) * 2;
    });

    document.addEventListener('touchmove', function(e) {
        if (e.touches && e.touches[0]) {
            targetX = (e.touches[0].clientX / window.innerWidth - 0.5) * 2;
            targetY = (e.touches[0].clientY / window.innerHeight - 0.5) * 2;
        }
    }, { passive: true });

    window.addEventListener('resize', function() {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);
    });

    function animate() {
        requestAnimationFrame(animate);
        apertureRing.rotation.z += 0.0018;
        outerRing.rotation.z -= 0.0012;
        dustMotes.rotation.y += 0.0008;
        dustMotes.position.y = Math.sin(Date.now() * 0.0007) * 0.6;

        camera.position.x += (targetX * 3.8 - camera.position.x) * 0.05;
        camera.position.y += (1.5 - targetY * 2.5 - camera.position.y) * 0.05;
        camera.lookAt(0, 0, -5);

        renderer.render(scene, camera);
    }
    animate();
})();

// ==========================================
// 2. THEME SWITCHER (RED [DEFAULT], YELLOW, BLUE, CYAN, GREEN)
// ==========================================
function setHallTheme(themeName, btnEl) {
    document.body.setAttribute('data-theme', themeName);
    var orbs = document.querySelectorAll('.theme-orb');
    for (var i = 0; i < orbs.length; i++) orbs[i].classList.remove('active');
    if (btnEl) {
        btnEl.classList.add('active');
    } else {
        var match = document.querySelector('.theme-orb[data-theme="' + themeName + '"]');
        if (match) match.classList.add('active');
    }

    var hexMap = {
        red:     0xef4444,
        gold:    0xf5b942,
        blue:    0x3b82f6,
        cyan:    0x06b6d4,
        emerald: 0x10b981
    };
    var hex = hexMap[themeName] || 0xef4444;
    if (cnThreeState.ringMat) cnThreeState.ringMat.color.setHex(hex);
    if (cnThreeState.outerRingMat) cnThreeState.outerRingMat.color.setHex(hex);
    if (cnThreeState.partMat) cnThreeState.partMat.color.setHex(hex);
    if (cnThreeState.seatMat) cnThreeState.seatMat.color.setHex(hex);
}

// ==========================================
// 3. OTT PLATFORM LOGO BADGE GENERATOR
// ==========================================
function getOttBadgeHtml(platformStr) {
    if (!platformStr) return '';
    var lower = platformStr.toLowerCase();
    var cls = 'all';
    var icon = 'OTT';
    if (lower.indexOf('netflix') !== -1) { cls = 'netflix'; icon = 'N'; }
    else if (lower.indexOf('prime') !== -1 || lower.indexOf('amazon') !== -1) { cls = 'prime'; icon = 'prime'; }
    else if (lower.indexOf('hotstar') !== -1 || lower.indexOf('disney') !== -1) { cls = 'hotstar'; icon = '&#9733;'; }
    else if (lower.indexOf('zee') !== -1) { cls = 'zee5'; icon = 'Z5'; }
    else if (lower.indexOf('sony') !== -1) { cls = 'sonyliv'; icon = 'LIV'; }
    else if (lower.indexOf('jio') !== -1) { cls = 'jiocinema'; icon = 'JC'; }

    return '<span class="badge"><span class="ott-svg-badge ' + cls + '" style="height:18px;min-width:20px;font-size:0.65rem;padding:0 4px;">' + icon + '</span> ' + escapeHtml(platformStr) + '</span>';
}

// ==========================================
// 4. YOUTUBE 16:9 POSTER & EMBED EXTRACTOR
// ==========================================
function extractYouTubeId(url) {
    if (!url) return '';
    var regExp = /(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?|shorts)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i;
    var match = url.match(regExp);
    return (match && match[1]) ? match[1] : '';
}

function makeFallbackPosterDataUri(title) {
    var safeTitle = (title || 'CinemaNagari').substring(0, 26).replace(/[<>&'"]/g, '');
    var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="360" viewBox="0 0 640 360">' +
        '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#17121b"/><stop offset="100%" stop-color="#06070b"/></linearGradient></defs>' +
        '<rect width="640" height="360" fill="url(#g)"/>' +
        '<rect x="16" y="16" width="608" height="328" rx="14" fill="none" stroke="#ef4444" stroke-opacity="0.55" stroke-width="2"/>' +
        '<text x="320" y="165" fill="#ffffff" font-family="sans-serif" font-size="25" font-weight="bold" text-anchor="middle">' + safeTitle + '</text>' +
        '<text x="320" y="205" fill="#fca5a5" font-family="sans-serif" font-size="13" letter-spacing="3" text-anchor="middle">CINEMANAGARI SHOWCASE</text>' +
        '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
}

function getPosterHtml(item, extraClass) {
    var ytId = extractYouTubeId(item.trailer_link);
    var fallback = makeFallbackPosterDataUri(item.movie_name);
    if (ytId) {
        var maxUrl = 'https://img.youtube.com/vi/' + ytId + '/maxresdefault.jpg';
        var hqUrl = 'https://img.youtube.com/vi/' + ytId + '/hqdefault.jpg';
        return '<img class="' + (extraClass || '') + '" src="' + maxUrl + '" alt="' + escapeHtml(item.movie_name) + '" loading="lazy" ' +
            'onload="if(this.naturalWidth<=120){if(this.src!==\'' + hqUrl + '\'){this.src=\'' + hqUrl + '\';}else{this.onload=null;this.src=\'' + fallback + '\';}}" ' +
            'onerror="if(this.src!==\'' + hqUrl + '\'){this.src=\'' + hqUrl + '\';}else{this.onerror=null;this.src=\'' + fallback + '\';}">';
    }
    return '<img class="' + (extraClass || '') + '" src="' + fallback + '" alt="' + escapeHtml(item.movie_name) + '">';
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// ==========================================
// 5. STATE & HOME INITIALIZATION
// ==========================================
var stageItems = [];
var stageIndex = 0;
var stageTimer = null;
var todaysReleases = [];
var todayIndex = 0;
var allMoviesCache = {};
var activeOtt = '';

var catalogState = {
    type: 'all',
    sort: 'id_desc',
    genre: '',
    person: '',
    role: '',
    q: '',
    offset: 0,
    limit: 24,
    total: 0
};

var peopleData = { actors: [], directors: [] };
var currentPeopleTab = 'actors';

document.addEventListener('DOMContentLoaded', function() {
    loadHomeData();
    loadFilterOptions();
    setupInstantSearch();
    setupStageSwipe();
    startLiveCountdowns();
});

function loadHomeData() {
    fetch('api.php?action=home')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status !== 'ok') return;

            cacheItems(data.stage_items);
            cacheItems(data.latest);
            cacheItems(data.top_movies);
            cacheItems(data.top_series);
            cacheItems(data.upcoming_theater);
            cacheItems(data.upcoming_ott);
            cacheItems(data.todays_releases);

            // 1. 3D Curved Watched Stage
            stageItems = data.stage_items || [];
            render3DStage();

            // 2. Render 8-Item Home Grids
            renderMediaGrid('grid-latest', data.latest, false, false);
            renderMediaGrid('grid-top-movies', data.top_movies, false, false);
            renderMediaGrid('grid-top-series', data.top_series, false, false);
            renderMediaGrid('grid-upcoming-theater', data.upcoming_theater, false, true);
            renderMediaGrid('grid-upcoming-ott', data.upcoming_ott, false, true);

            // 3. Today's Release Auto-Popup
            todaysReleases = data.todays_releases || [];
            if (todaysReleases.length > 0) {
                document.getElementById('todayBadgeBtn').style.display = 'inline-flex';
                document.getElementById('todayDateLabel').textContent = data.today_date;
                if (!sessionStorage.getItem('cn_today_popup_shown')) {
                    sessionStorage.setItem('cn_today_popup_shown', '1');
                    openTodayPopup();
                }
            }
        });
}

function cacheItems(list) {
    if (!list) return;
    for (var i = 0; i < list.length; i++) {
        allMoviesCache[list[i].id] = list[i];
    }
}

// ==========================================
// 6. 3D CURVED CINEMA STAGE (WATCHED ONLY)
// ==========================================
function render3DStage() {
    var container = document.getElementById('stage3DCarousel');
    if (!container || stageItems.length === 0) return;

    var html = '';
    for (var i = 0; i < stageItems.length; i++) {
        var item = stageItems[i];
        html += '<div class="stage-card" id="stage-card-' + i + '" onclick="handleStageClick(' + i + ')">' +
            getPosterHtml(item) +
            '<div class="stage-card-overlay">' +
                '<span class="badge badge-gold">&#9733; ' + (item.rating || 'NR') + '</span>' +
                '<span class="badge">' + (item.movie_or_series === 'series' ? 'SERIES' : 'MOVIE') + '</span>' +
            '</div>' +
        '</div>';
    }
    container.innerHTML = html;
    updateStagePositions();
    startStageAutoplay();
}

function updateStagePositions() {
    var total = stageItems.length;
    if (total === 0) return;
    var isMobile = window.innerWidth < 768;
    var spreadX = isMobile ? 130 : 280;

    for (var i = 0; i < total; i++) {
        var card = document.getElementById('stage-card-' + i);
        if (!card) continue;

        var diff = i - stageIndex;
        if (diff > total / 2) diff -= total;
        if (diff < -total / 2) diff += total;

        var absDiff = Math.abs(diff);
        if (absDiff > 2) {
            card.style.opacity = '0';
            card.style.pointerEvents = 'none';
            card.style.transform = 'translateX(' + (diff * spreadX) + 'px) translateZ(-450px) scale(0.5)';
            card.classList.remove('is-center');
        } else {
            var tx = diff * spreadX;
            var tz = -absDiff * 140;
            var ry = -diff * 24;
            var sc = 1 - absDiff * 0.16;
            card.style.opacity = absDiff === 0 ? '1' : (absDiff === 1 ? '0.78' : '0.38');
            card.style.pointerEvents = 'auto';
            card.style.zIndex = 20 - absDiff;
            card.style.transform = 'translateX(' + tx + 'px) translateZ(' + tz + 'px) rotateY(' + ry + 'deg) scale(' + sc + ')';
            if (absDiff === 0) card.classList.add('is-center');
            else card.classList.remove('is-center');
        }
    }

    var active = stageItems[stageIndex];
    if (active) {
        document.getElementById('stageTitle').textContent = active.movie_name + (active.release_year ? ' (' + active.release_year + ')' : '');
        document.getElementById('stageCast').textContent = active.cast ? 'Starring: ' + active.cast : (active.director ? 'Directed by ' + active.director : '');
        var badges = '<span class="badge badge-gold">&#9733; ' + (active.rating || 'N/A') + '</span>' +
            '<span class="badge">' + (active.movie_or_series || 'movie').toUpperCase() + '</span>';
        if (active.ott_platform_available) badges += getOttBadgeHtml(active.ott_platform_available);
        document.getElementById('stageBadges').innerHTML = badges;
    }
}

function openActiveStageDetail() {
    if (stageItems[stageIndex]) {
        openDetailModal(stageItems[stageIndex].id);
    }
}

function rotateStage(dir) {
    if (stageItems.length === 0) return;
    stageIndex = (stageIndex + dir + stageItems.length) % stageItems.length;
    updateStagePositions();
    startStageAutoplay();
}

function handleStageClick(idx) {
    if (idx === stageIndex) openDetailModal(stageItems[idx].id);
    else {
        stageIndex = idx;
        updateStagePositions();
        startStageAutoplay();
    }
}

function startStageAutoplay() {
    if (stageTimer) clearInterval(stageTimer);
    stageTimer = setInterval(function() {
        stageIndex = (stageIndex + 1) % stageItems.length;
        updateStagePositions();
    }, 4500);
}

function setupStageSwipe() {
    var wrap = document.getElementById('stage3DWrapper');
    if (!wrap) return;
    var startX = 0;
    wrap.addEventListener('touchstart', function(e) { startX = e.touches[0].clientX; }, { passive: true });
    wrap.addEventListener('touchend', function(e) {
        var dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 35) rotateStage(dx < 0 ? 1 : -1);
    }, { passive: true });
}

// ==========================================
// 7. OTT QUICK FILTER
// ==========================================
function selectQuickOtt(btn) {
    var chips = document.querySelectorAll('.ott-brand-btn');
    for (var i = 0; i < chips.length; i++) chips[i].classList.remove('active');
    btn.classList.add('active');

    activeOtt = btn.getAttribute('data-ott');
    var sec = document.getElementById('dynamicFilterSection');
    if (!activeOtt) {
        sec.style.display = 'none';
        return;
    }
    var url = 'api.php?action=search&limit=8&sort=top_rated&ott=' + encodeURIComponent(activeOtt);
    fetch(url)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status !== 'ok') return;
            cacheItems(data.items);
            document.getElementById('dynamicFilterHeading').innerHTML = '<span class="accent-bar"></span> ' + escapeHtml(activeOtt) + ' Spotlight (' + data.total + ' Titles)';
            renderMediaGrid('grid-dynamic-filter', data.items, false, false);
            sec.style.display = 'block';
        });
}

function resetHomeOtt() {
    activeOtt = '';
    var chips = document.querySelectorAll('.ott-brand-btn');
    for (var j = 0; j < chips.length; j++) chips[j].classList.toggle('active', j === 0);
    document.getElementById('dynamicFilterSection').style.display = 'none';
}

function switchUpcomingPart(part) {
    document.getElementById('upTabTheaterBtn').classList.toggle('active', part === 'theater');
    document.getElementById('upTabOttBtn').classList.toggle('active', part === 'ott');
    document.getElementById('upcomingTheaterPart').style.display = (part === 'theater') ? 'block' : 'none';
    document.getElementById('upcomingOttPart').style.display = (part === 'ott') ? 'block' : 'none';
}

// ==========================================
// 8. LANDSCAPE 16:9 CARDS + 3D TILT + STRUCTURED COUNTDOWN
// ==========================================
function getFutureReleaseDate(m) {
    var todayStr = new Date().toISOString().split('T')[0];
    if (m.theater_release_date && m.theater_release_date > todayStr) return m.theater_release_date;
    if (m.ott_release_date && m.ott_release_date > todayStr) return m.ott_release_date;
    return '';
}

function pad2(n) {
    return (n < 10 ? '0' : '') + n;
}

function renderMediaGrid(gridId, items, append, isUpcomingSection) {
    var grid = document.getElementById(gridId);
    if (!grid) return;
    if (!items || items.length === 0) {
        if (!append) grid.innerHTML = '<p style="color:#9ca3af;padding:16px;">No titles found in this section.</p>';
        return;
    }

    var html = '';
    for (var i = 0; i < items.length; i++) {
        var m = items[i];
        var isSeries = (m.movie_or_series === 'series');
        var ottBadge = getOttBadgeHtml(m.ott_platform_available);

        var futureDate = getFutureReleaseDate(m);
        var countdownTag = '';
        if (futureDate) {
            countdownTag = '<div class="countdown-strip live-countdown" data-target="' + futureDate + '"><span class="cd-seg">--<small>D</small></span><span class="cd-sep">:</span><span class="cd-seg">--<small>H</small></span><span class="cd-sep">:</span><span class="cd-seg">--<small>M</small></span><span class="cd-sep">:</span><span class="cd-seg">--<small>S</small></span></div>';
        } else if (isUpcomingSection) {
            countdownTag = '<span class="badge badge-gold">&#128197; Coming Soon (TBA)</span>';
        }

        html += '<div class="movie-card" onmousemove="tiltCard3D(event, this)" onmouseleave="resetCard3D(this)" ontouchmove="tiltCardTouch3D(event, this)" ontouchend="resetCard3D(this)" onclick="openDetailModal(' + m.id + ')">' +
            '<div class="poster-16x9">' +
                getPosterHtml(m) +
                '<div class="poster-top-tags">' +
                    '<span class="rating-pill">&#9733; ' + (m.rating || 'NR') + '</span>' +
                    '<span class="type-pill">' + (isSeries ? 'Series' : 'Movie') + '</span>' +
                '</div>' +
                '<div class="play-hover-icon"><div class="play-circle">&#9654;</div></div>' +
            '</div>' +
            '<div class="card-body">' +
                '<div class="card-title">' + escapeHtml(m.movie_name) + '</div>' +
                '<div class="card-meta">' +
                    '<span>' + (m.release_year || 'TBA') + ' &bull; ' + escapeHtml(m.genre || 'Cinema') + '</span>' +
                    '<span>' + escapeHtml(m.runtime_or_total_episode || '') + '</span>' +
                '</div>' +
                '<div class="card-footer-tags">' + ottBadge + countdownTag + '</div>' +
            '</div>' +
        '</div>';
    }

    if (append) grid.innerHTML += html;
    else grid.innerHTML = html;
    updateAllCountdowns();
}

function tiltCard3D(e, el) {
    var rect = el.getBoundingClientRect();
    var x = e.clientX - rect.left;
    var y = e.clientY - rect.top;
    var rx = ((y / rect.height) - 0.5) * -10;
    var ry = ((x / rect.width) - 0.5) * 10;
    el.style.setProperty('--mx', (x / rect.width * 100) + '%');
    el.style.setProperty('--my', (y / rect.height * 100) + '%');
    el.style.transform = 'perspective(800px) rotateX(' + rx + 'deg) rotateY(' + ry + 'deg) scale(1.02)';
}

function tiltCardTouch3D(e, el) {
    if (!e.touches || !e.touches[0]) return;
    var rect = el.getBoundingClientRect();
    var x = e.touches[0].clientX - rect.left;
    var y = e.touches[0].clientY - rect.top;
    var rx = ((y / rect.height) - 0.5) * -12;
    var ry = ((x / rect.width) - 0.5) * 12;
    el.classList.add('is-tilting');
    el.style.setProperty('--mx', (x / rect.width * 100) + '%');
    el.style.setProperty('--my', (y / rect.height * 100) + '%');
    el.style.transform = 'perspective(700px) rotateX(' + rx + 'deg) rotateY(' + ry + 'deg) scale(1.02)';
}

function resetCard3D(el) {
    el.classList.remove('is-tilting');
    el.style.transform = 'perspective(800px) rotateX(0deg) rotateY(0deg) scale(1)';
}

function startLiveCountdowns() {
    setInterval(updateAllCountdowns, 1000);
}

function updateAllCountdowns() {
    var els = document.querySelectorAll('.live-countdown');
    var now = new Date().getTime();
    for (var i = 0; i < els.length; i++) {
        var targetStr = els[i].getAttribute('data-target');
        if (!targetStr) continue;
        var targetTime = new Date(targetStr + 'T00:00:00').getTime();
        var diff = targetTime - now;
        if (diff <= 0) {
            els[i].innerHTML = '<span class="cd-seg">&#127881; RELEASING TODAY!</span>';
        } else {
            var d = Math.floor(diff / (1000 * 60 * 60 * 24));
            var h = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            var m = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            var s = Math.floor((diff % (1000 * 60)) / 1000);
            els[i].innerHTML =
                '<span class="cd-seg">' + pad2(d) + '<small>D</small></span><span class="cd-sep">:</span>' +
                '<span class="cd-seg">' + pad2(h) + '<small>H</small></span><span class="cd-sep">:</span>' +
                '<span class="cd-seg">' + pad2(m) + '<small>M</small></span><span class="cd-sep">:</span>' +
                '<span class="cd-seg">' + pad2(s) + '<small>S</small></span>';
        }
    }
}

// ==========================================
// 9. TODAY'S RELEASE POPUP & DETAIL MODAL
// ==========================================
function openTodayPopup() {
    if (todaysReleases.length === 0) return;
    todayIndex = 0;
    renderTodaySlide();
    document.getElementById('todayModal').style.display = 'flex';
}

function renderTodaySlide() {
    var m = todaysReleases[todayIndex];
    if (!m) return;
    var releaseWhere = [];
    if (m.theater_release_date) releaseWhere.push('In Theaters (' + m.theater_release_date + ')');
    if (m.ott_release_date) releaseWhere.push('On OTT: ' + (m.ott_platform_available || m.ott_release_date));

    var html = '<div class="poster-16x9" style="border-radius:12px;margin-bottom:12px;">' + getPosterHtml(m) + '</div>' +
        '<h2 style="font-size:1.4rem;margin-bottom:6px;">' + escapeHtml(m.movie_name) + '</h2>' +
        '<p style="color:var(--accent-bright);font-weight:700;font-size:0.86rem;margin-bottom:8px;">' + escapeHtml(releaseWhere.join(' • ')) + '</p>' +
        '<p style="color:#9ca3af;font-size:0.84rem;margin-bottom:14px;">' + escapeHtml(m.genre || '') + (m.cast ? ' • Starring: ' + escapeHtml(m.cast) : '') + '</p>' +
        '<button class="btn-theme" onclick="closeModal(\'todayModal\'); openDetailModal(' + m.id + ');">&#9654; Watch Trailer &amp; Full Info</button>';

    document.getElementById('todayModalBody').innerHTML = html;

    var footer = document.getElementById('todayNavFooter');
    if (todaysReleases.length > 1) {
        footer.style.display = 'flex';
        document.getElementById('todayCounter').textContent = (todayIndex + 1) + ' / ' + todaysReleases.length;
    } else {
        footer.style.display = 'none';
    }
}

function switchTodaySlide(dir) {
    todayIndex = (todayIndex + dir + todaysReleases.length) % todaysReleases.length;
    renderTodaySlide();
}

function openDetailModal(id) {
    var m = allMoviesCache[id];
    if (!m) return;

    fetch('api.php?action=log_view&id=' + id);

    var ytId = extractYouTubeId(m.trailer_link);
    var mediaTop = ytId
        ? '<iframe src="https://www.youtube.com/embed/' + ytId + '?autoplay=1&rel=0" allow="autoplay; encrypted-media" allowfullscreen></iframe>'
        : getPosterHtml(m);

    var castHtml = 'N/A';
    if (m.cast) {
        var cArr = m.cast.split(',');
        var chips = [];
        for (var i = 0; i < cArr.length; i++) {
            var actor = cArr[i].trim();
            if (actor) {
                chips.push('<span class="clickable-chip" onclick="filterByPerson(\'' + escapeHtml(actor).replace(/'/g, "\\'") + '\', \'actor\')">' + escapeHtml(actor) + '</span>');
            }
        }
        castHtml = chips.join(' ');
    }

    var dirHtml = 'N/A';
    if (m.director) {
        var dArr = m.director.split(',');
        var dchips = [];
        for (var j = 0; j < dArr.length; j++) {
            var dir = dArr[j].trim();
            if (dir) {
                dchips.push('<span class="clickable-chip" onclick="filterByPerson(\'' + escapeHtml(dir).replace(/'/g, "\\'") + '\', \'director\')">' + escapeHtml(dir) + '</span>');
            }
        }
        dirHtml = dchips.join(' ');
    }

    var isSeries = (m.movie_or_series === 'series');
    var futureDate = getFutureReleaseDate(m);
    var countdownBanner = futureDate
        ? '<div style="margin:10px 0;"><span style="font-size:0.78rem;color:#9ca3af;margin-right:8px;">Releases In:</span><div class="countdown-strip live-countdown" data-target="' + futureDate + '"><span class="cd-seg">--<small>D</small></span><span class="cd-sep">:</span><span class="cd-seg">--<small>H</small></span><span class="cd-sep">:</span><span class="cd-seg">--<small>M</small></span><span class="cd-sep">:</span><span class="cd-seg">--<small>S</small></span></div></div>'
        : '';

    var specsHtml = '<div class="detail-specs-grid">' +
        '<div class="spec-box"><small>OTT Platform</small><strong>' + escapeHtml(m.ott_platform_available || 'Coming Soon') + '</strong></div>' +
        '<div class="spec-box"><small>' + (isSeries ? 'Total Episodes' : 'Runtime') + '</small><strong>' + escapeHtml(m.runtime_or_total_episode || 'N/A') + '</strong></div>' +
        (!isSeries ? '<div class="spec-box"><small>Theater Release</small><strong>' + escapeHtml(m.theater_release_date || 'N/A') + '</strong></div>' : '') +
        '<div class="spec-box"><small>OTT Release Date</small><strong>' + escapeHtml(m.ott_release_date || 'Coming Soon') + '</strong></div>' +
        (!isSeries ? '<div class="spec-box"><small>Budget</small><strong>' + escapeHtml(m.budget || 'N/A') + '</strong></div>' : '') +
        (!isSeries ? '<div class="spec-box"><small>Box Office Collection</small><strong>' + escapeHtml(m.collection || 'N/A') + '</strong></div>' : '') +
        (!isSeries ? '<div class="spec-box"><small>Box Office Verdict</small><strong>' + escapeHtml(m.box_office_result || 'N/A') + '</strong></div>' : '') +
    '</div>';

    var html = '<div class="trailer-frame-wrap">' + mediaTop + '</div>' +
        '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">' +
            '<h2 style="font-size:1.42rem;">' + escapeHtml(m.movie_name) + ' <span style="color:#9ca3af;font-size:1rem;">(' + (m.release_year || 'TBA') + ')</span></h2>' +
            '<span class="badge badge-gold" style="font-size:0.9rem;padding:5px 11px;">&#9733; ' + (m.rating || 'Not Rated') + '</span>' +
        '</div>' +
        '<p style="color:#9ca3af;margin:5px 0;font-size:0.84rem;">' + escapeHtml(m.genre || 'General') + ' &bull; ' + escapeHtml(m.language || 'N/A') + ' &bull; ' + (isSeries ? 'Web Series' : 'Feature Movie') + '</p>' +
        countdownBanner +
        specsHtml +
        '<div style="margin-top:10px;"><small style="color:#9ca3af;display:block;margin-bottom:4px;">Director:</small>' + dirHtml + '</div>' +
        '<div style="margin-top:10px;"><small style="color:#9ca3af;display:block;margin-bottom:4px;">Cast &amp; Starring:</small>' + castHtml + '</div>' +
        '<div id="franchiseRelatedWrap" style="margin-top:16px;border-top:1px solid rgba(255,255,255,0.1);padding-top:12px;display:none;">' +
            '<h4 style="color:var(--accent-bright);font-size:0.9rem;">&#127916; More in this Franchise &amp; Related Titles</h4>' +
            '<div class="related-mini-grid" id="franchiseRelatedGrid"></div>' +
        '</div>';

    document.getElementById('detailModalBody').innerHTML = html;
    document.getElementById('detailModal').style.display = 'flex';
    updateAllCountdowns();

    fetch('api.php?action=related&id=' + id)
        .then(function(r) { return r.json(); })
        .then(function(rdata) {
            if (rdata.items && rdata.items.length > 0) {
                cacheItems(rdata.items);
                var rhtml = '';
                for (var k = 0; k < rdata.items.length; k++) {
                    var rm = rdata.items[k];
                    rhtml += '<div class="related-mini-card" onclick="openDetailModal(' + rm.id + ')">' +
                        getPosterHtml(rm) +
                        '<p>' + escapeHtml(rm.movie_name) + ' (' + (rm.release_year || '') + ')</p>' +
                    '</div>';
                }
                document.getElementById('franchiseRelatedGrid').innerHTML = rhtml;
                document.getElementById('franchiseRelatedWrap').style.display = 'block';
            }
        });
}

function toggleImaxLights(forceState) {
    var body = document.body;
    var nextState = (typeof forceState === 'boolean') ? forceState : !body.classList.contains('imax-mode');
    body.classList.toggle('imax-mode', nextState);
    var btn = document.getElementById('imaxToggleBtn');
    if (btn) btn.innerHTML = nextState ? '&#128161; Turn Hall Lights On' : '&#127916; IMAX Lights Off';
}

function closeDetailModal() {
    toggleImaxLights(false);
    document.getElementById('detailModalBody').innerHTML = '';
    document.getElementById('detailModal').style.display = 'none';
}

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

// ==========================================
// 10. INSTANT SEARCH, CATALOG & PEOPLE HUB
// ==========================================
function setupInstantSearch() {
    var input = document.getElementById('globalSearchInput');
    var dropdown = document.getElementById('instantSearchDropdown');
    var clearBtn = document.getElementById('clearSearchBtn');
    var timer = null;

    input.addEventListener('input', function() {
        var val = input.value.trim();
        clearBtn.style.display = val ? 'block' : 'none';
        if (timer) clearTimeout(timer);

        if (val.length < 2) {
            dropdown.style.display = 'none';
            return;
        }

        timer = setTimeout(function() {
            fetch('api.php?action=search&limit=8&q=' + encodeURIComponent(val))
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (!data.items || data.items.length === 0) {
                        dropdown.innerHTML = '<div style="padding:12px;color:#9ca3af;font-size:0.84rem;">No matches for "' + escapeHtml(val) + '"</div>';
                        dropdown.style.display = 'block';
                        return;
                    }
                    cacheItems(data.items);
                    var html = '';
                    for (var i = 0; i < data.items.length; i++) {
                        var m = data.items[i];
                        html += '<div class="search-item" onclick="openDetailModal(' + m.id + '); document.getElementById(\'instantSearchDropdown\').style.display=\'none\';">' +
                            getPosterHtml(m) +
                            '<div class="search-item-info">' +
                                '<h4>' + escapeHtml(m.movie_name) + ' (' + (m.release_year || 'TBA') + ')</h4>' +
                                '<p>&#9733; ' + (m.rating || 'NR') + ' &bull; ' + escapeHtml(m.ott_platform_available || m.movie_or_series) + '</p>' +
                            '</div>' +
                        '</div>';
                    }
                    html += '<div style="padding:9px;text-align:center;background:rgba(var(--accent-rgb),0.16);cursor:pointer;font-weight:700;color:var(--accent-bright);font-size:0.82rem;" onclick="executeFullSearch()">View All ' + data.total + ' Matches &rarr;</div>';
                    dropdown.innerHTML = html;
                    dropdown.style.display = 'block';
                });
        }, 200);
    });

    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            dropdown.style.display = 'none';
            executeFullSearch();
        }
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.cn-search-box')) dropdown.style.display = 'none';
    });
}

function clearGlobalSearch() {
    document.getElementById('globalSearchInput').value = '';
    document.getElementById('clearSearchBtn').style.display = 'none';
    document.getElementById('instantSearchDropdown').style.display = 'none';
}

function executeFullSearch() {
    var q = document.getElementById('globalSearchInput').value.trim();
    catalogState = { type: 'all', sort: 'id_desc', genre: '', person: '', role: '', q: q, offset: 0, limit: 24, total: 0 };
    document.getElementById('catalogTitle').textContent = q ? 'Search Results for "' + q + '"' : 'All Movies & Series';
    switchView('catalog');
    fetchCatalog(false);
}

function switchView(viewName) {
    var views = document.querySelectorAll('.cn-view');
    for (var i = 0; i < views.length; i++) views[i].classList.remove('active');

    var target = document.getElementById('view-' + viewName);
    if (target) target.classList.add('active');

    var btns = document.querySelectorAll('.nav-btn, .mob-btn');
    for (var j = 0; j < btns.length; j++) {
        btns[j].classList.remove('active');
        if (btns[j].getAttribute('data-view') === viewName) btns[j].classList.add('active');
    }

    if (viewName === 'people' && peopleData.actors.length === 0) {
        loadPeopleDirectory();
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function openCatalog(type, title, sortMode) {
    var sMode = sortMode || 'id_desc';
    catalogState = { type: type, sort: sMode, genre: '', person: '', role: '', q: '', offset: 0, limit: 24, total: 0 };
    document.getElementById('filterType').value = type;
    document.getElementById('filterSort').value = sMode;
    document.getElementById('filterGenre').value = '';
    document.getElementById('activePersonBanner').style.display = 'none';
    document.getElementById('catalogTitle').textContent = title;
    switchView('catalog');
    fetchCatalog(false);
}

function filterByPerson(name, role) {
    closeDetailModal();
    catalogState = { type: 'all', sort: 'latest_year', genre: '', person: name, role: role, q: '', offset: 0, limit: 48, total: 0 };
    document.getElementById('filterType').value = 'all';
    document.getElementById('catalogTitle').textContent = (role === 'director' ? 'Directed by ' : 'Starring ') + name;
    document.getElementById('activePersonLabel').textContent = (role === 'director' ? 'Director: ' : 'Actor: ') + name;
    document.getElementById('activePersonBanner').style.display = 'flex';
    switchView('catalog');
    fetchCatalog(false);
}

function clearPersonFilter() {
    catalogState.person = '';
    catalogState.role = '';
    document.getElementById('activePersonBanner').style.display = 'none';
    document.getElementById('catalogTitle').textContent = 'All Movies & Series';
    fetchCatalog(false);
}

function applyCatalogFilters() {
    catalogState.type = document.getElementById('filterType').value;
    catalogState.sort = document.getElementById('filterSort').value;
    catalogState.genre = document.getElementById('filterGenre').value;
    catalogState.offset = 0;
    fetchCatalog(false);
}

function resetCatalogFilters() {
    openCatalog('all', 'All Movies & Series', 'id_desc');
}

function fetchCatalog(append) {
    var url = 'api.php?action=search' +
        '&type=' + encodeURIComponent(catalogState.type) +
        '&sort=' + encodeURIComponent(catalogState.sort) +
        '&genre=' + encodeURIComponent(catalogState.genre) +
        '&person=' + encodeURIComponent(catalogState.person) +
        '&role=' + encodeURIComponent(catalogState.role) +
        '&q=' + encodeURIComponent(catalogState.q) +
        '&limit=' + catalogState.limit +
        '&offset=' + catalogState.offset;

    fetch(url)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status !== 'ok') return;
            cacheItems(data.items);
            catalogState.total = data.total;
            document.getElementById('catalogCount').textContent = 'Found ' + data.total + ' titles';
            var isUp = (catalogState.type.indexOf('upcoming') !== -1);
            renderMediaGrid('grid-catalog', data.items, append, isUp);

            var loadedSoFar = catalogState.offset + data.items.length;
            document.getElementById('loadMoreBtn').style.display = (loadedSoFar < data.total) ? 'inline-block' : 'none';
        });
}

function loadMoreCatalog() {
    catalogState.offset += catalogState.limit;
    fetchCatalog(true);
}

function loadFilterOptions() {
    fetch('api.php?action=filters')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status !== 'ok') return;
            var gSel = document.getElementById('filterGenre');
            for (var i = 0; i < data.genres.length; i++) {
                gSel.innerHTML += '<option value="' + escapeHtml(data.genres[i]) + '">' + escapeHtml(data.genres[i]) + '</option>';
            }
        });
}

function loadPeopleDirectory() {
    fetch('api.php?action=people')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status !== 'ok') return;
            peopleData.actors = data.actors || [];
            peopleData.directors = data.directors || [];
            renderPeopleList();
        });
}

function switchPeopleTab(tab) {
    currentPeopleTab = tab;
    document.getElementById('tabActorsBtn').classList.toggle('active', tab === 'actors');
    document.getElementById('tabDirectorsBtn').classList.toggle('active', tab === 'directors');
    renderPeopleList();
}

function renderPeopleList() {
    var grid = document.getElementById('peopleGrid');
    var q = document.getElementById('peopleSearchInput').value.trim().toLowerCase();
    var list = currentPeopleTab === 'actors' ? peopleData.actors : peopleData.directors;
    var role = currentPeopleTab === 'actors' ? 'actor' : 'director';

    var html = '';
    var shown = 0;
    for (var i = 0; i < list.length; i++) {
        var p = list[i];
        if (q && p.name.toLowerCase().indexOf(q) === -1) continue;
        var initials = p.name.substring(0, 2).toUpperCase();
        html += '<div class="person-card" onclick="filterByPerson(\'' + escapeHtml(p.name).replace(/'/g, "\\'") + '\', \'' + role + '\')">' +
            '<div class="person-avatar">' + escapeHtml(initials) + '</div>' +
            '<div>' +
                '<strong style="display:block;font-size:0.88rem;">' + escapeHtml(p.name) + '</strong>' +
                '<small style="color:#9ca3af;">' + p.count + ' Title' + (p.count > 1 ? 's' : '') + '</small>' +
            '</div>' +
        '</div>';
        shown++;
        if (shown >= 120) break;
    }
    grid.innerHTML = html || '<p style="color:#9ca3af;">No matching names found.</p>';
}