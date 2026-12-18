<?php

declare(strict_types=1);

namespace Plugins\MagixBrand\db;

use App\Backend\Db\BaseDb;
use Magepattern\Component\Database\QueryBuilder;

class BrandAdminDb extends BaseDb
{
    public function fetchAllBrandsPaginated(int $page = 1, int $limit = 25, array $search = []): array|false
    {
        $qb = new QueryBuilder();
        $qb->select(['id_brand', 'name_brand', 'date_register'])
            ->from('mc_plug_brand');

        if (!empty($search)) {
            $idx = 1;
            foreach ($search as $key => $val) {
                if ($val === '') {
                    continue;
                }
                $param = 'b_' . $idx++;
                if ($key === 'id_brand') {
                    $qb->where("id_brand = :{$param}", [$param => (int)$val]);
                } elseif ($key === 'name_brand') {
                    $qb->where("name_brand LIKE :{$param}", [$param => '%' . $val . '%']);
                }
            }
        }

        $qb->orderBy('name_brand', 'ASC')
            ->orderBy('id_brand', 'ASC');

        return $this->executePaginatedQuery($qb, $page, $limit);
    }

    public function fetchAllForSelect(): array
    {
        $qb = new QueryBuilder();
        $qb->select(['id_brand', 'name_brand'])
            ->from('mc_plug_brand')
            ->orderBy('name_brand', 'ASC')
            ->orderBy('id_brand', 'ASC');

        return $this->executeAll($qb) ?: [];
    }

    public function fetchBrandById(int $id): array|false
    {
        $qb = new QueryBuilder();
        $qb->select('*')
            ->from('mc_plug_brand')
            ->where('id_brand = :id', ['id' => $id]);

        return $this->executeRow($qb);
    }

    public function existsByName(string $name, int $excludeId = 0): bool
    {
        $qb = new QueryBuilder();
        $qb->select(['id_brand'])
            ->from('mc_plug_brand')
            ->where('LOWER(name_brand) = LOWER(:name)', ['name' => $name]);

        if ($excludeId > 0) {
            $qb->where('id_brand != :exclude', ['exclude' => $excludeId]);
        }

        return (bool)$this->executeRow($qb);
    }

    public function insertBrand(string $name): int|false
    {
        $qb = new QueryBuilder();
        $qb->insert('mc_plug_brand', ['name_brand' => $name]);

        return $this->executeInsert($qb) ? (int)$this->getLastInsertId() : false;
    }

    public function updateBrand(int $id, string $name): bool
    {
        $qb = new QueryBuilder();
        $qb->update('mc_plug_brand', ['name_brand' => $name])
            ->where('id_brand = :id', ['id' => $id]);

        return $this->executeUpdate($qb);
    }

    public function deleteBrands(array $ids): bool
    {
        if (empty($ids)) {
            return false;
        }

        $qb = new QueryBuilder();
        $qb->delete('mc_plug_brand')
            ->whereIn('id_brand', $ids);

        return $this->executeDelete($qb);
    }

    public function getProductBrandId(int $idProduct): int
    {
        $qb = new QueryBuilder();
        $qb->select(['id_brand'])
            ->from('mc_plug_brand_product')
            ->where('id_product = :id', ['id' => $idProduct]);

        $row = $this->executeRow($qb);
        return $row ? (int)$row['id_brand'] : 0;
    }

    public function saveProductBrand(int $idProduct, int $idBrand): bool
    {
        $qbDel = new QueryBuilder();
        $qbDel->delete('mc_plug_brand_product')
            ->where('id_product = :id', ['id' => $idProduct]);
        $this->executeDelete($qbDel);

        if ($idBrand <= 0) {
            return true;
        }

        $qbIns = new QueryBuilder();
        $qbIns->insert('mc_plug_brand_product', [
            'id_product' => $idProduct,
            'id_brand'   => $idBrand
        ]);

        return $this->executeInsert($qbIns);
    }
}
