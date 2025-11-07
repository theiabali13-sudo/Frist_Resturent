<?php
// ✅ معالجة رسائل التنبيهات بأمان
if (isset($message)) {
    // توحيد الاسم ليتناسب مع checkout.php (حيث استخدم $msg)
    $allMessages = is_array($message) ? $message : [$message];
} elseif (isset($msg)) {
    $allMessages = is_array($msg) ? $msg : [$msg];
} else {
    $allMessages = [];
}

// ✅ عرض كل رسالة داخل مربع منفصل
if (!empty($allMessages)) {
    foreach ($allMessages as $m) {
        echo '
        <div class="message">
            <span>' . htmlspecialchars(
                is_scalar($m) ? (string)$m : json_encode($m, JSON_UNESCAPED_UNICODE),
                ENT_QUOTES,
                'UTF-8'
            ) . '</span>
            <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
        </div>
        ';
    }
}
?>
   

<header class="header">
   <section class="flex">

      <h1><a href="index.php" class="logo">مطاعم مارب للاكلات الشعبية</a></h1>

      <nav class="navbar">
         <a href="index.php">الصفحة الرئيسية</a>
         <a href="about.php">عنا</a>
         <a href="menu.php">قائمة الطعام</a>
         <a href="orders.php">الطلبات</a>
         <a href="contact.php">اتصل بنا</a>
      </nav>

      <div class="icons">
         <?php
         // ✅ تأكد من أن $user_id معرف قبل استخدامه
         $uid = isset($user_id) ? $user_id : 0;
         $count_cart_items = $conn->prepare("SELECT * FROM `cart` WHERE user_id = ?");
         $count_cart_items->execute([$uid]);
         $total_cart_items = $count_cart_items->rowCount();
         ?>
         <a href="search.php"><i class="fas fa-search"></i></a>
         <a href="cart.php"><i class="fas fa-shopping-cart"></i><span>(<?= $total_cart_items; ?>)</span></a>
         <div id="user-btn" class="fas fa-user"></div>
         <div id="menu-btn" class="fas fa-bars"></div>
      </div>

      <div class="profile">
         <?php
         $select_profile = $conn->prepare("SELECT * FROM `users` WHERE id = ?");
         $select_profile->execute([$uid]);
         if ($select_profile->rowCount() > 0) {
            $fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);
         ?>
            <p class="name"><?= htmlspecialchars($fetch_profile['name'], ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="flex">
               <a href="profile.php" class="btn">الملف الشخصي</a>
               <a href="components/user_logout.php" onclick="return confirm('هل أنت متأكد من تسجيل الخروج؟');" class="delete-btn">تسجيل الخروج</a>
            </div>
         <?php
         } else {
         ?>
            <a href="register.php" class="btn">إنشاء حساب</a>
            <a href="login.php" class="btn">تسجيل الدخول</a>
            <a href="admin/admin_login.php" class="btn">تسجيل الدخول كمدير</a>
         <?php
         }
         ?>
      </div>

   </section>
</header>
