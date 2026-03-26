<?php
// ============================================================
// index.php — Homepage with SVG Icons
// ============================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
session_init();

$page_title = 'Accueil';

// Fetch latest sermons
$latest_sermons = db()->query(
    'SELECT * FROM sermons WHERE is_published=1 ORDER BY preached_date DESC LIMIT 3'
)->fetchAll();

// Fetch latest announcements
$latest_ann = db()->query(
    'SELECT * FROM announcements WHERE is_published=1 ORDER BY is_pinned DESC, created_at DESC LIMIT 3'
)->fetchAll();

// Fetch departments with staff
$departments = db()->query(
    'SELECT * FROM departments ORDER BY sort_order'
)->fetchAll();

$staff_by_dept = [];
$all_staff = db()->query(
    'SELECT * FROM staff_members WHERE is_active=1 ORDER BY sort_order'
)->fetchAll();
foreach ($all_staff as $s) {
    $staff_by_dept[$s['department_id']][] = $s;
}

// Stats
$total_dons = (float)db()->query('SELECT COALESCE(SUM(amount),0) FROM donations')->fetchColumn();
$total_sermons = (int)db()->query('SELECT COUNT(*) FROM sermons WHERE is_published=1')->fetchColumn();

require __DIR__ . '/includes/header.php';
?>

<!-- ── HERO ─────────────────────────────────────────────────── -->
<section class="hero" aria-label="Présentation">
  <div class="hero-bg" aria-hidden="true"></div>
  <div class="container" style="display:grid;grid-template-columns:1fr 1fr;gap:var(--s8);align-items:center">
    <div class="hero-content animate-in">
      <div class="hero-label" aria-label="Bienvenue">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:6px">
          <path d="M12 4v16M8 8h8M6 16h12"/>
        </svg>
        Bienvenue dans notre communauté
      </div>
      <h1>
        Un lieu de <em>refuge</em>,<br>
        de grâce &amp; de foi
      </h1>
      <p><?= h(get_setting('church_tagline', 'Rejoignez une communauté vivante, ancrée dans la Parole de Dieu et ouverte à toutes les nations.')) ?></p>
      <div class="d-flex gap-4 flex-wrap">
        <a href="/predication.php" class="btn btn-primary btn-lg">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" style="margin-right:8px">
            <polygon points="5 3 19 12 5 21 5 3"/>
          </svg>
          Écouter les prédications
        </a>
        <a href="/annonces.php" class="btn btn-secondary btn-lg">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:8px">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
          </svg>
          Voir les annonces
        </a>
      </div>
    </div>

    <!-- Stats -->
    <div class="animate-in delay-2">
      <div class="glass-card">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--s5)">
          <div class="stat-item text-center">
            <div class="stat-value"><?= $total_sermons ?>+</div>
            <div class="stat-label">Prédications</div>
          </div>
          <div class="stat-item text-center">
            <div class="stat-value"><?= count($all_staff) ?>+</div>
            <div class="stat-label">Serviteurs</div>
          </div>
          <div class="stat-item text-center">
            <div class="stat-value"><?= count($departments) ?></div>
            <div class="stat-label">Départements</div>
          </div>
          <div class="stat-item text-center">
            <div class="stat-value">7j/7</div>
            <div class="stat-label">En prière</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── DERNIÈRES PRÉDICATIONS ─────────────────────────────── -->
<section class="section" aria-labelledby="sermons-heading">
  <div class="container">
    <div class="section-header">
      <div class="section-label">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:6px">
          <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
          <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
        </svg>
        Parole de Dieu
      </div>
      <h2 class="section-title" id="sermons-heading">Dernières <em>prédications</em></h2>
    </div>

    <?php if ($latest_sermons): ?>
    <div class="grid-3">
      <?php foreach ($latest_sermons as $i => $s): ?>
      <article class="sermon-card animate-in delay-<?= $i+1 ?>" data-animate>
        <div class="sermon-cover">
          <?php if ($s['cover_image']): ?>
          <img src="/uploads/<?= h($s['cover_image']) ?>" alt="<?= h($s['title']) ?>" loading="lazy">
          <?php else: ?>
          <div style="background:linear-gradient(135deg,var(--blue-800),var(--blue-600));width:100%;height:100%;display:flex;align-items:center;justify-content:center">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.5">
              <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
              <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
            </svg>
          </div>
          <?php endif; ?>
          <?php if ($s['audio_file']): ?>
          <div class="play-btn" aria-hidden="true">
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
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
      <div class="icon">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
          <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
        </svg>
      </div>
      <h3>Aucune prédication disponible</h3>
    </div>
    <?php endif; ?>

    <div class="text-center" style="margin-top:var(--s6)">
      <a href="/predication.php" class="btn btn-secondary">Voir toutes les prédications →</a>
    </div>
  </div>
</section>

