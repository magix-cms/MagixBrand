{if !empty($magix_brand_filters.brands) || $magix_brand_filters.active_brand_id > 0}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
            <label for="magix-brand-filter" class="form-label mb-0 small fw-semibold text-muted text-nowrap">
                Marque :
            </label>
            <select id="magix-brand-filter"
                    class="form-select form-select-sm w-auto shadow-sm"
                    onchange="if(this.value) window.location.href=this.value;">
                <option value="{$magix_brand_filters.reset_url|escape:'html'}">Toutes les marques</option>
                {foreach $magix_brand_filters.brands as $b}
                    <option value="{$b.filter_url|escape:'html'}" {if $b.is_active}selected{/if}>
                        {$b.name_brand|escape:'html'} ({$b.product_count})
                    </option>
                {/foreach}
            </select>
        </div>

        {if $magix_brand_filters.active_brand_id > 0}
            <a href="{$magix_brand_filters.reset_url|escape:'html'}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>Réinitialiser le filtre
            </a>
        {/if}
    </div>
{/if}
