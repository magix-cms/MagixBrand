<?php

declare(strict_types=1);

namespace Plugins\MagixBrand\db;

use App\Frontend\Db\BaseDb;
use Magepattern\Component\Database\QueryBuilder;

class BrandFrontDb extends BaseDb
{
    /**
     * Retourne les marques disponibles pour le catalogue global ou une catégorie donnée,
     * accompagnées du nombre de produits publiés associés.
     */
    public function getAvailableBrands(int $idLang, int $idCat = 0): array
    {
        $cache = $this->getSqlCache();
        $qb = new QueryBuilder();

        $qb->select([
            'b.id_brand',
            'b.name_brand',
            'COUNT(DISTINCT p.id_product) AS product_count'
        ])
            ->from('mc_plug_brand', 'b')
            ->join('mc_plug_brand_product', 'bp', 'b.id_brand = bp.id_brand')
            ->join('mc_catalog_product', 'p', 'bp.id_product = p.id_product')
            ->join('mc_catalog_product_content', 'pc', 'p.id_product = pc.id_product AND pc.id_lang = :id_lang')
            ->where('pc.published_p = 1', ['id_lang' => $idLang]);

        if ($idCat > 0) {
            $qb->join('mc_catalog', 'cat_rel', 'p.id_product = cat_rel.id_product')
                ->where('cat_rel.id_cat = :id_cat', ['id_cat' => $idCat]);
        }

        $qb->groupBy('b.id_brand, b.name_brand')
            ->orderBy('b.name_brand', 'ASC')
            ->orderBy('b.id_brand', 'ASC');

        $cacheKey = $cache->generateKey($qb->getSql(), $qb->getParams(), 'magixbrand');
        $cached = $cache->get($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        $rows = $this->executeAll($qb) ?: [];
        $cache->set($cacheKey, $rows, 3600);

        return $rows;
    }
}
?>