<?php
// يحمّل اتصال DB + دالة رفع الصور
include '../components/connect.php';
include '../components/upload_image.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: admin_login.php'); exit; }

// (اختياري) تحقق CSRF
if (isset($_POST['csrf_token']) && function_exists('csrf_verify')) {
  if (!csrf_verify($_POST['csrf_token'])) { die('CSRF failed'); }
}

if (!isset($_POST['submit'])) { header('Location: add_meal.php'); exit; }

/* شرح المتغيرات:
 - $name: اسم الوجبة (نص قصير)
 - $desc: وصف الوجبة (نص طويل)
 - $price: السعر (float)
 - $imagePath: مسار الصورة بعد الرفع داخل مجلد uploaded_img
*/
$name  = trim(filter_var($_POST['name'], FILTER_SANITIZE_SPECIAL_CHARS));
$desc  = isset($_POST['description']) ? trim($_POST['description']) : '';
$price = isset($_POST['price']) ? (float) $_POST['price'] : 0;
$active = isset($_POST['is_active']) ? 1 : 0;

$imagePath = saveImage($_FILES['image']);   // قد ترجع null لو لم تُرفع صورة

try {
  $conn->beginTransaction();

  // تأكد عدم وجود اسم مكرر (يقفل الصفوف حتى تنتهي العملية)
  $chk = $conn->prepare("SELECT id FROM products WHERE name = ? FOR UPDATE");
  $chk->execute([$name]);
  if ($chk->rowCount() > 0) {
    $conn->rollBack();
    $_SESSION['message'] = 'اسم الوجبة موجود مسبقاً';
    header('Location: add_meal.php'); exit;
  }

  // ملاحظة: إن كان عمود الوصف عندك اسمه details بدلاً من description غيّر السطر التالي
  $sql = "INSERT INTO products (name, description, price, image, is_active, created_at)
          VALUES (?, ?, ?, ?, ?, NOW())";
  $ins = $conn->prepare($sql);
  $ins->execute([$name, $desc, $price, $imagePath, $active]);

  $conn->commit();
  $_SESSION['message'] = 'تم إضافة الوجبة بنجاح';
  header('Location: products.php');  // أو dashboard.php
  exit;

} catch (Exception $e) {
  $conn->rollBack();
  // تنظيف الصورة المرفوعة عند الفشل
  if ($imagePath && file_exists(dirname(__DIR__) . '/' . $imagePath)) {
    unlink(dirname(__DIR__) . '/' . $imagePath);
  }
  $_SESSION['message'] = 'حدث خطأ، حاول لاحقاً';
  header('Location: add_meal.php'); exit;
}
