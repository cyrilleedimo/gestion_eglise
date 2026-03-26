<?php
// ============================================================
// annonces.php — Announcements Page
// ============================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
session_init();

$page_title = 'Annonces & Événements';

$search    = sanitize($_GET['q'] ?? '');
$category  = sanitize($_GET['cat'] ?? '');
$page_num  = max(1, (int)($_GET['page'] ?? 1));
$per_page  = 8;

// Build query
$where  = "WHERE is_published=1";
$params = [];

if ($search) {
    $where  .= " AND (title LIKE ? OR content LIKE ?)";
    $params  = array_merge($params, ["%$search%", "%$search%"]);
}
if ($category) {
    $where  .= " AND category = ?";
    $params[] = $category;
}

$stmt = db()->prepare("SELECT COUNT(*) FROM announcements $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$pag   = paginate($total, $per_page, $page_num);

$stmt2 = db()->prepare(
    "SELECT * FROM announcements $where ORDER BY is_pinned DESC, created_at DESC LIMIT {$per_page} OFFSET {$pag['offset']}"
);
$stmt2->execute($params);
$announcements = $stmt2->fetchAll();

// Get categories
$categories = db()->query(
    "SELECT DISTINCT category FROM announcements WHERE is_published=1 AND category IS NOT NULL ORDER BY category"
)->fetchAll(PDO::FETCH_COLUMN);

require __DIR__ . '/includes/header.php';
?>

<div style="background:linear-gradient(135deg,var(--blue-900),var(--blue-700));color:white;padding:var(--s8) var(--s5) var(--s7)">
  <div class="container">
    <div class="section-label" style="color:var(--blue-300)">Ministère</div>
    <h1 class="section-title" style="color:white;text-align:left">Annonces &amp; <em style="color:var(--blue-300)">Événements</em></h1>
    <p style="color:var(--blue-200);margin-top:var(--s3)">Toutes les nouvelles et activités de l'église.</p>
  </div>
</div>

<section class="section">
  <div class="container">

    <!-- Filters -->
    <form method="get" class="d-flex gap-3 mb-6 flex-wrap align-center" aria-label="Filtrer les annonces">
      <div class="search-bar flex-1" style="min-width:220px">
        <span class="search-icon">🔍</span>
        <input type="search" name="q" value="<?= h($search) ?>" placeholder="Rechercher une annonce…" aria-label="Recherche">
      </div>

      <?php if ($categories): ?>
      <select name="cat" class="form-control" style="width:auto" aria-label="Catégorie">
        <option value="">Toutes catégories</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= h($cat) ?>" <?= $category===$cat?'selected':'' ?>><?= h($cat) ?></option>
        <?php endforeach; ?>
      </select>
      <?php endif; ?>

      <button type="submit" class="btn btn-primary">Filtrer</button>
      <?php if ($search || $category): ?>
      <a href="/annonces.php" class="btn btn-ghost">✕ Effacer</a>
      <?php endif; ?>
    </form>

    <?php if ($search || $category): ?>
    <p class="text-muted mb-5"><?= $total ?> résultat(s)<?= $category ? ' dans « '.h($category).' »' : '' ?></p>
    <?php endif; ?>

    <!-- List -->
    <?php if ($announcements): ?>
    <div style="display:flex;flex-direction:column;gap:var(--s4)">
      <?php foreach ($announcements as $ann): ?>
      <article class="ann-card <?= $ann['is_pinned'] ? 'pinned' : '' ?>" data-searchable>
        <div class="ann-accent" <?= $ann['is_pinned'] ? 'style="background:linear-gradient(180deg,var(--gold),#f59e0b)"' : '' ?>></div>
        <div class="ann-body">
          <div class="d-flex gap-3 align-center flex-wrap mb-4">
            <?php if ($ann['is_pinned']): ?>
            <span class="badge badge-gold">📌 Épinglé</span>
            <?php endif; ?>
            <?php if ($ann['category']): ?>
            <span class="ann-badge"><?= h($ann['category']) ?></span>
            <?php endif; ?>
          </div>
          <h3 class="ann-title"><?= h($ann['title']) ?></h3>
          <p class="ann-content"><?= nl2br(h($ann['content'])) ?></p>

          <?php if ($ann['image']): ?>
          <img src="/uploads/<?= h($ann['image']) ?>" alt="" style="max-height:200px;border-radius:var(--r-md);margin-bottom:var(--s3);object-fit:cover" loading="lazy">
          <?php endif; ?>

          <div class="ann-date">
            📅 Publié le <?= format_datetime($ann['created_at']) ?>
            <?php if ($ann['event_date']): ?>
            &nbsp;·&nbsp; 🗓 Événement : <strong><?= format_datetime($ann['event_date']) ?></strong>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($pag['pages'] > 1): ?>
    <nav class="pagination" aria-label="Pagination annonces">
      <?php if ($pag['has_prev']): ?>
      <a href="?page=<?= $pag['current']-1 ?>&q=<?= urlencode($search) ?>&cat=<?= urlencode($category) ?>" class="page-btn">‹</a>
      <?php endif; ?>
      <?php for ($p=1;$p<=$pag['pages'];$p++): ?>
      <a href="?page=<?= $p ?>&q=<?= urlencode($search) ?>&cat=<?= urlencode($category) ?>" class="page-btn <?= $p===$pag['current']?'active':'' ?>">
        <?= $p ?>
      </a>
      <?php endfor; ?>
      <?php if ($pag['has_next']): ?>
      <a href="?page=<?= $pag['current']+1 ?>&q=<?= urlencode($search) ?>&cat=<?= urlencode($category) ?>" class="page-btn">›</a>
      <?php endif; ?>
    </nav>
    <?php endif; ?>

    <?php else: ?>
    <div class="empty-state">
      <div class="icon">📢</div>
      <h3>Aucune annonce</h3>
      <p><?= $search ? 'Essayez d\'autres termes.' : 'Revenez prochainement.' ?></p>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
