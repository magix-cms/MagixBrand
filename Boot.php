<?php

declare(strict_types=1);

namespace Plugins\MagixBrand;

use App\Component\Db\PluginDb;
use App\Component\Hook\HookManager;
use Magepattern\Component\Database\QueryBuilder;
use Magepattern\Component\Tool\SmartyTool;
use Plugins\MagixBrand\db\BrandAdminDb;
use Plugins\MagixBrand\src\FrontendController;

class Boot
{
    public function register(): void
    {
        try {
            $pluginDb = new PluginDb();
            $activeTargets = $pluginDb->getPluginTargets('MagixBrand');
        } catch (\Throwable $e) {
            return;
        }

        if (empty($activeTargets['product']) || (int)$activeTargets['product'] !== 1) {
            return;
        }

        if (class_exists(\App\Backend\Controller\BaseController::class, false)) {
            $this->registerAdminHooks();
        }

        if (class_exists(\App\Frontend\Controller\BaseController::class, false)) {
            $this->registerFrontendHooks();
        }
    }

    private function registerAdminHooks(): void
    {
        // 1. Surcharge du listing principal des produits (AdminListExtender)
        HookManager::addFilter('extendAdminProductList', static function (array $extensions): array {
            $extensions[] = [
                'priority' => 10,
                'modify'   => [
                    'name_p' => ['class' => 'w-25 fw-bold']
                ],
                'columns'  => [
                    'brand_name' => [
                        'sql_type' => 'varchar(150)',
                        'after'    => 'name_p',
                        'config'   => [
                            'title' => 'Marque',
                            'type'  => 'text',
                            'class' => 'text-muted small text-nowrap',
                            'input' => ['type' => 'text', 'placeholder' => 'Marque...']
                        ]
                    ]
                ],
                'extendQueryParams' => [
                    'select' => ['plg_brand.name_brand AS brand_name'],
                    'join'   => [
                        [
                            'type'      => 'LEFT JOIN',
                            'table'     => 'mc_plug_brand_product',
                            'as'        => 'plg_bp',
                            'condition' => 'p.id_product = plg_bp.id_product'
                        ],
                        [
                            'type'      => 'LEFT JOIN',
                            'table'     => 'mc_plug_brand',
                            'as'        => 'plg_brand',
                            'condition' => 'plg_bp.id_brand = plg_brand.id_brand'
                        ]
                    ]
                ],
                'search' => [
                    'brand_name' => [
                        'column'   => 'plg_brand.name_brand',
                        'operator' => 'LIKE'
                    ]
                ]
            ];

            return $extensions;
        });

        // 2. Onglet "Marque" sur la fiche d'édition produit
        HookManager::register('product_edit_tab', 'MagixBrand', static function (array $params): string {
            $smarty = SmartyTool::getInstance('admin');
            $file = ROOT_DIR . 'plugins' . DS . 'MagixBrand' . DS . 'views' . DS . 'admin' . DS . 'hooks' . DS . 'tab_button.tpl';
            return $smarty->templateExists($file) ? $smarty->fetch($file) : '';
        });

        HookManager::register('product_edit_content', 'MagixBrand', static function (array $params): string {
            $idProduct = (int)($params['id_product'] ?? 0);
            if ($idProduct <= 0) {
                return '';
            }

            $smarty = SmartyTool::getInstance('admin');
            $db = new BrandAdminDb();

            $smarty->assign([
                'brand_id_product'  => $idProduct,
                'brand_list_select' => $db->fetchAllForSelect(),
                'brand_current_id'  => $db->getProductBrandId($idProduct)
            ]);

            $file = ROOT_DIR . 'plugins' . DS . 'MagixBrand' . DS . 'views' . DS . 'admin' . DS . 'hooks' . DS . 'tab_content.tpl';
            return $smarty->templateExists($file) ? $smarty->fetch($file) : '';
        });
    }

    private function registerFrontendHooks(): void
    {
        $brandQueryParams = [
            'select' => [
                'plg_brand.id_brand AS id_brand',
                'plg_brand.name_brand AS brand_name'
            ],
            'join' => [
                [
                    'type'      => 'LEFT JOIN',
                    'table'     => 'mc_plug_brand_product',
                    'as'        => 'plg_bp',
                    'condition' => 'p.id_product = plg_bp.id_product'
                ],
                [
                    'type'      => 'LEFT JOIN',
                    'table'     => 'mc_plug_brand',
                    'as'        => 'plg_brand',
                    'condition' => 'plg_bp.id_brand = plg_brand.id_brand'
                ]
            ]
        ];

        // 1. Chargement simple de la marque sur la fiche produit (sans surcharge de vue)
        HookManager::addFilter('extendProductData', static function (array $overrides) use ($brandQueryParams): array {
            $overrides[] = ['extendQueryParams' => $brandQueryParams];
            return $overrides;
        });

        // 2. Chargement de la marque sur les listes + filtre ?brand=ID sur root catalogue / catégorie
        HookManager::addFilter('extendProductList', static function (array $overrides, array $ctx = []) use ($brandQueryParams): array {
            $entry = ['extendQueryParams' => $brandQueryParams];

            $allowFilters = !empty($ctx['allow_front_filters']);
            $brandId = isset($_GET['brand']) ? (int)$_GET['brand'] : 0;

            if ($allowFilters && $brandId > 0) {
                $entry['apply'] = static function (QueryBuilder $qb) use ($brandId): void {
                    $qb->where('plg_bp.id_brand = :plg_brand_id', ['plg_brand_id' => $brandId]);
                };
            }

            $overrides[] = $entry;
            return $overrides;
        });

        // 3. Enrichissement automatique du JSON-LD Product (propriété brand)
        HookManager::addFilter('extendProductSchema', static function (array $schema, array $ctx = []): array {
            $brandName = trim((string)($ctx['product']['brand_name'] ?? ''));
            if ($brandName !== '') {
                $schema['brand'] = [
                    '@type' => 'Brand',
                    'name'  => $brandName
                ];
            }
            return $schema;
        });
        HookManager::register('displayProductMeta', 'MagixBrand', [FrontendController::class, 'renderWidget']);

        // 4. Hooks de rendu Smarty (vignette produit + barre de filtre catalogue/catégorie)
        HookManager::register('displayProductCardMeta', 'MagixBrand', [FrontendController::class, 'renderWidget']);
        HookManager::register('displayCatalogFilters', 'MagixBrand', [FrontendController::class, 'renderWidget']);
    }
}
?>