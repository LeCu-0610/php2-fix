<?php

require_once 'model/CouponModel.php';
require_once 'view/helpers.php';

class CouponController extends BaseController
{
    private $couponModel;

    public function __construct()
    {
        parent::__construct();
        $this->couponModel = new CouponModel();
    }

    public function index()
    {
        $title = "Danh sách mã giảm giá";
        $coupons = $this->couponModel->getAllCoupons();
        $this->render("admin/coupons/index", compact('coupons', 'title'), "Danh sách mã giảm giá");
    }

    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $code = $_POST['code'];
            $discount = (int)$_POST['discount'];
            $discount_type = $_POST['discount_type'];
            $expiry_date = $_POST['expiry_date'];
            $usage_limit = (int)$_POST['usage_limit'];

            $errors = $this->validateCoupon(['code' => $code, 'discount' => $discount, 'expiry_date' => $expiry_date, 'usage_limit' => $usage_limit]);

            if (empty($errors)) {
                if ($this->couponModel->createCoupon($code, $discount, $discount_type, $expiry_date, $usage_limit)) {
                    $_SESSION['success'] = "Thêm mã giảm giá thành công!";
                    $this->redirect("/admin/coupons");
                } else {
                    $_SESSION['error'] = "Có lỗi xảy ra khi thêm mã giảm giá!";
                    $this->render("admin/coupons/create", compact('errors', 'code', 'discount', 'discount_type', 'expiry_date', 'usage_limit'), "Create Coupon");
                }
            } else {
                $this->render("admin/coupons/create", compact('errors', 'code', 'discount', 'discount_type', 'expiry_date', 'usage_limit'), "Create Coupon");
            }
        } else {
            $this->render("admin/coupons/create", ['title' => "Create Coupon"], "Create Coupon");
        }
    }

    public function edit($id)
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $code = $_POST['code'];
            $discount = (int)$_POST['discount'];
            $discount_type = $_POST['discount_type'];
            $expiry_date = $_POST['expiry_date'];
            $usage_limit = (int)$_POST['usage_limit'];

            $errors = $this->validateCoupon(['code' => $code, 'discount' => $discount, 'expiry_date' => $expiry_date, 'usage_limit' => $usage_limit]);

            if (empty($errors)) {
                if ($this->couponModel->updateCoupon($id, $code, $discount, $discount_type, $expiry_date, $usage_limit)) {
                    $_SESSION['success'] = "Cập nhật mã giảm giá thành công!";
                    $this->redirect("/admin/coupons");
                } else {
                    $_SESSION['error'] = "Có lỗi xảy ra khi cập nhật mã giảm giá!";
                    $this->render("admin/coupons/edit", compact('errors', 'id', 'code', 'discount', 'discount_type', 'expiry_date', 'usage_limit'), "Edit Coupon");
                }
            } else {
                $this->render("admin/coupons/edit", compact('errors', 'id', 'code', 'discount', 'discount_type', 'expiry_date', 'usage_limit'), "Edit Coupon");
            }
        } else {
            $coupon = $this->couponModel->getCouponById($id);
            $this->render("admin/coupons/edit", compact('coupon'), "Edit Coupon");
        }
    }

    public function delete($id)
    {
        if ($this->couponModel->deleteCoupon($id)) {
            $_SESSION['success'] = "Xóa mã giảm giá thành công!";
        } else {
            $_SESSION['error'] = "Có lỗi xảy ra khi xóa mã giảm giá!";
        }
        $this->redirect("/admin/coupons");
    }

    public function show($id)
    {
        $coupon = $this->couponModel->getCouponById($id);
        if (!$coupon) {
            $_SESSION['error'] = "Mã giảm giá không tồn tại!";
            $this->redirect("/admin/coupons");
        }
        $this->render("admin/coupons/show", compact('coupon'), "Coupon Details");
    }

    private function validateCoupon($coupon)
    {
        $errors = [];
        if (empty($coupon['code'])) {
            $errors['code'] = "Mã giảm giá không được để trống";
        }
        if ($coupon['discount'] <= 0) {
            $errors['discount'] = "Giá trị giảm phải lớn hơn 0";
        }
        if (empty($coupon['expiry_date'])) {
            $errors['expiry_date'] = "Ngày hết hạn không được để trống";
        }
        if ($coupon['usage_limit'] <= 0) {
            $errors['usage_limit'] = "Giới hạn sử dụng phải lớn hơn 0";
        }
        return $errors;
    }

    public function applyCoupon()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $code = $_POST['code'] ?? '';
            $cart_total = $_POST['cart_total'] ?? 0;

            if (empty($code)) {
                echo json_encode(['success' => false, 'message' => 'Vui lòng nhập mã giảm giá']);
                return;
            }

            $coupon = $this->couponModel->getCouponByCode($code);
            if (!$coupon) {
                echo json_encode(['success' => false, 'message' => 'Mã giảm giá không tồn tại']);
                return;
            }

            if ($coupon['expiry_date'] < date('Y-m-d')) {
                echo json_encode(['success' => false, 'message' => 'Mã giảm giá đã hết hạn']);
                return;
            }

            if ($coupon['usage_limit'] <= 0) {
                echo json_encode(['success' => false, 'message' => 'Mã giảm giá đã hết lượt sử dụng']);
                return;
            }

            $discount_amount = 0;
            if ($coupon['discount_type'] === 'percentage') {
                $discount_amount = ($cart_total * $coupon['discount']) / 100;
            } else {
                $discount_amount = $coupon['discount'];
            }

            echo json_encode([
                'success' => true, 
                'message' => 'Áp dụng mã giảm giá thành công!',
                'discount_amount' => $discount_amount,
                'final_total' => $cart_total - $discount_amount
            ]);
        }
    }
}
