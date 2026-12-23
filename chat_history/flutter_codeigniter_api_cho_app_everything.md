# Tổng hợp hướng dẫn xây dựng App Android "Everything" (Flutter + CodeIgniter API)

Tài liệu này ghi lại toàn bộ nội dung trao đổi về lộ trình chuyển từ Web (PHP/CodeIgniter) sang làm App Android/iOS bằng Flutter, cách cài đặt môi trường trên Windows và thiết kế kiến trúc Backend API cho app **everything**.

---

## 1. Lợi thế khi chuyển từ Web (CodeIgniter) sang Flutter

Hoàn toàn làm được và khá dễ tiếp cận nếu đã quen tư duy lập trình Web (PHP/CodeIgniter, JS, HTML/CSS). Bạn có sẵn lợi thế lớn là biết làm **backend**, vì app Android thực chất chỉ là giao diện (frontend) gọi API.

### Điểm dễ tiếp cận
* **Tận dụng nguyên vẹn backend CodeIgniter:** Không cần học backend mới. Chỉ cần viết Controller trả về `JSON` (RESTful API) thay vì `load->view()`, sau đó dùng Flutter gọi tới các endpoint đó (giống `fetch` hoặc `$.ajax`).
* **Tư duy bố cục (Layout) giống CSS Flexbox:** Mọi thứ trong Flutter đều là *Widget* lồng nhau (`Row`, `Column`, `Container`, `Padding` tương đương `display: flex`, `flex-direction`, `padding`, `margin`...).
* **Ngôn ngữ Dart thân thiện:** Cú pháp giống sự pha trộn giữa JavaScript và Java/PHP OOP (`class`, `async/await`, `if/else`, `for/foreach`).
* **Hot Reload cực nhanh:** Sửa code và lưu là trên điện thoại/máy ảo cập nhật ngay lập tức.

### Điểm cần làm quen
* **Không tách rời HTML/CSS:** Cả giao diện lẫn logic đều viết bằng Dart lồng vào nhau (*widget tree*).
* **Quản lý trạng thái (State Management):** Mới học chỉ cần dùng `setState` có sẵn; sau này app lớn mới cần `Provider` hoặc `Riverpod`.
* **Build & Cài đặt:** Nặng hơn XAMPP và đôi khi gặp lỗi vặt về Gradle/Android SDK.

### Lộ trình nhanh (3 tuần)
1. **Tuần 1:** Cài Flutter SDK, chạy thử trên Chrome hoặc điện thoại thật. Làm quen các widget cơ bản: `Scaffold`, `AppBar`, `Column`, `Row`, `Text`, `Image`, `ElevatedButton`, `TextField`, `ListView`.
2. **Tuần 2:** Dùng package `http` (hoặc `dio`) gọi API JSON từ CodeIgniter, đổ dữ liệu lên `ListView.builder` và làm đăng nhập (lưu token bằng `shared_preferences`).
3. **Tuần 3:** Build file `.apk` cài thẳng lên điện thoại Android.

---

## 2. Khả năng build cho iOS trên máy Windows

* **Flutter build được cả Android và iOS** (cũng như Web, Windows, macOS, Linux) từ cùng 1 bộ code.
* **Trên máy Windows:**
  * Build **Android** (`.apk`, `.aab`) trực tiếp bình thường.
  * Build **iOS** (`.ipa`) bắt buộc phải dùng **Xcode** (chỉ có trên macOS).
* **Giải pháp khi dùng Windows muốn xuất iOS:**
  1. Lúc code và test cứ làm trên Windows (90–95% logic/giao diện giống hệt iOS).
  2. Lúc cần xuất file `.ipa` đưa lên App Store thì dùng dịch vụ build trên mây (Cloud CI/CD như **Codemagic**, **GitHub Actions** với máy macOS ảo, hoặc thuê Mac cloud như MacinCloud).
  3. Phí tài khoản Developer: Google Play (25 USD một lần), Apple App Store (99 USD/năm).

---

## 3. Hướng dẫn cài đặt Flutter trên Windows

