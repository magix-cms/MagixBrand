{extends file="layout.tpl"}
{block name='head:title'}Ajouter une marque{/block}

{block name='article'}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="bi bi-award me-2"></i> Ajouter une marque
        </h1>
        <a href="index.php?controller=MagixBrand" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form action="index.php?controller=MagixBrand&action=add" method="post" class="validate_form add_form">
                <input type="hidden" name="hashtoken" value="{$hashtoken}">

                <div class="mb-4">
                    <label for="name_brand" class="form-label fw-medium">Nom de la marque <span class="text-danger">*</span></label>
                    <input type="text" id="name_brand" name="name_brand" maxlength="150" class="form-control" placeholder="ex: Bosch, Makita, Sony..." required>
                </div>

                <hr class="my-4">
                <div class="d-flex justify-content-end">
                    <button type="submit" name="action" value="add" class="btn btn-success px-5">
                        <i class="bi bi-plus-circle me-2"></i> Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>
{/block}
