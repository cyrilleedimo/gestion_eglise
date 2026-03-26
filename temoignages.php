<?php
// ============================================================
// temoignages.php — Testimonies
// ============================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
session_init();

$page_title = 'Témoignages';
$tab = ($_GET['tab'] ?? '') === 'audio' ? 'audio' : 'written';

// Handle submission
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Erreur de sécurité. Rechargez la page.';
    } else {
        $type   = in_array($_POST['type'] ?? '', ['written','audio']) ? $_POST['type'] : 'written';
        $author = sanitize($_POST['author_name'] ?? 'Anonyme') ?: 'Anonyme';

        if ($type === 'written') {
            $content = sanitize($_POST['content'] ?? '');
            if (strlen($content) < 20) {
                $errors[] = 'Le témoignage doit contenir au moins 20 caractères.';
            } else {
                db()->prepare(
                    'INSERT INTO testimonies (author_name, type, content) VALUES (?,?,?)'
                )->execute([$author, 'written', $content]);
                flash('Témoignage soumis ! Il sera visible après approbation.');
                $success = true;
            }
        } else {
            // Audio upload
            if (isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
                $up = handle_upload($_FILES['audio'], 'testimonies', ALLOWED_AUDIO);
                if ($up['success']) {
                    db()->prepare(
                        'INSERT INTO testimonies (author_name, type, audio_file) VALUES (?,?,?)'
                    )->execute([$author, 'audio', $up['path']]);
                    flash('Témoignage audio soumis ! Il sera visible après approbation.');
                    $success = true;
                } else {
                    $errors[] = $up['error'];
                }
            } else {
                $errors[] = 'Veuillez sélectionner un fichier audio.';
            }
        }
    }
}

// Fetch approved testimonies
$written_testimonies = db()->query(
    "SELECT * FROM testimonies WHERE is_approved=1 AND type='written' ORDER BY approved_at DESC LIMIT 20"
)->fetchAll();

