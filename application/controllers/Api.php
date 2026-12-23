<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Api extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();

        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }

        $this->load->database();
        $this->load->helper('url');
        date_default_timezone_set('Asia/Saigon');
    }

    /**
     * Healthcheck endpoint: GET /api/ping
     */
    public function ping()
    {
        $this->_json(true, 'OK', array('time' => date('Y-m-d H:i:s')));
    }

    /**
     * Dang nhap nhanh hoac tu dong tao tai khoan theo so dien thoai.
     * POST /api/login_or_register
     * Params: phone, name, [lat], [lng]
     */
    public function login_or_register()
    {
        $input = $this->_input();
        $phone = isset($input['phone']) ? trim($input['phone']) : '';
        $name  = isset($input['name']) ? trim($input['name']) : '';
        $lat   = isset($input['lat']) && $input['lat'] !== '' ? (float)$input['lat'] : null;
        $lng   = isset($input['lng']) && $input['lng'] !== '' ? (float)$input['lng'] : null;

        if ($phone === '') {
            $this->_json(false, 'Vui long nhap so dien thoai.', null, 400);
        }

        $user = $this->db->get_where('users', array('phone' => $phone))->row_array();

        if ($user) {
            $update = array();
            if ($name !== '') {
                $update['name'] = $name;
            }
            if ($lat !== null && $lng !== null) {
                $update['lat'] = $lat;
                $update['lng'] = $lng;
            }
            if (!empty($update)) {
                $this->db->where('id', $user['id'])->update('users', $update);
                $user = $this->db->get_where('users', array('id' => $user['id']))->row_array();
            }
            $this->_json(true, 'Dang nhap thanh cong.', $user);
        }

        if ($name === '') {
            $this->_json(false, 'Vui long nhap ten hien thi cho tai khoan moi.', null, 400);
        }

        $insert = array(
            'phone'      => $phone,
            'name'       => $name,
            'lat'        => $lat,
            'lng'        => $lng,
            'created_at' => date('Y-m-d H:i:s'),
        );
        $this->db->insert('users', $insert);
        $user_id = $this->db->insert_id();
        $user = $this->db->get_where('users', array('id' => $user_id))->row_array();

        $this->_json(true, 'Tao tai khoan thanh cong.', $user);
    }

    /**
     * Lay danh sach san pham trong ban kinh 500m (mac dinh 0.5 km).
     * GET /api/items_nearby?lat=...&lng=...&[radius_km=0.5]
     */
    public function items_nearby()
    {
        $lat = $this->input->get('lat');
        $lng = $this->input->get('lng');
        $radius_km = $this->input->get('radius_km');
        $radius_km = ($radius_km !== null && $radius_km !== '') ? (float)$radius_km : 0.5;

        if ($lat === null || $lat === '' || $lng === null || $lng === '') {
            $this->_json(false, 'Thieu toa do GPS (lat, lng).', null, 400);
        }

        $lat = (float)$lat;
        $lng = (float)$lng;
        if ($radius_km <= 0 || $radius_km > 50) {
            $radius_km = 0.5;
        }

        $t_items = $this->db->dbprefix('items');
        $t_users = $this->db->dbprefix('users');

        $sql = "
            SELECT
                i.id,
                i.user_id,
                i.title,
                i.price,
                i.image_url,
                i.note,
                i.lat,
                i.lng,
                i.status,
                i.expires_at,
                i.created_at,
                u.name AS seller_name,
                u.phone AS seller_phone,
                (6371 * acos(LEAST(1.0,
                    cos(radians(?)) * cos(radians(i.lat)) *
                    cos(radians(i.lng) - radians(?)) +
                    sin(radians(?)) * sin(radians(i.lat))
                ))) AS distance_km
            FROM {$t_items} i
            INNER JOIN {$t_users} u ON u.id = i.user_id
            WHERE i.status = 'available' AND i.expires_at > NOW()
            HAVING distance_km <= ?
            ORDER BY distance_km ASC
            LIMIT 50
        ";

        $rows = $this->db->query($sql, array($lat, $lng, $lat, $radius_km))->result_array();

        foreach ($rows as &$row) {
            $row['id']          = (int)$row['id'];
            $row['user_id']     = (int)$row['user_id'];
            $row['price']       = (int)$row['price'];
            $row['lat']         = (float)$row['lat'];
            $row['lng']         = (float)$row['lng'];
            $row['distance_km'] = round((float)$row['distance_km'], 3);
            $row['distance_m']  = (int)round((float)$row['distance_km'] * 1000);
            $row['image_full_url'] = $this->_full_image_url($row['image_url']);
        }
        unset($row);

        $this->_json(true, 'Lay danh sach thanh cong.', $rows);
    }

    /**
     * Dang ban san pham moi kem anh (ho tro JSON image_base64 hoac multipart/form-data).
     * POST /api/item_create
     * Params: user_id, title, price, lat, lng, [note], [hours_valid], [image (file)] | [image_base64, image_ext]
     */
    public function item_create()
    {
        $input   = $this->_input();
        $user_id = isset($input['user_id']) ? (int)$input['user_id'] : 0;
        $title   = isset($input['title']) ? trim((string)$input['title']) : '';
        $price   = isset($input['price']) ? (int)$input['price'] : 0;
        $note    = isset($input['note']) ? trim((string)$input['note']) : '';
        $lat     = isset($input['lat']) ? $input['lat'] : null;
        $lng     = isset($input['lng']) ? $input['lng'] : null;
        $hours   = isset($input['hours_valid']) ? (int)$input['hours_valid'] : 4;

        if ($user_id <= 0 || $title === '' || $lat === null || $lat === '' || $lng === null || $lng === '') {
            $this->_json(false, 'Thieu thong tin bat buoc (user_id, title, lat, lng).', null, 400);
        }

        if ($hours < 1 || $hours > 24) {
            $hours = 4;
        }

        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_res = $this->_save_uploaded_image($_FILES['image']);
            if (!$upload_res['status']) {
                $this->_json(false, $upload_res['message'], null, 400);
            }
            $image_path = $upload_res['path'];
        } elseif (!empty($input['image_base64'])) {
            $ext = isset($input['image_ext']) ? (string)$input['image_ext'] : 'jpg';
            $upload_res = $this->_save_base64_image((string)$input['image_base64'], $ext);
            if (!$upload_res['status']) {
                $this->_json(false, $upload_res['message'], null, 400);
            }
            $image_path = $upload_res['path'];
        }

        $now = date('Y-m-d H:i:s');
        $expires_at = date('Y-m-d H:i:s', strtotime("+{$hours} hours"));

        $insert = array(
            'user_id'    => $user_id,
            'title'      => $title,
            'price'      => max(0, $price),
            'image_url'  => $image_path,
            'note'       => $note,
            'lat'        => (float)$lat,
            'lng'        => (float)$lng,
            'status'     => 'available',
            'expires_at' => $expires_at,
            'created_at' => $now,
        );

        $this->db->insert('items', $insert);
        $item_id = $this->db->insert_id();
        $item = $this->db->get_where('items', array('id' => $item_id))->row_array();
        if ($item) {
            $item['image_full_url'] = $this->_full_image_url($item['image_url']);
        }

        $this->_json(true, 'Dang ban thanh cong.', $item);
    }

    /**
     * Danh sach san pham cua nguoi ban (con han hoac dang holding).
     * GET /api/my_items?user_id=...
     */
    public function my_items()
    {
        $user_id = (int)$this->input->get('user_id');
        if ($user_id <= 0) {
            $this->_json(false, 'Thieu user_id.', null, 400);
        }

        $t_items = $this->db->dbprefix('items');
        $t_deals = $this->db->dbprefix('deals');
        $t_users = $this->db->dbprefix('users');

        $sql = "
            SELECT
                i.*,
                d.id AS deal_id,
                d.buyer_id,
                d.status AS deal_status,
                b.name AS buyer_name,
                b.phone AS buyer_phone
            FROM {$t_items} i
            LEFT JOIN {$t_deals} d ON d.item_id = i.id AND d.status = 'pending'
            LEFT JOIN {$t_users} b ON b.id = d.buyer_id
            WHERE i.user_id = ?
              AND (i.status = 'holding' OR i.expires_at > NOW())
            ORDER BY i.created_at DESC
        ";

        $rows = $this->db->query($sql, array($user_id))->result_array();
        foreach ($rows as &$row) {
            $row['image_full_url'] = $this->_full_image_url($row['image_url']);
        }
        unset($row);

        $this->_json(true, 'Lay danh sach thanh cong.', $rows);
    }

    /**
     * Danh sach giao dich dang cho giao (ca vai tro nguoi mua va nguoi ban).
     * GET /api/my_deals?user_id=...
     */
    public function my_deals()
    {
        $user_id = (int)$this->input->get('user_id');
        if ($user_id <= 0) {
            $this->_json(false, 'Thieu user_id.', null, 400);
        }

        $t_deals = $this->db->dbprefix('deals');
        $t_items = $this->db->dbprefix('items');
        $t_users = $this->db->dbprefix('users');

        $sql = "
            SELECT
                d.id AS deal_id,
                d.item_id,
                d.buyer_id,
                d.seller_id,
                d.status AS deal_status,
                d.created_at AS deal_created_at,
                i.title,
                i.price,
                i.image_url,
                i.note,
                i.lat,
                i.lng,
                b.name AS buyer_name,
                b.phone AS buyer_phone,
                s.name AS seller_name,
                s.phone AS seller_phone
            FROM {$t_deals} d
            INNER JOIN {$t_items} i ON i.id = d.item_id
            INNER JOIN {$t_users} b ON b.id = d.buyer_id
            INNER JOIN {$t_users} s ON s.id = d.seller_id
            WHERE d.status = 'pending'
              AND (d.buyer_id = ? OR d.seller_id = ?)
            ORDER BY d.created_at DESC
        ";

        $rows = $this->db->query($sql, array($user_id, $user_id))->result_array();
        foreach ($rows as &$row) {
            $row['role'] = ((int)$row['seller_id'] === $user_id) ? 'seller' : 'buyer';
            $row['image_full_url'] = $this->_full_image_url($row['image_url']);
        }
        unset($row);

        $this->_json(true, 'Lay danh sach giao dich thanh cong.', $rows);
    }

    /**
     * Nguoi mua bam "Chot lay ngay".
     * POST /api/deal_start
     * Params: item_id, buyer_id
     */
    public function deal_start()
    {
        $input    = $this->_input();
        $item_id  = isset($input['item_id']) ? (int)$input['item_id'] : 0;
        $buyer_id = isset($input['buyer_id']) ? (int)$input['buyer_id'] : 0;

        if ($item_id <= 0 || $buyer_id <= 0) {
            $this->_json(false, 'Thieu item_id hoac buyer_id.', null, 400);
        }

        $item = $this->db->get_where('items', array('id' => $item_id))->row_array();
        if (!$item) {
            $this->_json(false, 'San pham khong ton tai hoac da bi xoa.', null, 404);
        }

        if ((int)$item['user_id'] === $buyer_id) {
            $this->_json(false, 'Khong the tu chot san pham cua chinh minh.', null, 400);
        }

        // Cap nhat nguyen tu de tranh 2 nguoi chot trung cung luc
        $t_items = $this->db->dbprefix('items');
        $this->db->query(
            "UPDATE {$t_items} SET status = 'holding' WHERE id = ? AND status = 'available' AND expires_at > NOW()",
            array($item_id)
        );

        if ($this->db->affected_rows() !== 1) {
            $this->_json(false, 'San pham da co nguoi khac chot hoac da het han.', null, 409);
        }

        $deal_insert = array(
            'item_id'    => $item_id,
            'buyer_id'   => $buyer_id,
            'seller_id'  => (int)$item['user_id'],
            'status'     => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
        );
        $this->db->insert('deals', $deal_insert);
        $deal_id = $this->db->insert_id();

        $this->_json(true, 'Chot lay ngay thanh cong.', array(
            'deal_id'   => $deal_id,
            'item_id'   => $item_id,
            'buyer_id'  => $buyer_id,
            'seller_id' => (int)$item['user_id'],
        ));
    }

    /**
     * Huy giao dich truoc khi giao -> tra san pham ve trang thai available.
     * POST /api/deal_cancel
     * Params: deal_id, user_id
     */
    public function deal_cancel()
    {
        $input   = $this->_input();
        $deal_id = isset($input['deal_id']) ? (int)$input['deal_id'] : 0;
        $user_id = isset($input['user_id']) ? (int)$input['user_id'] : 0;

        if ($deal_id <= 0 || $user_id <= 0) {
            $this->_json(false, 'Thieu deal_id hoac user_id.', null, 400);
        }

        $deal = $this->db->get_where('deals', array('id' => $deal_id))->row_array();
        if (!$deal) {
            $this->_json(false, 'Giao dich khong ton tai.', null, 404);
        }

        if ((int)$deal['buyer_id'] !== $user_id && (int)$deal['seller_id'] !== $user_id) {
            $this->_json(false, 'Ban khong co quyen huy giao dich nay.', null, 403);
        }

        $this->db->trans_start();
        $this->db->delete('deals', array('id' => $deal_id));
        $this->db->where('id', $deal['item_id'])->update('items', array('status' => 'available'));
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            $this->_json(false, 'Khong the huy giao dich, vui long thu lai.', null, 500);
        }

        $this->_json(true, 'Da huy giao dich.');
    }

    /**
     * Hoan tat giao tay -> Xoa cung deals, items va xoa file anh tren server.
     * POST /api/deal_complete
     * Params: deal_id, user_id
     */
    public function deal_complete()
    {
        $input   = $this->_input();
        $deal_id = isset($input['deal_id']) ? (int)$input['deal_id'] : 0;
        $user_id = isset($input['user_id']) ? (int)$input['user_id'] : 0;

        if ($deal_id <= 0 || $user_id <= 0) {
            $this->_json(false, 'Thieu deal_id hoac user_id.', null, 400);
        }

        $deal = $this->db->get_where('deals', array('id' => $deal_id))->row_array();
        if (!$deal) {
            $this->_json(false, 'Giao dich khong ton tai.', null, 404);
        }

        if ((int)$deal['seller_id'] !== $user_id) {
            $this->_json(false, 'Chi nguoi ban moi co quyen xac nhan da giao xong.', null, 403);
        }

        $item = $this->db->get_where('items', array('id' => $deal['item_id']))->row_array();

        $this->db->trans_start();
        $this->db->delete('deals', array('id' => $deal_id));
        $this->db->delete('items', array('id' => $deal['item_id']));
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            $this->_json(false, 'Loi he thong khi hoan tat giao dich.', null, 500);
        }

        if ($item && !empty($item['image_url'])) {
            $this->_delete_image_file($item['image_url']);
        }

        $this->_json(true, 'Da giao xong va xoa du lieu giao dich.');
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private function _json($status, $message, $data = null, $http_code = 200)
    {
        http_response_code($http_code);
        echo json_encode(array(
            'status'  => (bool)$status,
            'message' => $message,
            'data'    => $data,
        ), JSON_UNESCAPED_UNICODE);
        exit();
    }

    private function _input()
    {
        $raw = file_get_contents('php://input');
        if ($raw !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $_POST;
    }

    private function _save_uploaded_image($file)
    {
        $allowed_ext = array('jpg', 'jpeg', 'png', 'webp');
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext, true)) {
            return array('status' => false, 'message' => 'Chi ho tro anh jpg, jpeg, png, webp.');
        }

        $rel_dir = 'upload/items/';
        $abs_dir = FCPATH . $rel_dir;
        if (!is_dir($abs_dir)) {
            mkdir($abs_dir, 0755, true);
        }

        $filename = 'item_' . date('Ymd_His') . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $abs_path = $abs_dir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $abs_path)) {
            return array('status' => false, 'message' => 'Khong the luu file anh len server.');
        }

        return array('status' => true, 'path' => $rel_dir . $filename);
    }

    private function _save_base64_image($base64, $ext = 'jpg')
    {
        $allowed_ext = array('jpg', 'jpeg', 'png', 'webp');
        $ext = strtolower(trim($ext));
        if (!in_array($ext, $allowed_ext, true)) {
            $ext = 'jpg';
        }

        if (strpos($base64, 'base64,') !== false) {
            $parts = explode('base64,', $base64, 2);
            $base64 = $parts[1];
        }

        $binary = base64_decode($base64, true);
        if ($binary === false || strlen($binary) === 0) {
            return array('status' => false, 'message' => 'Du lieu anh base64 khong hop le.');
        }

        $rel_dir = 'upload/items/';
        $abs_dir = FCPATH . $rel_dir;
        if (!is_dir($abs_dir)) {
            mkdir($abs_dir, 0755, true);
        }

        $filename = 'item_' . date('Ymd_His') . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $abs_path = $abs_dir . $filename;

        if (@file_put_contents($abs_path, $binary) === false) {
            return array('status' => false, 'message' => 'Khong the ghi file anh len server.');
        }

        return array('status' => true, 'path' => $rel_dir . $filename);
    }

    private function _full_image_url($image_path)
    {
        if (empty($image_path)) {
            return '';
        }
        if (strpos($image_path, 'http://') === 0 || strpos($image_path, 'https://') === 0) {
            return $image_path;
        }
        return rtrim(base_url(), '/') . '/' . ltrim($image_path, '/');
    }

    private function _delete_image_file($image_path)
    {
        $clean = ltrim($image_path, '/');
        if (strpos($clean, 'upload/') !== 0) {
            return;
        }
        $abs_path = FCPATH . $clean;
        if (is_file($abs_path)) {
            @unlink($abs_path);
        }
    }
}
