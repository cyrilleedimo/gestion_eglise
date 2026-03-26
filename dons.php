<?php
// ============================================================
// dons.php — Donations Page
// ============================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
session_init();

$page_title = 'Faire un don';
$errors  = [];
$success = false;

// Handle donation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Erreur de sécurité.';
    } else {
        $amount = (float)($_POST['amount'] ?? 0);
        $method = sanitize($_POST['payment_method'] ?? '');
        $ref    = sanitize($_POST['transaction_ref'] ?? '');

        $valid_methods = ['UBA','orange_money','mtn_momo'];

        if ($amount < 100) {
            $errors[] = 'Le montant minimum est de 100 FCFA.';
        }
        if (!in_array($method, $valid_methods)) {
            $errors[] = 'Veuillez sélectionner un mode de paiement.';
        }

        if (!$errors) {
            db()->prepare(
                'INSERT INTO donations (amount, payment_method, transaction_ref) VALUES (?,?,?)'
            )->execute([$amount, $method, $ref ?: null]);
            flash('Don enregistré. Merci pour votre générosité ! 🙏');
            $success = true;
        }
    }
}

// Totals (no identity stored)
$total_amount = (float)db()->query('SELECT COALESCE(SUM(amount),0) FROM donations')->fetchColumn();
$total_count  = (int)db()->query('SELECT COUNT(*) FROM donations')->fetchColumn();
$recent_dons  = db()->query(
    'SELECT amount, payment_method, donated_at FROM donations ORDER BY donated_at DESC LIMIT 10'
)->fetchAll();

// Payment numbers
$payment_numbers = [
    'UBA'          => get_setting('uba_number'),
    'orange_money' => get_setting('orange_money_number'),
    'mtn_momo'     => get_setting('mtn_momo_number'),
];

require __DIR__ . '/includes/header.php';
?>

<div style="background:linear-gradient(135deg,var(--blue-900),var(--blue-700));color:white;padding:var(--s8) var(--s5) var(--s7)">
  <div class="container">
    <div class="section-label" style="color:var(--blue-300)">Soutien</div>
    <h1 class="section-title" style="color:white;text-align:left">Faire un <em style="color:var(--blue-300)">don</em></h1>
    <p style="color:var(--blue-200);margin-top:var(--s3)">Vos dons anonymes soutiennent l'œuvre de Dieu.</p>
  </div>
</div>

