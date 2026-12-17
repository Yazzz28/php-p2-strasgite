<?php

namespace App\Controller;

use App\Model\ImageManager;
use App\Model\OptionManager;
use App\Model\CategorieManager;
use App\Model\DashboardChambreManager;

class DashboardChambreController extends AbstractController
{
    public function index()
    {
        if (
            !isset($_SESSION['isadmin']) || $_SESSION['isadmin'] === 0 || !isset($_SESSION['islogin'])
        ) {
            header('Location:/');
        } else {
            $dashboardCManager = new DashboardChambreManager();
            return $this->twig->render(
                'Admin/Chambre/index.html.twig',
                ['stuffs' => $dashboardCManager->selectAllStuff()]
            );
        }
    }

    public function new()
    {
        $this->requireAdmin();
        $categorieManager = new CategorieManager();
        $optionManager = new OptionManager();
        $errors = [];
        $required = ['name', 'prix', 'description'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($required as $field) {
                if (empty($_POST[$field])) {
                    $errors[$field] = 'Ce champ est requis';
                }
            }
            if (empty($errors)) {
                $uploadDir = __DIR__ . '/../../public/assets/uploads/';
                $img = '/assets/images/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir);
                }
                $chambre = [];
                $chambre['name'] = $_POST['name'];
                $chambre['id_option'] = $_POST['id_option'];
                $chambre['id_categorie'] = $_POST['id_categorie'];
                $chambre['prix'] = $_POST['prix'];
                $chambre['description'] = $_POST['description'];
                $chambre['id_chambre_img'] = $_POST['id_chambre_img'];
                $fileName = $_FILES['img']['name'];
                $chambre['img'] = $img . $fileName;


                $dashboardCManager = new DashboardChambreManager();
                $idChambre = $dashboardCManager->insert($chambre);
                $imageManager = new ImageManager();
                $imageManager->insertImage($idChambre, $chambre['img'], $chambre['name']);
                header('Location:/admin/Chambre');
                return;
            }
        }
        return $this->twig->render('Admin/Chambre/new.html.twig', [
            'categories' => $categorieManager->selectAll(),
            'options' => $optionManager->selectAll(),
            'errors' => $errors
        ]);
    }

    public function deleteChambre(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        $dashboardCManager = new DashboardChambreManager();
        $dashboardCManager->delete($_GET['id']);
        header('Location:/admin/Chambre');
    }

    public function editChambre(int $id)
    {
        $this->requireAdmin();
        $dashboardCManager = new DashboardChambreManager();
        $categorieManager = new CategorieManager();
        $optionManager = new OptionManager();
        $imageManager = new ImageManager();
        $chambre = $dashboardCManager->selectOneById($id);
        $errors = [];
        $img = '/assets/images/';
        $required = ['name', 'prix', 'description'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($required as $field) {
                if (empty($_POST[$field])) {
                    $errors[$field] = 'Ce champ est requis';
                }
            }
            if (empty($errors)) {
                $fileName = $_FILES['img']['name'];
                $chambre = array_map('trim', $_POST);
                $dashboardCManager->update($chambre);
                $chambre['img'] = $img . $fileName;
                $imageManager->updateImage($chambre['img'], $_POST['id_chambre_img']);
                header('Location:/admin/Chambre');
                return;
            }
        }
        return $this->twig->render('Admin/Chambre/edit.html.twig', [
            'chambre' => $chambre,
            'categories' => $categorieManager->selectAll(),
            'options' => $optionManager->selectAll(),
            'errors' => $errors
        ]);
    }

    public function addFiles()
    {
        $this->requireAdmin();
        $this->requirePost();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $uploadDir = __DIR__ . '/../../public/assets/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir);
            }
            $chambreId = $_POST['id'];
            $imageManager = new ImageManager();
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            foreach ($_FILES['img']['tmp_name'] as $index => $tmpName) {
                // Images only (checked on the content, not the name), 5 MB max, random file name:
                // an uploaded file can never be a script run by the server.
                $mime = is_uploaded_file($tmpName) ? $finfo->file($tmpName) : false;
                if (!isset($allowed[$mime]) || $_FILES['img']['size'][$index] > 5 * 1024 * 1024) {
                    continue;
                }
                $fileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                if (move_uploaded_file($tmpName, $uploadDir . $fileName)) {
                    $imageManager->insertImage($chambreId, '/assets/uploads/' . $fileName, $fileName);
                }
            }
            header('Location:/admin/Chambre');
        }
    }
}
