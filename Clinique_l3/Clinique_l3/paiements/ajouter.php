<?php
/**
 * Enregistrement d'un paiement sur une consultation impayée ou partiellement payée.
 * Règle métier : la somme des paiements d'une consultation ne peut pas dépasser son montant.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$pdo = getPDO();

// Récupérer uniquement les consultations ayant un reste à payer > 0
$stmtConsults = $pdo->query(
    'SELECT
        c.id_consultation,
        c.date_consultation,
        c.montant,
        CONCAT(p.nom, " ", p.prenom) AS nom_patient,
        CONCAT(m.nom, " ", m.prenom) AS nom_medecin,
        COALESCE(SUM(pa.montant_paye), 0) AS total_paye
     FROM consultations c
     INNER JOIN patients p ON c.id_patient = p.id_patient
     INNER JOIN medecins m ON c.id_medecin = m.id_medecin
     LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
     GROUP BY c.id_consultation, c.date_consultation, c.montant, p.nom, p.prenom, m.nom, m.prenom
     HAVING (c.montant - COALESCE(SUM(pa.montant_paye), 0)) > 0.001
     ORDER BY c.date_consultation DESC'
);
$consultationsImpayees = $stmtConsults->fetchAll();

$idConsultationPreselect = (int) ($_GET['id_consultation'] ?? ($_POST['id_consultation'] ?? 0));

$erreurs = [];
$donnees = [
    'id_consultation' => $idConsultationPreselect,
    'montant_paye'    => '',
    'date_paiement'   => date('Y-m-d\TH:i'),
    'mode_paiement'   => 'Espèces',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $donnees['id_consultation'] = (int) ($_POST['id_consultation'] ?? 0);
    $donnees['montant_paye']    = trim((string) ($_POST['montant_paye'] ?? ''));
    $donnees['date_paiement']   = trim((string) ($_POST['date_paiement'] ?? ''));
    $donnees['mode_paiement']   = trim((string) ($_POST['mode_paiement'] ?? ''));

    if ($donnees['id_consultation'] <= 0) {
        $erreurs[] = 'Veuillez sélectionner une consultation.';
    }
    if (!in_array($donnees['mode_paiement'], ['Espèces', 'Orange Money'], true)) {
        $erreurs[] = 'Le mode de paiement doit être Espèces ou Orange Money.';
    }

    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $donnees['date_paiement']);
    if (!$dt) {
        $erreurs[] = 'La date et l\'heure du paiement sont invalides.';
    }

    if ($donnees['montant_paye'] === '' || !is_numeric($donnees['montant_paye']) || (float) $donnees['montant_paye'] <= 0) {
        $erreurs[] = 'Le montant payé doit être strictement supérieur à 0.';
    }

    if (empty($erreurs)) {
        // Vérification côté serveur du plafond (règle métier stricte)
        $stmtVerif = $pdo->prepare(
            'SELECT c.montant, COALESCE(SUM(pa.montant_paye), 0) AS total_paye
             FROM consultations c
             LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
             WHERE c.id_consultation = :id
             GROUP BY c.id_consultation, c.montant'
        );
        $stmtVerif->execute([':id' => $donnees['id_consultation']]);
        $infoConsult = $stmtVerif->fetch();

        if (!$infoConsult) {
            $erreurs[] = 'Consultation introuvable.';
        } else {
            $montantTotal = (float) $infoConsult['montant'];
            $dejaPaye     = (float) $infoConsult['total_paye'];
            $resteAPayer  = round($montantTotal - $dejaPaye, 2);
            $montantSaisi = round((float) $donnees['montant_paye'], 2);

            if ($montantSaisi > $resteAPayer + 0.001) {
                $erreurs[] = 'Le montant saisi (' . formater_fcfa($montantSaisi) . ') dépasse le reste à payer (' . formater_fcfa($resteAPayer) . ').';
            }
        }
    }

    if (empty($erreurs)) {
        $ins = $pdo->prepare(
            'INSERT INTO paiements (id_consultation, montant_paye, date_paiement, mode_paiement)
             VALUES (:id_consultation, :montant_paye, :date_paiement, :mode_paiement)'
        );
        $ins->execute([
            ':id_consultation' => $donnees['id_consultation'],
            ':montant_paye'    => (float) $donnees['montant_paye'],
            ':date_paiement'   => $dt->format('Y-m-d H:i:s'),
            ':mode_paiement'   => $donnees['mode_paiement'],
        ]);

        $newId = (int) $pdo->lastInsertId();
        enregistrer_journal('CREATION', 'paiement', $newId, 'Paiement #' . $newId . ' (' . formater_fcfa($donnees['montant_paye']) . ', ' . $donnees['mode_paiement'] . ')');
        set_flash('success', 'Le paiement de ' . formater_fcfa($donnees['montant_paye']) . ' a été enregistré.');
        rediriger('paiements/index.php');
    }
}

$titrePage  = 'Nouveau paiement';
$pageActive = 'paiements';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('paiements/index.php')) ?>">Paiements</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Nouveau paiement</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Enregistrer un paiement</h1>
        <div class="page-subtitle">Encaisser un règlement total ou partiel</div>
    </div>
    <a href="<?= e(base_url('paiements/index.php')) ?>" class="btn btn-clinique-outline">
        <i class="bi bi-arrow-left"></i> Retour
    </a>
</div>

<?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4">
        <ul class="mb-0 ps-3">
            <?php foreach ($erreurs as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (empty($consultationsImpayees)): ?>
    <div class="card-clinique text-center py-5">
        <i class="bi bi-check-circle fs-1 text-success"></i>
        <h2 class="h4 mt-3">Toutes les consultations sont soldées</h2>
        <p class="text-muted mb-3">Il n'y a aucune consultation impayée ou partiellement payée pour le moment.</p>
        <a href="<?= e(base_url('paiements/index.php')) ?>" class="btn btn-clinique-outline">Retour aux paiements</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card-clinique">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <?= champ_csrf() ?>

                    <div class="mb-3">
                        <label for="id_consultation" class="form-label">Consultation à régler <span class="text-danger">*</span></label>
                        <select class="form-select" id="id_consultation" name="id_consultation" required>
                            <option value="">— Sélectionner une consultation —</option>
                            <?php foreach ($consultationsImpayees as $c): ?>
                                <?php
                                $total = (float) $c['montant'];
                                $paye  = (float) $c['total_paye'];
                                $reste = max(0.0, $total - $paye);
                                ?>
                                <option value="<?= (int) $c['id_consultation'] ?>"
                                        data-total="<?= e((string) $total) ?>"
                                        data-paye="<?= e((string) $paye) ?>"
                                        data-reste="<?= e((string) $reste) ?>"
                                        <?= $donnees['id_consultation'] === (int) $c['id_consultation'] ? 'selected' : '' ?>>
                                    #<?= (int) $c['id_consultation'] ?> — <?= e($c['nom_patient']) ?>
                                    (<?= e(formater_date($c['date_consultation'])) ?>) — Reste : <?= e(formater_fcfa($reste)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Veuillez sélectionner une consultation.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="montant_paye" class="form-label">Montant payé (FCFA) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" class="form-control"
                                   id="montant_paye" name="montant_paye"
                                   value="<?= e((string) $donnees['montant_paye']) ?>" required>
                            <div class="form-text" id="hintResteMax">Ne peut pas dépasser le reste à payer.</div>
                            <div class="invalid-feedback">Veuillez saisir un montant valide inférieur ou égal au reste à payer.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="date_paiement" class="form-label">Date et heure du paiement <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="date_paiement" name="date_paiement"
                                   value="<?= e($donnees['date_paiement']) ?>" required>
                            <div class="invalid-feedback">Veuillez saisir la date du paiement.</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label d-block">Mode de paiement <span class="text-danger">*</span></label>
                        <div class="d-flex gap-4 pt-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="mode_paiement" id="modeEspeces" value="Espèces"
                                       <?= $donnees['mode_paiement'] === 'Espèces' ? 'checked' : '' ?> required>
                                <label class="form-check-label" for="modeEspeces">
                                    <i class="bi bi-cash me-1"></i> Espèces
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="mode_paiement" id="modeOrangeMoney" value="Orange Money"
                                       <?= $donnees['mode_paiement'] === 'Orange Money' ? 'checked' : '' ?> required>
                                <label class="form-check-label" for="modeOrangeMoney">
                                    <i class="bi bi-phone me-1"></i> Orange Money
                                </label>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4" style="border-color: var(--border-subtle);">

                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= e(base_url('paiements/index.php')) ?>" class="btn btn-clinique-outline">Annuler</a>
                        <button type="submit" class="btn btn-clinique">
                            <i class="bi bi-check-lg"></i> Valider le paiement
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Panneau récapitulatif dynamique -->
        <div class="col-lg-4">
            <div class="card-clinique">
                <span class="text-muted small text-uppercase fw-semibold">Détails de la consultation</span>
                <h2 class="h5 mt-1 mb-4" style="font-family: 'Work Sans', sans-serif;">Récapitulatif</h2>

                <div class="d-flex justify-content-between py-2 border-bottom" style="border-color: var(--border-subtle) !important;">
                    <span class="text-muted">Montant total</span>
                    <strong id="recapTotal">—</strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom" style="border-color: var(--border-subtle) !important;">
                    <span class="text-muted">Déjà payé</span>
                    <strong id="recapPaye" class="text-success">—</strong>
                </div>
                <div class="d-flex justify-content-between pt-3">
                    <span class="fw-semibold">Reste à payer</span>
                    <strong id="recapReste" class="fs-5" style="color: var(--accent-orange);">—</strong>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const selectConsult = document.getElementById('id_consultation');
        const inputMontant  = document.getElementById('montant_paye');
        const recapTotal    = document.getElementById('recapTotal');
        const recapPaye     = document.getElementById('recapPaye');
        const recapReste    = document.getElementById('recapReste');
        const fmt = (v) => new Intl.NumberFormat('fr-FR').format(Math.round(v)) + ' FCFA';

        const majRecap = () => {
            const opt = selectConsult.options[selectConsult.selectedIndex];
            if (!opt || !opt.value) {
                recapTotal.textContent = '—';
                recapPaye.textContent  = '—';
                recapReste.textContent = '—';
                inputMontant.removeAttribute('max');
                return;
            }
            const total = parseFloat(opt.dataset.total || '0');
            const paye  = parseFloat(opt.dataset.paye || '0');
            const reste = parseFloat(opt.dataset.reste || '0');
            recapTotal.textContent = fmt(total);
            recapPaye.textContent  = fmt(paye);
            recapReste.textContent = fmt(reste);
            inputMontant.max = reste;
            if (!inputMontant.value) {
                inputMontant.value = reste;
            }
        };

        selectConsult.addEventListener('change', () => {
            inputMontant.value = '';
            majRecap();
        });
        majRecap();
    });
    </script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
