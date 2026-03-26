<?php
// ============================================================
// predication.php — Prédications with SVG Icons
// ============================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
session_init();

$page_title = 'Prédications';
$tab = in_array($_GET['tab'] ?? '', ['podcasts','sermons','live']) ? $_GET['tab'] : 'sermons';

// Search & pagination
$search   = sanitize($_GET['q'] ?? '');
$page_num = max(1, (int)($_GET['page'] ?? 1));
$per_page = 9;

// ── Sermons ──────────────────────────────────────────────────
$where   = "WHERE is_published=1 AND type='sermon'";
$params  = [];
if ($search) {
    $where  .= " AND (title LIKE ? OR speaker LIKE ? OR description LIKE ?)";
    $params  = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
$stmt = db()->prepare("SELECT COUNT(*) FROM sermons $where");
$stmt->execute($params);
$total_s = (int)$stmt->fetchColumn();
$pag_s   = paginate($total_s, $per_page, $page_num);
$stmt2   = db()->prepare("SELECT * FROM sermons $where ORDER BY preached_date DESC LIMIT {$per_page} OFFSET {$pag_s['offset']}");
$stmt2->execute($params);
$sermons = $stmt2->fetchAll();

// ── Podcasts ─────────────────────────────────────────────────
$stmt3 = db()->prepare("SELECT * FROM sermons WHERE is_published=1 AND type='podcast' ORDER BY preached_date DESC LIMIT 20");
$stmt3->execute();
$podcasts = $stmt3->fetchAll();

// ── Live ─────────────────────────────────────────────────────
$live = db()->query("SELECT * FROM live_stream ORDER BY id DESC LIMIT 1")->fetch();
$stream_url    = $live['stream_url']  ?? get_setting('live_stream_url', '');
$stream_active = ($live['is_live'] ?? 0) || get_setting('live_stream_active', '0') === '1';

require __DIR__ . '/includes/header.php';
?>

<!-- Page header -->
<div style="background:linear-gradient(135deg,var(--blue-900),var(--blue-700));color:white;padding:var(--s8) var(--s5) var(--s7)">
  <div class="container">
    <div class="section-label" style="color:var(--blue-300)">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--blue-300)" stroke-width="2" style="display:inline-block;margin-right:6px">
        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
      </svg>
      Parole de Dieu
    </div>
    <h1 class="section-title" style="color:white;text-align:left">Espace <em style="color:var(--blue-300)">Prédication</em></h1>
    <p style="color:var(--blue-200);margin-top:var(--s3)">Sermons, podcasts et diffusions en direct de notre culte.</p>
  </div>
</div>