### Bước 1: Tải công cụ
* Ổ cứng trống khoảng **15–20 GB**.
* **Flutter SDK (Windows):** Tải từ `docs.flutter.dev/get-started/install/windows` → chọn **Download and install manually** (`Download SDK and install`).
* **Android Studio:** Tải từ `developer.android.com/studio` (bản **Android Studio Rabbit 3**).

### Bước 2: Giải nén & Thêm PATH
1. Giải nén Flutter vào thư mục không dấu, không khoảng cách: `C:\src\flutter`.
2. Nhấn phím **Windows** → gõ `env` → **Edit the system environment variables** → **Environment Variables...**.
3. Ở **User variables**, chọn `Path` → **Edit...** → **New** → thêm `C:\src\flutter\bin` → **OK**.

### Bước 3: Cài Android Studio & Android SDK
1. Chạy file cài đặt Android Studio, chọn **Standard** và bấm *Next* mặc định (Setup Wizard tự tải Android SDK).
2. Mở Android Studio → **More Actions** → **SDK Manager** → tab **SDK Tools** → tick chọn **Android SDK Command-line Tools (latest)** → **Apply / OK**.

### Bước 4: Kiểm tra với `flutter doctor`
Mở CMD/Git Bash mới và chạy:
```bash
flutter doctor
```
* Nếu thiếu Android licenses, chạy:
  ```bash
  flutter doctor --android-licenses
  ```
  rồi bấm `y` + `Enter` liên tục.
* Kết quả thực tế đã cài thành công trên máy:
  * `[✓] Flutter (Channel stable, 3.50.3)`
  * `[✓] Android toolchain (Android SDK version 36.0.0)`
  * `[✓] Chrome - develop for the web`
  * `[✓] Connected device (3 available)`
  * `[✓] Network resources`
  * `[X] Visual Studio - develop Windows apps` → **Bỏ qua** (chỉ dùng nếu build app `.exe` cho Windows).

### Bước 5: Kết nối điện thoại Android thật để test
1. Vào **Cài đặt** → **Giới thiệu về điện thoại** → chạm 7 lần vào **Số bản dựng / Phiên bản OS** để mở **Tùy chọn nhà phát triển**.
2. Bật **Gỡ lỗi USB (USB Debugging)**.
3. Cắm cáp nối với máy tính và chọn **Cho phép gỡ lỗi USB**.

---

## 4. Khởi tạo Project `everything`

* **Vị trí lưu:** Nên để ở **ổ D** (`D:\flutter_apps\everything`) để an toàn dữ liệu khi cài lại Windows và tránh làm đầy ổ C (một project Flutter build ra tốn 1–3 GB). Đặt tên không dấu tiếng Việt, không dấu cách.
* **Khởi tạo mã nguồn:** Mở **Git Bash here** tại thư mục `D:\flutter_apps\everything` (đang trống) rồi chạy:
  ```bash
  flutter create .
  ```
  *(Dấu chấm `.` ở cuối để tạo thẳng vào thư mục hiện tại, không tạo thêm thư mục con).*
* **Chạy thử app:**
  ```bash
  flutter run
  ```

### Lưu ý khi dùng Google Antigravity để code
* Mở Antigravity trỏ vào `D:\flutter_apps\everything`.
* Làm Backend API bên CodeIgniter trước hoặc song song rồi đưa endpoint + mẫu JSON cho AI ghép vào Flutter.
* Chia nhỏ từng màn hình/chức năng, không yêu cầu làm toàn bộ app trong 1 câu lệnh.

---

## 5. Kiến trúc Backend API (CodeIgniter) & Mô hình cốt lõi của App "Everything"

App **everything** chỉ chạy trên điện thoại (không có giao diện web), cần có CSDL đàng hoàng.

### Ý tưởng cốt lõi
* **Trong vòng 500m** + **không cần ship** + **mua đứt bán đoạn (hàng có sẵn liền tay)** + **xong là xóa giao dịch liền**.

