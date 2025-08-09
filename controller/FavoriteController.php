<?php

require_once "model/FavoriteModel.php";
require_once "model/ProductModel.php";
require_once "model/UserModel.php";
require_once "view/helpers.php";

class FavoriteController extends BaseController
{
    private $favoriteModel;
    private $productModel;

    public function __construct()
    {
        parent::__construct();
        $this->favoriteModel = new FavoriteModel();
        $this->productModel = new ProductModel();
    }

    public function index()
    {
        $user_id = $_SESSION['users']['id'] ?? null;
        $session_id = session_id();

        if ($user_id) {
            $favorites = $this->favoriteModel->getAllFavorites($user_id);
        } else {
            $favorites = [];
        }

        $this->render("profile/favorites", ['favorites' => $favorites], 'Favorites');
    }

    public function addFavorite($product_id)
    {
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $user_id = $_SESSION['users']['id'] ?? null;

            if (!$user_id) {
                $this->redirect('/login');
            }

            if (empty($product_id)) {
                $_SESSION['errors'] = ["Không tìm thấy id sản phẩm."];
                $this->redirect('/favorites');
            }

            $success = $this->favoriteModel->addFavorite($user_id, $product_id);

            if ($success) {
                $this->redirect('/favorites');
            } else {
                $_SESSION['errors'] = ["Unable to add product to favorites."];
                $this->redirect('/favorites');
            }
        }
    }

    public function deleteFavorite($id)
    {
        $result = $this->favoriteModel->deleteFavorite($id);
        if ($result) {
            $this->redirect('/favorites');
        } else {
            $_SESSION['errors'] = ["Không thể xóa sản phẩm khỏi yêu thích."];
            $this->redirect('/favorites');
        }
    }

    public function clearAllFavorites()
    {
        $result = $this->favoriteModel->clearAll();
        if ($result) {
            $this->redirect('/favorites');
        } else {
            $_SESSION['errors'] = ["Không thể xóa tất cả sản phẩm yêu thích."];
            $this->redirect('/favorites');
        }
    }
}
