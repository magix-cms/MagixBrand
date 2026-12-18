<?php

declare(strict_types=1);

namespace Plugins\MagixBrand\src;

use App\Backend\Controller\BaseController;
use App\Component\Cache\CacheManager;
use Magepattern\Component\HTTP\Request;
use Magepattern\Component\Tool\FormTool;
use Magepattern\Component\Tool\SmartyTool;
use Plugins\MagixBrand\db\BrandAdminDb;

class BackendController extends BaseController
{
    public function run(): void
    {
        SmartyTool::addTemplateDir('admin', ROOT_DIR . 'plugins' . DS . 'MagixBrand' . DS . 'views' . DS . 'admin');

        $action = (string)($_GET['action'] ?? 'index');

        match ($action) {
            'add'           => $this->add(),
            'edit'          => $this->edit(),
            'delete'        => $this->delete(),
            'assignProduct' => $this->assignProduct(),
            default         => $this->index()
        };
    }

    private function index(): void
    {
        $db = new BrandAdminDb();

        $targetColumns = ['id_brand', 'name_brand', 'date_register'];
        $rawScheme = $db->getTableScheme('mc_plug_brand');

        $associations = [
            'id_brand'      => ['title' => 'ID', 'type' => 'text', 'class' => 'text-center text-muted small px-4'],
            'name_brand'    => ['title' => 'Marque', 'type' => 'text', 'class' => 'w-50 fw-bold'],
            'date_register' => ['title' => 'Date', 'type' => 'date', 'class' => 'text-center text-nowrap text-muted small']
        ];

        $this->getScheme($rawScheme, $targetColumns, $associations);

        $page   = Request::isGet('page') ? (int)$_GET['page'] : 1;
        $limit  = Request::isGet('offset') ? (int)$_GET['offset'] : 25;
        $search = $_GET['search'] ?? [];

        $result = $db->fetchAllBrandsPaginated($page, $limit, $search);
        $meta = [];

        if ($result !== false) {
            $this->getItems('brand_list', $result['data'], true, $result['meta']);
            $meta = $result['meta'];
        }

        $token = $this->session->getToken();

        $this->view->assign([
            'idcolumn'   => 'id_brand',
            'hashtoken'  => $token,
            'url_token'  => urlencode($token),
            'get_search' => $search,
            'sortable'   => false,
            'checkbox'   => true,
            'edit'       => true,
            'dlt'        => true,
            'meta'       => $meta
        ]);

        $this->view->display('brand/index.tpl');
    }

    private function add(): void
    {
        if (Request::isMethod('POST')) {
            $this->processAdd();
            return;
        }

        $this->view->assign([
            'hashtoken' => $this->session->getToken()
        ]);

        $this->view->display('brand/add.tpl');
    }

    private function processAdd(): void
    {
        $token = (string)($_POST['hashtoken'] ?? '');
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $name = mb_substr(trim(FormTool::simpleClean((string)($_POST['name_brand'] ?? ''))), 0, 150, 'UTF-8');
        if ($name === '') {
            $this->jsonResponse(false, 'Veuillez saisir un nom de marque.');
        }

        $db = new BrandAdminDb();
        if ($db->existsByName($name)) {
            $this->jsonResponse(false, 'Cette marque existe déjà.');
        }

        $newId = $db->insertBrand($name);
        if ($newId) {
            $this->jsonResponse(true, 'La marque a été ajoutée.', ['type' => 'add', 'id' => $newId]);
        }

        $this->jsonResponse(false, 'Erreur lors de la création de la marque.');
    }

    private function edit(): void
    {
        $id = (int)($_REQUEST['edit'] ?? $_POST['id_brand'] ?? 0);
        $db = new BrandAdminDb();

        if (Request::isMethod('POST')) {
            $this->processEdit($db, $id);
            return;
        }

        $brand = $db->fetchBrandById($id);
        if (!$brand) {
            header('Location: index.php?controller=MagixBrand');
            exit;
        }

        $this->view->assign([
            'brand_data' => $brand,
            'hashtoken'  => $this->session->getToken()
        ]);

        $this->view->display('brand/edit.tpl');
    }

    private function processEdit(BrandAdminDb $db, int $id): void
    {
        $token = (string)($_POST['hashtoken'] ?? '');
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $name = mb_substr(trim(FormTool::simpleClean((string)($_POST['name_brand'] ?? ''))), 0, 150, 'UTF-8');
        if ($id <= 0 || $name === '') {
            $this->jsonResponse(false, 'Veuillez saisir un nom de marque.');
        }

        if ($db->existsByName($name, $id)) {
            $this->jsonResponse(false, 'Une autre marque porte déjà ce nom.');
        }

        if ($db->updateBrand($id, $name)) {
            CacheManager::clearFrontend('product');
            $this->jsonResponse(true, 'La marque a été mise à jour.', ['type' => 'update']);
        }

        $this->jsonResponse(false, 'Erreur lors de la mise à jour.');
    }

    private function delete(): void
    {
        $rawToken = (string)($_POST['hashtoken'] ?? $_GET['hashtoken'] ?? '');
        if (!$this->session->validateToken(str_replace(' ', '+', $rawToken))) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $ids = $_POST['ids'] ?? [$_POST['id'] ?? null];
        $cleanIds = array_values(array_filter(array_map('intval', (array)$ids)));

        if (!empty($cleanIds) && (new BrandAdminDb())->deleteBrands($cleanIds)) {
            CacheManager::clearFrontend('product');
            $this->jsonResponse(true, 'Marque(s) supprimée(s).');
        }

        $this->jsonResponse(false, 'Erreur lors de la suppression.');
    }

    private function assignProduct(): void
    {
        if (ob_get_length()) {
            ob_clean();
        }

        if (!Request::isMethod('POST')) {
            $this->jsonResponse(false, 'Méthode non autorisée.');
        }

        $token = (string)($_POST['hashtoken'] ?? '');
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $idProduct = (int)($_POST['id_product'] ?? 0);
        $idBrand   = (int)($_POST['id_brand'] ?? 0);

        if ($idProduct <= 0) {
            $this->jsonResponse(false, 'Identifiant produit manquant.');
        }

        $db = new BrandAdminDb();
        if ($idBrand > 0 && !$db->fetchBrandById($idBrand)) {
            $this->jsonResponse(false, 'Marque introuvable.');
        }

        if ($db->saveProductBrand($idProduct, $idBrand)) {
            CacheManager::clearFrontend('product');
            $this->jsonResponse(true, $idBrand > 0 ? 'Marque associée au produit.' : 'Marque dissociée du produit.');
        }

        $this->jsonResponse(false, 'Erreur lors de l\'enregistrement de la marque.');
    }
}