### 5.1. Thiết kế CSDL tối giản (MySQL)
* **`users`**: `id`, `phone`, `name`, `lat`, `lng`, `created_at`
* **`items`**: `id`, `user_id`, `title`, `price`, `image_url`, `note`, `lat`, `lng`, `status` (`available` | `holding`), `expires_at` (tự hết hạn sau 2–6 tiếng nếu không ai mua), `created_at`
* **`deals`**: `id`, `item_id`, `buyer_id`, `seller_id`, `status` (`pending` | `done`), `created_at`

### 5.2. Công thức lọc bán kính 500m (Haversine trong MySQL)
```sql
SELECT id, title, price, image_url, lat, lng,
  (6371 * acos(
    cos(radians(?)) * cos(radians(lat)) *
    cos(radians(lng) - radians(?)) +
    sin(radians(?)) * sin(radians(lat))
  )) AS distance_km
FROM items
WHERE status = 'available' AND expires_at > NOW()
HAVING distance_km <= 0.5
ORDER BY distance_km ASC
```
*(Truyền tham số `$buyer_lat, $buyer_lng, $buyer_lat`).*

### 5.3. Luồng "Mua đứt bán đoạn – Xong là xóa liền"
1. **Đăng bán:** Chụp ảnh tại chỗ, nhập giá + ghi chú, app tự gửi GPS lên `POST /api/item_create`.
2. **Xem & Chốt ngay:** Người mua thấy danh sách trong 500m (hiện số mét). Bấm **"Chốt lấy ngay"** (`POST /api/deal_start`) → món chuyển sang `status = 'holding'`.
3. **Giao tay & Xóa cứng (Hard Delete):** Bấm **"Đã giao – Xong"** (`POST /api/deal_complete`):
   * `DELETE FROM deals WHERE id = ?`
   * `DELETE FROM items WHERE id = ?`
   * Xóa luôn file ảnh trên server bằng `unlink(...)`.

### 5.4. Khung Controller `Api.php` mẫu (CodeIgniter)
```php
<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Api extends CI_Controller {

    public function __construct() {
        parent::__construct();
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            exit();
        }
    }

    public function san_pham() {
        $data = array(
            array('id' => 1, 'name' => 'Sản phẩm A', 'price' => 150000),
            array('id' => 2, 'name' => 'Sản phẩm B', 'price' => 250000)
        );

        echo json_encode(array(
            'status' => true,
            'data' => $data
        ), JSON_UNESCAPED_UNICODE);
    }
}
```
* **Lưu ý gọi API ở `localhost`:**
  * Test trên Chrome: dùng `http://localhost/everything_api/api/...`
  * Test trên điện thoại thật (cùng Wi-Fi): dùng IP mạng LAN của máy tính, ví dụ `http://192.168.1.10/everything_api/api/...`

---

## 6. Lọc file khi copy từ source `base` sang `everything_api`

### Ở thư mục gốc `everything_api/`
* **Giữ lại:**
  * `application/`
  * `system/`
  * `upload/` (**Bắt buộc giữ**, chỉ xóa ảnh cũ bên trong — vì ảnh phải lưu trên server chung để người mua khác thấy được, không lưu trên máy điện thoại của người bán)
  * `index.php`, `.htaccess`, `php83_compat.php`
* **Xóa bỏ:**
  * `.git`, `admin`, `chat_history`, `css`, `fileman`, `flmngr`, `guide`, `images`, `js`, `rgn_editor`
  * `.editorconfig`, `.windsurfrules`, `AGENTS.md`, `composer.json`, `favicon.ico`, `robots.txt`

### Bên trong `application/`
Giữ nguyên cấu trúc thư mục (`cache`, `config`, `controllers`, `core`, `helpers`, `hooks`, `language`, `libraries`, `logs`, `models`, `third_party`, `views`, `.htaccess`), chỉ dọn ruột:
* `controllers/`: Xóa controller cũ, chỉ giữ/tạo `Api.php`.
* `models/`: Xóa model cũ không dùng.
* `views/`: Xóa view cũ, giữ `errors/` và `index.html`.
* `config/`: Sửa `$config['base_url']` trong `config.php` và tên database trong `database.php`.