<!-- ── ANNONCES ───────────────────────────────────────────── -->
<section class="section" style="background:var(--blue-50)" aria-labelledby="ann-heading">
  <div class="container">
    <div class="section-header">
      <div class="section-label">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:6px">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
          <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        Actualités
      </div>
      <h2 class="section-title" id="ann-heading">Annonces &amp; <em>Événements</em></h2>
    </div>

    <?php if ($latest_ann): ?>
    <div style="display:flex;flex-direction:column;gap:var(--s4)">
      <?php foreach ($latest_ann as $ann): ?>
      <article class="ann-card" data-animate>
        <div class="ann-accent"></div>
        <div class="ann-body">
          <?php if ($ann['category']): ?>
          <span class="ann-badge">
            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:4px">
              <path d="M20 12v4a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-4M12 2v6M8 8h8"/>
            </svg>
            <?= h($ann['category']) ?>
          </span>
          <?php endif; ?>
          <h3 class="ann-title"><?= h($ann['title']) ?></h3>
          <p class="ann-content"><?= h($ann['content']) ?></p>
          <div class="ann-date">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:4px">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
              <line x1="16" y1="2" x2="16" y2="6"/>
              <line x1="8" y1="2" x2="8" y2="6"/>
              <line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
            <?= format_datetime($ann['created_at']) ?>
            <?php if ($ann['event_date']): ?>
            &nbsp;·&nbsp;
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:4px">
              <path d="M19 10H5M12 14h.01M12 18h.01"/>
              <rect x="3" y="4" width="18" height="18" rx="2"/>
            </svg>
            Événement : <strong><?= format_datetime($ann['event_date']) ?></strong>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
      <div class="icon">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
          <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
      </div>
      <h3>Aucune annonce pour le moment</h3>
    </div>
    <?php endif; ?>

    <div class="text-center" style="margin-top:var(--s6)">
      <a href="/annonces.php" class="btn btn-secondary">Toutes les annonces →</a>
    </div>
  </div>
</section>

<!-- ── ORGANIGRAMME ───────────────────────────────────────── -->
<section class="section" aria-labelledby="org-heading">
  <div class="container">
    <div class="section-header">
      <div class="section-label">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:6px">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
          <circle cx="12" cy="7" r="4"/>
        </svg>
        Notre équipe
      </div>
      <h2 class="section-title" id="org-heading">Organigramme de <em>l'église</em></h2>
    </div>

    <?php if ($departments): ?>
    <?php foreach ($departments as $dept): ?>
      <?php if (isset($staff_by_dept[$dept['id']])): ?>
      <div style="margin-bottom:var(--s7)">
        <div class="org-dept">
          <h3>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" style="display:inline-block;margin-right:8px">
              <rect x="2" y="7" width="20" height="14" rx="2" ry="2"/>
              <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
            </svg>
            <?= h($dept['name']) ?>
          </h3>
          <?php if ($dept['description']): ?>
          <p style="font-size:.85rem;margin-top:4px;opacity:.85"><?= h($dept['description']) ?></p>
          <?php endif; ?>
        </div>
        <div class="grid-4">
          <?php foreach ($staff_by_dept[$dept['id']] as $member): ?>
          <div class="card staff-card glass-card" style="padding:var(--s5)" data-animate>
            <div class="staff-avatar">
              <?php if ($member['photo']): ?>
              <img src="/uploads/<?= h($member['photo']) ?>" alt="<?= h($member['full_name']) ?>" loading="lazy">
              <?php else: ?>
              <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="var(--blue-400)" stroke-width="1.5">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
              </svg>
              <?php endif; ?>
            </div>
            <div class="staff-name"><?= h($member['full_name']) ?></div>
            <div class="staff-role"><?= h($member['role_title']) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php else: ?>
    <div class="empty-state">
      <div class="icon">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
          <circle cx="12" cy="7" r="4"/>
        </svg>
      </div>
      <h3>Organigramme en cours de mise à jour</h3>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ── CTA DONS ───────────────────────────────────────────── -->
<section class="section" style="background:linear-gradient(135deg,var(--blue-900),var(--blue-700));color:white" aria-label="Appel aux dons">
  <div class="container text-center">
    <div class="section-label" style="color:var(--blue-300)">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--blue-300)" stroke-width="2" style="display:inline-block;margin-right:6px">
        <circle cx="12" cy="12" r="10"/>
        <path d="M12 6v6l4 2"/>
      </svg>
      Soutenez l'œuvre
    </div>
    <h2 class="section-title" style="color:white;margin-bottom:var(--s5)">
      Participez à l'<em style="color:var(--blue-300)">édification</em>
    </h2>
    <p style="color:var(--blue-200);max-width:500px;margin:0 auto var(--s6)">
      Vos dons permettent de soutenir les activités de l'église et l'avancement de l'Évangile.
    </p>
    <div class="d-flex justify-center gap-4 flex-wrap">
      <a href="/dons.php" class="btn btn-primary btn-lg">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" style="margin-right:8px">
          <circle cx="12" cy="12" r="10"/>
          <path d="M12 6v6l4 2"/>
        </svg>
        Faire un don
      </a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>