<?php
include 'components/connect.php';
include 'components/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ✅ إجبار HTTPS فقط في الإنتاج (يتعطّل تلقائياً على localhost/127.0.0.1) */
$host = $_SERVER['HTTP_HOST'] ?? '';
if (
    (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on')
    && !in_array($host, ['localhost', '127.0.0.1'])
) {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
    exit();
}

/* ✅ تحقق من تسجيل الدخول */
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
$user_id = $_SESSION['user_id'];

/* ========= (1) رقم واتساب المتجر ========= */
$whatsNumber = '967738637775'; // ← اكتب رقمك الدولي بدون + أو أصفار بادئة

/* ========= (2) بناء رسالة الطلب ========= */
$grand_total = 0;
$lines = [];
$lines[] = "🛒 طلب جديد من الموقع:";
$lines[] = "------------------------------";

/* اجلب عناصر السلة لحساب الإجمالي وبناء الرسالة */
$select_cart = $conn->prepare("SELECT * FROM `cart` WHERE user_id = ?");
$select_cart->execute([$user_id]);
$total_products = $select_cart->rowCount();

if ($total_products > 0) {
    while ($row = $select_cart->fetch(PDO::FETCH_ASSOC)) {
        $name  = $row['name'];
        $qty   = (int)$row['quantity'];
        $price = (float)$row['price'];
        $sub   = $qty * $price;
        $grand_total += $sub;
        $lines[] = "• {$name} × {$qty} = " . number_format($sub, 2) . " $";
    }
} else {
    $lines[] = "سلة التسوق فارغة.";
}

$lines[] = "------------------------------";
$lines[] = "💰 الإجمالي: " . number_format($grand_total, 2) . " $";
$lines[] = "------------------------------";

/* ✅ جلب بيانات المستخدم للرسالة ولحقل الإدخال */
$fetch_profile_stmt = $conn->prepare("SELECT name, number, email, address FROM `users` WHERE id = ? LIMIT 1");
$fetch_profile_stmt->execute([$user_id]);
$fetch_profile = $fetch_profile_stmt->fetch(PDO::FETCH_ASSOC) ?: [];

if (!empty($fetch_profile['name']))    $lines[] = "👤 الاسم: "   . $fetch_profile['name'];
if (!empty($fetch_profile['number']))  $lines[] = "📞 الهاتف: "  . $fetch_profile['number'];
if (!empty($fetch_profile['address'])) $lines[] = "📍 العنوان: " . $fetch_profile['address'];

/* ✅ إنشاء رابط واتساب */
$message = implode("\n", $lines);
$waLink  = "https://wa.me/{$whatsNumber}?text=" . rawurlencode($message);

/* ============== حفظ الطلب + فتح واتساب ============== */
/* عند ضغط زر الإرسال عبر واتساب: نسجّل الطلب (status=pending) ثم نحذف السلة ثم نوجّه لواتساب */
if (isset($_POST['place_order_whatsapp'])) {
    // (اختياري) حماية CSRF
    // if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) { die('CSRF token validation failed'); }

    if ($total_products == 0) { header('Location: cart.php'); exit; }

    $name    = $fetch_profile['name']    ?? '';
    $number  = $fetch_profile['number']  ?? '';
    $email   = $fetch_profile['email']   ?? '';
    $address = $fetch_profile['address'] ?? '';
    $method  = 'whatsapp';

    // ملاحظة: تأكد أن جدول orders يحتوي الحقول المذكورة (status, created_at)
   $stmt = $conn->prepare("
    INSERT INTO orders
    (user_id, name, number, email, method, address, total_products, total_price, placed_on, payment_status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'pending')
");
$stmt->execute([
    $user_id, $name, $number, $email, $method, $address, $total_products, $grand_total
]);

    
    // حذف عناصر السلة بعد الحفظ
    $conn->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$user_id]);

    // تحويل المستخدم إلى واتساب بالرابط الجاهز
    header("Location: $waLink");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <?php include 'components/header_meta.php'; ?>
    <link rel="stylesheet" href="css/new_style.css">
    <title>إتمام الطلب عبر واتساب</title>
</head>
<body>

<?php include 'components/user_header.php'; ?>

<div class="heading">
    <h3>إتمام الطلب عبر واتساب</h3>
    <p><a href="index.php">الصفحة الرئيسية</a> <span> / واتساب</span></p>
</div>

<section class="checkout">
    <h1 class="title">ملخص الطلب</h1>

    <div class="checkout_gap">
        <div class="cart-items">
            <h3>عناصر السلة</h3>
            <?php
            // إعادة تنفيذ الاستعلام لعرض العناصر في الواجهة
            $select_cart->execute([$user_id]);
            if ($total_products > 0) {
                while ($item = $select_cart->fetch(PDO::FETCH_ASSOC)) {
                    echo '<p><span class="name">'
                       . htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8')
                       . '</span><span class="price">$'
                       . htmlspecialchars($item['price'], ENT_QUOTES, 'UTF-8')
                       . ' × ' . (int)$item['quantity']
                       . '</span></p>';
                }
            } else {
                echo '<p class="empty">سلة التسوق فارغة</p>';
            }
            ?>
            <p class="grand-total">
                <span class="name">المجموع الإجمالي:</span>
                <span class="price">$<?= number_format($grand_total, 2); ?></span>
            </p>
            <a href="cart.php" class="btn">عرض السلة</a>
        </div>

        <div class="user-info">
            <h3>معلوماتك</h3>
            <p><i class="fas fa-user"></i>
                <span><?= htmlspecialchars($fetch_profile['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
            </p>
            <p><i class="fas fa-phone"></i>
                <span><?= htmlspecialchars($fetch_profile['number'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
            </p>
            <p><i class="fas fa-envelope"></i>
                <span><?= htmlspecialchars($fetch_profile['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
            </p>

            <h3>عنوان التسليم</h3>
            <p><i class="fas fa-map-marker-alt"></i>
                <span><?= htmlspecialchars($fetch_profile['address'] ?? 'يرجى إدخال عنوانك', ENT_QUOTES, 'UTF-8'); ?></span>
            </p>
            <a href="update_profile.php" class="btn">تعديل المعلومات</a>
            <a href="update_address.php" class="btn">تحديث العنوان</a>

            <!-- زر الإرسال عبر واتساب: POST ليُنفّذ حفظ الطلب ثم التحويل -->
            <form action="" method="post" style="width:100%; margin-top:12px;">
                <!-- (اختياري) CSRF -->
                <!-- <?php // echo CSRF::getTokenField(); ?> -->
                <button type="submit" name="place_order_whatsapp"
                        class="btn"
                        style="width:100%; background:#25D366; color:#fff; pointer-events:<?= $total_products > 0 ? 'auto' : 'none'; ?>; opacity:<?= $total_products > 0 ? '1' : '.6'; ?>;">
                    <i class="fab fa-whatsapp"></i> <?= $total_products > 0 ? 'إرسال الطلب عبر واتساب' : 'سلة التسوق فارغة'; ?>
                </button>
            </form>
        </div>
    </div>
</section>

<?php include 'components/footer.php'; ?>
</body>
</html>
