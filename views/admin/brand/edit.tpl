{extends file="layout.tpl"}
{block name='head:title'}Éditer une marque{/block}

{block name='article'}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="bi bi-pencil-square me-2"></i> Éditer la marque : <span class="text-primary">{$brand_data.name_brand|escape:'html'}</span>
        </h1>
        <a href="index.php?controller=MagixBrand" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form action="index.php?controller=MagixBrand&action=edit" method="post" class="validate_form edit_form">
                <input type="hidden" name="hashtoken" value="{$hashtoken}">
                <input type="hidden" name="id_brand" value="{$brand_data.id_brand}">

                <div class="mb-4">
                    <label for="name_brand" class="form-label fw-medium">Nom de la marque <span class="text-danger">*</span></label>
                    <input type="text" id="name_brand" name="name_brand" maxlength="150" class="form-control" value="{$brand_data.name_brand|escape:'html'}" required>
                </div>

                <hr class="my-4">
                <div class="d-flex justify-content-end">
                    <button type="submit" name="action" value="save" class="btn btn-primary px-5">
                        <i class="bi bi-save me-2"></i> {#save#}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/block}