<section class="section">
  <div class="container">

    <!-- Tabs with SVG Icons -->
    <div class="tabs" data-tabs="pred" role="tablist">
      <button class="tab-btn <?= $tab==='sermons' ? 'active' : '' ?>" data-tab="sermons" data-group="pred" role="tab">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:8px;vertical-align:middle">
          <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
          <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
        </svg>
        Sermons
      </button>
      <button class="tab-btn <?= $tab==='podcasts' ? 'active' : '' ?>" data-tab="podcasts" data-group="pred" role="tab">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:8px;vertical-align:middle">
          <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"/>
          <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
          <line x1="12" y1="19" x2="12" y2="22"/>
        </svg>
        Podcasts
      </button>
      <button class="tab-btn <?= $tab==='live' ? 'active' : '' ?>" data-tab="live" data-group="pred" role="tab">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:8px;vertical-align:middle">
          <circle cx="12" cy="12" r="10"/>
          <polygon points="10 8 16 12 10 16 10 8"/>
        </svg>
        Live
        <?php if ($stream_active): ?><span class="live-badge" style="font-size:.65rem;padding:2px 8px;margin-left:6px">Live</span><?php endif; ?>
      </button>
    </div>

    <!-- ── SERMONS TAB ─────────────────────────────────────── -->
    <div class="tab-pane <?= $tab==='sermons' ? 'active' : '' ?>" data-tab="sermons" data-group="pred" role="tabpanel">

      <!-- Search bar -->
      <form method="get" action="/predication.php" class="d-flex gap-3 mb-6 flex-wrap" aria-label="Rechercher un sermon">
        <input type="hidden" name="tab" value="sermons">
        <div class="search-bar flex-1" style="min-width:220px">
          <span class="search-icon" aria-hidden="true">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8"/>
              <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
          </span>
          <input type="search" name="q" value="<?= h($search) ?>" placeholder="Rechercher un sermon, un prédicateur…" aria-label="Recherche">
        </div>
        <button type="submit" class="btn btn-primary">Rechercher</button>
        <?php if ($search): ?>
        <a href="/predication.php?tab=sermons" class="btn btn-ghost">✕ Effacer</a>
        <?php endif; ?>
      </form>

      <?php if ($search): ?>
      <p class="text-muted mb-5"><?= $total_s ?> résultat(s) pour « <?= h($search) ?> »</p>
      <?php endif; ?>

      <?php if ($sermons): ?>
      <div class="grid-3">
        <?php foreach ($sermons as $s): ?>
        <article class="sermon-card" data-searchable>
          <div class="sermon-cover">
            <?php if ($s['cover_image']): ?>
            <img src="/uploads/<?= h($s['cover_image']) ?>" alt="" loading="lazy">
            <?php else: ?>
            <div style="background:linear-gradient(135deg,var(--blue-800),var(--blue-600));width:100%;height:100%;display:flex;align-items:center;justify-content:center">
              <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.5">
                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
              </svg>
            </div>
            <?php endif; ?>
            <?php if ($s['audio_file']): ?>
            <div class="play-btn">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polygon points="5 3 19 12 5 21 5 3"/>
              </svg>
            </div>
            <?php endif; ?>
          </div>
          <div class="sermon-meta">
            <h3><?= h($s['title']) ?></h3>
            <div class="speaker">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:4px">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
              </svg>
              <?= h($s['speaker']) ?>
            </div>
            <?php if ($s['description']): ?>
            <p style="font-size:.85rem;color:var(--text-muted);margin:var(--s2) 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
              <?= h($s['description']) ?>
            </p>
            <?php endif; ?>
            <div class="d-flex justify-between align-center">
              <span class="date">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:4px">
                  <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                  <line x1="16" y1="2" x2="16" y2="6"/>
                  <line x1="8" y1="2" x2="8" y2="6"/>
                  <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
                <?= format_date($s['preached_date']) ?>
              </span>
              <?php if ($s['duration_sec']): ?>
              <span class="badge badge-blue">
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:2px">
                  <circle cx="12" cy="12" r="10"/>
                  <polyline points="12 6 12 12 16 14"/>
                </svg>
                <?= format_duration($s['duration_sec']) ?>
              </span>
              <?php endif; ?>
            </div>
            <?php if ($s['audio_file']): ?>
            <div style="margin-top:var(--s3)">
              <audio controls class="w-100" style="height:36px" preload="none" aria-label="Écouter <?= h($s['title']) ?>">
                <source src="/uploads/<?= h($s['audio_file']) ?>" type="audio/mpeg">
              </audio>
            </div>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if ($pag_s['pages'] > 1): ?>
      <nav class="pagination" aria-label="Pagination sermons">
        <?php if ($pag_s['has_prev']): ?>
        <a href="?tab=sermons&page=<?= $pag_s['current']-1 ?>&q=<?= urlencode($search) ?>" class="page-btn" aria-label="Page précédente">‹</a>
        <?php endif; ?>
        <?php for ($p=1;$p<=$pag_s['pages'];$p++): ?>
        <a href="?tab=sermons&page=<?= $p ?>&q=<?= urlencode($search) ?>" class="page-btn <?= $p===$pag_s['current']?'active':'' ?>" aria-current="<?= $p===$pag_s['current']?'page':'false' ?>">
          <?= $p ?>
        </a>
        <?php endfor; ?>
        <?php if ($pag_s['has_next']): ?>
        <a href="?tab=sermons&page=<?= $pag_s['current']+1 ?>&q=<?= urlencode($search) ?>" class="page-btn" aria-label="Page suivante">›</a>
        <?php endif; ?>
      </nav>
      <?php endif; ?>

      <?php else: ?>
      <div class="empty-state">
        <div class="icon">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
          </svg>
        </div>
        <h3>Aucun sermon trouvé</h3>
        <p><?= $search ? 'Essayez d\'autres mots-clés.' : 'Les sermons seront disponibles prochainement.' ?></p>
      </div>
      <?php endif; ?>
    </div>

    <!-- ── PODCASTS TAB ────────────────────────────────────── -->
    <div class="tab-pane <?= $tab==='podcasts' ? 'active' : '' ?>" data-tab="podcasts" data-group="pred" role="tabpanel">

      <?php if ($podcasts): ?>
      <div style="display:flex;flex-direction:column;gap:var(--s4)">
        <?php foreach ($podcasts as $pod): ?>
        <div class="glass-card" style="display:flex;gap:var(--s5);align-items:flex-start;padding:var(--s4) var(--s5)">
          <!-- Artwork -->
          <div style="width:72px;height:72px;border-radius:var(--r-md);background:linear-gradient(135deg,var(--blue-700),var(--blue-500));display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.5">
              <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"/>
              <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
              <line x1="12" y1="19" x2="12" y2="22"/>
            </svg>
          </div>
          <div style="flex:1">
            <h3 style="font-family:var(--font-display);font-size:1.05rem;color:var(--gray-900);margin-bottom:4px"><?= h($pod['title']) ?></h3>
            <div style="font-size:.82rem;color:var(--blue-600);font-weight:600;margin-bottom:var(--s2)">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:4px">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
              </svg>
              <?= h($pod['speaker']) ?>
            </div>
            <?php if ($pod['description']): ?>
            <p style="font-size:.85rem;color:var(--text-muted);margin-bottom:var(--s3)"><?= h($pod['description']) ?></p>
            <?php endif; ?>
            <div class="d-flex gap-4 align-center flex-wrap">
              <?php if ($pod['audio_file']): ?>
              <audio controls style="height:36px;flex:1;min-width:200px" preload="none" aria-label="Écouter <?= h($pod['title']) ?>">
                <source src="/uploads/<?= h($pod['audio_file']) ?>" type="audio/mpeg">
              </audio>
              <?php endif; ?>
              <div class="d-flex gap-3 align-center">
                <span style="font-size:.78rem;color:var(--text-muted)">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:4px">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                  </svg>
                  <?= format_date($pod['preached_date']) ?>
                </span>
                <?php if ($pod['duration_sec']): ?>
                <span class="badge badge-blue">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:2px">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                  </svg>
                  <?= format_duration($pod['duration_sec']) ?>
                </span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <div class="icon">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"/>
            <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
          </svg>
        </div>
        <h3>Aucun podcast disponible</h3>
        <p>Les podcasts seront disponibles prochainement.</p>
      </div>
      <?php endif; ?>
    </div>

    <!-- ── LIVE TAB ────────────────────────────────────────── -->
    <div class="tab-pane <?= $tab==='live' ? 'active' : '' ?>" data-tab="live" data-group="pred" role="tabpanel">
      <div class="text-center" style="margin-bottom:var(--s5)">
        <?php if ($stream_active): ?>
        <div class="live-badge" style="margin:0 auto var(--s4)">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" style="display:inline-block;margin-right:6px">
            <circle cx="12" cy="12" r="10"/>
            <polygon points="10 8 16 12 10 16 10 8"/>
          </svg>
          En Direct
        </div>
        <h2 style="font-family:var(--font-display);font-size:1.5rem;margin-bottom:var(--s3)">
          <?= h($live['title'] ?? 'Culte en direct') ?>
        </h2>
        <?php else: ?>
        <h2 style="font-family:var(--font-display);font-size:1.5rem;margin-bottom:var(--s3)">
          🕊 Prochaine diffusion en direct
        </h2>
        <p class="text-muted">Aucune diffusion active pour le moment. Revenez bientôt !</p>
        <?php if ($live['scheduled_at'] ?? null): ?>
        <p style="margin-top:var(--s3)">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:6px">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
            <line x1="16" y1="2" x2="16" y2="6"/>
            <line x1="8" y1="2" x2="8" y2="6"/>
            <line x1="3" y1="10" x2="21" y2="10"/>
          </svg>
          Prévue le : <strong><?= format_datetime($live['scheduled_at']) ?></strong>
        </p>
        <?php endif; ?>
        <?php endif; ?>
      </div>

      <?php if ($stream_url): ?>
      <?php
        // Convert YouTube URL to embed
        $embed_url = $stream_url;
        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\s]+)/', $stream_url, $m)) {
            $embed_url = 'https://www.youtube.com/embed/' . $m[1] . '?autoplay=0&rel=0';
        } elseif (strpos($stream_url, 'facebook.com') !== false) {
            $embed_url = 'https://www.facebook.com/plugins/video.php?href=' . urlencode($stream_url);
        }
      ?>
      <div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:var(--r-xl)">
        <iframe src="<?= h($embed_url) ?>"
          style="position:absolute;top:0;left:0;width:100%;height:100%;border:none;border-radius:var(--r-xl)"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
          allowfullscreen
          title="Live Stream Église Cité de Refuge"
          loading="lazy">
        </iframe>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <div class="icon">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="12" cy="12" r="10"/>
            <polygon points="10 8 16 12 10 16 10 8"/>
          </svg>
        </div>
        <h3>Lien de diffusion non configuré</h3>
        <p>Le lien de streaming sera configuré par l'administrateur.</p>
      </div>
      <?php endif; ?>
    </div>

  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>