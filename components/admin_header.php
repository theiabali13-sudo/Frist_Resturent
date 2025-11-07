<?php
if (isset($message)) {
   if (is_array($message)) {
      foreach ($message as $msg) {
         echo '
         <div class="message">
            <span>' . htmlspecialchars($msg) . '</span>
            <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
         </div>
         ';
      }
   }
}
?>

<header class="header">

   <section class="flex">

      <a href="dashboard.php" class="logo"><span>لوحة التحكم</span></a>

      <nav class="navbar">
         <a href="dashboard.php">الرئيسية</a>
         <a href="products.php">الوجبات</a>
         <a href="placed_orders.php">الطلبات</a>
         <a href="admin_accounts.php">المدراء</a>
         <a href="users_accounts.php">المستخدمين</a>
         <a href="messages.php">الاشعارات</a>
         
      </nav>
      <a style="max-width: 20%" class="btn" href="../admin/add_meal_process.php">إضافة وجبة جديدة</a>

      <div class="icons">
         <div id="menu-btn" class="fas fa-bars"></div>
         <div id="user-btn" class="fas fa-user"></div>
      </div>

      <div class="profile">
         <?php
         $select_profile = $conn->prepare("SELECT * FROM `admin` WHERE id = ?");
         $select_profile->execute([$admin_id]);
         $fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);
         ?>
         <p><?= $fetch_profile['name']; ?></p>
         <a href="update_profile.php" class="btn">update profile</a>
         <div class="flex-btn">
         </div>
         <a href="../components/admin_logout.php" onclick="return confirm('هل أنت متأكد من تسجيل الخروج؟');" class="delete-btn">logout</a>
      </div>

   </section>

</header>