$audio_testimonies = db()->query(
    "SELECT * FROM testimonies WHERE is_approved=1 AND type='audio' ORDER BY approved_at DESC LIMIT 20"
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div style="background:linear-gradient(135deg,var(--blue-900),var(--blue-700));color:white;padding:var(--s8) var(--s5) var(--s7)">
  <div class="container">
    <div class="section-label" style="color:var(--blue-300)">Communauté</div>
    <h1 class="section-title" style="color:white;text-align:left"><em style="color:var(--blue-300)">Témoignages</em> de foi</h1>
    <p style="color:var(--blue-200);margin-top:var(--s3)">Partagez ce que Dieu a accompli dans votre vie.</p>
  </div>
</div>

<section class="section">
  <div class="container">

    <div style="display:grid;grid-template-columns:1fr 380px;gap:var(--s7);align-items:start">

      <!-- Left: Testimonies list -->
      <div>
        <!-- Tabs -->
        <div class="tabs" data-tabs="temo" role="tablist">
          <button class="tab-btn <?= $tab==='written'?'active':'' ?>" data-tab="written" data-group="temo" role="tab">
            ✍️ Témoignages écrits
          </button>
          <button class="tab-btn <?= $tab==='audio'?'active':'' ?>" data-tab="audio" data-group="temo" role="tab">
            🎤 Témoignages audio
          </button>
        </div>

        <!-- Written -->
        <div class="tab-pane <?= $tab==='written'?'active':'' ?>" data-tab="written" data-group="temo" role="tabpanel">
          <?php if ($written_testimonies): ?>
          <div class="grid-2">
            <?php foreach ($written_testimonies as $t): ?>
            <article class="testimony-card" data-animate>
              <p class="testimony-text"><?= nl2br(h($t['content'])) ?></p>
              <div class="testimony-author">
                <div class="testimony-avatar">✝</div>
                <div>
                  <div class="testimony-name"><?= h($t['author_name']) ?></div>
                  <div class="testimony-date"><?= time_ago($t['approved_at'] ?? $t['submitted_at']) ?></div>
                </div>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <div class="empty-state">
            <div class="icon">✍️</div>
            <h3>Aucun témoignage écrit</h3>
            <p>Soyez le premier à partager votre témoignage !</p>
          </div>
          <?php endif; ?>
        </div>

        <!-- Audio -->
        <div class="tab-pane <?= $tab==='audio'?'active':'' ?>" data-tab="audio" data-group="temo" role="tabpanel">
          <?php if ($audio_testimonies): ?>
          <div style="display:flex;flex-direction:column;gap:var(--s4)">
            <?php foreach ($audio_testimonies as $t): ?>
            <div class="glass-card" style="display:flex;gap:var(--s4);align-items:center">
              <div style="width:52px;height:52px;background:linear-gradient(135deg,var(--blue-600),var(--blue-400));border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;color:white">🎤</div>
              <div style="flex:1">
                <div style="font-weight:600;font-size:.9rem;margin-bottom:4px"><?= h($t['author_name']) ?></div>
                <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:var(--s3)"><?= time_ago($t['approved_at'] ?? $t['submitted_at']) ?></div>
                <audio controls style="width:100%;height:36px" preload="none" aria-label="Témoignage de <?= h($t['author_name']) ?>">
                  <source src="/uploads/<?= h($t['audio_file']) ?>" type="audio/mpeg">
                </audio>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <div class="empty-state">
            <div class="icon">🎤</div>
            <h3>Aucun témoignage audio</h3>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right: Submission form -->
      <aside>
        <div class="glass-card" style="position:sticky;top:88px">
          <h3 style="font-family:var(--font-display);font-size:1.2rem;margin-bottom:var(--s5)">📤 Partager votre témoignage</h3>

          <?php if ($success): ?>
          <div class="alert alert-success">✅ Soumis avec succès ! Merci pour votre témoignage.</div>
          <?php endif; ?>

          <?php foreach ($errors as $err): ?>
          <div class="alert alert-error">❌ <?= h($err) ?></div>
          <?php endforeach; ?>

          <form method="post" enctype="multipart/form-data" action="/temoignages.php" aria-label="Formulaire de témoignage">
            <?= csrf_field() ?>

            <div class="form-group">
              <label class="form-label" for="author_name">Votre prénom (facultatif)</label>
              <input type="text" name="author_name" id="author_name" class="form-control" placeholder="Anonyme" maxlength="200">
            </div>

            <!-- Type selector -->
            <div class="form-group">
              <label class="form-label">Type de témoignage</label>
              <div class="tabs" style="margin-bottom:0" data-tabs="temo-form">
                <button type="button" class="tab-btn active" data-tab="written" data-group="temo-form" onclick="switchTestimonyType('written')">✍️ Écrit</button>
                <button type="button" class="tab-btn" data-tab="audio-form" data-group="temo-form" onclick="switchTestimonyType('audio')">🎤 Audio</button>
              </div>
            </div>

            <input type="hidden" name="type" id="testimonyType" value="written">

            <!-- Written form -->
            <div id="writtenForm">
              <div class="form-group">
                <label class="form-label" for="content">Votre témoignage *</label>
                <textarea name="content" id="content" class="form-control" rows="6" placeholder="Partagez ce que Dieu a accompli dans votre vie…" aria-required="true"></textarea>
                <div class="form-hint">Minimum 20 caractères.</div>
              </div>
            </div>

            <!-- Audio form -->
            <div id="audioForm" style="display:none">
              <div class="form-group">
                <label class="form-label" for="audio">Fichier audio *</label>
                <input type="file" name="audio" id="audio" class="form-control" accept=".mp3,.m4a,.wav,.ogg,.aac">
                <div class="form-hint">Formats : MP3, M4A, WAV. Max 50 Mo.</div>
              </div>
            </div>

            <button type="submit" class="btn btn-primary w-100">
              📤 Soumettre le témoignage
            </button>
          </form>
        </div>
      </aside>

    </div>
  </div>
</section>

<?php
$extra_scripts = <<<JS
<script>
function switchTestimonyType(type) {
  document.getElementById('testimonyType').value = type;
  document.getElementById('writtenForm').style.display = type === 'written' ? '' : 'none';
  document.getElementById('audioForm').style.display  = type === 'audio'   ? '' : 'none';
}
</script>
JS;
?>

<?php require __DIR__ . '/includes/footer.php'; ?>
