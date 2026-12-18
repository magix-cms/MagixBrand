<?php

declare(strict_types=1);

namespace Plugins\MagixBrand\src;

use Magepattern\Component\Tool\SmartyTool;
use Plugins\MagixBrand\db\BrandFrontDb;

class FrontendController
{
    public static function renderWidget(array $params = []): string
    {
        $hookName = (string)($params['name'] ?? '');

        return match ($hookName) {
            'displayProductCardMeta' => self::renderCardBrand($params),
            'displayProductMeta'     => self::renderProductBadge($params),
            'displayCatalogFilters'  => self::renderCatalogFilters($params),
            default                  => ''
        };
    }

    private static function renderProductBadge(array $params): string
    {
        $product = $params['product'] ?? null;
        if (!is_array($product) || empty($product['brand_name'])) {
            return '';
        }

        try {
            $view = SmartyTool::getInstance('front');
            $template = self::resolveTemplate($view, 'product-brand.tpl');
            if ($template === null) {
                return '';
            }

            $view->assign('magix_brand_product', [
                'id'   => (int)($product['id_brand'] ?? 0),
                'name' => (string)$product['brand_name']
            ]);

            return $view->fetch($template);
        } catch (\Throwable $e) {
            return '';
        }
    }


    private static function renderCardBrand(array $params): string
    {
        $product = $params['product'] ?? null;
        if (!is_array($product) || empty($product['brand_name'])) {
            return '';
        }

        try {
            $view = SmartyTool::getInstance('front');
            $template = self::resolveTemplate($view, 'card-brand.tpl');
            if ($template === null) {
                return '';
            }

            $view->assign('magix_brand_card', [
                'id'   => (int)($product['id_brand'] ?? 0),
                'name' => (string)$product['brand_name']
            ]);

            return $view->fetch($template);

        } catch (\Throwable $e) {
            return '';
        }
    }

    private static function renderCatalogFilters(array $params): string
    {
        try {
            $view = SmartyTool::getInstance('front');
            $langData = $view->getTemplateVars('current_lang') ?: ['id_lang' => 1];
            $idLang = (int)($langData['id_lang'] ?? 1);
            $idCat  = (int)($params['id_cat'] ?? 0);

            $db = new BrandFrontDb();
            $brands = $db->getAvailableBrands($idLang, $idCat);

            $activeBrandId = isset($_GET['brand']) ? (int)$_GET['brand'] : 0;

            if (empty($brands) && $activeBrandId <= 0) {
                return '';
            }

            $basePath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
            $queryParams = $_GET;
            // On retire les paramètres de routage interne et la pagination (retour page 1)
            unset($queryParams['p'], $queryParams['brand'], $queryParams['controller'], $queryParams['lang'], $queryParams['id']);

            $resetUrl = $basePath . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

            foreach ($brands as &$brand) {
                $brandQuery = array_merge($queryParams, ['brand' => (int)$brand['id_brand']]);
                $brand['filter_url'] = $basePath . '?' . http_build_query($brandQuery);
                $brand['is_active']  = ((int)$brand['id_brand'] === $activeBrandId);
            }
            unset($brand);

            $template = self::resolveTemplate($view, 'filters.tpl');
            if ($template === null) {
                return '';
            }

            // Dans renderCatalogFilters() :
            $view->assign('magix_brand_filters', [
                'brands'          => $brands,
                'active_brand_id' => $activeBrandId,
                'reset_url'       => $resetUrl
            ]);

            return $view->fetch($template);

        } catch (\Throwable $e) {
            return '';
        }
    }

    private static function resolveTemplate($view, string $fileName): ?string
    {
        $mcSettings = $view->getTemplateVars('mc_settings');
        $rawSkin = is_array($mcSettings) ? (string)($mcSettings['theme']['value'] ?? 'default') : 'default';
        $activeSkin = basename(preg_replace('/[^a-zA-Z0-9_-]/', '', $rawSkin)) ?: 'default';

        $skinBaseDir = ROOT_DIR . 'skin' . DS . $activeSkin . DS . 'plugins' . DS;
        foreach ([$skinBaseDir . 'magixbrand' . DS, $skinBaseDir . 'MagixBrand' . DS] as $dir) {
            if (file_exists($dir . $fileName)) {
                return $dir . $fileName;
            }
        }

        $defaultFile = ROOT_DIR . 'plugins' . DS . 'MagixBrand' . DS . 'views' . DS . 'front' . DS . $fileName;
        return file_exists($defaultFile) ? $defaultFile : null;
    }
}
?>