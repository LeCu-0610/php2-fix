<?php

require_once "model/AddressModel.php";
require_once "view/helpers.php";

class AddressController extends BaseController
{
    private $addressModel;

    public function __construct()
    {
        parent::__construct();
        $this->addressModel = new AddressModel();
    }

    public function index()
    {
        $user_id = $_SESSION['users']['id'] ?? null;
        if (!$user_id) {
            $this->redirect('/login');
        }

        $addresses = $this->addressModel->getAddressesByUserId($user_id);
        $this->render("profile/addresses", ['addresses' => $addresses], 'Addresses');
    }

    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_POST['user_id']) || empty($_POST['user_id'])) {
                $_SESSION['error'] = "Không tìm thấy ID người dùng.";
                $this->redirect('/profile/address');
            }

            $user_id = $_POST['user_id'];
            $full_name = $_POST['full_name'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $address = $_POST['address'] ?? '';

            if (empty($full_name) || empty($phone) || empty($address)) {
                $_SESSION['error'] = "Vui lòng điền đầy đủ thông tin.";
                $this->redirect('/profile/address');
            }

            if ($this->addressModel->addAddress($user_id, $full_name, $phone, $address)) {
                $_SESSION['success'] = "Địa chỉ đã được thêm thành công!";
                $this->redirect("/profile/{$user_id}");
            } else {
                $_SESSION['error'] = "Có lỗi khi thêm địa chỉ.";
                $this->redirect("/profile/{$user_id}");
            }
        } else {
            $this->render("profile/addresses/create", [], 'Add Address');
        }
    }

    public function edit($id)
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $full_name = $_POST['full_name'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $address = $_POST['address'] ?? '';
            
            if ($this->addressModel->updateAddress($id, $full_name, $phone, $address)) {
                $_SESSION['success'] = "Địa chỉ đã được cập nhật thành công!";
                $this->redirect('/profile#address');
            } else {
                $_SESSION['error'] = "Có lỗi khi cập nhật địa chỉ.";
                $this->redirect('/profile#address');
            }
        } else {
            $address = $this->addressModel->getAddressById($id);
            $this->render("profile/addresses/edit", ['address' => $address], 'Edit Address');
        }
    }

    public function delete($id)
    {
        if ($this->addressModel->delete($id)) {
            $_SESSION['success'] = "Địa chỉ đã được xóa thành công!";
        } else {
            $_SESSION['error'] = "Có lỗi khi xóa địa chỉ.";
        }
        $this->redirect('/profile#address');
    }
}
