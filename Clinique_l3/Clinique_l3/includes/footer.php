<?php
/**
 * Pied de page commun à toutes les pages.
 */

$masquerMenu = $masquerMenu ?? false;
?>
<?php if (!$masquerMenu): ?>
        </main>
    </div>

    <!-- Modale réutilisable de confirmation avant suppression -->
    <div class="modal fade" id="modalConfirmationSuppression" tabindex="-1" aria-labelledby="modalSuppressionTitre" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 12px;">
                <div class="modal-header border-bottom" style="border-color: var(--border-subtle) !important;">
                    <h5 class="modal-title font-editorial fw-semibold" id="modalSuppressionTitre">
                        <i class="bi bi-exclamation-triangle text-danger me-2"></i>Confirmer la suppression
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <form method="POST" action="" id="formConfirmationSuppression">
                    <?= champ_csrf() ?>
                    <input type="hidden" name="id" id="modalDeleteInputId" value="">
                    <div class="modal-body py-4">
                        <p class="mb-2">Voulez-vous vraiment supprimer <strong id="modalDeleteItemName">cet élément</strong> ?</p>
                        <p class="text-muted small mb-0">Cette action est définitive et ne peut pas être annulée.</p>
                    </div>
                    <div class="modal-footer border-top" style="border-color: var(--border-subtle) !important;">
                        <button type="button" class="btn btn-clinique-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger fw-semibold">
                            <i class="bi bi-trash me-1"></i> Supprimer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Chart.js local (fonctionne hors connexion) -->
    <script src="<?= e(base_url('assets/js/chart.umd.min.js')) ?>"></script>
<?php endif; ?>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Validation et interactions légères -->
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
