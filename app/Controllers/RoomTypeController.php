<?php
declare(strict_types=1);

final class RoomTypeController extends Controller
{
    private Hotel $hotelModel;
    private RoomType $roomTypeModel;

    public function __construct()
    {
        $this->hotelModel = new Hotel();
        $this->roomTypeModel = new RoomType();
    }

    public function index(): void
    {
        Auth::requireAdmin();
        $q = trim((string)$this->requestValue('q', ''));
        $status = trim((string)$this->requestValue('status', ''));

        $hotel = $this->hotelModel->getDefault();
        $roomTypes = $this->roomTypeModel->all($q, '', $status);

        $this->view('admin/room-types/index', [
            'title' => 'Quản lý hạng phòng',
            'activeMenu' => 'room-types',
            'roomTypes' => $roomTypes,
            'hotel' => $hotel,
            'q' => $q,
            'status' => $status,
        ]);
    }

    public function create(): void
    {
        Auth::requireAdmin();
        $hotel = $this->hotelModel->getDefault();

        $this->view('admin/room-types/form', [
            'title' => 'Thêm hạng phòng mới',
            'activeMenu' => 'room-types',
            'roomType' => null,
            'availableRoomCount' => 1,
            'allAmenities' => $this->roomTypeModel->allAmenities(),
            'selectedAmenityIds' => [],
            'galleryImages' => [],
            'hotel' => $hotel,
            'formAction' => BASE_URL . '/admin/room-types/store',
        ]);
    }

    public function edit(): void
    {
        Auth::requireAdmin();
        $id = max(0, (int)($_GET['id'] ?? 0));
        $roomType = $this->roomTypeModel->find($id);

        if (!$roomType) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy hạng phòng']);
            return;
        }

        $hotel = $this->hotelModel->find((int)$roomType['hotel_id']) ?: $this->hotelModel->getDefault();