<section class="section">
  <div class="container">

    <div style="display:grid;grid-template-columns:1fr 360px;gap:var(--s7);align-items:start">

      <!-- Left: Form -->
      <div>
        <?php if ($success): ?>
        <div class="alert alert-success" style="font-size:1rem">
          🙏 Merci ! Votre don a été enregistré. Que Dieu vous bénisse abondamment.
        </div>
        <?php endif; ?>

        <?php foreach ($errors as $err): ?>
        <div class="alert alert-error">❌ <?= h($err) ?></div>
        <?php endforeach; ?>

        <form method="post" action="/dons.php" class="glass-card" aria-label="Formulaire de don">
          <?= csrf_field() ?>

          <!-- Amount presets -->
          <div class="form-group">
            <label class="form-label">Montant (FCFA)</label>
            <div class="d-flex gap-3 flex-wrap mb-4">
              <?php foreach ([500, 1000, 2500, 5000, 10000, 20000] as $preset): ?>
              <button type="button" class="btn btn-secondary amount-preset" data-amount="<?= $preset ?>">
                <?= number_format($preset, 0, '', ' ') ?> F
              </button>
              <?php endforeach; ?>
            </div>
            <input type="number" name="amount" id="donationAmount" class="form-control"
              placeholder="Ou entrez un montant personnalisé"
              min="100" step="100" required aria-required="true">
            <div class="form-hint">Montant minimum : 100 FCFA.</div>
          </div>

          <!-- Payment methods -->
          <div class="form-group">
            <label class="form-label">Mode de paiement</label>
            <div style="display:flex;flex-direction:column;gap:var(--s3)" role="radiogroup" aria-label="Mode de paiement">
              <input type="hidden" name="payment_method" id="paymentMethod" required>

              <?php if ($payment_numbers['orange_money']): ?>
              <div class="payment-method" data-method="orange_money" role="radio" aria-label="Orange Money" tabindex="0">
                <div class="pm-icon pm-orange">🟠</div>
                <div>
                  <div class="pm-name">Orange Money</div>
                  <div class="pm-number"><?= h($payment_numbers['orange_money']) ?></div>
                </div>
              </div>
              <?php endif; ?>

              <?php if ($payment_numbers['mtn_momo']): ?>
              <div class="payment-method" data-method="mtn_momo" role="radio" aria-label="MTN MoMo" tabindex="0">
                <div class="pm-icon pm-mtn">🟡</div>
                <div>
                  <div class="pm-name">MTN Mobile Money</div>
                  <div class="pm-number"><?= h($payment_numbers['mtn_momo']) ?></div>
                </div>
              </div>
              <?php endif; ?>

              <?php if ($payment_numbers['UBA']): ?>
              <div class="payment-method" data-method="UBA" role="radio" aria-label="UBA" tabindex="0">
                <div class="pm-icon pm-uba">🏦</div>
                <div>
                  <div class="pm-name">UBA Bank</div>
                  <div class="pm-number"><?= h($payment_numbers['UBA']) ?></div>
                </div>
              </div>
              <?php endif; ?>

              <?php if (!array_filter($payment_numbers)): ?>
              <div class="alert alert-info">⚙️ Les numéros de paiement seront configurés par l'administrateur.</div>
              <?php endif; ?>
            </div>

            <!-- Payment info box -->
            <div id="paymentInfoBox" class="alert alert-info" style="margin-top:var(--s4);display:none">
              <div>
                💡 Envoyez le montant au numéro : <strong id="paymentNumberDisplay"></strong><br>
                <span style="font-size:.82rem">Puis entrez la référence de transaction ci-dessous.</span>
              </div>
            </div>
          </div>

          <!-- Transaction ref -->
          <div class="form-group">
            <label class="form-label" for="transaction_ref">Référence de transaction (facultatif)</label>
            <input type="text" name="transaction_ref" id="transaction_ref" class="form-control"
              placeholder="Ex: MPR20241215XXXX" maxlength="100">
            <div class="form-hint">Référence fournie par l'opérateur après paiement.</div>
          </div>

          <div class="alert alert-info" style="margin-bottom:var(--s5)">
            🔒 <strong>Confidentialité totale :</strong> aucune information personnelle n'est stockée. Seuls le montant, la date et le mode de paiement sont enregistrés.
          </div>

          <button type="submit" class="btn btn-primary w-100 btn-lg">
            💙 Confirmer le don
          </button>
        </form>
      </div>

      <!-- Right: Stats + history -->
      <div style="display:flex;flex-direction:column;gap:var(--s5)">

        <!-- Total -->
        <div class="glass-card text-center">
          <div style="font-size:2.5rem;margin-bottom:var(--s3)">🙏</div>
          <div style="font-family:var(--font-display);font-size:2rem;color:var(--blue-700);font-weight:600">
            <?= format_amount($total_amount) ?>
          </div>
          <div class="text-muted" style="font-size:.85rem;margin-top:var(--s2)">Total des dons reçus</div>
          <div class="divider"></div>
          <div style="font-size:.9rem;color:var(--text-muted)"><?= $total_count ?> transaction(s) enregistrée(s)</div>
        </div>

        <!-- Recent transactions -->
        <?php if ($recent_dons): ?>
        <div class="admin-panel">
          <div class="admin-panel-header">
            <h3 style="font-size:.9rem">Derniers dons</h3>
          </div>
          <div class="admin-panel-body" style="padding:0">
            <?php foreach ($recent_dons as $d): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:var(--s3) var(--s5);border-bottom:1px solid var(--gray-100)">
              <div>
                <div style="font-size:.85rem;font-weight:600"><?= format_amount($d['amount']) ?></div>
                <div style="font-size:.75rem;color:var(--text-muted)"><?= format_datetime($d['donated_at']) ?></div>
              </div>
              <span class="badge badge-blue"><?= h(str_replace('_',' ', $d['payment_method'])) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</section>

<?php
$extra_scripts = <<<'JS'
<script>
const numbers = <?= json_encode($payment_numbers) ?>;
document.querySelectorAll('.payment-method').forEach(btn => {
  btn.addEventListener('click', () => {
    document.getElementById('paymentMethod').value = btn.dataset.method;
    const num = numbers[btn.dataset.method] || '';
    const box = document.getElementById('paymentInfoBox');
    document.getElementById('paymentNumberDisplay').textContent = num;
    box.style.display = num ? '' : 'none';
  });
});
</script>
JS;
?>

<?php require __DIR__ . '/includes/footer.php'; ?>
