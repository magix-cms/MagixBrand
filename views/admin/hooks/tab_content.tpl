<div class="tab-pane fade" id="magix-brand-pane" role="tabpanel" aria-labelledby="magix-brand-tab" tabindex="0">
    <div class="card shadow-sm border-0 mt-3">
        <div class="card-body p-4" id="magix-brand-box" data-product-id="{$brand_id_product}">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0 text-primary">
                    <i class="bi bi-award me-2"></i>Marque associée au produit
                </h5>
                <a href="index.php?controller=MagixBrand" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-gear me-1"></i> Gérer les marques
                </a>
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="magix_brand_select" class="form-label fw-medium">Sélectionner une marque</label>
                    <select id="magix_brand_select" class="form-select">
                        <option value="0">-- Aucune marque --</option>
                        {if isset($brand_list_select)}
                            {foreach $brand_list_select as $b}
                                <option value="{$b.id_brand}" {if $brand_current_id == $b.id_brand}selected{/if}>
                                    {$b.name_brand|escape:'html'}
                                </option>
                            {/foreach}
                        {/if}
                    </select>
                </div>

                <div class="col-md-auto">
                    <button type="button" id="magix_brand_save_btn" class="btn btn-primary px-4">
                        <i class="bi bi-save me-2"></i> Enregistrer la marque
                    </button>
                </div>
            </div>

            <div id="magix_brand_feedback" class="mt-3 d-none"></div>
        </div>
    </div>
</div>

{literal}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const box = document.getElementById('magix-brand-box');
            const select = document.getElementById('magix_brand_select');
            const saveBtn = document.getElementById('magix_brand_save_btn');
            const feedback = document.getElementById('magix_brand_feedback');

            if (!box || !select || !saveBtn) return;

            saveBtn.addEventListener('click', async () => {
                const tokenMeta = document.querySelector('meta[name="csrf-token"]');
                const tokenInput = document.querySelector('input[name="hashtoken"]');
                const token = tokenMeta ? tokenMeta.getAttribute('content') : (tokenInput ? tokenInput.value : '');

                const formData = new FormData();
                formData.append('hashtoken', token);
                formData.append('id_product', box.dataset.productId || '0');
                formData.append('id_brand', select.value || '0');

                saveBtn.disabled = true;

                try {
                    const response = await fetch('index.php?controller=MagixBrand&action=assignProduct', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await response.json();

                    feedback.className = 'alert mt-3 mb-0 ' + (data.success ? 'alert-success' : 'alert-danger');
                    feedback.textContent = data.message || (data.success ? 'Enregistré.' : 'Erreur.');
                } catch (err) {
                    feedback.className = 'alert alert-danger mt-3 mb-0';
                    feedback.textContent = 'Erreur réseau lors de l\'enregistrement.';
                } finally {
                    saveBtn.disabled = false;
                }
            });
        });
    </script>
{/literal}