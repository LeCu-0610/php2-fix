<?php

require_once 'model/RatingModel.php';
require_once 'model/ProductModel.php';
require_once 'model/UserModel.php';
require_once 'view/helpers.php';

class RatingController extends BaseController
{
    private $ratingModel;
    private $productModel;

    public function __construct()
    {
        parent::__construct();
        $this->ratingModel = new RatingModel();
        $this->productModel = new ProductModel();
    }

    public function addRating()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_SESSION['users']['id'])) {
                $_SESSION['error'] = "Bạn cần đăng nhập để đánh giá sản phẩm.";
                $this->redirect("/products/detail/{$_POST['product_id']}");
            }

            $product_id = $_POST['product_id'] ?? null;
            $user_id = $_SESSION['users']['id'];
            $rating = $_POST['rating'] ?? null;
            $comment = $_POST['comment'] ?? null;

            if (empty($product_id) || empty($rating) || empty($user_id)) {
                $_SESSION['error'] = "Thiếu thông tin đánh giá!";
                $this->redirect("/products/detail/$product_id");
            }

            $product = $this->productModel->getProductById($product_id);
            if (!$product) {
                $_SESSION['error'] = "Sản phẩm không tồn tại!";
                $this->redirect("/products");
            }

            if ($this->ratingModel->hasRated($product_id, $user_id)) {
                $_SESSION['error'] = "Bạn đã đánh giá sản phẩm này rồi!";
                $this->redirect("/products/detail/$product_id");
            }

            if ($this->ratingModel->addRating($product_id, $user_id, $rating, $comment)) {
                $_SESSION['success'] = "Đánh giá của bạn đã được ghi nhận!";
                $this->redirect("/products/detail/$product_id");
            } else {
                $_SESSION['error'] = "Có lỗi xảy ra khi thêm đánh giá!";
                $this->redirect("/products/detail/$product_id");
            }
        } else {
            $_SESSION['error'] = "Yêu cầu không hợp lệ!";
            $this->redirect("/products");
        }
    }

    public function getRatingsByProduct($product_id)
    {
        return $this->ratingModel->getRatingsByProduct($product_id);
    }

    public function getAverageRating($product_id)
    {
        return $this->ratingModel->getAverageRating($product_id);
    }

    public function editRating($id)
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $rating = $_POST['rating'] ?? null;
            $comment = $_POST['comment'] ?? null;
            $product_id = $_POST['product_id'] ?? null;

            if (empty($rating)) {
                $_SESSION['error'] = "Vui lòng chọn số sao đánh giá!";
                $this->redirect("/products/detail/$product_id");
            }

            if ($this->ratingModel->updateRating($id, $rating, $comment)) {
                $_SESSION['success'] = "Đánh giá đã được cập nhật!";
            } else {
                $_SESSION['error'] = "Có lỗi xảy ra khi cập nhật đánh giá!";
            }
            $this->redirect("/products/detail/$product_id");
        }
    }

    public function deleteRating($id)
    {
        $rating = $this->ratingModel->getRatingById($id);
        if ($rating && $rating['user_id'] == $_SESSION['users']['id']) {
            if ($this->ratingModel->deleteRating($id)) {
                $_SESSION['success'] = "Đánh giá đã được xóa!";
            } else {
                $_SESSION['error'] = "Có lỗi xảy ra khi xóa đánh giá!";
            }
        } else {
            $_SESSION['error'] = "Bạn không có quyền xóa đánh giá này!";
        }
        $this->redirect("/products/detail/{$rating['product_id']}");
    }
}