        $this->view('admin/room-types/form', [
            'title' => 'Cập nhật hạng phòng',
            'activeMenu' => 'room-types',
            'roomType' => $roomType,
            'availableRoomCount' => $this->roomTypeModel->getAvailableRoomCount($id),
            'allAmenities' => $this->roomTypeModel->allAmenities(),
            'selectedAmenityIds' => $this->roomTypeModel->getAmenityIds($id),
            'galleryImages' => $this->roomTypeModel->getGalleryImages($id),
            'hotel' => $hotel,
            'formAction' => BASE_URL . '/admin/room-types/update',
        ]);
    }

    public function store(): void
    {
        $this->persist(null);
    }

    public function update(): void
    {
        $this->persist(max(0, (int)($_POST['id'] ?? 0)));
    }

    private function persist(?int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/room-types');
        }

        $hotel = $this->hotelModel->getDefault();
        $hotelId = (int)($_POST['hotel_id'] ?? 0);
        if ($hotelId <= 0 && $hotel) {
            $hotelId = (int)$hotel['id'];
        }

        $thumbnail = trim((string)($_POST['thumbnail'] ?? ''));

        // Handle file upload if provided
        if (!empty($_FILES['thumbnail_file']['name']) && $_FILES['thumbnail_file']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['thumbnail_file']['tmp_name'];
            $origName = $_FILES['thumbnail_file']['name'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (in_array($ext, $allowed, true)) {
                $targetDir = BASE_PATH . '/public/assets/images/rooms';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                $safeName = 'room_' . ($id ?: time()) . '_' . uniqid() . '.' . $ext;
                $targetFile = $targetDir . '/' . $safeName;
                if (move_uploaded_file($tmpName, $targetFile)) {
                    $thumbnail = 'assets/images/rooms/' . $safeName;
                }
            }
        }

        $data = [
            'hotel_id' => $hotelId > 0 ? $hotelId : 1,
            'name' => trim((string)($_POST['name'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'area' => trim((string)($_POST['area'] ?? '')) === '' ? null : (float)$_POST['area'],
            'max_guests' => (int)($_POST['max_guests'] ?? 2),
            'bed_type' => trim((string)($_POST['bed_type'] ?? '')),
            'base_price' => (float)($_POST['base_price'] ?? 0),
            'weekend_surcharge_percent' => (float)($_POST['weekend_surcharge_percent'] ?? 20),
            'thumbnail' => $thumbnail,
            'status' => in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active',
            'allow_prebooking' => isset($_POST['allow_prebooking']) ? 1 : 0,
        ];

        if ($data['name'] === '' || $data['base_price'] <= 0
            || $data['max_guests'] < 1 || $data['max_guests'] > 20
            || ($data['area'] !== null && $data['area'] <= 0)) {
            $_SESSION['flash_error'] = 'Vui lòng nhập tên hạng phòng, diện tích, sức chứa và giá niêm yết hợp lệ.';
            $this->redirect($id ? '/admin/room-types/edit?id=' . $id : '/admin/room-types/create');
        }

        try {
            $savedId = $this->roomTypeModel->save($data, $id);

            if (isset($_POST['available_rooms']) && $_POST['available_rooms'] !== '') {
                $targetAvailable = (int)$_POST['available_rooms'];
                $this->roomTypeModel->adjustAvailableRooms($savedId, $targetAvailable);
            }

            // Sync amenities
            $amenityIds = is_array($_POST['amenity_ids'] ?? null) ? $_POST['amenity_ids'] : [];
            $this->roomTypeModel->syncAmenities($savedId, $amenityIds);

            // Sync with room_images table (thumbnail)
            if ($thumbnail !== '') {
                $db = Database::connection();
                $checkImg = $db->prepare("SELECT id FROM room_images WHERE room_type_id = :type_id AND is_thumbnail = 1 LIMIT 1");
                $checkImg->execute(['type_id' => $savedId]);
                $thumbImgId = $checkImg->fetchColumn();
                if ($thumbImgId) {
                    $updImg = $db->prepare("UPDATE room_images SET image_url = :url WHERE id = :id");
                    $updImg->execute(['url' => $thumbnail, 'id' => $thumbImgId]);
                } else {
                    $insImg = $db->prepare("INSERT INTO room_images (room_type_id, image_url, is_thumbnail) VALUES (:type_id, :url, 1)");
                    $insImg->execute(['type_id' => $savedId, 'url' => $thumbnail]);
                }
            }

            // Delete selected gallery images
            if (!empty($_POST['delete_image_ids']) && is_array($_POST['delete_image_ids'])) {
                $this->roomTypeModel->deleteGalleryImages($savedId, $_POST['delete_image_ids']);
            }

            // Upload multiple gallery images
            if (!empty($_FILES['gallery_files']['name']) && is_array($_FILES['gallery_files']['name'])) {
                $targetDir = BASE_PATH . '/public/assets/images/rooms';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                foreach ($_FILES['gallery_files']['name'] as $idx => $origName) {
                    if ($origName === '' || ($_FILES['gallery_files']['error'][$idx] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        continue;
                    }
                    $ext = strtolower(pathinfo((string)$origName, PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowed, true)) {
                        continue;
                    }
                    $tmpName = $_FILES['gallery_files']['tmp_name'][$idx];
                    $safeName = 'room_' . $savedId . '_gal_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($tmpName, $targetDir . '/' . $safeName)) {
                        $this->roomTypeModel->addGalleryImage($savedId, 'assets/images/rooms/' . $safeName);
                    }
                }
            }

            // Add gallery image URLs (one per line)
            $galleryUrlsRaw = trim((string)($_POST['gallery_urls'] ?? ''));
            if ($galleryUrlsRaw !== '') {
                $lines = preg_split('/\r\n|\r|\n/', $galleryUrlsRaw) ?: [];
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line !== '') {
                        $this->roomTypeModel->addGalleryImage($savedId, $line);
                    }
                }
            }

            $_SESSION['flash_success'] = $id ? 'Đã cập nhật hạng phòng thành công.' : 'Đã thêm hạng phòng mới thành công.';
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $_SESSION['flash_error'] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Không thể lưu hạng phòng. Vui lòng kiểm tra dữ liệu.';
        }
        $this->redirect('/admin/room-types');
    }

    public function adjustAvailability(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/room-types');
        }

        $bulk = $_POST['available_rooms'] ?? null;
        if (is_array($bulk)) {
            $updated = 0;
            $errors = [];
            foreach ($bulk as $rtIdRaw => $valRaw) {
                $rtId = (int)$rtIdRaw;
                if ($rtId <= 0 || $valRaw === '') {
                    continue;
                }
                $targetAvailable = (int)$valRaw;
                $currentAvailable = $this->roomTypeModel->getAvailableRoomCount($rtId);
                if ($targetAvailable === $currentAvailable) {
                    continue;
                }
                try {
                    $this->roomTypeModel->adjustAvailableRooms($rtId, $targetAvailable);
                    $updated++;
                } catch (Throwable $e) {
                    $errors[] = $e instanceof RuntimeException
                        ? $e->getMessage()
                        : 'Không thể cập nhật hạng phòng #' . $rtId . '.';
                }
            }

            if ($errors) {
                $_SESSION['flash_error'] = implode(' ', $errors);
            }
            if ($updated > 0) {
                $_SESSION['flash_success'] = 'Đã đồng bộ lưu số phòng trống cho ' . $updated . ' hạng phòng.';
            } elseif (!$errors) {
                $_SESSION['flash_success'] = 'Số lượng phòng trống không có thay đổi.';
            }
            $this->redirect('/admin/room-types');
        }

        $id = max(0, (int)($_POST['id'] ?? 0));
        $targetAvailable = (int)($_POST['available_rooms'] ?? -1);

        try {
            $res = $this->roomTypeModel->adjustAvailableRooms($id, $targetAvailable);
            $parts = [];
            if ($res['added'] > 0) {
                $parts[] = 'thêm mới ' . $res['added'] . ' phòng';
            }
            if ($res['reactivated'] > 0) {
                $parts[] = 'mở lại ' . $res['reactivated'] . ' phòng';
            }
            if ($res['paused'] > 0) {
                $parts[] = 'tạm khóa ' . $res['paused'] . ' phòng';
            }
            $detail = $parts ? ' (' . implode(', ', $parts) . ')' : '';
            $_SESSION['flash_success'] = 'Đã cập nhật số phòng trống thành ' . $res['available'] . ' phòng' . $detail . '.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Không thể điều chỉnh số lượng phòng trống.';
            if (!$e instanceof RuntimeException) {
                error_log($e->getMessage());
            }
        }

        $this->redirect('/admin/room-types');
    }

    public function toggle(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/room-types');
        }

        $this->roomTypeModel->toggleStatus(max(0, (int)($_POST['id'] ?? 0)));
        $_SESSION['flash_success'] = 'Đã cập nhật trạng thái hạng phòng.';
        $this->redirect('/admin/room-types');
    }

    public function togglePrebooking(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/room-types');
        }

        $this->roomTypeModel->togglePrebooking(max(0, (int)($_POST['id'] ?? 0)));
        $_SESSION['flash_success'] = 'Đã cập nhật chế độ đặt phòng trước khi hết phòng.';
        $this->redirect('/admin/room-types');
    }
}
